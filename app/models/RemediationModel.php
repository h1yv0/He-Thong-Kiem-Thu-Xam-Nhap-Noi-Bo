<?php

class RemediationModel extends Model
{
    protected string $table = 'remediations';
    protected string $primaryKey = 'remediation_id';

    public function workForOwner(int $ownerId, ?int $engagementId = null): array
    {
        $params = ['owner' => $ownerId];
        $engagementFilter = '';
        if ($engagementId !== null) {
            $engagementFilter = 'AND e.engagement_id = :engagement';
            $params['engagement'] = $engagementId;
        }
        return $this->query("SELECT f.finding_id, f.title, f.severity, f.status, s.target, r.due_date, r.retest_result,
                    e.name AS engagement_name, e.status AS engagement_status
                FROM dbo.remediations r
                JOIN dbo.findings f ON f.finding_id = r.finding_id
                JOIN dbo.engagements e ON e.engagement_id = f.engagement_id
                LEFT JOIN dbo.scope_items s ON s.scope_id = f.scope_id
                WHERE r.asset_owner_id = :owner AND f.status <> 'DRAFT' {$engagementFilter}
                ORDER BY CASE WHEN f.status IN ('REMEDIATION','REOPENED') AND e.status IN ('APPROVED','IN_PROGRESS') THEN 0
                              WHEN f.status = 'READY_FOR_RETEST' AND e.status IN ('APPROVED','IN_PROGRESS') THEN 1 ELSE 2 END,
                         CASE WHEN r.due_date IS NULL THEN 1 ELSE 0 END, r.due_date, f.finding_id DESC", $params);
    }

    public static function ownerNextStep(array $finding): string
    {
        if ($finding['engagement_status'] === 'CLOSED' || $finding['status'] === 'CLOSED') {
            return 'Xem lịch sử';
        }
        if (!in_array($finding['engagement_status'], ['APPROVED', 'IN_PROGRESS'], true)) {
            return 'Chờ Engagement được duyệt';
        }
        return match ($finding['status']) {
            'REMEDIATION' => 'Cần khắc phục',
            'REOPENED' => 'Cần khắc phục lại',
            'READY_FOR_RETEST' => $finding['retest_result'] === 'PASS' ? 'Chờ Approver duyệt đóng' : 'Chờ Pentester kiểm tra lại',
            default => 'Xem trạng thái',
        };
    }
}
