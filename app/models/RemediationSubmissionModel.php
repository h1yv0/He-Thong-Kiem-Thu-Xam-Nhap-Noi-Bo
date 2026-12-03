<?php

class RemediationSubmissionModel extends Model
{
    protected string $table = 'remediation_submissions';
    protected string $primaryKey = 'submission_id';

    public function latest(int $remediationId): ?array
    {
        return $this->queryOne('SELECT TOP 1 s.*, u.full_name AS submitter_name FROM dbo.remediation_submissions s
            JOIN dbo.users u ON u.user_id = s.submitted_by
            WHERE s.remediation_id = :id ORDER BY s.submission_id DESC', ['id' => $remediationId]);
    }
}
