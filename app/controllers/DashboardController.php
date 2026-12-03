<?php
/**
 * app/controllers/DashboardController.php
 * -----------------------------------------------------------------------
 * Mỗi Role có 1 Dashboard riêng (view riêng), nhưng dùng chung 1 Controller
 * vì route vào là như nhau (/index.php?url=dashboard).
 *
 * Dữ liệu Dashboard lấy từ các VIEW đã tạo sẵn trong database/views.sql
 * (vw_admin_dashboard_cards, vw_findings_by_severity, vw_findings_by_status,
 * vw_engagements_by_department) để tránh lặp lại logic JOIN/GROUP BY ở PHP.
 * -----------------------------------------------------------------------
 */

class DashboardController extends Controller
{
    public function index(): void
    {
        $role = $this->currentRole();
        $db = Database::getConnection();

        switch ($role) {
            case 'ADMIN':
                $cards = $db->query('SELECT * FROM vw_admin_dashboard_cards')->fetch();
                $bySeverity = $db->query('SELECT * FROM vw_findings_by_severity')->fetchAll();
                $byStatus   = $db->query('SELECT * FROM vw_findings_by_status')->fetchAll();
                $byDept     = $db->query('SELECT * FROM vw_engagements_by_department')->fetchAll();

                $this->render('dashboard/admin', [
                    'pageTitle'   => 'Admin Dashboard',
                    'cards'       => $cards,
                    'bySeverity'  => $bySeverity,
                    'byStatus'    => $byStatus,
                    'byDept'      => $byDept,
                ]);
                break;

            case 'PROJECT_MANAGER':
                [$visibility, $params] = EngagementModel::visibility($this->currentUser());
                $stmt = $db->prepare(
                    "WITH visible AS (SELECT e.engagement_id, e.status FROM dbo.engagements e WHERE {$visibility})
                    SELECT
                        (SELECT COUNT(*) FROM visible WHERE status = 'IN_PROGRESS') AS running,
                        (SELECT COUNT(*) FROM visible WHERE status = 'PENDING_APPROVAL') AS pending_approval,
                        (SELECT COUNT(DISTINCT a.pentester_id) FROM dbo.pentester_assignments a JOIN visible e ON e.engagement_id = a.engagement_id) AS pentesters_working,
                        (SELECT COUNT(*) FROM dbo.findings f JOIN visible e ON e.engagement_id = f.engagement_id WHERE f.status = 'SUBMITTED') AS unconfirmed_findings,
                        (SELECT COUNT(*) FROM dbo.reports r JOIN visible e ON e.engagement_id = r.engagement_id) AS total_reports"
                );
                $stmt->execute($params);
                $this->render('dashboard/project_manager', [
                    'pageTitle' => 'Project Manager Dashboard',
                    'cards' => $stmt->fetch(),
                ]);
                break;

            case 'APPROVER':
                $stmt = $db->query(
                    "SELECT
                        (SELECT COUNT(*) FROM engagements WHERE status = 'PENDING_APPROVAL') AS pending_engagements,
                        (SELECT COUNT(*) FROM findings WHERE status = 'READY_FOR_RETEST') AS pending_close,
                        (SELECT COUNT(*) FROM engagement_approvals WHERE decision = 'APPROVED') AS approved_total,
                        (SELECT COUNT(*) FROM engagement_approvals WHERE decision = 'REJECTED') AS rejected_total"
                );
                $this->render('dashboard/approver', [
                    'pageTitle' => 'Approver Dashboard',
                    'cards' => $stmt->fetch(),
                ]);
                break;

            case 'PENTESTER':
                $user = $this->currentUser();
                [$visibility, $params] = EngagementModel::visibility($user);
                [$findingScope, $findingParams] = FindingModel::pentesterFindingScope((int) $user['user_id']);
                $stmt = $db->prepare(
                    "WITH visible AS (SELECT e.engagement_id, e.status FROM dbo.engagements e WHERE {$visibility}),
                          visible_findings AS (SELECT f.* FROM dbo.findings f JOIN visible e ON e.engagement_id = f.engagement_id WHERE {$findingScope})
                     SELECT
                        (SELECT COUNT(*) FROM visible) AS assigned_tasks,
                        (SELECT COUNT(*) FROM visible_findings WHERE status = 'DRAFT') AS findings_draft,
                        (SELECT COUNT(*) FROM visible_findings WHERE status = 'CONFIRMED') AS findings_confirmed,
                        (SELECT COUNT(*) FROM visible_findings f JOIN dbo.remediations r ON r.finding_id = f.finding_id
                            JOIN visible e ON e.engagement_id = f.engagement_id
                         WHERE e.status IN ('APPROVED', 'IN_PROGRESS') AND f.status = 'READY_FOR_RETEST'
                           AND r.retest_result IS NULL AND COALESCE(f.retest_assigned_to, f.reported_by) = :retest_user) AS retest_waiting"
                );
                $stmt->execute($params + $findingParams + ['retest_user' => (int) $user['user_id']]);
                $this->render('dashboard/pentester', [
                    'pageTitle' => 'Pentester Dashboard',
                    'cards' => $stmt->fetch(),
                ]);
                break;

            case 'ASSET_OWNER':
                $this->render('dashboard/asset_owner', [
                    'pageTitle' => 'Việc khắc phục của tôi',
                    'workItems' => (new RemediationModel())->workForOwner((int) $this->currentUser()['user_id']),
                ]);
                break;

            case 'STAKEHOLDER':
            default:
                $bySeverity = $db->query('SELECT * FROM vw_findings_by_severity')->fetchAll();
                $byDept     = $db->query('SELECT * FROM vw_engagements_by_department')->fetchAll();
                $this->render('dashboard/stakeholder', [
                    'pageTitle'  => 'Stakeholder Dashboard',
                    'bySeverity' => $bySeverity,
                    'byDept'     => $byDept,
                ]);
                break;
        }
    }
}
