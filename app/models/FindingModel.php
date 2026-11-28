<?php

class FindingModel extends Model
{
    protected string $table = 'findings';
    protected string $primaryKey = 'finding_id';

    // Lấy danh sách lỗ hổng để hiển thị ra View
    public function getAll()
    {
        $sql = "SELECT f.*, e.name AS engagement_name, u.full_name AS reporter_name 
                FROM findings f 
                LEFT JOIN engagements e ON f.engagement_id = e.engagement_id 
                LEFT JOIN users u ON f.reported_by = u.user_id
                ORDER BY f.created_at DESC";
                
        return $this->query($sql);
    }

    // Lưu lỗ hổng do Nuclei quét được vào Database
    public function insertFinding($data)
    {
        return $this->insert($data);
    }
}