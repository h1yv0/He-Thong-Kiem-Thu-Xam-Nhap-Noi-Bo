IF COL_LENGTH('dbo.users', 'password_reset_digest') IS NULL
    ALTER TABLE dbo.users ADD password_reset_digest CHAR(64) NULL;
IF COL_LENGTH('dbo.users', 'password_reset_expires_at') IS NULL
    ALTER TABLE dbo.users ADD password_reset_expires_at DATETIME2 NULL;
GO
IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE object_id = OBJECT_ID('dbo.users') AND name = 'UX_users_password_reset_digest'
)
    CREATE UNIQUE INDEX UX_users_password_reset_digest ON dbo.users(password_reset_digest)
        WHERE password_reset_digest IS NOT NULL;
GO
