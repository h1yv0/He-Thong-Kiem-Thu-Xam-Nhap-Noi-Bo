<?php

class DiscoveryImportController extends Controller
{
    private const SOURCES = ['NETEXEC', 'IMPACKET', 'BLOODHOUND', 'METASPLOIT'];
    private const TYPES = ['ACCOUNT', 'SHARE', 'ATTACK_PATH', 'SESSION', 'LOOT', 'HOST'];

    public function index($id = null): void
    {
        $engagement = $this->assignedEngagement($id);

        if ($engagement === null) {
            return;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT TOP (100) d.source_tool, d.item_type, d.title,
                    d.imported_at, s.target
             FROM dbo.discovery_items AS d
             JOIN dbo.scope_items AS s ON s.scope_id = d.scope_id
             WHERE d.engagement_id = :id
             ORDER BY d.discovery_id DESC'
        );
        $stmt->execute(['id' => (int) $engagement['engagement_id']]);

        $this->render('pentest_result/discovery', [
            'pageTitle' => 'Nhập ghi nhận từ công cụ',
            'engagement' => $engagement,
            'sources' => self::SOURCES,
            'items' => $stmt->fetchAll(),
        ]);
    }

    public function store($id = null): void
    {
        $engagement = $this->assignedEngagement($id);

        if ($engagement === null) {
            return;
        }

        $engagementId = (int) $engagement['engagement_id'];
        $returnUrl = 'discoveryImport/index/' . $engagementId;
        $userId = (int) $this->currentUser()['user_id'];
        $source = $_POST['source_tool'] ?? '';
        $db = Database::getConnection();

        try {
            if (!is_string($source) || !in_array($source, self::SOURCES, true)) {
                throw new DomainException('Chọn công cụ nguồn hợp lệ.');
            }

            $items = $this->readItems($_FILES['report_file'] ?? null, $source, $_POST['report_target'] ?? null);
            $scopes = (new ScopeModel())->findByEngagement($engagementId);
            foreach ($items as $index => $item) {
                $scopeId = ScopeMatcher::matchingScopeId($item['target'], $scopes);

                if ($scopeId === null) {
                    $row = $index + 1;
                    throw new DomainException("Dòng {$row} không khớp Scope đã duyệt.");
                }

                $items[$index]['scope_id'] = $scopeId;
            }

            $db->beginTransaction();
            $insert = $db->prepare(
                'INSERT INTO dbo.discovery_items
                     (engagement_id, scope_id, imported_by, source_tool, item_type, title)
                 VALUES (:engagement, :scope, :user_id, :source, :type, :title)'
            );

            foreach ($items as $item) {
                $insert->execute([
                    'engagement' => $engagementId,
                    'scope' => $item['scope_id'],
                    'user_id' => $userId,
                    'source' => $source,
                    'type' => $item['type'],
                    'title' => $item['title'],
                ]);
            }

            $count = count($items);
            AuditHelper::log(
                $userId,
                'IMPORT_DISCOVERY_REPORT',
                'ENGAGEMENT',
                $engagementId,
                "Đã nhập {$count} ghi nhận từ báo cáo {$source}."
            );
            $db->commit();

            $this->flash('success', "Đã nhập {$count} ghi nhận.");
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if (!($exception instanceof DomainException)) {
                error_log('Discovery import: ' . $exception->getMessage());
            }

            $this->flash('danger', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Không thể lưu báo cáo công cụ.');
        }

        $this->redirect($returnUrl);
    }

    private function readItems($file, string $source, $reportTarget): array
    {
        $path = is_array($file) ? ($file['tmp_name'] ?? null) : null;

        if (!is_string($path)
            || ($file['error'] ?? null) !== UPLOAD_ERR_OK
            || !is_uploaded_file($path)
        ) {
            throw new DomainException('Chọn một tệp báo cáo JSON.');
        }

        $json = file_get_contents($path, false, null, 0, 1048577);

        if ($json === false || strlen($json) > 1048576) {
            throw new DomainException('Tệp không đọc được hoặc vượt quá 1 MB.');
        }

        return $this->parseReport($json, (string) ($file['name'] ?? ''), $source, $reportTarget);
    }

    /**
     * Phân tích nội dung báo cáo đã đọc vào bộ nhớ. Tách khỏi readItems() để
     * kiểm thử bằng dữ liệu giả mà không cần is_uploaded_file().
     */
    private function parseReport(string $json, string $fileName, string $source, $reportTarget): array
    {
        if (str_starts_with($json, "\xFF\xFE") || str_starts_with($json, "\xFE\xFF")) {
            throw new DomainException('Tệp dùng mã hóa UTF-16. Hãy lưu lại bằng UTF-8.');
        }

        $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (in_array($extension, ['txt', 'log'], true)
            && in_array($source, ['NETEXEC', 'IMPACKET'], true)
        ) {
            return $this->readShareReport($json, $source, $reportTarget);
        }

        if ($source === 'METASPLOIT' && str_starts_with(ltrim($json, "\xEF\xBB\xBF \r\n\t"), '<')) {
            // XML không cho phép khoảng trắng hoặc BOM đứng trước khai báo XML đầu tệp.
            return $this->readMetasploitHosts(ltrim($json, "\xEF\xBB\xBF \r\n\t"));
        }

        // json_decode từ chối BOM UTF-8 (thường gặp với tệp xuất từ Windows).
        if (str_starts_with($json, "\xEF\xBB\xBF")) {
            $json = substr($json, 3);
        }

        try {
            $items = json_decode($json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new DomainException('Nội dung tệp không phải JSON hợp lệ.');
        }

        if ($source === 'BLOODHOUND'
            && is_array($items)
            && ($items['meta']['type'] ?? null) === 'users'
        ) {
            $items = $this->readBloodHoundUsers($items['data'] ?? null);
        }

        if (!is_array($items) || !array_is_list($items) || count($items) < 1 || count($items) > 250) {
            throw new DomainException('Báo cáo phải là một mảng JSON có từ 1 đến 250 ghi nhận.');
        }

        $clean = [];

        foreach ($items as $index => $item) {
            $type = is_array($item) ? ($item['type'] ?? null) : null;
            $target = is_array($item) ? ($item['target'] ?? null) : null;
            $title = is_array($item) ? ($item['title'] ?? null) : null;

            if (!is_string($type) || !in_array($type, self::TYPES, true)
                || !is_string($target) || trim($target) === ''
                || !is_string($title) || preg_match('/^[^\p{C}]{1,100}$/u', trim($title)) !== 1
            ) {
                $row = $index + 1;
                throw new DomainException("Dòng {$row} cần type, target và title hợp lệ.");
            }

            $clean[] = ['type' => $type, 'target' => trim($target), 'title' => trim($title)];
        }

        return $clean;
    }

    private function readShareReport(string $contents, string $source, $reportTarget): array
    {
        if (preg_match('//u', $contents) !== 1) {
            throw new DomainException('Tệp báo cáo văn bản phải dùng UTF-8.');
        }

        if ($source === 'IMPACKET'
            && (!is_string($reportTarget) || trim($reportTarget) === '')
        ) {
            throw new DomainException('Nhập tài sản trong Scope cho báo cáo Impacket.');
        }

        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $contents = preg_replace('/\x1B\[[0-?]*[ -\/]*[@-~]/', '', $contents) ?? $contents;
        $items = [];
        $netExecTables = [];

        foreach (preg_split('/\r\n|\n|\r/', $contents) as $line) {
            if (trim($line) === '') {
                continue;
            }

            if ($source === 'NETEXEC') {
                if (preg_match('/^\s*SMB\s+(\S+)\s+\d+\s+\S+\s+(.*)$/i', $line, $parts) !== 1) {
                    continue;
                }

                $target = $parts[1];
                $columns = $parts[2];

                if (preg_match('/^Share\s+Permissions\s+Remark\s*$/i', $columns) === 1) {
                    $netExecTables[$target] = true;
                    continue;
                }

                if (!isset($netExecTables[$target])
                    || preg_match('/^-{3,}\s+-{3,}\s+-{3,}\s*$/', $columns) === 1
                ) {
                    continue;
                }

                if (strlen($columns) < 16 || $columns[15] !== ' ') {
                    unset($netExecTables[$target]);
                    continue;
                }

                $share = trim(substr($columns, 0, 15));
                $permissions = trim(substr($columns, 16, 22));

                if (preg_match('/^(?:READ|WRITE)(?:\s*,\s*(?:READ|WRITE))*$/i', $permissions) !== 1
                    && $permissions !== ''
                ) {
                    unset($netExecTables[$target]);
                    continue;
                }
            } else {
                $parts = explode('|', $line, 3);

                if (count($parts) !== 3
                    || preg_match('/^(?:DISK|PRINT|DEVICE|IPC|UNKNOWN)(?: \((?:SPECIAL|TEMP)(?:,(?:SPECIAL|TEMP))?\))?$/i', trim($parts[1])) !== 1
                ) {
                    continue;
                }

                $target = trim($reportTarget);
                $share = trim($parts[0]);
            }

            if (preg_match('/^[^\p{C}\/\\\\|]{1,100}$/u', $share) !== 1) {
                throw new DomainException('Có tên share không hợp lệ hoặc dài quá 100 ký tự.');
            }

            $key = json_encode([$target, $share], JSON_THROW_ON_ERROR);
            $items[$key] = ['type' => 'SHARE', 'target' => $target, 'title' => $share];

            if (count($items) > 250) {
                throw new DomainException('Tệp chứa quá 250 share.');
            }
        }

        if ($items === []) {
            throw new DomainException('Không tìm thấy danh sách share đúng định dạng trong tệp.');
        }

        return array_values($items);
    }

    private function readMetasploitHosts(string $contents): array
    {
        if (!class_exists(DOMDocument::class)) {
            throw new DomainException('PHP chưa có extension DOM để đọc XML.');
        }

        // Chỉ đọc XML UTF-8. Không chấp nhận khai báo DTD hoặc entity.
        if (str_contains($contents, "\0")
            || preg_match('//u', $contents) !== 1
            || preg_match('/<!\s*(?:DOCTYPE|ENTITY)\b/i', $contents) === 1
        ) {
            throw new DomainException('Tệp XML phải là UTF-8 và không được chứa DTD hoặc entity.');
        }

        $document = new DOMDocument();
        $document->resolveExternals = false;
        $document->substituteEntities = false;

        $previous = libxml_use_internal_errors(true);
        try {
            $parsed = $document->loadXML($contents, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (!$parsed || $document->doctype !== null
            || $document->documentElement?->tagName !== 'MetasploitV4'
        ) {
            throw new DomainException('Tệp chưa đúng định dạng XML MetasploitV4.');
        }

        $xpath = new DOMXPath($document);
        $hosts = $xpath->query('/MetasploitV4/hosts/host');

        if ($hosts === false || $hosts->length < 1 || $hosts->length > 250) {
            throw new DomainException('Tệp phải chứa từ 1 đến 250 host.');
        }

        $items = [];
        foreach ($hosts as $host) {
            $address = trim((string) $xpath->evaluate('string(address)', $host));
            if (filter_var($address, FILTER_VALIDATE_IP) === false) {
                throw new DomainException('Có host thiếu địa chỉ IP hợp lệ.');
            }

            $items[$address] = [
                'type' => 'HOST',
                'target' => $address,
                'title' => 'Host ' . $address,
            ];
        }

        return array_values($items);
    }

    private function readBloodHoundUsers($users): array
    {
        if (!is_array($users) || !array_is_list($users)
            || $users === [] || count($users) > 250
        ) {
            throw new DomainException('Tệp SharpHound phải chứa từ 1 đến 250 tài khoản.');
        }

        $items = [];

        foreach ($users as $index => $user) {
            $properties = is_array($user) ? ($user['Properties'] ?? null) : null;
            $domain = is_array($properties) ? ($properties['domain'] ?? null) : null;
            $name = is_array($properties) ? ($properties['name'] ?? null) : null;

            if (!is_string($domain) || trim($domain) === ''
                || !is_string($name) || trim($name) === ''
            ) {
                $row = $index + 1;
                throw new DomainException("Tài khoản #{$row} trong tệp thiếu tên hoặc domain.");
            }

            $items[] = [
                'type' => 'ACCOUNT',
                'target' => trim($domain),
                'title' => trim($name),
            ];
        }

        return $items;
    }

    private function assignedEngagement($id): ?array
    {
        RoleMiddleware::require(['PENTESTER']);

        $engagementId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $engagement = $engagementId === false
            ? null
            : (new EngagementModel())->find($engagementId);

        if ($engagement === null) {
            http_response_code(404);
            echo 'Không tìm thấy Engagement.';
            return null;
        }

        $userId = (int) $this->currentUser()['user_id'];

        if (!in_array($engagement['status'], ['APPROVED', 'IN_PROGRESS'], true)
            || !(new AssignmentModel())->isAlreadyAssigned($engagementId, $userId)
        ) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            return null;
        }

        return $engagement;
    }
}
