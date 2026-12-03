IF COL_LENGTH('dbo.engagements', 'managed_by') IS NULL
    ALTER TABLE dbo.engagements ADD managed_by INT NULL
        CONSTRAINT FK_engagements_manager REFERENCES dbo.users(user_id);
GO
IF COL_LENGTH('dbo.findings', 'retest_assigned_to') IS NULL
    ALTER TABLE dbo.findings ADD retest_assigned_to INT NULL
        CONSTRAINT FK_findings_retest_assignee REFERENCES dbo.users(user_id);
