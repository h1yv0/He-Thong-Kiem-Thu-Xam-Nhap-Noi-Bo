<?php

class ScopeAdditionEvidenceModel extends Model
{
    protected string $table = 'scope_addition_evidence';
    protected string $primaryKey = 'evidence_id';

    // Call after checking access to the parent Engagement.
    public static function canRead(array $addition, array $engagement, array $user): bool
    {
        $id = (int) $user['user_id'];
        return match ($user['role_code']) {
            'PENTESTER' => (int) $addition['created_by'] === $id,
            'PROJECT_MANAGER' => EngagementModel::managerId($engagement) === $id,
            'APPROVER' => (int) $addition['approver_id'] === $id,
            default => false,
        };
    }

    public function listFiles(int $additionId): array
    {
        return $this->query(
            'SELECT evidence_id, stage, file_name FROM dbo.scope_addition_evidence WHERE addition_id = :id ORDER BY evidence_id',
            ['id' => $additionId]
        );
    }

    public function stageHasFile(int $additionId, string $stage): bool
    {
        return $this->queryOne('SELECT evidence_id FROM dbo.scope_addition_evidence WHERE addition_id = :id AND stage = :stage',
            ['id' => $additionId, 'stage' => $stage]) !== null;
    }
}
