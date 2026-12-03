<?php
/**
 * app/controllers/ApprovalController.php
 * -----------------------------------------------------------------------
 * Module ENGAGEMENT APPROVAL (Phase 2). CHỈ APPROVER được truy cập.
 *
 * Route:
 *   GET  /index.php?url=approval/index            -> danh sách Engagement PENDING_APPROVAL
 *   POST /index.php?url=approval/approve/{id}     -> phê duyệt (+ comment)
 *   POST /index.php?url=approval/reject/{id}      -> từ chối (+ comment bắt buộc)
 * -----------------------------------------------------------------------
 */

class ApprovalController extends Controller
{
    private ApprovalModel $approvalModel;
    private EngagementModel $engagementModel;
    private ScopeModel $scopeModel;

    public function __construct()
    {
        $this->approvalModel = new ApprovalModel();
        $this->engagementModel = new EngagementModel();
        $this->scopeModel = new ScopeModel();
    }

    public function index(): void
    {
        RoleMiddleware::require(['APPROVER']);

        $department = trim($_GET['department'] ?? '');

        $this->render('approval/index', [
            'pageTitle'   => 'Chờ phê duyệt',
            'breadcrumbs' => ['Chờ phê duyệt' => null],
            'pending'     => $this->approvalModel->pendingEngagements($department),
            'scopeAdditions' => (new ScopeAdditionModel())->pendingForApprover((int) $this->currentUser()['user_id'], $department),
            'departments' => $this->engagementModel->distinctDepartments(),
            'deptFilter'  => $department,
        ]);
    }

    public function approve($id): void
    {
        $this->decideInitial((int) $id, true);
    }

    public function reject($id): void
    {
        $this->decideInitial((int) $id, false);
    }

    private function decideInitial(int $id, bool $approved): void
    {
        RoleMiddleware::require(['APPROVER']);
        $comment = is_string($_POST['comment'] ?? null) ? trim($_POST['comment']) : '';
        if (!$approved && $comment === '') {
            $this->flash('danger', 'Vui lòng nhập lý do từ chối.');
            $this->redirect('approval/index');
        }
        if (!mb_check_encoding($comment, 'UTF-8') || strlen(mb_convert_encoding($comment, 'UTF-16LE', 'UTF-8')) > 1000) {
            $this->flash('danger', 'Ghi chú phê duyệt tối đa 500 ký tự.');
            $this->redirect('approval/index');
        }
        $db = Database::getConnection();
        try {
            $db->beginTransaction();
            $engagement = $this->engagementModel->lockForUpdate($id);
            if (!$engagement || $engagement['status'] !== 'PENDING_APPROVAL') {
                throw new DomainException('Engagement không ở trạng thái chờ phê duyệt.');
            }
            if ($approved && $this->engagementModel->countActiveScope($id) === 0) {
                throw new DomainException('Engagement chưa có target trong phạm vi cần duyệt.');
            }
            $decision = $approved ? 'APPROVED' : 'REJECTED';
            $this->engagementModel->update($id, [
                'status' => $decision, 'scope_version' => $approved ? 1 : 0, 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->scopeModel->setLockedForEngagement($id, $approved);
            $actor = (int) $this->currentUser()['user_id'];
            $this->approvalModel->recordDecision($id, $actor, $decision, $comment);
            AuditHelper::log($actor, $approved ? 'APPROVE_ENGAGEMENT' : 'REJECT_ENGAGEMENT', 'ENGAGEMENT', $id,
                $approved ? 'Phê duyệt Engagement và khóa Scope v1.' : 'Từ chối Engagement. Xem lịch sử để biết lý do.');
            $db->commit();
            $this->flash($approved ? 'success' : 'warning', $approved ? 'Đã phê duyệt Engagement và khóa Scope v1.' : 'Đã từ chối Engagement.');
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            if (!$error instanceof DomainException) error_log('Engagement approval failed: ' . $error->getMessage());
            $this->flash('danger', $error instanceof DomainException ? $error->getMessage() : 'Không thể lưu quyết định.');
        }
        $this->redirect('approval/index');
    }
}
