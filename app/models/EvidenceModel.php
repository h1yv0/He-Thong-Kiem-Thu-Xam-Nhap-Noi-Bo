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
}