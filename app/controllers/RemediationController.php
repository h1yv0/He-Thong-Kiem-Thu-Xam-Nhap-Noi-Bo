<?php

class RemediationController extends Controller
{
    private const ROLES = ['PROJECT_MANAGER', 'ASSET_OWNER', 'PENTESTER', 'APPROVER'];

    public function index($id): void
    {
        RoleMiddleware::require(self::ROLES);

        try {
            $context = $this->loadContext($id, false);
        } catch (DomainException) {
            http_response_code(404);
            echo 'Không tìm thấy Finding phù hợp.';
            return;
        }

        $findingId = (int) $context['finding']['finding_id'];
        if ((new FindingModel())->visibleFindings($this->currentUser(), findingId: $findingId) === []) {
            http_response_code(404);
            echo 'Không tìm thấy Finding phù hợp.';
            return;
        }

        $finding = $context['finding'];
        $user = $this->currentUser();
        $isAssigning = in_array('assign', $context['actions'], true);

        $this->render('finding/remediation', [
            'pageTitle' => 'Khắc phục và Retest',
            'finding' => $finding,
            'actions' => $context['actions'],
            'owners' => $isAssigning ? $this->availableOwners() : [],
            'evidenceFiles' => $user['role_code'] !== 'APPROVER'
                ? (new EvidenceModel())->getByFindingId($findingId, $user['role_code'] === 'ASSET_OWNER') : [],
            'submission' => $finding['remediation_id'] !== null && $this->canReadSubmission($finding, $user)
                ? (new RemediationSubmissionModel())->latest((int) $finding['remediation_id']) : null,
            'isAssetOwner' => $user['role_code'] === 'ASSET_OWNER',
            'retestCandidates' => in_array('assign_retest', $context['actions'], true)
                ? (new AssignmentModel())->findByEngagement((int) $context['finding']['engagement_id']) : [],
        ]);
    }

    public function assignRetest($id): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER']);
        $id = (int) $id;
        $manager = (int) $this->currentUser()['user_id'];
        $assignee = filter_var($_POST['pentester_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $db = Database::getConnection();
        try {
            $db->beginTransaction();
            $stmt = $db->prepare("UPDATE f SET retest_assigned_to = u.user_id, updated_at = SYSDATETIME()
                FROM dbo.findings f JOIN dbo.engagements e ON e.engagement_id = f.engagement_id
                JOIN dbo.remediations rem ON rem.finding_id = f.finding_id
                JOIN dbo.pentester_assignments a ON a.engagement_id = e.engagement_id AND a.pentester_id = :assignee
                JOIN dbo.users u ON u.user_id = a.pentester_id AND u.status = 'ACTIVE'
                JOIN dbo.roles r ON r.role_id = u.role_id AND r.role_code = 'PENTESTER'
                WHERE f.finding_id = :finding AND COALESCE(e.managed_by, e.created_by) = :manager
                  AND e.status IN ('APPROVED', 'IN_PROGRESS') AND f.status = 'READY_FOR_RETEST'
                  AND rem.retest_result IS NULL");
            $stmt->execute(['assignee' => $assignee ?: 0, 'finding' => $id, 'manager' => $manager]);
            if ($stmt->rowCount() !== 1) {
                throw new DomainException('Chỉ PM phụ trách được giao retest đang chờ cho Pentester của Engagement.');
            }
            AuditHelper::log($manager, 'ASSIGN_RETEST', 'FINDING', $id, 'Giao retest cho Pentester #' . $assignee . '.');
            $db->commit();
            $this->flash('success', 'Đã giao người thực hiện retest.');
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            $this->flash('danger', $error instanceof DomainException ? $error->getMessage() : 'Không thể giao retest.');
        }
        $this->redirect('remediation/index/' . $id);
    }

    public function store($id): void
    {
        RoleMiddleware::require(self::ROLES);

        $findingId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($findingId === false) {
            http_response_code(404);
            return;
        }

        $action = $_POST['action'] ?? '';
        $note = $_POST['note'] ?? '';
        $db = Database::getConnection();
        $storedProof = null;

        try {
            $db->beginTransaction();
            $context = $this->loadContext($findingId, true);
            $finding = $context['finding'];
            $user = $this->currentUser();
            $userId = (int) $user['user_id'];

            if (!is_string($action) || !in_array($action, $context['actions'], true)
                || (new FindingModel())->visibleFindings($user, findingId: $findingId) === []) {
                throw new DomainException('Thao tác không còn hợp lệ với Finding này.');
            }

            if (!is_string($note)) {
                throw new DomainException('Nội dung ghi chú không hợp lệ.');
            }

            $note = trim($note);

            if ($action !== 'assign' && $action !== 'close'
                && preg_match('/^.{1,200}$/us', $note) !== 1
            ) {
                throw new DomainException('Nhập ghi chú từ 1 đến 200 ký tự.');
            }

            $closedBy = null;

            switch ($action) {
                case 'assign':
                    $this->assignOwner($findingId, $userId);
                    $nextStatus = 'REMEDIATION';
                    break;

                case 'fixed':
                    $this->saveSubmission((int) $finding['remediation_id'], $userId, $note, $storedProof);
                    $stmt = $db->prepare(
                        "UPDATE dbo.remediations
                         SET status = 'FIXED', description = :note, retest_result = NULL,
                             retest_comment = NULL, retested_by = NULL, retested_at = NULL,
                             updated_at = SYSDATETIME()
                         WHERE finding_id = :finding"
                    );
                    $stmt->execute(['note' => $note, 'finding' => $findingId]);
                    $nextStatus = 'READY_FOR_RETEST';
                    break;

                case 'pass':
                case 'fail':
                    $passed = $action === 'pass';
                    $stmt = $db->prepare(
                        'UPDATE dbo.remediations
                         SET status = :status, retest_result = :result, retest_comment = :note,
                             retested_by = :user_id, retested_at = SYSDATETIME(),
                             updated_at = SYSDATETIME()
                         WHERE finding_id = :finding'
                    );
                    $stmt->execute([
                        'status' => $passed ? 'FIXED' : 'FAILED_RETEST',
                        'result' => $passed ? 'PASS' : 'FAIL',
                        'note' => $note,
                        'user_id' => $userId,
                        'finding' => $findingId,
                    ]);
                    $nextStatus = $passed ? 'READY_FOR_RETEST' : 'REOPENED';
                    break;

                case 'return':
                    $stmt = $db->prepare(
                        "UPDATE dbo.remediations
                         SET status = 'IN_PROGRESS', retest_result = NULL, retest_comment = :note,
                             retested_by = NULL, retested_at = NULL,
                             updated_at = SYSDATETIME()
                         WHERE finding_id = :finding"
                    );
                    $stmt->execute(['finding' => $findingId, 'note' => $note]);
                    $nextStatus = 'REOPENED';
                    break;

                case 'close':
                    $nextStatus = 'CLOSED';
                    $closedBy = $userId;
                    break;
            }

            $stmt = $db->prepare(
                'UPDATE dbo.findings
                 SET status = :status, closed_by = :closed_by, updated_at = SYSDATETIME()
                 WHERE finding_id = :finding'
            );
            $stmt->execute([
                'status' => $nextStatus,
                'closed_by' => $closedBy,
                'finding' => $findingId,
            ]);

            $event = [
                'assign' => 'ASSIGN_REMEDIATION',
                'fixed' => 'MARK_FINDING_FIXED',
                'pass' => 'RETEST_FINDING_PASS',
                'fail' => 'RETEST_FINDING_FAIL',
                'return' => 'RETURN_FINDING_TO_REMEDIATION',
                'close' => 'APPROVE_FINDING_CLOSURE',
            ][$action];

            $auditNote = in_array($action, ['fixed', 'pass', 'fail', 'return'], true)
                ? ' ' . $note
                : '';

            AuditHelper::log(
                $userId,
                $event,
                'FINDING',
                $findingId,
                "Finding #{$findingId}: {$nextStatus}." . $auditNote
            );

            $db->commit();
            $storedProof = null;
            $this->flash('success', 'Đã cập nhật tiến độ Finding.');
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            if ($storedProof !== null && is_file($storedProof) && !unlink($storedProof)) {
                error_log('Không thể dọn minh chứng khắc phục sau khi lưu thất bại.');
            }

            if (!$exception instanceof DomainException) {
                error_log('Remediation: ' . $exception->getMessage());
            }

            $this->flash('danger', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Không thể lưu thao tác.');
        }

        $this->redirect('remediation/index/' . $findingId);
    }

    public function downloadProof($id): void
    {
        RoleMiddleware::require(self::ROLES);
        $submission = (new RemediationSubmissionModel())->find((int) $id);
        $remediation = $submission ? (new RemediationModel())->find((int) $submission['remediation_id']) : null;
        $user = $this->currentUser();
        $finding = $remediation
            ? ((new FindingModel())->visibleFindings($user, findingId: (int) $remediation['finding_id'])[0] ?? null)
            : null;
        if (!$finding || !$this->canReadSubmission($finding, $user) || $submission['file_path'] === null) {
            http_response_code(404);
            return;
        }
        try {
            $contents = UploadHelper::readEvidence($submission['file_path'], $submission['sha256_hash']);
        } catch (RuntimeException $error) {
            error_log($error->getMessage());
            http_response_code(500);
            echo 'Không thể mở minh chứng khắc phục.';
            return;
        }
        if ($contents === null) {
            http_response_code(404);
            return;
        }
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($submission['file_name']));
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        echo $contents;
    }

    private function canReadSubmission(array $finding, array $user): bool
    {
        return $user['role_code'] !== 'PENTESTER'
            || (int) ($finding['retest_assigned_to'] ?? $finding['reported_by']) === (int) $user['user_id'];
    }

    private function assignOwner(int $findingId, int $managerId): void
    {
        $ownerId = filter_var($_POST['owner_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $owner = $ownerId === false ? null : (new UserModel())->findWithRole($ownerId);
        $department = $_POST['responsible_department'] ?? null;
        if (!$owner || $owner['role_code'] !== 'ASSET_OWNER' || $owner['status'] !== 'ACTIVE'
            || !is_string($department) || trim($department) === '' || $owner['department'] !== $department) {
            throw new DomainException('Chọn Asset Owner đang hoạt động thuộc phòng ban chịu trách nhiệm.');
        }
        $due = $_POST['due_date'] ?? null;
        $date = is_string($due) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $due) ? DateTimeImmutable::createFromFormat('!Y-m-d', $due) : false;
        if (!$date || $date->format('Y-m-d') !== $due || $date->format('Y') === '0000') {
            throw new DomainException('Nhập hạn xử lý hợp lệ.');
        }
        $sharedIds = $_POST['shared_evidence_ids'] ?? [];
        if (!is_array($sharedIds)) {
            throw new DomainException('Danh sách bằng chứng được chia sẻ không hợp lệ.');
        }
        $evidence = new EvidenceModel();
        foreach (array_unique(array_map(static fn($id) => filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), $sharedIds)) as $id) {
            if ($id === false || !$evidence->shareWithAssetOwner($findingId, $id)) {
                throw new DomainException('Chỉ có thể chia sẻ bằng chứng thuộc Finding này.');
            }
        }
        (new RemediationModel())->insert([
            'finding_id' => $findingId, 'asset_owner_id' => $ownerId, 'status' => 'IN_PROGRESS',
            'responsible_department' => $department, 'due_date' => $due, 'assigned_by' => $managerId,
        ]);
    }

    private function saveSubmission(int $remediationId, int $userId, string $note, ?string &$storedProof): void
    {
        $environment = is_string($_POST['test_environment'] ?? null) ? trim($_POST['test_environment']) : '';
        if (!preg_match('/\A[^\p{Cc}]+\z/u', $environment) || strlen(mb_convert_encoding($environment, 'UTF-16LE', 'UTF-8')) > 400) {
            throw new DomainException('Nhập môi trường hoặc phiên bản cần kiểm tra lại, tối đa 200 ký tự.');
        }
        $data = [
            'remediation_id' => $remediationId, 'submitted_by' => $userId, 'description' => $note,
            'test_environment' => $environment,
        ];
        $file = $_FILES['remediation_proof'] ?? null;
        if ($file !== null && ($file['error'] ?? null) !== UPLOAD_ERR_NO_FILE) {
            if (!is_array($file) || !is_string($file['name'] ?? null) || !is_int($file['error'] ?? null)) {
                throw new DomainException('Tệp minh chứng không hợp lệ.');
            }
            $name = basename(str_replace('\\', '/', $file['name']));
            if (!preg_match('/\A[^\p{Cc}]+\z/u', $name) || strlen(mb_convert_encoding($name, 'UTF-16LE', 'UTF-8')) > 510) {
                throw new DomainException('Tên tệp minh chứng không hợp lệ.');
            }
            $file['name'] = $name;
            $result = UploadHelper::handle($file, 'remediation', encrypt: true);
            if (!$result['success']) throw new DomainException($result['error']);
            $storedProof = UploadHelper::evidenceDirectory($result['file_path']) . basename($result['file_path']);
            $data += ['file_name' => $result['file_name'], 'file_path' => $result['file_path'], 'sha256_hash' => $result['sha256']];
        }
        (new RemediationSubmissionModel())->insert($data);
    }

    private function loadContext($id, bool $lock): array
    {
        $findingId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($findingId === false) {
            throw new DomainException('Finding không hợp lệ.');
        }

        if ($lock) {
            $existing = (new FindingModel())->find($findingId);
            if (!$existing || !(new EngagementModel())->lockForUpdate((int) $existing['engagement_id'])) {
                throw new DomainException('Không tìm thấy Finding.');
            }
        }

        $lockHint = $lock ? 'WITH (UPDLOCK, HOLDLOCK)' : '';
        $stmt = Database::getConnection()->prepare(
            "SELECT f.finding_id, f.title, f.engagement_id, f.status, f.reported_by, f.retest_assigned_to,
                    f.description AS finding_description, f.recommendation, f.severity, s.target AS affected_target,
                    e.name AS engagement_name, e.department, e.created_by, e.managed_by, e.status AS engagement_status,
                    r.remediation_id, r.asset_owner_id, r.description, r.due_date,
                    COALESCE(r.responsible_department, owner.department) AS responsible_department,
                    owner.full_name AS owner_name, assigner.full_name AS assigner_name,
                    r.retest_result, r.retest_comment
             FROM dbo.findings AS f {$lockHint}
             JOIN dbo.engagements AS e ON e.engagement_id = f.engagement_id
             LEFT JOIN dbo.scope_items AS s ON s.scope_id = f.scope_id
             LEFT JOIN dbo.remediations AS r ON r.finding_id = f.finding_id
             LEFT JOIN dbo.users AS owner ON owner.user_id = r.asset_owner_id
             LEFT JOIN dbo.users AS assigner ON assigner.user_id = r.assigned_by
             WHERE f.finding_id = :id"
        );
        $stmt->execute(['id' => $findingId]);
        $finding = $stmt->fetch();
        $stmt->closeCursor();

        if (!$finding) {
            throw new DomainException('Không tìm thấy Finding.');
        }

        $actions = [];
        if (!in_array($finding['engagement_status'], ['APPROVED', 'IN_PROGRESS'], true)) {
            return ['finding' => $finding, 'actions' => $actions];
        }

        $user = $this->currentUser();
        $userId = (int) $user['user_id'];
        $role = $user['role_code'];
        $status = $finding['status'];

        if ($role === 'PROJECT_MANAGER' && EngagementModel::managerId($finding) === $userId
            && $status === 'CONFIRMED' && $finding['remediation_id'] === null
        ) {
            $actions = ['assign'];
        }

        if ($role === 'ASSET_OWNER' && (int) $finding['asset_owner_id'] === $userId
            && in_array($status, ['REMEDIATION', 'REOPENED'], true)
        ) {
            $actions = ['fixed'];
        }

        if ($status === 'READY_FOR_RETEST' && $finding['remediation_id'] !== null) {
            if ($role === 'PROJECT_MANAGER' && EngagementModel::managerId($finding) === $userId
                && $finding['retest_result'] === null) {
                $actions = ['assign_retest'];
            }
            if ($role === 'PENTESTER' && $finding['retest_result'] === null
                && (int) ($finding['retest_assigned_to'] ?? $finding['reported_by']) === $userId
                && (new AssignmentModel())->isAlreadyAssigned((int) $finding['engagement_id'], $userId)
            ) {
                $actions = ['pass', 'fail'];
            }

            if ($role === 'APPROVER' && $finding['retest_result'] === 'PASS') {
                $actions = ['close', 'return'];
            }
        }

        return ['finding' => $finding, 'actions' => $actions];
    }

    private function availableOwners(): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT u.user_id, u.full_name, u.department
             FROM dbo.users AS u
             JOIN dbo.roles AS r ON r.role_id = u.role_id
             WHERE r.role_code = 'ASSET_OWNER' AND u.status = 'ACTIVE'
               AND NULLIF(LTRIM(RTRIM(u.department)), '') IS NOT NULL
             ORDER BY u.department, u.full_name, u.user_id"
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
