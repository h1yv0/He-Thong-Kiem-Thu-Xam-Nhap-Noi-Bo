<?php
/**
 * app/models/EngagementModel.php
 * -----------------------------------------------------------------------
 * Model cho bảng `engagements`. Quản lý vòng đời:
 *   DRAFT -> PENDING_APPROVAL -> APPROVED -> IN_PROGRESS -> CLOSED
 *                              -> REJECTED -> (PM sửa lại) -> PENDING_APPROVAL
 * -----------------------------------------------------------------------
 */

class EngagementModel extends Model
{
    protected string $table = 'engagements';
    protected string $primaryKey = 'engagement_id';

    public const STATUSES = ['DRAFT', 'PENDING_APPROVAL', 'APPROVED', 'REJECTED', 'IN_PROGRESS', 'CLOSED'];
    public const TEST_TYPES = ['BLACK_BOX', 'GREY_BOX', 'WHITE_BOX'];

    public static function managerId(array $engagement): int
    {
        return (int) ($engagement['managed_by'] ?? $engagement['created_by']);
    }

    public function lockForUpdate(int $id): ?array
    {
        return $this->queryOne('SELECT * FROM dbo.engagements WITH (UPDLOCK, HOLDLOCK) WHERE engagement_id = :id', ['id' => $id]);
    }

    public static function reopenBlockReason(array $engagement): ?string
    {
        if ($engagement['status'] !== 'CLOSED') {
            return 'Chỉ có thể mở lại Engagement đang ở trạng thái CLOSED.';
        }
        if ((int) $engagement['scope_version'] < 1) {
            return 'Engagement chưa có Scope đã được phê duyệt để tiếp tục.';
        }

        $today = date('Y-m-d');
        if ($today < substr($engagement['start_date'], 0, 10)) {
            return 'Chưa đến ngày bắt đầu đã được phê duyệt.';
        }
        if ($today > substr($engagement['end_date'], 0, 10)) {
            return 'Đã hết thời gian được phê duyệt. Tạo Engagement mới và gửi duyệt nếu cần tiếp tục.';
        }
        return null;
    }

    public static function reopenStatus(array $engagement): string
    {
        return $engagement['closed_from_status'] ?? 'APPROVED';
    }

    /** SQL scope for queries using the engagement alias e. */
    public static function visibility(array $user): array
    {
        $id = (int) $user['user_id'];
        return match ($user['role_code']) {
            'PROJECT_MANAGER' => ['(e.created_by = :creator OR e.managed_by = :manager)', ['creator' => $id, 'manager' => $id]],
            'PENTESTER' => ['EXISTS (SELECT 1 FROM dbo.pentester_assignments a
                WHERE a.engagement_id = e.engagement_id AND a.pentester_id = :assigned_viewer)', ['assigned_viewer' => $id]],
            'ASSET_OWNER' => ["EXISTS (SELECT 1 FROM dbo.remediations r JOIN dbo.findings f ON f.finding_id = r.finding_id
                WHERE f.engagement_id = e.engagement_id AND r.asset_owner_id = :owner AND f.status <> 'DRAFT')", ['owner' => $id]],
            default => ['1=1', []],
        };
    }

    public function paginate(string $status, string $department, int $page, int $perPage, array $user): array
    {
        [$access, $params] = self::visibility($user);
        $where = [$access];

        if ($status !== '') {
            $where[] = 'e.status = :status';
            $params['status'] = $status;
        }
        if ($department !== '') {
            $where[] = 'e.department = :department';
            $params['department'] = $department;
        }
        $whereSql = implode(' AND ', $where);

        $total = (int) $this->queryOne(
            "SELECT COUNT(*) AS cnt FROM engagements e WHERE {$whereSql}", $params
        )['cnt'];

        $offset = ($page - 1) * $perPage;
        $findingScope = "f.status <> 'DRAFT'";
        if ($user['role_code'] === 'PENTESTER') {
            [$findingScope, $findingParams] = FindingModel::pentesterFindingScope((int) $user['user_id']);
            $params += $findingParams;
        } elseif ($user['role_code'] === 'ASSET_OWNER') {
            $findingScope .= ' AND EXISTS (SELECT 1 FROM dbo.remediations own WHERE own.finding_id = f.finding_id AND own.asset_owner_id = :owner_count)';
            $params['owner_count'] = (int) $user['user_id'];
        }
        $sql = "SELECT e.*, u.full_name AS creator_name,
                    (SELECT COUNT(*) FROM scope_items s WHERE s.engagement_id = e.engagement_id AND s.is_excluded = 0) AS scope_count,
                    (SELECT COUNT(*) FROM findings f WHERE f.engagement_id = e.engagement_id AND {$findingScope}) AS finding_count
                FROM engagements e
                JOIN users u ON u.user_id = e.created_by
                WHERE {$whereSql}
                ORDER BY e.created_at DESC
                OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY";

        return ['data' => $this->query($sql, $params), 'total' => $total];
    }

    public function findDetailed(int $id, array $user): ?array
    {
        [$access, $params] = self::visibility($user);
        return $this->queryOne(
            "SELECT e.*, u.full_name AS creator_name, m.full_name AS manager_name
             FROM engagements e JOIN users u ON u.user_id = e.created_by
             JOIN users m ON m.user_id = COALESCE(e.managed_by, e.created_by)
             WHERE e.engagement_id = :id AND {$access}",
            $params + ['id' => $id]
        );
    }

    public function distinctDepartments(?array $user = null): array
    {
        [$access, $params] = $user === null ? ['1=1', []] : self::visibility($user);
        return array_column($this->query("SELECT DISTINCT e.department FROM engagements e WHERE {$access} ORDER BY e.department", $params), 'department');
    }

    public function transferManager(int $id, int $manager, int $nextManager): bool
    {
        return $this->queryOne(
            "UPDATE e SET managed_by = u.user_id, updated_at = SYSDATETIME()
             OUTPUT INSERTED.engagement_id
             FROM dbo.engagements e
             JOIN dbo.users u ON u.user_id = :next_manager AND u.status = 'ACTIVE'
             JOIN dbo.roles r ON r.role_id = u.role_id AND r.role_code = 'PROJECT_MANAGER'
             WHERE e.engagement_id = :id AND COALESCE(e.managed_by, e.created_by) = :manager
               AND e.status <> 'CLOSED' AND u.user_id <> COALESCE(e.managed_by, e.created_by)",
            ['id' => $id, 'manager' => $manager, 'next_manager' => $nextManager]
        ) !== null;
    }

    public function updateStatus(int $id, string $status): bool
    {
        return $this->update($id, ['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);
    }

    /** Đếm số scope item hợp lệ (không loại trừ) - dùng để chặn gửi duyệt khi Scope rỗng */
    public function countActiveScope(int $engagementId): int
    {
        return (int) $this->queryOne(
            'SELECT COUNT(*) AS cnt FROM scope_items WHERE engagement_id = :id AND is_excluded = 0',
            ['id' => $engagementId]
        )['cnt'];
    }
}
