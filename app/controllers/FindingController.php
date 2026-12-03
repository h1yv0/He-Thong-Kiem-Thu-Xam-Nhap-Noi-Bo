<?php

class FindingController extends Controller
{
    private FindingModel $findingModel;

    public function __construct()
    {
        $this->findingModel = new FindingModel();
    }

    public function index($id = null): void
    {
        RoleMiddleware::require([
            'PROJECT_MANAGER',
            'APPROVER',
            'PENTESTER',
            'ASSET_OWNER',
        ]);

        $this->render('finding/index', [
            'pageTitle'   => 'Danh sách Findings',
            'breadcrumbs' => ['Findings' => null],
            'findings'    => $this->findingModel->visibleFindings(
                $this->currentUser(),
                $id === null ? null : (int) $id
            ),
        ]);
    }

    public function edit($id): void
    {
        RoleMiddleware::require(['PENTESTER']);

        $findingId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $finding = $findingId === false ? null : ($this->findingModel->visibleFindings(
            $this->currentUser(),
            findingId: $findingId
        )[0] ?? null);

        if ($finding === null) {
            http_response_code(404);
            echo 'Không tìm thấy Finding.';
            return;
        }

        $engagement = (new EngagementModel())->find((int) $finding['engagement_id']);
        if (!isset($this->allowedStatusActions($finding, $engagement)['SUBMITTED'])) {
            http_response_code(403);
            echo 'Bạn không thể chỉnh sửa Finding này.';
            return;
        }

        $this->render('finding/edit', [
            'pageTitle' => 'Chỉnh sửa Finding',
            'finding' => $finding,
            'evidences' => (new EvidenceModel())->getByFindingId($findingId),
        ]);
    }

    public function update($id): void
    {
        RoleMiddleware::require(['PENTESTER']);
        $findingId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $finding = $findingId === false ? null : $this->findingModel->find($findingId);

        if ($finding === null) {
            http_response_code(404);
            return;
        }

        if ($finding['status'] !== 'DRAFT'
            || (int) $finding['reported_by'] !== (int) $this->currentUser()['user_id']
        ) {
            http_response_code(403);
            return;
        }

        $this->saveFinding((int) $finding['engagement_id'], $findingId);
    }

    public function store($id): void
    {
        $this->saveFinding($id);
    }

    public function create($id): void
    {
        $engagement = $this->editableEngagement($id);
        if ($engagement === null) {
            return;
        }

        $scopes = (new ScopeModel())->findByEngagement((int) $engagement['engagement_id']);
        $findingTargets = [];
        foreach ($scopes as $scope) {
            $target = trim($scope['target']);
            if ($target !== '' && ScopeMatcher::matchingScopeId($target, $scopes) !== null) {
                $findingTargets[$target] = $target;
            }
        }

        $this->render('finding/create', [
            'pageTitle' => 'Tạo Finding',
            'engagement' => $engagement,
            'findingTargets' => $findingTargets,
        ]);
    }

    private function editableEngagement($id): ?array
    {
        RoleMiddleware::require(['PENTESTER']);

        $engagementId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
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
            echo 'Bạn không thể tạo Finding cho Engagement này.';
            return null;
        }

        return $engagement;
    }

    private function saveFinding($id, ?int $existingId = null): void
{
    $engagement = $this->editableEngagement($id);
    if ($engagement === null) {
        return;
    }

    $engagementId = (int) $engagement['engagement_id'];
    $userId = (int) $this->currentUser()['user_id'];
    $returnUrl = $existingId === null ? 'finding/create/' . $engagementId : 'finding/edit/' . $existingId;
    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
    $description = is_string($_POST['description'] ?? null) ? trim($_POST['description']) : '';
    $recommendationInput = $_POST['recommendation'] ?? null;
    $recommendation = is_string($recommendationInput) ? trim($recommendationInput) : '';
    $severity = $_POST['severity'] ?? null;
    $target = is_string($_POST['target'] ?? null) ? trim($_POST['target']) : '';
    $selectedIds = $existingId === null ? [] : ($_POST['remove_evidence_ids'] ?? []);
    $evidenceIds = is_array($selectedIds) ? array_map(
        static fn($id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]),
        $selectedIds
    ) : [false];
    if (in_array(false, $evidenceIds, true)) {
        $this->flash('danger', 'Danh sách bằng chứng cần xóa không hợp lệ.');
        $this->redirect($returnUrl);
        return;
    }

    if (preg_match('/\A[^\p{Cc}]{1,100}\z/u', $title) !== 1
        || $description === ''
        || preg_match('/\A.{1,4000}\z/us', $description) !== 1
        || !in_array($severity, ['INFO', 'LOW', 'MEDIUM', 'HIGH', 'CRITICAL'], true)
    ) {
        $this->flash('danger', 'Điền tiêu đề tối đa 100 ký tự, mô tả tối đa 4.000 ký tự và chọn mức độ.');
        $this->redirect($returnUrl);
        return;
    }
    if (($recommendationInput !== null && !is_string($recommendationInput))
        || preg_match('/\A[^\x00]{0,4000}\z/us', $recommendation) !== 1) {
        $this->flash('danger', 'Khuyến nghị khắc phục tối đa 4.000 ký tự.');
        $this->redirect($returnUrl);
    }

    $scopeId = null;
    if ($existingId === null) {
        $scopes = (new ScopeModel())->findByEngagement($engagementId);
        $scopeId = $target === '' ? null : ScopeMatcher::matchingScopeId($target, $scopes);

        if ($scopeId === null) {
            $this->flash('danger', 'Chọn một tài sản thuộc Scope đã duyệt.');
            $this->redirect($returnUrl);
            return;
        }
    }

    $db = Database::getConnection();

    $evidence = null;
    $storedFile = null;
    $removedPaths = [];
    $file = $_FILES['evidence_file'] ?? null;

    if ($file !== null && ($file['error'] ?? null) !== UPLOAD_ERR_NO_FILE) {
        if (!is_array($file) || !is_string($file['name'] ?? null)
            || !is_int($file['error'] ?? null)
        ) {
            $this->flash('danger', 'Tệp bằng chứng không hợp lệ.');
            $this->redirect($returnUrl);
            return;
        }

        $evidence = UploadHelper::handle($file, encrypt: true);
        if (!$evidence['success']) {
            $this->flash('danger', $evidence['error']);
            $this->redirect($returnUrl);
            return;
        }

        $config = require __DIR__ . '/../../config/database.php';
        $storedFile = rtrim($config['upload_path'], '/\\')
            . DIRECTORY_SEPARATOR . basename($evidence['file_path']);
    }

    try {
        $db->beginTransaction();

        if ($existingId !== null) {
            $update = $db->prepare(
                "UPDATE dbo.findings
                 SET title = :title, description = :description, severity = :severity, updated_at = SYSDATETIME(),
                     recommendation = CASE WHEN :has_recommendation = 1 THEN :recommendation ELSE recommendation END
                 OUTPUT INSERTED.finding_id
                 WHERE finding_id = :id AND reported_by = :reporter AND status = 'DRAFT'
                   AND EXISTS (
                       SELECT 1 FROM dbo.engagements AS e
                       JOIN dbo.pentester_assignments AS a ON a.engagement_id = e.engagement_id
                       WHERE e.engagement_id = findings.engagement_id
                         AND e.status IN ('APPROVED', 'IN_PROGRESS')
                         AND a.pentester_id = :pentester
                   )"
            );
            $update->execute([
                'title' => $title,
                'description' => $description,
                'has_recommendation' => $recommendationInput === null ? 0 : 1,
                'recommendation' => $recommendation === '' ? null : $recommendation,
                'severity' => $severity,
                'id' => $existingId,
                'reporter' => $userId,
                'pentester' => $userId,
            ]);
            $findingId = (int) $update->fetchColumn();
            $update->closeCursor();
        } else {
            $insert = $db->prepare(
                "INSERT INTO dbo.findings
                    (engagement_id, scope_id, reported_by, title, description, recommendation, severity, status)
                 OUTPUT INSERTED.finding_id
                 VALUES (:engagement, :scope, :reporter, :title, :description, :recommendation, :severity, 'DRAFT')"
            );
            $insert->execute([
                'engagement' => $engagementId,
                'scope' => $scopeId,
                'reporter' => $userId,
                'title' => $title,
                'description' => $description,
                'recommendation' => $recommendation === '' ? null : $recommendation,
                'severity' => $severity,
            ]);

            $findingId = (int) $insert->fetchColumn();
            $insert->closeCursor();
        }

        if ($findingId < 1) {
            throw new RuntimeException('Không nhận được mã Finding vừa tạo.');
        }

        if ($evidenceIds !== []) {
            $evidenceModel = new EvidenceModel();
            foreach (array_unique($evidenceIds) as $evidenceId) {
                $path = $evidenceModel->deleteForFinding($evidenceId, $findingId);
                if ($path === null) {
                    throw new DomainException('Danh sách bằng chứng đã thay đổi. Vui lòng chọn lại tệp cần xóa.');
                }
                $removedPaths[$evidenceId] = $path;
            }
            AuditHelper::log(
                $userId,
                'DELETE_EVIDENCE',
                'FINDING',
                $findingId,
                'Đã xóa ' . count($removedPaths) . ' tệp bằng chứng khỏi Finding nháp.'
            );
        }

        if ($evidence !== null) {
            (new EvidenceModel())->insert([
                'finding_id'  => $findingId,
                'file_name'   => $evidence['file_name'],
                'file_path'   => $evidence['file_path'],
                'file_type'   => $evidence['file_type'] === 'JPEG' ? 'JPG' : $evidence['file_type'],
                'file_size'   => $evidence['file_size'],
                'sha256_hash' => $evidence['sha256'],
                'uploaded_by' => $userId,
            ]);

            AuditHelper::log(
                $userId,
                'UPLOAD_EVIDENCE',
                'FINDING',
                $findingId,
                'Đã đính kèm bằng chứng cho Finding.'
            );
        }

        AuditHelper::log(
            $userId,
            $existingId === null ? 'CREATE_FINDING' : 'UPDATE_FINDING',
            'FINDING',
            $findingId,
            $existingId === null ? 'Đã tạo Finding.' : 'Đã chỉnh sửa Finding.'
        );

        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        if ($storedFile !== null && is_file($storedFile) && !unlink($storedFile)) {
            error_log('Không thể dọn tệp bằng chứng sau khi lưu Finding thất bại.');
        }

        if ($exception instanceof DomainException) {
            $this->flash('danger', $exception->getMessage());
        } else {
            error_log('Không thể lưu Finding: ' . $exception->getMessage());
            $this->flash('danger', 'Không thể lưu Finding. Vui lòng tải lại trang và thử lại.');
        }
        $this->redirect($returnUrl);
        return;
    }

    $cleanupFailed = false;
    foreach ($removedPaths as $evidenceId => $path) {
        $file = UploadHelper::evidenceDirectory($path) . basename($path);
        if (is_file($file) && !unlink($file)) {
            error_log('Không thể dọn tệp bằng chứng #' . $evidenceId . ' của Finding #' . $findingId);
            $cleanupFailed = true;
        }
    }

    if ($cleanupFailed) {
        $this->flash('warning', 'Đã lưu Finding và bỏ đính kèm. Quản trị viên cần dọn tệp còn sót trong bộ lưu trữ.');
    } else {
        $this->flash('success', $removedPaths === [] ? 'Đã lưu Finding.' : 'Đã lưu Finding và xóa bằng chứng đã chọn.');
    }
    $this->redirect('finding/show/' . $findingId);
}

    public function show($id): void
    {
        $findingId = (int) $id;
        $finding = $this->findingModel->visibleFindings(
            $this->currentUser(),
            findingId: $findingId
        )[0] ?? null;

        if ($finding === null) {
            http_response_code(404);
            echo 'Không tìm thấy Finding.';
            return;
        }

        $engagement = (new EngagementModel())->find((int) $finding['engagement_id']);
        $finding['eng_name'] = $engagement['name'] ?? '';

        $this->render('finding/show', [
            'pageTitle'     => 'Chi tiết Finding',
            'finding'       => $finding,
            'evidences'     => $this->currentRole() === 'APPROVER' ? []
                : (new EvidenceModel())->getByFindingId($findingId, $this->currentRole() === 'ASSET_OWNER'),
            'statusActions' => $this->allowedStatusActions($finding, $engagement),
        ]);
    }

    public function destroy($id): void
    {
        RoleMiddleware::require(['PENTESTER']);
        $findingId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $db = Database::getConnection();
        $userId = (int) $this->currentUser()['user_id'];

        try {
            $db->beginTransaction();

            $lock = $db->prepare(
                'SELECT * FROM dbo.findings WITH (UPDLOCK, HOLDLOCK) WHERE finding_id = :id'
            );
            $lock->execute(['id' => $findingId ?: 0]);
            $finding = $lock->fetch(PDO::FETCH_ASSOC);
            $lock->closeCursor();

            if (!$finding) {
                $db->rollBack();
                http_response_code(404);
                echo 'Không tìm thấy Finding.';
                return;
            }

            $engagementId = (int) $finding['engagement_id'];
            $engagement = (new EngagementModel())->find($engagementId);
            if (!isset($this->allowedStatusActions($finding, $engagement)['SUBMITTED'])) {
                $db->rollBack();
                http_response_code(403);
                echo 'Bạn không thể xóa Finding này.';
                return;
            }

            $evidences = (new EvidenceModel())->getByFindingId($findingId);
            // The import module is optional on local and older databases.
            $queueTable = $db->query("SELECT OBJECT_ID(N'dbo.scan_result_queue', N'U')");
            $queueExists = (int) $queueTable->fetchColumn() > 0;
            $queueTable->closeCursor();
            if ($queueExists) {
                $queue = $db->prepare(
                    "UPDATE dbo.scan_result_queue
                     SET status = 'PENDING', reviewed_by = NULL, reviewed_at = NULL, finding_id = NULL
                     WHERE finding_id = :id"
                );
                $queue->execute(['id' => $findingId]);
            }

            $delete = $db->prepare(
                "DELETE FROM dbo.findings
                 WHERE finding_id = :id AND reported_by = :user_id AND status = 'DRAFT'"
            );
            $delete->execute(['id' => $findingId, 'user_id' => $userId]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Finding không còn là bản nháp của người dùng.');
            }

            AuditHelper::log(
                $userId,
                'DELETE_FINDING_DRAFT',
                'FINDING',
                $findingId,
                "Đã xóa Finding nháp #{$findingId} thuộc Engagement #{$engagementId}."
            );
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Không thể xóa Finding nháp: ' . $exception->getMessage());
            $this->flash('danger', 'Không thể xóa Finding nháp.');
            $this->redirect('finding/show/' . (int) $findingId);
            return;
        }

        $config = require __DIR__ . '/../../config/database.php';
        foreach ($evidences as $evidence) {
            $file = rtrim($config['upload_path'], '/\\')
                . DIRECTORY_SEPARATOR . basename($evidence['file_path']);
            if (is_file($file) && !unlink($file)) {
                error_log('Không thể dọn tệp bằng chứng của Finding #' . $findingId);
            }
        }

        $this->flash('success', 'Đã xóa Finding nháp.');
        $this->redirect('engagement/show/' . $engagementId . '&tab=findings');
    }

    public function updateStatus($id): void
    {
        RoleMiddleware::require(['PENTESTER', 'PROJECT_MANAGER']);

        $findingId = (int) $id;
        $finding = $this->findingModel->find($findingId);

        if ($finding === null) {
            http_response_code(404);
            echo 'Không tìm thấy Finding.';
            return;
        }

        $engagement = (new EngagementModel())->find((int) $finding['engagement_id']);
        $nextStatus = $_POST['status'] ?? '';
        $allowedActions = $this->allowedStatusActions($finding, $engagement);
        $returnUrl = 'finding/show/' . $findingId;

        if (!is_string($nextStatus) || !isset($allowedActions[$nextStatus])) {
            $this->flash('danger', 'Bạn không thể thực hiện thao tác này với Finding hiện tại.');
            $this->redirect($returnUrl);
            return;
        }

        $userId = (int) $this->currentUser()['user_id'];
        $currentStatus = $finding['status'];
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            $stmt = $db->prepare(
                'UPDATE dbo.findings
                 SET status = :next_status,
                     confirmed_by = :confirmed_by,
                     updated_at = SYSDATETIME()
                 WHERE finding_id = :id AND status = :current_status'
            );
            $stmt->execute([
                'next_status'    => $nextStatus,
                'confirmed_by'   => $nextStatus === 'CONFIRMED' ? $userId : null,
                'id'             => $findingId,
                'current_status' => $currentStatus,
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new DomainException('Trạng thái Finding vừa thay đổi. Vui lòng tải lại trang.');
            }

            AuditHelper::log(
                $userId,
                'UPDATE_FINDING_STATUS',
                'FINDING',
                $findingId,
                "Đã chuyển Finding từ {$currentStatus} sang {$nextStatus}."
            );

            $db->commit();
            $this->flash('success', 'Đã cập nhật trạng thái Finding.');
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if (!($exception instanceof DomainException)) {
                error_log('Không thể cập nhật Finding: ' . $exception->getMessage());
            }

            $this->flash(
                'danger',
                $exception instanceof DomainException
                    ? $exception->getMessage()
                    : 'Không thể cập nhật trạng thái Finding.'
            );
        }

        $this->redirect($returnUrl);
    }

    private function allowedStatusActions(array $finding, ?array $engagement): array
    {
        if ($engagement === null
            || !in_array($engagement['status'], ['APPROVED', 'IN_PROGRESS'], true)
        ) {
            return [];
        }

        $user = $this->currentUser();
        $userId = (int) ($user['user_id'] ?? 0);
        $role = $user['role_code'] ?? '';

        if ($role === 'PENTESTER'
            && $finding['status'] === 'DRAFT'
            && (int) $finding['reported_by'] === $userId
            && (new AssignmentModel())->isAlreadyAssigned(
                (int) $engagement['engagement_id'],
                $userId
            )
        ) {
            return ['SUBMITTED' => 'Gửi PM xem xét'];
        }

        if ($role === 'PROJECT_MANAGER'
            && $finding['status'] === 'SUBMITTED'
            && EngagementModel::managerId($engagement) === $userId
        ) {
            return [
                'CONFIRMED'      => 'Xác nhận',
                'FALSE_POSITIVE' => 'Đánh dấu Finding là báo nhầm',
            ];
        }

        return [];
    }
}
