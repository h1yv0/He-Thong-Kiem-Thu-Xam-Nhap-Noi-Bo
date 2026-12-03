<?php
/**
 * app/controllers/EngagementController.php
 * -----------------------------------------------------------------------
 * Module ENGAGEMENT MANAGEMENT (Phase 2).
 *
 * Quyền theo 6 vai trò:
 *   - PROJECT_MANAGER : CRUD Engagement (chỉ sửa khi DRAFT/REJECTED), gửi phê duyệt
 *   - APPROVER        : chỉ xem (thao tác Approve/Reject nằm ở ApprovalController)
 *   - PENTESTER       : chỉ xem Engagement mình được phân công
 *   - ASSET_OWNER     : chỉ xem
 *   - STAKEHOLDER     : chỉ xem
 *   - ADMIN           : KHÔNG được truy cập (Admin không tham gia nghiệp vụ Pentest)
 *
 * Route:
 *   GET  /index.php?url=engagement/index
 *   GET  /index.php?url=engagement/create
 *   POST /index.php?url=engagement/store
 *   GET  /index.php?url=engagement/show/{id}          (tabs: Overview/Scope/Assignments/Audit)
 *   GET  /index.php?url=engagement/edit/{id}
 *   POST /index.php?url=engagement/update/{id}
 *   POST /index.php?url=engagement/submitForApproval/{id}
 * -----------------------------------------------------------------------
 */

class EngagementController extends Controller
{
    private const VIEW_ROLES = ['PROJECT_MANAGER', 'APPROVER', 'PENTESTER', 'ASSET_OWNER', 'STAKEHOLDER'];
    private const MANAGE_ROLES = ['PROJECT_MANAGER'];

    private EngagementModel $engagementModel;
    private ScopeModel $scopeModel;
    private ApprovalModel $approvalModel;
    private AssignmentModel $assignmentModel;

    public function __construct()
    {
        $this->engagementModel = new EngagementModel();
        $this->scopeModel      = new ScopeModel();
        $this->approvalModel   = new ApprovalModel();
        $this->assignmentModel = new AssignmentModel();
    }

    public function index(): void
    {
        RoleMiddleware::require(self::VIEW_ROLES);

        $status     = trim($_GET['status'] ?? '');
        $department = trim($_GET['department'] ?? '');
        $page       = max((int) ($_GET['page'] ?? 1), 1);
        $perPage    = 10;

        $user = $this->currentUser();
        $result = $this->engagementModel->paginate($status, $department, $page, $perPage, $user);

        $this->render($user['role_code'] === 'ASSET_OWNER' ? 'engagement/owner_index' : 'engagement/index', [
            'pageTitle'    => 'Engagement',
            'breadcrumbs'  => ['Engagement' => null],
            'engagements'  => $result['data'],
            'total'        => $result['total'],
            'page'         => $page,
            'totalPages'   => (int) ceil($result['total'] / $perPage),
            'statusFilter' => $status,
            'deptFilter'   => $department,
            'departments'  => $this->engagementModel->distinctDepartments($user),
            'statuses'     => EngagementModel::STATUSES,
        ]);
    }

    public function create(): void
    {
        RoleMiddleware::require(self::MANAGE_ROLES);

        $this->render('engagement/form', [
            'pageTitle'   => 'Tạo Engagement',
            'breadcrumbs' => ['Engagement' => 'engagement/index', 'Tạo mới' => null],
            'engagement'  => null,
            'testTypes'   => EngagementModel::TEST_TYPES,
            'formAction'  => 'engagement/store',
        ]);
    }

    public function store(): void
    {
        RoleMiddleware::require(self::MANAGE_ROLES);
        Csrf::verify($this->input('csrf_token', ''));

        $errors = $this->validate($this->input('name'), $this->input('department'), $this->input('test_type'),
            $this->input('start_date'), $this->input('end_date'));

        if (!empty($errors)) {
            $this->flash('danger', implode(' ', $errors));
            $this->redirect('engagement/create');
        }

        $engagementId = $this->engagementModel->insert([
            'name'        => $this->input('name'),
            'department'  => $this->input('department'),
            'description' => $this->input('description'),
            'test_type'   => $this->input('test_type'),
            'start_date'  => $this->input('start_date'),
            'end_date'    => $this->input('end_date'),
            'status'      => 'DRAFT',
            'created_by'  => $this->currentUser()['user_id'],
        ]);

        AuditHelper::log($this->currentUser()['user_id'], 'CREATE_ENGAGEMENT', 'ENGAGEMENT', $engagementId,
            'Tạo Engagement: ' . $this->input('name'));

        $this->flash('success', 'Tạo Engagement thành công (trạng thái Draft).');
        $this->redirect('engagement/show/' . $engagementId);
    }

    public function show($id): void
    {
        RoleMiddleware::require(self::VIEW_ROLES);
        $id = (int) $id;

        $user = $this->currentUser();
        $engagement = $this->engagementModel->findDetailed($id, $user);
        if (!$engagement) {
            http_response_code(404);
            echo 'Không tìm thấy Engagement.';
            return;
        }
        if ($user['role_code'] === 'ASSET_OWNER') {
            $this->render('engagement/owner_summary', [
                'pageTitle' => $engagement['name'],
                'engagement' => $engagement,
                'workItems' => (new RemediationModel())->workForOwner((int) $user['user_id'], $id),
            ]);
            return;
        }
        $isManager = $user['role_code'] === 'PROJECT_MANAGER'
            && EngagementModel::managerId($engagement) === (int) $user['user_id'];
        $scopeAdditions = match ($user['role_code']) {
            'PROJECT_MANAGER', 'PENTESTER' => (new ScopeAdditionModel())->history($id),
            'APPROVER' => (new ScopeAdditionModel())->history($id, (int) $user['user_id']),
            default => [],
        };
        $scopeEvidence = [];
        $evidenceModel = new ScopeAdditionEvidenceModel();
        foreach ($scopeAdditions as $addition) {
            if (ScopeAdditionEvidenceModel::canRead($addition, $engagement, $user)) {
                $idOfAddition = (int) $addition['addition_id'];
                $scopeEvidence[$idOfAddition] = $evidenceModel->listFiles($idOfAddition);
            }
        }

        // Truy vết Audit Log liên quan đến Engagement này (kể cả Scope/Assignment con của nó)
        $auditStmt = Database::getConnection()->prepare(
            "SELECT l.*, u.full_name FROM audit_logs l LEFT JOIN users u ON u.user_id = l.user_id
             WHERE (l.object_type = 'ENGAGEMENT' AND l.object_id = :id1)
                OR (l.object_type IN ('SCOPE_ITEM', 'ASSIGNMENT') AND l.description + N' ' LIKE :pattern)
             ORDER BY l.created_at DESC"
        );
        $auditStmt->execute(['id1' => $id, 'pattern' => '%Engagement #' . $id . '[^0-9]%']);

        $this->render('engagement/show', [
            'pageTitle'      => $engagement['name'],
            'breadcrumbs'    => ['Engagement' => 'engagement/index', $engagement['name'] => null],
            'engagement'     => $engagement,
            'findings'       => (new FindingModel())->visibleFindings($this->currentUser(), $id),
            'showFindingsTab'=> ($_GET['tab'] ?? null) === 'findings',
            'showScopeTab'   => ($_GET['tab'] ?? null) === 'scope',
            'scopeItems'     => $this->scopeModel->findByEngagement($id),
            'scopeAdditions' => $scopeAdditions,
            'scopeEvidence'  => $scopeEvidence,
            'scopeViewer'    => $user,
            'canRequestScopeAddition' => (int) $engagement['scope_version'] > 0
                && in_array($engagement['status'], ScopeAdditionModel::ACTIVE_ENGAGEMENTS, true)
                && ($isManager || $user['role_code'] === 'PENTESTER'),
            'targetTypes'    => ScopeModel::TARGET_TYPES,
            'assignments'    => $this->assignmentModel->findByEngagement($id),
            'pentesters'     => $isManager ? $this->assignmentModel->availablePentesters() : [],
            'priorities'     => AssignmentModel::PRIORITIES,
            'approvalHistory'=> $this->approvalModel->historyForEngagement($id),
            'auditTrail'     => $auditStmt->fetchAll(),
            'isManager'      => $isManager,
            'reopenBlockReason' => EngagementModel::reopenBlockReason($engagement),
            'otherManagers'  => $isManager && $engagement['status'] !== 'CLOSED'
                ? array_filter((new UserModel())->activeProjectManagers(), static fn(array $pm) => (int) $pm['user_id'] !== (int) $user['user_id']) : [],
            'canManage'      => $isManager
                                 && in_array($engagement['status'], ['DRAFT', 'REJECTED'], true),
            'canAssign'      => $isManager
                                 && in_array($engagement['status'], ['APPROVED', 'IN_PROGRESS'], true),
            'canSubmit'      => $isManager
                                 && in_array($engagement['status'], ['DRAFT', 'REJECTED'], true),
        ]);
    }

    public function edit($id): void
    {
        RoleMiddleware::require(self::MANAGE_ROLES);
        $id = (int) $id;
        $engagement = $this->engagementModel->find($id);

        if (!$engagement || EngagementModel::managerId($engagement) !== (int) $this->currentUser()['user_id']) {
            http_response_code(403);
            echo 'Chỉ PM đang phụ trách mới có thể sửa Engagement.';
            return;
        }
        if (!in_array($engagement['status'], ['DRAFT', 'REJECTED'], true)) {
            $this->flash('warning', 'Chỉ có thể sửa Engagement khi ở trạng thái Draft hoặc Rejected.');
            $this->redirect('engagement/show/' . $id);
        }

        $this->render('engagement/form', [
            'pageTitle'   => 'Sửa Engagement',
            'breadcrumbs' => ['Engagement' => 'engagement/index', $engagement['name'] => 'engagement/show/' . $id, 'Sửa' => null],
            'engagement'  => $engagement,
            'testTypes'   => EngagementModel::TEST_TYPES,
            'formAction'  => 'engagement/update/' . $id,
        ]);
    }

    public function update($id): void
    {
        RoleMiddleware::require(self::MANAGE_ROLES);
        Csrf::verify($this->input('csrf_token', ''));
        $id = (int) $id;

        $engagement = $this->engagementModel->find($id);
        if (!$engagement || EngagementModel::managerId($engagement) !== (int) $this->currentUser()['user_id']
            || !in_array($engagement['status'], ['DRAFT', 'REJECTED'], true)) {
            $this->flash('danger', 'Không thể sửa Engagement ở trạng thái hiện tại.');
            $this->redirect('engagement/show/' . $id);
        }

        $errors = $this->validate($this->input('name'), $this->input('department'), $this->input('test_type'),
            $this->input('start_date'), $this->input('end_date'));

        if (!empty($errors)) {
            $this->flash('danger', implode(' ', $errors));
            $this->redirect('engagement/edit/' . $id);
        }

        $this->engagementModel->update($id, [
            'name'        => $this->input('name'),
            'department'  => $this->input('department'),
            'description' => $this->input('description'),
            'test_type'   => $this->input('test_type'),
            'start_date'  => $this->input('start_date'),
            'end_date'    => $this->input('end_date'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        AuditHelper::log($this->currentUser()['user_id'], 'UPDATE_ENGAGEMENT', 'ENGAGEMENT', $id,
            'Cập nhật Engagement #' . $id);

        $this->flash('success', 'Cập nhật Engagement thành công.');
        $this->redirect('engagement/show/' . $id);
    }

    /** Project Manager gửi Engagement + Scope đi phê duyệt (DRAFT/REJECTED -> PENDING_APPROVAL) */
    public function submitForApproval($id): void
    {
        RoleMiddleware::require(self::MANAGE_ROLES);
        Csrf::verify($this->input('csrf_token', ''));
        $id = (int) $id;

        $db = Database::getConnection();
        try {
            $db->beginTransaction();
            $engagement = $this->engagementModel->lockForUpdate($id);
            if (!$engagement || EngagementModel::managerId($engagement) !== (int) $this->currentUser()['user_id']
                || !in_array($engagement['status'], ['DRAFT', 'REJECTED'], true)) {
                throw new DomainException('Engagement không ở trạng thái có thể gửi phê duyệt.');
            }
            if ($this->engagementModel->countActiveScope($id) === 0) {
                throw new DomainException('Vui lòng thêm ít nhất 1 Scope Item trước khi gửi phê duyệt.');
            }
            $this->engagementModel->updateStatus($id, 'PENDING_APPROVAL');
            AuditHelper::log($this->currentUser()['user_id'], 'SUBMIT_ENGAGEMENT_FOR_APPROVAL', 'ENGAGEMENT', $id,
                'Gửi phê duyệt Engagement #' . $id);
            $db->commit();
            $this->flash('success', 'Đã gửi Engagement đi phê duyệt.');
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            if (!$error instanceof DomainException) error_log('Engagement submission failed: ' . $error->getMessage());
            $this->flash('danger', $error instanceof DomainException ? $error->getMessage() : 'Không thể gửi Engagement đi phê duyệt.');
        }
        $this->redirect('engagement/show/' . $id);
    }

    public function transfer($id): void
    {
        RoleMiddleware::require(self::MANAGE_ROLES);
        $id = (int) $id;
        $userId = (int) $this->currentUser()['user_id'];
        $next = filter_var($_POST['manager_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            if ($next === false || !$this->engagementModel->transferManager($id, $userId, $next)) {
                throw new DomainException('Chỉ PM đang phụ trách được bàn giao cho một PM đang hoạt động.');
            }
            AuditHelper::log($userId, 'TRANSFER_ENGAGEMENT', 'ENGAGEMENT', $id, 'Bàn giao cho PM #' . $next . '.');
            $db->commit();
            $this->flash('success', 'Đã bàn giao Engagement.');
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            $this->flash('danger', $error instanceof DomainException ? $error->getMessage() : 'Không thể bàn giao Engagement.');
        }
        $this->redirect('engagement/index');
    }

    public function close($id): void
    {
        RoleMiddleware::require(self::MANAGE_ROLES);

        $engagementId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($engagementId === false) {
            http_response_code(404);
            return;
        }

        $userId = (int) $this->currentUser()['user_id'];
        $db = Database::getConnection();

        try {
            $db->beginTransaction();

            $engagement = $this->engagementModel->lockForUpdate($engagementId);
            if (!$engagement || EngagementModel::managerId($engagement) !== $userId) {
                throw new DomainException('Chỉ PM phụ trách mới được đóng Engagement.');
            }
            if ((new ScopeAdditionModel())->pendingExists($engagementId)) {
                throw new DomainException('Cần xử lý hoặc rút đề xuất bổ sung đang chờ duyệt trước khi đóng Engagement.');
            }

            $stmt = $db->prepare(
                "UPDATE e
                 SET closed_from_status = e.status, status = 'CLOSED', updated_at = SYSDATETIME()
                 FROM dbo.engagements AS e
                 WHERE e.engagement_id = :id AND COALESCE(e.managed_by, e.created_by) = :owner
                   AND e.status IN ('APPROVED', 'IN_PROGRESS')
                   AND NOT EXISTS (
                       SELECT 1 FROM dbo.findings AS f WITH (UPDLOCK, HOLDLOCK)
                       WHERE f.engagement_id = e.engagement_id
                         AND f.status NOT IN ('CLOSED', 'FALSE_POSITIVE')
                   )"
            );
            $stmt->execute(['id' => $engagementId, 'owner' => $userId]);

            if ($stmt->rowCount() !== 1) {
                throw new DomainException(
                    'Chỉ PM phụ trách mới được đóng Engagement đang hoạt động khi các Finding đã xử lý xong.'
                );
            }

            AuditHelper::log(
                $userId,
                'CLOSE_ENGAGEMENT',
                'ENGAGEMENT',
                $engagementId,
                'Đã đóng Engagement từ trạng thái ' . $engagement['status'] . '.'
            );
            $db->commit();
            $this->flash('success', 'Đã đóng Engagement.');
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            if (!($exception instanceof DomainException)) {
                error_log('Close engagement: ' . $exception->getMessage());
            }

            $this->flash('danger', $exception instanceof DomainException
                ? $exception->getMessage()
                : 'Không thể đóng Engagement.');
        }

        $this->redirect('engagement/show/' . $engagementId);
    }

    public function reopen($id): void
    {
        RoleMiddleware::require(self::MANAGE_ROLES);
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            http_response_code(404);
            return;
        }

        $userId = (int) $this->currentUser()['user_id'];
        $reason = is_string($_POST['reason'] ?? null) ? trim($_POST['reason']) : '';
        $db = Database::getConnection();
        try {
            $db->beginTransaction();
            $engagement = $this->engagementModel->lockForUpdate($id);
            if (!$engagement || EngagementModel::managerId($engagement) !== $userId) {
                $db->rollBack();
                http_response_code(403);
                echo 'Chỉ PM đang phụ trách mới được mở lại Engagement.';
                return;
            }
            $blocked = EngagementModel::reopenBlockReason($engagement);
            if ($blocked !== null) {
                throw new DomainException($blocked);
            }
            if ($reason === '' || !mb_check_encoding($reason, 'UTF-8')
                || strlen(mb_convert_encoding($reason, 'UTF-16LE', 'UTF-8')) > 800) {
                throw new DomainException('Nhập lý do mở lại, tối đa 400 ký tự.');
            }

            $status = EngagementModel::reopenStatus($engagement);
            $this->engagementModel->update($id, [
                'status' => $status, 'closed_from_status' => null, 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            AuditHelper::log($userId, 'REOPEN_ENGAGEMENT', 'ENGAGEMENT', $id, 'Mở lại về ' . $status . '. Lý do: ' . $reason);
            $db->commit();
            $this->flash('success', 'Đã mở lại Engagement ở trạng thái ' . $status . '.');
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            if (!$error instanceof DomainException) error_log('Reopen engagement: ' . $error->getMessage());
            $this->flash('danger', $error instanceof DomainException ? $error->getMessage() : 'Không thể mở lại Engagement.');
        }
        $this->redirect('engagement/show/' . $id);
    }

    /** Validation phía server dùng chung cho store() và update() */
    private function validate(?string $name, ?string $department, ?string $testType, ?string $start, ?string $end): array
    {
        $errors = [];

        if (empty($name)) $errors[] = 'Tên Engagement là bắt buộc.';
        if (empty($department)) $errors[] = 'Phòng ban là bắt buộc.';
        if (!in_array($testType, EngagementModel::TEST_TYPES, true)) $errors[] = 'Loại kiểm thử không hợp lệ.';
        if (empty($start) || empty($end)) {
            $errors[] = 'Ngày bắt đầu/kết thúc là bắt buộc.';
        } elseif (strtotime($end) < strtotime($start)) {
            $errors[] = 'Ngày kết thúc phải sau hoặc bằng ngày bắt đầu.';
        }

        return $errors;
    }
}
