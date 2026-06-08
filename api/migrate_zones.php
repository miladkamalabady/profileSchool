<?php
require_once __DIR__ . '/db.php';
$db = getDB();

$db->exec("
    CREATE TABLE IF NOT EXISTS zones (
        id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(20)  NOT NULL UNIQUE COMMENT 'کد منطقه/استان',
        name VARCHAR(100) NOT NULL        COMMENT 'نام منطقه/استان',
        INDEX idx_code (code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
      COMMENT='لیست مناطق و استان‌ها — کدهایی که دو رقم آخرشان 00 است استان هستند'
");

echo "zones table created\n";
