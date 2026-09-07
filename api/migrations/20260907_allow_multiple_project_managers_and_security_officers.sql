-- Allow multiple project managers/security officers in the same scope.
--
-- Application code still prevents assigning the *same person* to the exact
-- same role/scope twice. This migration only removes legacy UNIQUE indexes
-- that made the scope itself unique regardless of national_code.
--
-- MySQL / MariaDB

-- security_officers: remove any non-primary UNIQUE index made only from
-- zone_type/province/region and not containing national_code.
SET @security_drop = (
    SELECT GROUP_CONCAT(CONCAT('DROP INDEX `', x.INDEX_NAME, '`') SEPARATOR ', ')
    FROM (
        SELECT INDEX_NAME
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'security_officers'
          AND NON_UNIQUE = 0
          AND INDEX_NAME <> 'PRIMARY'
        GROUP BY INDEX_NAME
        HAVING SUM(CASE WHEN COLUMN_NAME = 'national_code' THEN 1 ELSE 0 END) = 0
           AND SUM(CASE WHEN COLUMN_NAME NOT IN ('zone_type','province','region') THEN 1 ELSE 0 END) = 0
    ) x
);

SET @security_sql = IF(
    @security_drop IS NULL OR @security_drop = '',
    'SELECT 1',
    CONCAT('ALTER TABLE `security_officers` ', @security_drop)
);
PREPARE security_stmt FROM @security_sql;
EXECUTE security_stmt;
DEALLOCATE PREPARE security_stmt;

-- system_managers: remove any non-primary UNIQUE index made only from
-- system_code/zone_type/province_code/region_code and not containing national_code.
SET @manager_drop = (
    SELECT GROUP_CONCAT(CONCAT('DROP INDEX `', x.INDEX_NAME, '`') SEPARATOR ', ')
    FROM (
        SELECT INDEX_NAME
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'system_managers'
          AND NON_UNIQUE = 0
          AND INDEX_NAME <> 'PRIMARY'
        GROUP BY INDEX_NAME
        HAVING SUM(CASE WHEN COLUMN_NAME = 'national_code' THEN 1 ELSE 0 END) = 0
           AND SUM(CASE WHEN COLUMN_NAME NOT IN ('system_code','zone_type','province_code','region_code') THEN 1 ELSE 0 END) = 0
    ) x
);

SET @manager_sql = IF(
    @manager_drop IS NULL OR @manager_drop = '',
    'SELECT 1',
    CONCAT('ALTER TABLE `system_managers` ', @manager_drop)
);
PREPARE manager_stmt FROM @manager_sql;
EXECUTE manager_stmt;
DEALLOCATE PREPARE manager_stmt;
