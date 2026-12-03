<?php
class EvidenceModel extends Model
{
    protected string $table = 'evidence';
    protected string $primaryKey = 'evidence_id';

    // Thêm hàm này để Controller gọi thay vì gọi trực tiếp query()
    public function getByFindingId($findingId)
    {
        $sql = "SELECT * FROM evidence WHERE finding_id = :id";
        return $this->query($sql, ['id' => $findingId]);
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
