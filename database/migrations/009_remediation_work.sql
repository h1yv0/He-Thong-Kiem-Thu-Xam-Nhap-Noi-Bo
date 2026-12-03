IF COL_LENGTH('dbo.remediations', 'responsible_department') IS NULL
    ALTER TABLE dbo.remediations ADD responsible_department NVARCHAR(100) NULL;
IF COL_LENGTH('dbo.remediations', 'due_date') IS NULL
    ALTER TABLE dbo.remediations ADD due_date DATE NULL;
IF COL_LENGTH('dbo.remediations', 'assigned_by') IS NULL
    ALTER TABLE dbo.remediations ADD assigned_by INT NULL CONSTRAINT FK_remediation_assigner REFERENCES dbo.users(user_id);
IF COL_LENGTH('dbo.evidence', 'asset_owner_shared') IS NULL
    ALTER TABLE dbo.evidence ADD asset_owner_shared BIT NOT NULL CONSTRAINT DF_evidence_owner_shared DEFAULT (0);
GO
IF OBJECT_ID('dbo.remediation_submissions', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.remediation_submissions (
        submission_id INT IDENTITY(1,1) PRIMARY KEY,
        remediation_id INT NOT NULL REFERENCES dbo.remediations(remediation_id) ON DELETE CASCADE,
        submitted_by INT NOT NULL REFERENCES dbo.users(user_id),
        submitted_at DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
        description NVARCHAR(500) NOT NULL,
        test_environment NVARCHAR(200) NOT NULL,
        file_name NVARCHAR(255) NULL,
        file_path VARCHAR(500) NULL,
        sha256_hash CHAR(64) NULL,
        CONSTRAINT CK_remediation_submission_file CHECK (
            (file_name IS NULL AND file_path IS NULL AND sha256_hash IS NULL)
            OR (file_name IS NOT NULL AND file_path IS NOT NULL AND sha256_hash IS NOT NULL))
    );
    CREATE INDEX IX_remediation_submissions ON dbo.remediation_submissions(remediation_id, submission_id DESC);
END;
