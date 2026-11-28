<?php

class ReportModel extends Model
{
    protected string $table = 'reports';
    protected string $primaryKey = 'report_id';

    // Hàm lấy danh sách Engagement để làm báo cáo
    public function getEngagementsForReport()
    {
        $sql = "SELECT * FROM engagements WHERE status IN ('IN_PROGRESS', 'CLOSED') ORDER BY created_at DESC";
        return $this->query($sql);
    }
}