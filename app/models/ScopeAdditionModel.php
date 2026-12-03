<?php

class ScopeAdditionModel extends Model
{
    protected string $table = 'scope_additions';
    protected string $primaryKey = 'addition_id';

    public const ACTIVE_ENGAGEMENTS = ['APPROVED', 'IN_PROGRESS'];
    public const LABELS = [
        'REPORTED' => 'Chờ PM xem xét',
        'PENDING' => 'Chờ duyệt bổ sung',
        'APPROVED' => 'Đã duyệt bổ sung',
        'REJECTED' => 'Đã từ chối',
        'WITHDRAWN' => 'PM đã rút đề xuất',
    ];

    public function history(int $engagementId, ?int $approverId = null): array
    {
        $params = ['engagement' => $engagementId];
        $filter = '';
        if ($approverId !== null) {
            $filter = 'AND s.approver_id = :approver';
            $params['approver'] = $approverId;
        }
        return $this->query("SELECT s.*, creator.full_name AS creator_name, manager.full_name AS submitter_name,
                    approver.full_name AS approver_name, withdrawn.full_name AS withdrawn_name
             FROM dbo.scope_additions s
             JOIN dbo.users creator ON creator.user_id = s.created_by
             LEFT JOIN dbo.users manager ON manager.user_id = s.submitted_by
             LEFT JOIN dbo.users approver ON approver.user_id = s.approver_id
             LEFT JOIN dbo.users withdrawn ON withdrawn.user_id = s.withdrawn_by
             WHERE s.engagement_id = :engagement {$filter} ORDER BY s.addition_id DESC", $params);
    }

    public function pendingForApprover(int $approverId, string $department): array
    {
        $params = ['approver' => $approverId];
        $filter = '';
        if ($department !== '') {
            $filter = 'AND e.department = :department';
            $params['department'] = $department;
        }
        return $this->query("SELECT s.addition_id, s.target, s.submitted_at, e.name AS engagement_name, e.department
             FROM dbo.scope_additions s JOIN dbo.engagements e ON e.engagement_id = s.engagement_id
             WHERE s.approver_id = :approver AND s.status = 'PENDING'
               AND e.status IN ('APPROVED','IN_PROGRESS') {$filter}
             ORDER BY s.submitted_at, s.addition_id", $params);
    }

    public function reviewForApprover(int $id, int $approverId): ?array
    {
        return $this->queryOne('SELECT s.*, e.name AS engagement_name, e.department, e.scope_version, e.status AS engagement_status,
                u.full_name AS submitter_name
            FROM dbo.scope_additions s JOIN dbo.engagements e ON e.engagement_id = s.engagement_id
            JOIN dbo.users u ON u.user_id = s.submitted_by
            WHERE s.addition_id = :id AND s.approver_id = :approver', ['id' => $id, 'approver' => $approverId]);
    }

    public function openTargetExists(int $engagementId, string $target): bool
    {
        return $this->queryOne("SELECT TOP 1 addition_id FROM dbo.scope_additions WHERE engagement_id = :id
            AND LOWER(target) = LOWER(:target) AND status IN ('REPORTED','PENDING')", ['id' => $engagementId, 'target' => $target]) !== null;
    }

    public function pendingExists(int $engagementId): bool
    {
        return $this->queryOne("SELECT TOP 1 addition_id FROM dbo.scope_additions WHERE engagement_id = :id AND status = 'PENDING'",
            ['id' => $engagementId]) !== null;
    }

    public function timestamp(): string
    {
        return $this->queryOne('SELECT CONVERT(varchar(19), SYSDATETIME(), 120) AS saved_at')['saved_at'];
    }
}
