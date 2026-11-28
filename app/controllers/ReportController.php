<?php
class ReportController extends Controller
{
    public function index(): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER', 'STAKEHOLDER']);
        
        require_once __DIR__ . '/../models/ReportModel.php';
        $reportModel = new ReportModel();
        $engagements = $reportModel->getEngagementsForReport();

        $this->render('report/index', [
            'pageTitle'   => 'Báo cáo An ninh mạng',
            'breadcrumbs' => ['Báo cáo' => null],
            'engagements' => $engagements
        ]);
    }

    public function view($id): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER', 'STAKEHOLDER']);
        
        $engagementId = (int)$id;
        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM engagements WHERE engagement_id = :id");
        $stmt->execute(['id' => $engagementId]);
        $eng = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$eng) {
            $this->flash('danger', 'Không tìm thấy chiến dịch.');
            $this->redirect('report/index');
        }
        
        $stmtStats = $db->prepare("SELECT severity, COUNT(*) as count FROM findings WHERE engagement_id = :id GROUP BY severity");
        $stmtStats->execute(['id' => $engagementId]);
        $stats = $stmtStats->fetchAll(PDO::FETCH_ASSOC);
        
        $stmtFindings = $db->prepare("SELECT * FROM findings WHERE engagement_id = :id ORDER BY 
            CASE severity 
                WHEN 'CRITICAL' THEN 1 
                WHEN 'HIGH' THEN 2 
                WHEN 'MEDIUM' THEN 3 
                WHEN 'LOW' THEN 4 
                ELSE 5 END");
        $stmtFindings->execute(['id' => $engagementId]);
        $findings = $stmtFindings->fetchAll(PDO::FETCH_ASSOC);

        require_once __DIR__ . '/../models/EvidenceModel.php';
        $evidenceModel = new EvidenceModel();
        
        // SỬA DÒNG NÀY: Gọi hàm getByFindingId thay vì query
        foreach ($findings as &$finding) {
            $finding['evidences'] = $evidenceModel->getByFindingId($finding['finding_id']);
        }
        
        $this->render('report/view', [
            'pageTitle'  => 'Báo cáo tổng hợp',
            'engagement' => $eng,
            'stats'      => $stats,
            'findings'   => $findings
        ]);
    }
}