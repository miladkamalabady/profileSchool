<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

/**
 * Write endpoints for project-manager/security assignments.
 *
 * Older installations have a UNIQUE index on the scope itself (for example
 * system_code + zone_type + province_code + region_code). That schema allows
 * only one person per scope. When such an index is encountered, this
 * controller removes only that legacy scope-only UNIQUE index and retries the
 * insert. The same-person/same-scope duplicate is still rejected in code.
 */
class AdminAssignmentWriteController {

    private static function isDuplicateKey(PDOException $e): bool {
        return (string)$e->getCode() === '23000'
            && stripos($e->getMessage(), 'Duplicate entry') !== false;
    }

    /**
     * Remove legacy UNIQUE indexes which contain only scope columns and do not
     * contain national_code. Table names and allowed columns are hard-coded by
     * the caller, so identifiers are never taken from request input.
     */
    private static function dropLegacyScopeUniqueIndexes(PDO $db, string $table, array $scopeColumns): int {
        $allowedTables = ['system_managers', 'security_officers'];
        if (!in_array($table, $allowedTables, true)) {
            throw new RuntimeException('جدول تخصیص نامعتبر است');
        }

        $stmt = $db->prepare("
            SELECT INDEX_NAME, COLUMN_NAME, SEQ_IN_INDEX
            FROM INFORMATION_SCHEMA.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = :table_name
              AND NON_UNIQUE = 0
              AND INDEX_NAME <> 'PRIMARY'
            ORDER BY INDEX_NAME, SEQ_IN_INDEX
        ");
        $stmt->execute([':table_name' => $table]);

        $indexes = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $indexes[$row['INDEX_NAME']][] = $row['COLUMN_NAME'];
        }

        $dropped = 0;
        foreach ($indexes as $indexName => $columns) {
            if (in_array('national_code', $columns, true)) continue;
            if (array_diff($columns, $scopeColumns)) continue;

            $safeIndex = str_replace('`', '``', $indexName);
            $db->exec("ALTER TABLE `{$table}` DROP INDEX `{$safeIndex}`");
            $dropped++;
        }

        return $dropped;
    }

    private static function exactProjectManagerExists(PDO $db, string $nc, string $code, string $zone, string $prov, string $reg): bool {
        $chk = $db->prepare("
            SELECT 1
            FROM system_managers
            WHERE system_code = :sc
              AND national_code = :nc
              AND zone_type = :zt
              AND province_code = :prov
              AND region_code = :reg
            LIMIT 1
        ");
        $chk->execute([
            ':sc' => $code,
            ':nc' => $nc,
            ':zt' => $zone,
            ':prov' => $prov,
            ':reg' => $reg,
        ]);
        return (bool)$chk->fetchColumn();
    }

    private static function exactSecurityOfficerExists(PDO $db, string $nc, string $zone, string $prov, string $reg): bool {
        $chk = $db->prepare("
            SELECT 1
            FROM security_officers
            WHERE national_code = :nc
              AND zone_type = :zone
              AND province = :prov
              AND region = :reg
            LIMIT 1
        ");
        $chk->execute([
            ':nc' => $nc,
            ':zone' => $zone,
            ':prov' => $prov,
            ':reg' => $reg,
        ]);
        return (bool)$chk->fetchColumn();
    }

    // POST /Admin/SetProjectManager
    public function setProjectManager() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b = getRequestBody();

        $nc   = trim($b['national_code'] ?? '');
        $code = trim($b['system_code'] ?? '');
        $zone = trim($b['zone_type'] ?? '');
        $prov = trim($b['province_code'] ?? '');
        $reg  = trim($b['region_code'] ?? '');

        if (!in_array($zone, ['headquarter', 'province', 'region'], true)) errorResponse('حوزه نامعتبر است');
        if (!$code) errorResponse('کد سامانه الزامی است');
        if (!preg_match('/^\d{10}$/', $nc)) errorResponse('کدملی باید ۱۰ رقم باشد');
        if ($zone === 'province' && !$prov) errorResponse('کد استان الزامی است');
        if ($zone === 'region' && (!$prov || !$reg)) errorResponse('کد استان و منطقه الزامی است');
        if (!callerCanManageZone($caller, $zone, $prov, $reg)) errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        $db = getDB();

        $u = $db->prepare('SELECT province_code, region_code FROM users WHERE national_code = :nc LIMIT 1');
        $u->execute([':nc' => $nc]);
        $target = $u->fetch(PDO::FETCH_ASSOC);
        if (!$target) errorResponse('کاربر یافت نشد', 404);
        if (!callerCanAppointUserInZone($caller, $target, $zone, $prov, $reg)) {
            errorResponse('کاربر انتخابی در حوزه دسترسی شما نیست', 403);
        }

        if (self::exactProjectManagerExists($db, $nc, $code, $zone, $prov, $reg)) {
            errorResponse('این کاربر قبلاً مدیر پروژه این سامانه در همین حوزه است');
        }

        $insert = function () use ($db, $code, $nc, $zone, $prov, $reg) {
            $stmt = $db->prepare("
                INSERT INTO system_managers
                    (system_code, national_code, zone_type, province_code, region_code)
                VALUES (:sc, :nc, :zt, :prov, :reg)
            ");
            $stmt->execute([
                ':sc' => $code,
                ':nc' => $nc,
                ':zt' => $zone,
                ':prov' => $prov,
                ':reg' => $reg,
            ]);
        };

        try {
            $insert();
        } catch (PDOException $e) {
            if (!self::isDuplicateKey($e)) throw $e;

            // A different person in the same scope hit the old scope-only key.
            if (self::exactProjectManagerExists($db, $nc, $code, $zone, $prov, $reg)) {
                errorResponse('این کاربر قبلاً مدیر پروژه این سامانه در همین حوزه است');
            }

            try {
                $dropped = self::dropLegacyScopeUniqueIndexes(
                    $db,
                    'system_managers',
                    ['system_code', 'zone_type', 'province_code', 'region_code']
                );
            } catch (Throwable $schemaError) {
                errorResponse(
                    'محدودیت قدیمی تک‌مدیر هنوز روی دیتابیس فعال است و کاربر دیتابیس اجازه اصلاح خودکار آن را ندارد. migration مربوط به چند مدیر پروژه را اجرا کنید.',
                    500
                );
            }

            if ($dropped < 1) {
                errorResponse('یک محدودیت یکتای ناسازگار در جدول مدیران پروژه وجود دارد؛ migration دیتابیس باید اجرا شود.', 500);
            }

            try {
                $insert();
            } catch (PDOException $retryError) {
                if (self::isDuplicateKey($retryError)
                    && self::exactProjectManagerExists($db, $nc, $code, $zone, $prov, $reg)) {
                    errorResponse('این کاربر قبلاً مدیر پروژه این سامانه در همین حوزه است');
                }
                throw $retryError;
            }
        }

        jsonResponse(['status' => true, 'message' => 'مدیر پروژه تنظیم شد']);
    }

    // POST /Admin/SetSecurityOfficer
    public function setSecurityOfficer() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b = getRequestBody();

        $nc   = trim($b['national_code'] ?? '');
        $zone = trim($b['zone_type'] ?? '');
        $prov = trim($b['province'] ?? '');
        $reg  = trim($b['region'] ?? '');

        if (!in_array($zone, ['region', 'province', 'headquarter'], true)) errorResponse('حوزه نامعتبر است');
        if ($zone === 'province' && !$prov) errorResponse('انتخاب استان الزامی است');
        if ($zone === 'region' && (!$prov || !$reg)) errorResponse('انتخاب استان و منطقه الزامی است');
        if (!preg_match('/^\d{10}$/', $nc)) errorResponse('کدملی باید ۱۰ رقم باشد');
        if (!callerCanManageZone($caller, $zone, $prov, $reg)) errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        $db = getDB();

        $u = $db->prepare('SELECT province_code, region_code FROM users WHERE national_code = :nc LIMIT 1');
        $u->execute([':nc' => $nc]);
        $target = $u->fetch(PDO::FETCH_ASSOC);
        if (!$target) errorResponse('کاربر یافت نشد', 404);
        if (!callerCanAppointUserInZone($caller, $target, $zone, $prov, $reg)) {
            errorResponse('کاربر انتخابی در حوزه دسترسی شما نیست', 403);
        }

        if (self::exactSecurityOfficerExists($db, $nc, $zone, $prov, $reg)) {
            errorResponse('این کاربر قبلاً مسئول حراست این حوزه است');
        }

        $insert = function () use ($db, $zone, $prov, $reg, $nc) {
            $stmt = $db->prepare("
                INSERT INTO security_officers (zone_type, province, region, national_code)
                VALUES (:zone, :prov, :reg, :nc)
            ");
            $stmt->execute([
                ':zone' => $zone,
                ':prov' => $prov,
                ':reg' => $reg,
                ':nc' => $nc,
            ]);
        };

        try {
            $insert();
        } catch (PDOException $e) {
            if (!self::isDuplicateKey($e)) throw $e;

            if (self::exactSecurityOfficerExists($db, $nc, $zone, $prov, $reg)) {
                errorResponse('این کاربر قبلاً مسئول حراست این حوزه است');
            }

            try {
                $dropped = self::dropLegacyScopeUniqueIndexes(
                    $db,
                    'security_officers',
                    ['zone_type', 'province', 'region']
                );
            } catch (Throwable $schemaError) {
                errorResponse(
                    'محدودیت قدیمی تک‌مسئول هنوز روی دیتابیس فعال است و کاربر دیتابیس اجازه اصلاح خودکار آن را ندارد. migration مربوط به چند مسئول حراست را اجرا کنید.',
                    500
                );
            }

            if ($dropped < 1) {
                errorResponse('یک محدودیت یکتای ناسازگار در جدول مسئولان حراست وجود دارد؛ migration دیتابیس باید اجرا شود.', 500);
            }

            try {
                $insert();
            } catch (PDOException $retryError) {
                if (self::isDuplicateKey($retryError)
                    && self::exactSecurityOfficerExists($db, $nc, $zone, $prov, $reg)) {
                    errorResponse('این کاربر قبلاً مسئول حراست این حوزه است');
                }
                throw $retryError;
            }
        }

        jsonResponse(['status' => true, 'message' => 'مسئول حراست تنظیم شد']);
    }
}