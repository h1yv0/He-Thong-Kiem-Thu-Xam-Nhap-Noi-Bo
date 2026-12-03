<?php

class ReportModel extends Model
{
    protected string $table = 'reports';
    protected string $primaryKey = 'report_id';

    public const ENGAGEMENT_STATUSES = ['APPROVED', 'IN_PROGRESS', 'CLOSED'];
    public const OPEN_FINDING_STATUSES = ['CONFIRMED', 'REMEDIATION', 'READY_FOR_RETEST', 'REOPENED'];
    public const CONFIRMED_FINDING_STATUSES = [...self::OPEN_FINDING_STATUSES, 'CLOSED'];

    public function getEngagementsForReport(array $user): array
    {
        [$access, $params] = EngagementModel::visibility($user);
        $statuses = "'" . implode("', '", self::ENGAGEMENT_STATUSES) . "'";
        $sql = "SELECT e.* FROM engagements e WHERE e.status IN ({$statuses}) AND {$access} ORDER BY e.created_at DESC";
        return $this->query($sql, $params);
    }

    public function summary(int $id): ?array
    {
        return $this->queryOne(
            'SELECT n.conclusion, n.scope_version, n.updated_at, u.full_name AS author_name
             FROM dbo.engagement_report_summaries n JOIN dbo.users u ON u.user_id = n.updated_by
             WHERE n.engagement_id = :id',
            ['id' => $id]
        );
    }

    /** Caller locks the engagement row so concurrent saves cannot insert duplicates. */
    public function saveSummary(int $id, string $conclusion, int $scopeVersion, int $managerId): void
    {
        $params = ['id' => $id, 'conclusion' => $conclusion, 'version' => $scopeVersion, 'author' => $managerId];
        $update = $this->db->prepare(
            'UPDATE dbo.engagement_report_summaries
             SET conclusion = :conclusion, scope_version = :version, updated_by = :author, updated_at = SYSDATETIME()
             WHERE engagement_id = :id'
        );
        $update->execute($params);
        if ($update->rowCount() === 0) {
            $insert = $this->db->prepare(
                'INSERT INTO dbo.engagement_report_summaries (engagement_id, conclusion, scope_version, updated_by)
                 VALUES (:id, :conclusion, :version, :author)'
            );
            $insert->execute($params);
        }
    }

    public function saveImpact(int $engagementId, int $findingId, ?string $impact): bool
    {
        $statuses = "'" . implode("', '", self::CONFIRMED_FINDING_STATUSES) . "'";
        $stmt = $this->db->prepare(
            "UPDATE dbo.findings SET business_impact = :impact
             WHERE engagement_id = :engagement AND finding_id = :finding AND status IN ({$statuses})"
        );
        $stmt->execute(['engagement' => $engagementId, 'finding' => $findingId, 'impact' => $impact]);
        return $stmt->rowCount() === 1;
    }

    public function scopeByType(int $id): array
    {
        return $this->query(
            'SELECT target_type, COUNT(*) AS total FROM dbo.scope_items
             WHERE engagement_id = :id AND is_locked = 1 AND is_excluded = 0
             GROUP BY target_type ORDER BY target_type',
            ['id' => $id]
        );
    }

    public function reportFindings(int $id, bool $internal): array
    {
        $details = $internal
            ? ', s.target, f.description, f.recommendation, r.retest_comment,
                 COALESCE(latest.description, r.description) AS owner_note, latest.test_environment,
                 latest.submitted_at'
            : '';
        $submission = $internal
            ? 'OUTER APPLY (SELECT TOP 1 description, test_environment, submitted_at
                            FROM dbo.remediation_submissions rs WHERE rs.remediation_id = r.remediation_id
                            ORDER BY submission_id DESC) latest'
            : '';
        return $this->query(
            "SELECT f.finding_id, f.title, f.severity, f.status, f.business_impact, s.target_type,
                    COALESCE(r.responsible_department, owner.department) AS responsible_department,
                    owner.full_name AS owner_name, r.due_date, r.retest_result, r.retested_at {$details}
             FROM dbo.findings f
             LEFT JOIN dbo.scope_items s ON s.scope_id = f.scope_id
             LEFT JOIN dbo.remediations r ON r.finding_id = f.finding_id
             LEFT JOIN dbo.users owner ON owner.user_id = r.asset_owner_id
             {$submission}
             WHERE f.engagement_id = :id AND f.status <> 'DRAFT'
             ORDER BY CASE f.severity WHEN 'CRITICAL' THEN 1 WHEN 'HIGH' THEN 2 WHEN 'MEDIUM' THEN 3 WHEN 'LOW' THEN 4 ELSE 5 END,
                      CASE WHEN r.due_date IS NULL THEN 1 ELSE 0 END, r.due_date, f.finding_id",
            ['id' => $id]
        );
    }

    public static function remediationStage(array $finding): string
    {
        return match ($finding['status']) {
            'CONFIRMED' => 'Chờ giao khắc phục',
            'REMEDIATION' => 'Đang khắc phục',
            'REOPENED' => $finding['retest_result'] === 'FAIL' ? 'Retest trượt, cần sửa lại' : 'Cần khắc phục lại',
            'READY_FOR_RETEST' => $finding['retest_result'] === 'PASS' ? 'Retest đạt, chờ Approver đóng' : 'Chờ Pentester retest',
            'CLOSED' => 'Đã đóng',
            'SUBMITTED' => 'Chờ PM xác minh',
            'FALSE_POSITIVE' => 'Báo nhầm',
            default => $finding['status'],
        };
    }
}
