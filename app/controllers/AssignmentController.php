<?php
/**
 * app/controllers/AssignmentController.php
 * -----------------------------------------------------------------------
 * Module PENTESTER ASSIGNMENT (Phase 2).
 * Chỉ PROJECT_MANAGER được phân công, và CHỈ khi Engagement đã ở trạng
 * thái APPROVED hoặc IN_PROGRESS (phải qua phê duyệt trước khi giao việc).
 * Hỗ trợ multi-select (nhiều Pentester cùng lúc), mỗi người có
 * priority + deadline riêng.
 *
 * Route:
 *   POST /index.php?url=assignment/store/{engagementId}
 *   POST /index.php?url=assignment/destroy/{id}
 * -----------------------------------------------------------------------
 */

class AssignmentController extends Controller
{
    private AssignmentModel $assignmentModel;
    private EngagementModel $engagementModel;

    public function __construct()
    {
        $this->assignmentModel = new AssignmentModel();
        $this->engagementModel = new EngagementModel();
    }

    public function store($engagementId): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER']);
        Csrf::verify($this->input('csrf_token', ''));
        $engagementId = (int) $engagementId;

        $pentesterIds = $_POST['pentester_ids'] ?? []; // multi-select -> mảng user_id
        $priority = $this->input('priority', 'MEDIUM');
        $deadline = $this->input('deadline') ?: null;

        if (empty($pentesterIds) || !is_array($pentesterIds)) {
            $this->flash('danger', 'Vui lòng chọn ít nhất 1 Pentester.');
            $this->redirect('engagement/show/' . $engagementId);
        }
        if (!in_array($priority, AssignmentModel::PRIORITIES, true)) {
            $priority = 'MEDIUM';
        }

        $assignedCount = 0;
        $skippedCount = 0;
        $managerId = (int) $this->currentUser()['user_id'];
        $db = Database::getConnection();

        try {
            $db->beginTransaction();
            $engagement = $this->engagementModel->lockForUpdate($engagementId);
            if (!$engagement || EngagementModel::managerId($engagement) !== $managerId) {
                $db->rollBack();
                $this->flash('danger', 'Chỉ PM đang phụ trách được phân công.');
                $this->redirect('engagement/index');
            }
            if (!in_array($engagement['status'], ['APPROVED', 'IN_PROGRESS'], true)) {
                $db->rollBack();
                $this->flash('danger', 'Chỉ có thể phân công Pentester khi Engagement đã được Approved.');
                $this->redirect('engagement/show/' . $engagementId);
            }

            $eligible = array_map('intval', array_column($this->assignmentModel->availablePentesters(), 'user_id'));
            foreach ($pentesterIds as $pentesterId) {
                $pentesterId = (int) $pentesterId;
                if (!in_array($pentesterId, $eligible, true)) continue;

                if ($this->assignmentModel->isAlreadyAssigned($engagementId, $pentesterId)) {
                    $skippedCount++;
                    continue;
                }

                $assignmentId = $this->assignmentModel->insert([
                    'engagement_id' => $engagementId,
                    'pentester_id'  => $pentesterId,
                    'assigned_by'   => $managerId,
                    'priority'      => $priority,
                    'deadline'      => $deadline,
                ]);

                AuditHelper::log($managerId, 'ASSIGN_PENTESTER', 'ASSIGNMENT', $assignmentId,
                    "Phân công Pentester #{$pentesterId} vào Engagement #{$engagementId}");

                $assignedCount++;
            }

            // Allow re-submitting an existing assignment to advance an older engagement.
            if ($assignedCount + $skippedCount > 0 && $engagement['status'] === 'APPROVED') {
                $this->engagementModel->updateStatus($engagementId, 'IN_PROGRESS');
            }
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Không thể phân công Pentester: ' . $exception->getMessage());
            $this->flash('danger', 'Không thể lưu phân công Pentester.');
            $this->redirect('engagement/show/' . $engagementId);
        }

        if ($assignedCount > 0) {
            $msg = "Đã phân công {$assignedCount} Pentester.";
            if ($skippedCount > 0) $msg .= " ({$skippedCount} người đã được phân công từ trước, bỏ qua.)";
            $this->flash('success', $msg);
        } else {
            $this->flash('warning', 'Không có Pentester mới nào được phân công (có thể đã được phân công từ trước).');
        }

        $this->redirect('engagement/show/' . $engagementId);
    }

    public function destroy($id): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER']);
        $id = (int) $id;

        $stmt = Database::getConnection()->prepare("DELETE a OUTPUT DELETED.engagement_id
            FROM dbo.pentester_assignments a JOIN dbo.engagements e ON e.engagement_id = a.engagement_id
            WHERE a.assignment_id = :id AND COALESCE(e.managed_by, e.created_by) = :manager
              AND e.status IN ('APPROVED', 'IN_PROGRESS')");
        $stmt->execute(['id' => $id, 'manager' => (int) $this->currentUser()['user_id']]);
        $assignment = $stmt->fetch();
        $stmt->closeCursor();

        if (!$assignment) {
            $this->flash('danger', 'Không tìm thấy phân công.');
            $this->redirect('engagement/index');
        }


        AuditHelper::log($this->currentUser()['user_id'], 'REMOVE_ASSIGNMENT', 'ASSIGNMENT', $id,
            "Gỡ phân công #{$id} khỏi Engagement #{$assignment['engagement_id']}");

        $this->flash('success', 'Đã gỡ phân công Pentester.');
        $this->redirect('engagement/show/' . $assignment['engagement_id']);
    }
}
