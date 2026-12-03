IF COL_LENGTH('dbo.findings', 'business_impact') IS NULL
    ALTER TABLE dbo.findings ADD business_impact NVARCHAR(500) NULL;

IF OBJECT_ID('dbo.engagement_report_summaries', 'U') IS NULL
BEGIN
    CREATE TABLE dbo.engagement_report_summaries (
        engagement_id INT PRIMARY KEY REFERENCES dbo.engagements(engagement_id) ON DELETE CASCADE,
        conclusion NVARCHAR(1200) NOT NULL,
        scope_version INT NOT NULL,
        updated_by INT NOT NULL REFERENCES dbo.users(user_id),
        updated_at DATETIME2 NOT NULL DEFAULT SYSDATETIME()
    );
END;
