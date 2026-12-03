<?php

class ReportModel extends Model
{
    protected string $table = 'reports';
    protected string $primaryKey = 'report_id';

    // Hàm lấy danh sách Engagement để làm báo cáo
    public function getEngagementsForReport(array $user): array
    {
        [$access, $params] = EngagementModel::visibility($user);
        $sql = "SELECT e.* FROM engagements e WHERE e.status IN ('IN_PROGRESS', 'CLOSED') AND {$access} ORDER BY e.created_at DESC";
        return $this->query($sql, $params);
    }
}
