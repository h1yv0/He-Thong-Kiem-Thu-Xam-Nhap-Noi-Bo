IF COL_LENGTH('dbo.engagements', 'handover_required') IS NULL
    ALTER TABLE dbo.engagements ADD handover_required BIT NOT NULL CONSTRAINT DF_engagements_handover_required DEFAULT (0);
GO
IF OBJECT_ID('dbo.environment_handovers', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.environment_handovers (
        handover_id INT IDENTITY(1,1) PRIMARY KEY,
        engagement_id INT NOT NULL REFERENCES dbo.engagements(engagement_id) ON DELETE CASCADE,
        scope_version INT NOT NULL,
        scope_id INT NOT NULL REFERENCES dbo.scope_items(scope_id),
        environment_name NVARCHAR(100) NOT NULL,
        release_name NVARCHAR(100) NOT NULL,
        data_note NVARCHAR(400) NOT NULL,
        access_reference NVARCHAR(300) NOT NULL,
        system_owner_id INT NOT NULL REFERENCES dbo.users(user_id),
        created_by INT NOT NULL REFERENCES dbo.users(user_id),
        created_at DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
        owner_confirmed_at DATETIME2 NULL,
        published_by INT NULL REFERENCES dbo.users(user_id),
        published_at DATETIME2 NULL
    );
    CREATE INDEX IX_environment_handovers_latest ON dbo.environment_handovers(engagement_id, handover_id DESC);
END;
GO
IF OBJECT_ID('dbo.environment_handover_responses', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.environment_handover_responses (
        response_id INT IDENTITY(1,1) PRIMARY KEY,
        handover_id INT NOT NULL REFERENCES dbo.environment_handovers(handover_id) ON DELETE CASCADE,
        pentester_id INT NOT NULL REFERENCES dbo.users(user_id),
        decision VARCHAR(12) NOT NULL CHECK (decision IN ('ACCEPTED','BLOCKED')),
        reason NVARCHAR(400) NULL,
        responded_at DATETIME2 NOT NULL DEFAULT SYSDATETIME()
    );
    CREATE INDEX IX_environment_handover_responses ON dbo.environment_handover_responses(handover_id, pentester_id, response_id DESC);
END;
