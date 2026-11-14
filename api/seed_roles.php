<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require_once __DIR__ . '/db.php';

$db = getDB();

// Get all system codes
$systems = $db->query("SELECT code FROM systems ORDER BY code")->fetchAll(PDO::FETCH_COLUMN);
echo "Systems found: " . count($systems) . "\n";

$roles = ['مدیر', 'کاربر', 'پشتیبان'];

$stmt = $db->prepare("
    INSERT IGNORE INTO system_roles (system_code, role_name, is_active)
    VALUES (:code, :role, 1)
");

$inserted = 0;
foreach ($systems as $code) {
    foreach ($roles as $role) {
        $stmt->execute([':code' => $code, ':role' => $role]);
        $inserted += $stmt->rowCount();
    }
}

echo "Roles inserted: $inserted\n";

// Verify
$total = $db->query("SELECT COUNT(*) FROM system_roles")->fetchColumn();
echo "Total rows in system_roles: $total\n";
