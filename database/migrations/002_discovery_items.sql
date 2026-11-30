SET XACT_ABORT ON;

IF OBJECT_ID(N'dbo.discovery_items', N'U') IS NULL
BEGIN
    BEGIN TRANSACTION;

    CREATE TABLE dbo.discovery_items (
        discovery_id INT IDENTITY(1,1) PRIMARY KEY,
        engagement_id INT NOT NULL REFERENCES dbo.engagements(engagement_id),
        scope_id INT NOT NULL REFERENCES dbo.scope_items(scope_id),
        imported_by INT NOT NULL REFERENCES dbo.users(user_id),
        source_tool VARCHAR(16) NOT NULL,
        item_type VARCHAR(16) NOT NULL,
        title NVARCHAR(200) NOT NULL,
        imported_at DATETIME2 NOT NULL DEFAULT SYSDATETIME(),
        CHECK (source_tool IN ('NETEXEC', 'IMPACKET', 'BLOODHOUND', 'METASPLOIT')),
        CHECK (item_type IN ('ACCOUNT', 'SHARE', 'ATTACK_PATH', 'SESSION', 'LOOT'))
    );

    CREATE INDEX IX_discovery_items_engagement
        ON dbo.discovery_items (engagement_id, discovery_id);

    COMMIT TRANSACTION;
END;
