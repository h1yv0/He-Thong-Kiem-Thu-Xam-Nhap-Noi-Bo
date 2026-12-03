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
            'engagements' => $reportModel->getEngagementsForReport($this->currentUser()),
        ]);
    }

    public function view($id): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER', 'STAKEHOLDER']);

        $engagementId = filter_var($id, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        $user = $this->currentUser();
        $engagement = $engagementId === false
            ? null
            : (new EngagementModel())->findDetailed($engagementId, $user);

        if ($engagement === null || !in_array($engagement['status'], ReportModel::ENGAGEMENT_STATUSES, true)) {
            $this->flash('danger', 'Báo cáo chỉ có sau khi Engagement được duyệt và nằm trong quyền xem của bạn.');
            $this->redirect('report/index');
        }

        $canManageReport = $user['role_code'] === 'PROJECT_MANAGER'
            && EngagementModel::managerId($engagement) === (int) $user['user_id'];
        $reports = new ReportModel();
        $findings = $reports->reportFindings($engagementId, $canManageReport);
        $metrics = ['confirmed' => 0, 'open' => 0, 'high_open' => 0, 'overdue' => 0, 'closed' => 0, 'submitted' => 0];
        $severityCounts = array_fill_keys(['CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'INFO'], 0);
        $openStages = [];
        $openFindings = [];
        $today = date('Y-m-d');
        $evidence = $canManageReport ? new EvidenceModel() : null;

        foreach ($findings as &$finding) {
            $status = $finding['status'];
            $finding['stage'] = ReportModel::remediationStage($finding);
            if (in_array($status, ReportModel::CONFIRMED_FINDING_STATUSES, true)) {
                $metrics['confirmed']++;
                $severityCounts[$finding['severity']]++;
            }
            if ($status === 'CLOSED') {
                $metrics['closed']++;
            }
            if ($status === 'SUBMITTED') {
                $metrics['submitted']++;
            }
            if (in_array($status, ReportModel::OPEN_FINDING_STATUSES, true)) {
                $finding['overdue'] = $finding['due_date'] !== null && substr($finding['due_date'], 0, 10) < $today
                    && !($status === 'READY_FOR_RETEST' && $finding['retest_result'] === 'PASS');
                $metrics['open']++;
                $metrics['high_open'] += (int) in_array($finding['severity'], ['HIGH', 'CRITICAL'], true);
                $metrics['overdue'] += (int) $finding['overdue'];
                $openStages[$finding['stage']] = ($openStages[$finding['stage']] ?? 0) + 1;
                $openFindings[] = $finding;
            }
            if ($evidence !== null) {
                $finding['evidences'] = $evidence->getByFindingId((int) $finding['finding_id']);
            }
        }
        unset($finding);

        $this->render('report/view', [
            'pageTitle'  => 'Báo cáo tổng hợp',
            'engagement' => $engagement,
            'canManageReport' => $canManageReport,
            'summary' => $reports->summary($engagementId),
            'scopeGroups' => $reports->scopeByType($engagementId),
            'asOf' => date('d/m/Y H:i'),
            'metrics' => $metrics,
            'severityCounts' => $severityCounts,
            'openStages' => $openStages,
            'openFindings' => $openFindings,
            'findings' => $canManageReport ? $findings : [],
        ]);
    }

    public function updateSummary($id): void
    {
        $this->saveReportText($id, false);
    }

    public function updateImpact($id): void
    {
        $this->saveReportText($id, true);
    }

    private function saveReportText($id, bool $isImpact): void
    {
        RoleMiddleware::require(['PROJECT_MANAGER']);
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            $this->redirect('report/index');
        }

        $db = Database::getConnection();
        $managerId = (int) $this->currentUser()['user_id'];
        try {
            $db->beginTransaction();
            $engagement = (new EngagementModel())->lockForUpdate($id);
            if (!$engagement || EngagementModel::managerId($engagement) !== $managerId
                || !in_array($engagement['status'], ReportModel::ENGAGEMENT_STATUSES, true)) {
                throw new DomainException('Chỉ PM phụ trách mới được cập nhật báo cáo Engagement đã duyệt.');
            }

            $value = $_POST[$isImpact ? 'business_impact' : 'conclusion'] ?? null;
            $max = $isImpact ? 500 : 1200;
            if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')
                || strlen(mb_convert_encoding(trim($value), 'UTF-16LE', 'UTF-8')) > $max * 2
                || (!$isImpact && trim($value) === '')) {
                throw new DomainException("Nhập nội dung hợp lệ, tối đa {$max} ký tự.");
            }
            $value = trim($value);
            $reports = new ReportModel();
            if ($isImpact) {
                $findingId = filter_var($_POST['finding_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($findingId === false || !$reports->saveImpact($id, $findingId, $value === '' ? null : $value)) {
                    throw new DomainException('Chỉ cập nhật tác động của Finding đã xác nhận thuộc Engagement này.');
                }
                AuditHelper::log($managerId, 'UPDATE_REPORT_IMPACT', 'FINDING', $findingId, 'Đã cập nhật tác động nghiệp vụ.');
            } else {
                $scopeVersion = $_POST['scope_version'] ?? null;
                if (!is_string($scopeVersion) || $scopeVersion !== (string) $engagement['scope_version']) {
                    throw new DomainException('Scope đã thay đổi. Tải lại báo cáo và rà soát kết luận trước khi lưu.');
                }
                $reports->saveSummary($id, $value, (int) $engagement['scope_version'], $managerId);
                AuditHelper::log($managerId, 'UPDATE_REPORT_SUMMARY', 'ENGAGEMENT', $id, 'Đã cập nhật kết luận cho lãnh đạo.');
            }
            $db->commit();
            $this->flash('success', 'Đã cập nhật báo cáo.');
        } catch (Throwable $exception) {
            if ($db->inTransaction()) $db->rollBack();
            if (!$exception instanceof DomainException) error_log('Report update failed: ' . $exception->getMessage());
            $this->flash('danger', $exception instanceof DomainException ? $exception->getMessage() : 'Không thể lưu báo cáo.');
        }
        $this->redirect('report/view/' . $id);
    }
}
