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

        $owners = in_array('assign', $context['actions'], true)
            ? $this->availableOwners($context['finding']['department'])
            : [];

        $this->render('finding/remediation', [
            'pageTitle' => 'Khắc phục và Retest',
            'finding' => $context['finding'],
            'actions' => $context['actions'],
            'owners' => $owners,
        ]);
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

        try {
            $db->beginTransaction();
            $context = $this->loadContext($findingId, true);
            $finding = $context['finding'];
            $userId = (int) $this->currentUser()['user_id'];

            if (!is_string($action) || !in_array($action, $context['actions'], true)) {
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
                    $ownerId = filter_var($_POST['owner_id'] ?? null, FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => 1],
                    ]);
                    $ownerIds = array_map('intval', array_column(
                        $this->availableOwners($finding['department']),
                        'user_id'
                    ));

                    if ($ownerId === false || !in_array($ownerId, $ownerIds, true)) {
                        throw new DomainException('Chọn Asset Owner đang hoạt động của phòng ban này.');
                    }

                    $stmt = $db->prepare(
                        "INSERT INTO dbo.remediations (finding_id, asset_owner_id, status)
                         VALUES (:finding, :owner, 'IN_PROGRESS')"
                    );
                    $stmt->execute(['finding' => $findingId, 'owner' => $ownerId]);
                    $nextStatus = 'REMEDIATION';
                    break;

                case 'fixed':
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
                         SET status = 'IN_PROGRESS', retest_result = NULL,
                             updated_at = SYSDATETIME()
                         WHERE finding_id = :finding"
                    );
                    $stmt->execute(['finding' => $findingId]);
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
            $this->flash('success', 'Đã cập nhật tiến độ Finding.');
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if (!$exception instanceof DomainException) {
                error_log('Remediation: ' . $exception->getMessage());
            }

            $this->flash('danger', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Không thể lưu thao tác.');
        }

        $this->redirect('finding/show/' . $findingId);
    }

    private function loadContext($id, bool $lock): array
    {
        $findingId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($findingId === false) {
            throw new DomainException('Finding không hợp lệ.');
        }

        $lockHint = $lock ? 'WITH (UPDLOCK, HOLDLOCK)' : '';
        $stmt = Database::getConnection()->prepare(
            "SELECT f.finding_id, f.title, f.engagement_id, f.status, f.reported_by,
                    e.department, e.created_by, e.status AS engagement_status,
                    r.remediation_id, r.asset_owner_id, r.description,
                    r.retest_result, r.retest_comment
             FROM dbo.findings AS f {$lockHint}
             JOIN dbo.engagements AS e ON e.engagement_id = f.engagement_id
             LEFT JOIN dbo.remediations AS r ON r.finding_id = f.finding_id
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

        if ($role === 'PROJECT_MANAGER' && (int) $finding['created_by'] === $userId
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
            if ($role === 'PENTESTER' && $finding['retest_result'] === null
                && (int) $finding['reported_by'] === $userId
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

    private function availableOwners(string $department): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT u.user_id, u.full_name
             FROM dbo.users AS u
             JOIN dbo.roles AS r ON r.role_id = u.role_id
             WHERE r.role_code = 'ASSET_OWNER' AND u.status = 'ACTIVE'
               AND u.department = :department
             ORDER BY u.full_name, u.user_id"
        );
        $stmt->execute(['department' => $department]);

        return $stmt->fetchAll();
    }
}
