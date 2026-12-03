IF COL_LENGTH('dbo.engagements', 'scope_version') IS NULL
    ALTER TABLE dbo.engagements ADD scope_version INT NOT NULL CONSTRAINT DF_engagements_scope_version DEFAULT (0);
GO
UPDATE e SET scope_version = 1
FROM dbo.engagements e
WHERE e.scope_version = 0 AND e.status IN ('APPROVED', 'IN_PROGRESS', 'CLOSED')
  AND EXISTS (SELECT 1 FROM dbo.engagement_approvals a WHERE a.engagement_id = e.engagement_id AND a.decision = 'APPROVED');
GO
IF OBJECT_ID('dbo.scope_additions', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.scope_additions (
        addition_id INT IDENTITY(1,1) PRIMARY KEY,
        engagement_id INT NOT NULL REFERENCES dbo.engagements(engagement_id) ON DELETE CASCADE,
        target NVARCHAR(200) NOT NULL,
        target_type VARCHAR(30) NOT NULL,
        reason NVARCHAR(500) NOT NULL,
        system_owner NVARCHAR(150) NULL,
        expected_impact NVARCHAR(500) NULL,
        status VARCHAR(15) NOT NULL,
        created_by INT NOT NULL REFERENCES dbo.users(user_id),
        created_at DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
        submitted_by INT NULL REFERENCES dbo.users(user_id),
        submitted_at DATETIME2 NULL,
        approver_id INT NULL REFERENCES dbo.users(user_id),
        decision_reason NVARCHAR(500) NULL,
        decided_at DATETIME2 NULL,
        withdrawn_by INT NULL REFERENCES dbo.users(user_id),
        applied_version INT NULL,
        CONSTRAINT CK_scope_additions_type CHECK (target_type IN ('WEB_APP','API','SERVER','DOMAIN_CONTROLLER','VPN_GATEWAY','NETWORK','OTHER')),
        CONSTRAINT CK_scope_additions_status CHECK (status IN ('REPORTED','PENDING','APPROVED','REJECTED','WITHDRAWN')),
        CONSTRAINT CK_scope_additions_submission CHECK (
            status IN ('REPORTED','WITHDRAWN') OR (submitted_by IS NOT NULL AND submitted_at IS NOT NULL
                AND approver_id IS NOT NULL AND system_owner IS NOT NULL AND expected_impact IS NOT NULL)),
        CONSTRAINT CK_scope_additions_decision CHECK (
            (status IN ('REPORTED','PENDING') AND decided_at IS NULL AND applied_version IS NULL)
            OR (status = 'APPROVED' AND decided_at IS NOT NULL AND decision_reason IS NOT NULL AND applied_version IS NOT NULL)
            OR (status = 'REJECTED' AND decided_at IS NOT NULL AND decision_reason IS NOT NULL AND applied_version IS NULL)
            OR (status = 'WITHDRAWN' AND decided_at IS NOT NULL AND decision_reason IS NOT NULL AND applied_version IS NULL
                AND withdrawn_by IS NOT NULL))
    );
    CREATE INDEX IX_scope_additions_engagement ON dbo.scope_additions(engagement_id, addition_id);
    CREATE INDEX IX_scope_additions_inbox ON dbo.scope_additions(approver_id, status, submitted_at);
    CREATE UNIQUE INDEX UX_scope_additions_version ON dbo.scope_additions(engagement_id, applied_version) WHERE applied_version IS NOT NULL;
END;
