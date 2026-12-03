IF COL_LENGTH('dbo.scope_additions', 'evidence_basis') IS NULL
    ALTER TABLE dbo.scope_additions ADD evidence_basis NVARCHAR(1000) NULL;
GO
IF OBJECT_ID('dbo.scope_addition_evidence', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.scope_addition_evidence (
        evidence_id INT IDENTITY(1,1) PRIMARY KEY,
        addition_id INT NOT NULL REFERENCES dbo.scope_additions(addition_id) ON DELETE CASCADE,
        stage VARCHAR(15) NOT NULL,
        file_name NVARCHAR(255) NOT NULL,
        file_path VARCHAR(500) NOT NULL,
        sha256_hash CHAR(64) NOT NULL,
        uploaded_by INT NOT NULL REFERENCES dbo.users(user_id),
        uploaded_at DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
        CONSTRAINT CK_scope_addition_evidence_stage CHECK (stage IN ('REPORT', 'SUBMISSION')),
        CONSTRAINT UQ_scope_addition_evidence_stage UNIQUE (addition_id, stage)
    );
END;
