<?php

class ReportController extends Controller
{
    public function index(): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER', 'STAKEHOLDER']);

        $reportModel = new ReportModel();

        $this->render('report/index', [
            'pageTitle'   => 'Báo cáo An ninh mạng',
            'breadcrumbs' => ['Báo cáo' => null],
            'engagements' => $reportModel->getEngagementsForReport(),
        ]);
    }

    public function view($id): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER', 'STAKEHOLDER']);

        $engagementId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        $engagement = $engagementId === false
            ? null
            : (new EngagementModel())->find($engagementId);

        if ($engagement === null) {
            $this->flash('danger', 'Không tìm thấy Engagement.');
            $this->redirect('report/index');
            return;
        }

        $db = Database::getConnection();

        $statsStmt = $db->prepare(
            "SELECT severity, COUNT(*) AS count
             FROM findings
             WHERE engagement_id = :id AND status <> 'DRAFT'
             GROUP BY severity"
        );
        $statsStmt->execute(['id' => $engagementId]);

        $user = $this->currentUser();
        $canViewDetails = $user['role_code'] === 'PROJECT_MANAGER'
            && (int) $user['user_id'] === (int) $engagement['created_by'];

        $this->render('report/view', [
            'pageTitle'  => 'Báo cáo tổng hợp',
            'engagement' => $engagement,
            'stats'      => $statsStmt->fetchAll(),
            'findings'   => $canViewDetails
                ? $this->findingsWithEvidence($db, $engagementId)
                : [],
        ]);
    }

    private function findingsWithEvidence(PDO $db, int $engagementId): array
    {
        $stmt = $db->prepare(
            "SELECT *
             FROM findings
             WHERE engagement_id = :id AND status <> 'DRAFT'
             ORDER BY CASE severity
                 WHEN 'CRITICAL' THEN 1
                 WHEN 'HIGH' THEN 2
                 WHEN 'MEDIUM' THEN 3
                 WHEN 'LOW' THEN 4
                 ELSE 5
             END, finding_id"
        );
        $stmt->execute(['id' => $engagementId]);

        $findings = $stmt->fetchAll();
        $evidenceModel = new EvidenceModel();

        foreach ($findings as $index => $finding) {
            $findings[$index]['evidences'] = $evidenceModel->getByFindingId(
                (int) $finding['finding_id']
            );
        }

        return $findings;
    }
}