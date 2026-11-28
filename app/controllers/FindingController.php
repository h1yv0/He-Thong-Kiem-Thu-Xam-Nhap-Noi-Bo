<?php

class FindingController extends Controller
{
    private FindingModel $findingModel;

    public function __construct()
    {
        // Gọi Model
        $this->findingModel = new FindingModel();
    }

        public function show($id): void
    {
        $id = (int)$id;
        $finding = $this->findingModel->queryOne("SELECT f.*, e.name as eng_name, u.full_name as reporter FROM findings f JOIN engagements e ON f.engagement_id = e.engagement_id JOIN users u ON f.reported_by = u.user_id WHERE finding_id = :id", ['id' => $id]);
        
        $evidenceModel = new EvidenceModel();
        $evidences = $evidenceModel->query("SELECT * FROM evidence WHERE finding_id = :id", ['id' => $id]);

        $this->render('finding/show', [
            'pageTitle' => 'Chi tiết Lỗ hổng',
            'finding'   => $finding,
            'evidences' => $evidences
        ]);
    }

    public function updateStatus($id): void
    {
        // Cập nhật trạng thái (VD: từ SUBMITTED sang CONFIRMED)
        $status = $_POST['status'] ?? 'SUBMITTED';
        $this->findingModel->update($id, ['status' => $status]);
        $this->flash('success', 'Đã cập nhật trạng thái Finding.');
        $this->redirect('finding/show/' . $id);
    }

    public function index(): void
    {
        // Yêu cầu quyền truy cập (giống hệt bên Sidebar)
        RoleMiddleware::require(['PROJECT_MANAGER', 'APPROVER', 'PENTESTER', 'ASSET_OWNER']);

        $findings = $this->findingModel->getAll();

        $this->render('finding/index', [
            'pageTitle'   => 'Danh sách Findings',
            'breadcrumbs' => ['Findings' => null],
            'findings'    => $findings
        ]);
    }
}