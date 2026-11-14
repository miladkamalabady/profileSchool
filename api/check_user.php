<?php
// Only CLI execution is permitted for this maintenance script.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }

require_once __DIR__ . '/db.php';
$nc = '4269875895';
$db = getDB();
$stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE national_code = :nc");
$stmt->execute([':nc' => $nc]);
$r = $stmt->fetch();
echo $r ? "موجود: {$r['first_name']} {$r['last_name']}" : "یافت نشد";
