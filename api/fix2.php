<?php
require_once __DIR__ . '/db.php';
$db = getDB();
$stmt = $db->prepare("UPDATE zones SET name = :n WHERE code = :c");
$stmt->execute([':c' => '3700', ':n' => 'رشت']);
$stmt->execute([':c' => '4200', ':n' => 'یاسوج']);
$stmt->execute([':c' => '4900', ':n' => 'زاهدان']);
echo "Fixed\n";
