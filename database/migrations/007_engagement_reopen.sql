IF COL_LENGTH('dbo.engagements', 'closed_from_status') IS NULL
    ALTER TABLE dbo.engagements ADD closed_from_status VARCHAR(20) NULL
        CONSTRAINT CK_engagements_closed_from_status CHECK (closed_from_status IN ('APPROVED', 'IN_PROGRESS'));
