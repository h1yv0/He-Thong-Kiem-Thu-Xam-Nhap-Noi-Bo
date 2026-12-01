SET QUOTED_IDENTIFIER ON;
SET ANSI_NULLS ON;
SET ANSI_PADDING ON;
SET ANSI_WARNINGS ON;
SET ARITHABORT ON;
SET CONCAT_NULL_YIELDS_NULL ON;
SET NUMERIC_ROUNDABORT OFF;

IF OBJECT_ID(N'dbo.scan_result_queue', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.scan_result_queue (
        queue_id INT IDENTITY(1,1) PRIMARY KEY,
        engagement_id INT NOT NULL,
        scope_id INT NOT NULL,
        imported_by INT NOT NULL,
        title NVARCHAR(200) NOT NULL,
        severity VARCHAR(10) NOT NULL,
        target NVARCHAR(MAX) NOT NULL,
        status VARCHAR(10) NOT NULL
            CONSTRAINT DF_scan_result_queue_status DEFAULT ('PENDING'),
        imported_at DATETIME2 NOT NULL
            CONSTRAINT DF_scan_result_queue_imported_at DEFAULT (SYSDATETIME()),
        reviewed_by INT NULL,
        reviewed_at DATETIME2 NULL,
        finding_id INT NULL,

        CONSTRAINT FK_scan_result_queue_engagement
            FOREIGN KEY (engagement_id) REFERENCES dbo.engagements(engagement_id),
        CONSTRAINT FK_scan_result_queue_scope
            FOREIGN KEY (scope_id) REFERENCES dbo.scope_items(scope_id),
        CONSTRAINT FK_scan_result_queue_importer
            FOREIGN KEY (imported_by) REFERENCES dbo.users(user_id),
        CONSTRAINT FK_scan_result_queue_reviewer
            FOREIGN KEY (reviewed_by) REFERENCES dbo.users(user_id),
        CONSTRAINT FK_scan_result_queue_finding
            FOREIGN KEY (finding_id) REFERENCES dbo.findings(finding_id),
        CONSTRAINT CK_scan_result_queue_severity
            CHECK (severity IN ('CRITICAL', 'HIGH', 'MEDIUM', 'LOW', 'INFO')),
        CONSTRAINT CK_scan_result_queue_review
            CHECK (
                (status = 'PENDING' AND reviewed_by IS NULL
                    AND reviewed_at IS NULL AND finding_id IS NULL)
                OR
                (status = 'ACCEPTED' AND reviewed_by IS NOT NULL
                    AND reviewed_at IS NOT NULL AND finding_id IS NOT NULL)
                OR
                (status = 'REJECTED' AND reviewed_by IS NOT NULL
                    AND reviewed_at IS NOT NULL AND finding_id IS NULL)
            )
    );

    CREATE INDEX IX_scan_result_queue_engagement_status
        ON dbo.scan_result_queue (engagement_id, status, queue_id);

    CREATE UNIQUE INDEX UX_scan_result_queue_finding
        ON dbo.scan_result_queue (finding_id)
        WHERE finding_id IS NOT NULL;
END;

IF NOT EXISTS (
    SELECT 1 FROM sys.indexes
    WHERE object_id = OBJECT_ID(N'dbo.scan_result_queue')
      AND name = N'UX_scan_result_queue_finding'
)
BEGIN
    CREATE UNIQUE INDEX UX_scan_result_queue_finding
        ON dbo.scan_result_queue (finding_id)
        WHERE finding_id IS NOT NULL;
END;
