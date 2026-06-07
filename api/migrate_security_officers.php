<?php

require_once __DIR__ . '/db.php';

$db = getDB();

$db->exec("
    CREATE TABLE IF NOT EXISTS security_officers (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        zone_type   ENUM('region','province','headquarter') NOT NULL UNIQUE COMMENT 'نوع حوزه',
        national_code VARCHAR(10) NOT NULL COMMENT 'کدملی مسئول حراست',
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
      COMMENT='مسئولین حراست به تفکیک حوزه';
");

echo "جدول security_officers ساخته شد.\n";
