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
    public function visibleFindings(
        array $user,
        ?int $engagementId = null,
        ?int $findingId = null
    ): array {
        $access = match ($user['role_code'] ?? '') {
            'PROJECT_MANAGER' => 'e.created_by = :viewer',
            'PENTESTER' => 'EXISTS (
                SELECT 1 FROM dbo.pentester_assignments AS a
                WHERE a.engagement_id = f.engagement_id AND a.pentester_id = :viewer
            )',
            'ASSET_OWNER' => 'EXISTS (
                SELECT 1 FROM dbo.remediations AS r
                WHERE r.finding_id = f.finding_id AND r.asset_owner_id = :viewer
            )',
            'APPROVER' => 'EXISTS (
                SELECT 1 FROM dbo.engagement_approvals AS a
                WHERE a.engagement_id = f.engagement_id
                  AND a.approver_id = :viewer AND a.decision = \'APPROVED\'
            )',
            default => null,
        };

        if ($access === null) {
            return [];
        }

        $params = ['viewer' => (int) $user['user_id']];

        if ($user['role_code'] === 'PENTESTER') {
            $access .= " AND (f.status <> 'DRAFT' OR f.reported_by = :draft_owner)";
            $params['draft_owner'] = $params['viewer'];
        } else {
            $access .= " AND f.status <> 'DRAFT'";
        }

        if ($engagementId !== null) {
            $access .= ' AND f.engagement_id = :engagement';
            $params['engagement'] = $engagementId;
        }

        if ($findingId !== null) {
            $access .= ' AND f.finding_id = :finding';
            $params['finding'] = $findingId;
        }

        return $this->query(
            "SELECT f.*, e.name AS engagement_name, u.full_name AS reporter_name
             FROM dbo.findings AS f
             JOIN dbo.engagements AS e ON e.engagement_id = f.engagement_id
             LEFT JOIN dbo.users AS u ON u.user_id = f.reported_by
             WHERE {$access}
             ORDER BY f.created_at DESC, f.finding_id DESC",
            $params
        );
    }

    public function insertFinding($data)
    {
        return $this->insert($data);
    }
}