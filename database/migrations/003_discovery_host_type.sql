SET XACT_ABORT ON;
BEGIN TRANSACTION;

IF OBJECT_ID(N'dbo.discovery_items', N'U') IS NULL
    THROW 50001, 'Apply migration 002 before 003.', 1;

IF OBJECT_ID(N'dbo.CK_discovery_items_type', N'C') IS NULL
BEGIN
    DECLARE @old sysname;

    SELECT @old = name
    FROM sys.check_constraints
    WHERE parent_object_id = OBJECT_ID(N'dbo.discovery_items')
      AND definition LIKE N'%item_type%'
      AND definition LIKE N'%ATTACK_PATH%';

    IF @old IS NULL
        THROW 50002, 'Discovery item type constraint not found.', 1;

    EXEC (N'ALTER TABLE dbo.discovery_items DROP CONSTRAINT ' + QUOTENAME(@old));

    ALTER TABLE dbo.discovery_items WITH CHECK
        ADD CONSTRAINT CK_discovery_items_type
        CHECK (item_type IN ('ACCOUNT', 'SHARE', 'ATTACK_PATH', 'SESSION', 'LOOT', 'HOST'));
END;

COMMIT TRANSACTION;
