<?php

class FindingController extends Controller
{
    private FindingModel $findingModel;

    public function __construct()
    {
        // Gọi Model
        $this->findingModel = new FindingModel();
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