IF COL_LENGTH('dbo.remediation_submissions', 'retest_result') IS NULL
BEGIN
    ALTER TABLE dbo.remediation_submissions ADD
        retest_result VARCHAR(10) NULL CHECK (retest_result IN ('PASS','FAIL')),
        retest_comment NVARCHAR(500) NULL,
        retest_environment NVARCHAR(200) NULL,
        retested_by INT NULL REFERENCES dbo.users(user_id),
        retested_at DATETIME2 NULL,
        closure_decision VARCHAR(10) NULL CHECK (closure_decision IN ('CLOSED','RETURNED')),
        closure_comment NVARCHAR(500) NULL,
        decided_by INT NULL REFERENCES dbo.users(user_id),
        decided_at DATETIME2 NULL;
END;
