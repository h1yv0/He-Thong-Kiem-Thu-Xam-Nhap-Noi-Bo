<?php
class EvidenceModel extends Model
{
    protected string $table = 'evidence';
    protected string $primaryKey = 'evidence_id';

    // Thêm hàm này để Controller gọi thay vì gọi trực tiếp query()
    public function getByFindingId($findingId, bool $sharedOnly = false): array
    {
        $sql = "SELECT * FROM evidence WHERE finding_id = :id";
        if ($sharedOnly) $sql .= ' AND asset_owner_shared = 1';
        return $this->query($sql, ['id' => $findingId]);
    }

    public function shareWithAssetOwner(int $findingId, int $evidenceId): bool
    {
        return $this->queryOne('UPDATE dbo.evidence SET asset_owner_shared = 1 OUTPUT INSERTED.evidence_id
            WHERE finding_id = :finding AND evidence_id = :id', ['finding' => $findingId, 'id' => $evidenceId]) !== null;
    }

    public function deleteForFinding(int $evidenceId, int $findingId): ?string
    {
        $deleted = $this->queryOne(
            'DELETE FROM dbo.evidence OUTPUT DELETED.file_path
             WHERE evidence_id = :evidence AND finding_id = :finding',
            ['evidence' => $evidenceId, 'finding' => $findingId]
        );
        return $deleted['file_path'] ?? null;
    }
}
