<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

/**
 * Admin endpoints related to user role assignments.
 *
 * This controller intentionally allows more than one project manager/security
 * officer in the same scope. The only duplicate that is rejected is assigning
 * the same person to the exact same role/scope twice.
 */
class AdminAssignmentController {

    // GET /Admin/GetAllUsers
    public function getAllUsers() {
        requireMethod('GET');
        $caller = requireAnyAdmin();
        $db = getDB();

        $userWhere = '1=1';
        $userParams = [];
        if (!$caller['is_superadmin']) {
            $scopes = [];
            foreach ($caller['assignments'] as $i => $a) {
                if ($a['level'] === 'headquarter') {
                    $scopes = ['1=1'];
                    $userParams = [];
                    break;
                }
                if ($a['level'] === 'province') {
                    $key = ':user_prov_' . $i;
                    $scopes[] = 'u.province_code = ' . $key;
                    $userParams[$key] = $a['province_code'];
                } elseif ($a['level'] === 'region') {
                    $p = ':user_rprov_' . $i;
                    $g = ':user_reg_' . $i;
                    $scopes[] = '(u.province_code = ' . $p . ' AND u.region_code = ' . $g . ')';
                    $userParams[$p] = $a['province_code'];
                    $userParams[$g] = $a['region_code'];
                }
            }
            $userWhere = $scopes ? '(' . implode(' OR ', $scopes) . ')' : '0=1';
        }



        $stmt = $db->prepare("
            SELECT u.id, u.national_code,
                   CONCAT(u.first_name,' ',u.last_name) AS full_name,
                   u.first_name, u.last_name, u.position, u.personnel_code,
                   u.province_code, u.region_code, mobile, u.is_admin, u.last_login,
                   COALESCE(zp.name, u.province_code) AS province_name,
                   COALESCE(zr.name, u.region_code)   AS region_name
            FROM users u
            LEFT JOIN zones zp ON zp.code = u.province_code
            LEFT JOIN zones zr ON zr.code = u.region_code
            WHERE $userWhere
            ORDER BY u.last_name, u.first_name
        ");
        $stmt->execute($userParams);
        $users = $stmt->fetchAll();

        // مدیران پروژه از system_managers
        $pmRows = $db->query("
            SELECT sm.system_code, s.name AS system_name, sm.national_code,
                   sm.zone_type, sm.province_code, sm.region_code,
                   zp.name AS province_name, zr.name AS region_name
            FROM system_managers sm
            LEFT JOIN systems s  ON s.code  = sm.system_code
            LEFT JOIN zones   zp ON zp.code = sm.province_code
            LEFT JOIN zones   zr ON zr.code = sm.region_code
        ")->fetchAll(PDO::FETCH_ASSOC);

        $pmMap     = [];
        $zoneLabel = ['headquarter' => 'ستاد', 'province' => 'استان', 'region' => 'منطقه'];
        foreach ($pmRows as $pm) {
            $loc         = array_filter([$pm['province_name'], $pm['region_name']]);
            $systemTitle = trim($pm['system_name'] ?? '') ?: $pm['system_code'];
            $pmMap[$pm['national_code']][] = [
                'type'          => 'project_manager',
                'label'         => 'مدیر پروژه ' . $systemTitle . ' - ' . ($zoneLabel[$pm['zone_type']] ?? '') . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'zone'          => $pm['zone_type'],
                'province_code' => $pm['province_code'],
                'region_code'   => $pm['region_code'],
                'system'        => $systemTitle,
                'system_code'   => $pm['system_code'],
            ];
        }

        // مسئولین حراست
        $soRows = $db->query("
            SELECT so.national_code, so.zone_type, so.province, so.region,
                   zp.name AS province_name, zr.name AS region_name
            FROM security_officers so
            LEFT JOIN zones zp ON zp.code = so.province
            LEFT JOIN zones zr ON zr.code = so.region
        ")->fetchAll(PDO::FETCH_ASSOC);

        $soMap   = [];
        $soLabel = ['region' => 'منطقه', 'province' => 'استان', 'headquarter' => 'ستاد'];
        foreach ($soRows as $so) {
            $loc = array_filter([$so['province_name'] ?? $so['province'], $so['region_name'] ?? $so['region']]);
            $soMap[$so['national_code']][] = [
                'type'     => 'security',
                'label'    => 'مسئول حراست ' . ($soLabel[$so['zone_type']] ?? '') . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'zone'     => $so['zone_type'],
                'province' => $so['province'] ?? '',
                'region'   => $so['region']   ?? '',
            ];
        }

        // ادمین‌های تخصیصی
        $adminRows = $db->query("
            SELECT aa.national_code, aa.level, aa.province_code, aa.region_code,
                   zp.name AS province_name, zr.name AS region_name
            FROM admin_assignments aa
            LEFT JOIN zones zp ON zp.code = aa.province_code
            LEFT JOIN zones zr ON zr.code = aa.region_code
        ")->fetchAll(PDO::FETCH_ASSOC);

        $adminMap   = [];
        $adminLabel = ['headquarter' => 'ادمین ستاد', 'province' => 'ادمین استان', 'region' => 'ادمین منطقه'];
        foreach ($adminRows as $ar) {
            $loc = array_filter([$ar['province_name'], $ar['region_name']]);
            $adminMap[$ar['national_code']][] = [
                'type'          => 'admin_' . $ar['level'],
                'label'         => ($adminLabel[$ar['level']] ?? '') . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'level'         => $ar['level'],
                'province_code' => $ar['province_code'],
                'region_code'   => $ar['region_code'],
                'province_name' => $ar['province_name'] ?? '',
                'region_name'   => $ar['region_name']   ?? '',
            ];
        }

        foreach ($users as &$r) {
            $r['is_admin'] = (bool)$r['is_admin'];
            $nc    = $r['national_code'];
            $roles = [];
            if ($r['is_admin'])        $roles[] = ['type' => 'superadmin', 'label' => 'سوپر ادمین'];
            if (isset($adminMap[$nc])) $roles = array_merge($roles, $adminMap[$nc]);
            if (isset($pmMap[$nc]))    $roles = array_merge($roles, $pmMap[$nc]);
            if (isset($soMap[$nc]))    $roles = array_merge($roles, $soMap[$nc]);
            if (empty($roles))         $roles[] = ['type' => 'user', 'label' => 'کاربر عادی'];
            $r['roles'] = $roles;
        }
        unset($r);

        jsonResponse(['status' => true, 'data' => $users]);
    }

    // POST /Admin/SetProjectManager
    // body: {national_code, system_code, zone_type, province_code?, region_code?}
    public function setProjectManager() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $nc   = trim($b['national_code'] ?? '');
        $code = trim($b['system_code']   ?? '');
        $zone = trim($b['zone_type']     ?? '');
        $prov = trim($b['province_code'] ?? '');
        $reg  = trim($b['region_code']   ?? '');

        if (!in_array($zone, ['headquarter','province','region'])) errorResponse('حوزه نامعتبر است');
        if (!$code)                                                errorResponse('کد سامانه الزامی است');
        if (!preg_match('/^\d{10}$/', $nc))                       errorResponse('کدملی باید ۱۰ رقم باشد');
        if ($zone === 'province' && !$prov)                        errorResponse('کد استان الزامی است');
        if ($zone === 'region' && (!$prov || !$reg))               errorResponse('کد استان و منطقه الزامی است');
        if (!callerCanManageZone($caller, $zone, $prov, $reg))     errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        $db = getDB();

        $u = $db->prepare("SELECT 1 FROM users WHERE national_code = :nc LIMIT 1");
        $u->execute([':nc' => $nc]);
        if (!$u->fetchColumn()) errorResponse('کاربر یافت نشد', 404);

        // فقط تخصیص دقیقاً تکراری ممنوع است؛ افراد مختلف می‌توانند همزمان مدیر باشند.
        $chk = $db->prepare("
            SELECT 1 FROM system_managers
            WHERE system_code=:sc AND national_code=:nc AND zone_type=:zt
              AND province_code=:prov AND region_code=:reg
            LIMIT 1
        ");
        $chk->execute([':sc' => $code, ':nc' => $nc, ':zt' => $zone, ':prov' => $prov, ':reg' => $reg]);
        if ($chk->fetchColumn()) errorResponse('این کاربر قبلاً مدیر پروژه این سامانه در همین حوزه است');

        $db->prepare("
            INSERT INTO system_managers (system_code, national_code, zone_type, province_code, region_code)
            VALUES (:sc, :nc, :zt, :prov, :reg)
        ")->execute([':sc' => $code, ':nc' => $nc, ':zt' => $zone, ':prov' => $prov, ':reg' => $reg]);

        jsonResponse(['status' => true, 'message' => 'مدیر پروژه تنظیم شد']);
    }

    // POST /Admin/RemoveProjectManager
    // body: {national_code, system_code, zone_type, province_code?, region_code?}
    public function removeProjectManager() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $nc   = trim($b['national_code'] ?? '');
        $code = trim($b['system_code']   ?? '');
        $zone = trim($b['zone_type']     ?? '');
        $prov = trim($b['province_code'] ?? '');
        $reg  = trim($b['region_code']   ?? '');

        if (!preg_match('/^\d{10}$/', $nc))                        errorResponse('کدملی باید ۱۰ رقم باشد');
        if (!$code)                                                 errorResponse('کد سامانه الزامی است');
        if (!in_array($zone, ['headquarter','province','region']))  errorResponse('حوزه نامعتبر است');
        if (!callerCanManageZone($caller, $zone, $prov, $reg))      errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        getDB()->prepare("
            DELETE FROM system_managers
            WHERE national_code=:nc AND system_code=:sc AND zone_type=:zt
              AND province_code=:prov AND region_code=:reg
        ")->execute([':nc' => $nc, ':sc' => $code, ':zt' => $zone, ':prov' => $prov, ':reg' => $reg]);

        jsonResponse(['status' => true, 'message' => 'مدیر پروژه حذف شد']);
    }

    // POST /Admin/SetSecurityOfficer
    // body: {national_code, zone_type, province?, region?}
    public function setSecurityOfficer() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $nc       = trim($b['national_code'] ?? '');
        $zone     = trim($b['zone_type']     ?? '');
        $province = trim($b['province']      ?? '');
        $region   = trim($b['region']        ?? '');

        if (!in_array($zone, ['region','province','headquarter']))    errorResponse('حوزه نامعتبر است');
        if ($zone === 'province' && !$province)                       errorResponse('انتخاب استان الزامی است');
        if ($zone === 'region' && (!$province || !$region))           errorResponse('انتخاب استان و منطقه الزامی است');
        if (!preg_match('/^\d{10}$/', $nc))                          errorResponse('کدملی باید ۱۰ رقم باشد');
        if (!callerCanManageZone($caller, $zone, $province, $region)) errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        $db = getDB();

        $u = $db->prepare("SELECT 1 FROM users WHERE national_code = :nc LIMIT 1");
        $u->execute([':nc' => $nc]);
        if (!$u->fetchColumn()) errorResponse('کاربر یافت نشد', 404);

        // فقط تخصیص دقیقاً تکراری ممنوع است؛ چند مسئول برای یک حوزه مجاز است.
        $chk = $db->prepare("
            SELECT 1 FROM security_officers
            WHERE national_code=:nc AND zone_type=:zone AND province=:prov AND region=:reg
            LIMIT 1
        ");
        $chk->execute([':nc' => $nc, ':zone' => $zone, ':prov' => $province, ':reg' => $region]);
        if ($chk->fetchColumn()) errorResponse('این کاربر قبلاً مسئول حراست این حوزه است');

        $db->prepare("
            INSERT INTO security_officers (zone_type, province, region, national_code)
            VALUES (:zone, :prov, :reg, :nc)
        ")->execute([':zone' => $zone, ':prov' => $province, ':reg' => $region, ':nc' => $nc]);

        jsonResponse(['status' => true, 'message' => 'مسئول حراست تنظیم شد']);
    }

    // POST /Admin/RemoveSecurityOfficer
    // body: {national_code, zone_type, province?, region?}
    public function removeSecurityOfficer() {
        requireMethod('POST');
        $caller = requireAnyAdmin();
        $b      = getRequestBody();

        $zone     = trim($b['zone_type']     ?? '');
        $nc       = trim($b['national_code'] ?? '');
        $province = trim($b['province']      ?? '');
        $region   = trim($b['region']        ?? '');

        if (!in_array($zone, ['region','province','headquarter']))    errorResponse('حوزه نامعتبر است');
        if (!preg_match('/^\d{10}$/', $nc))                          errorResponse('کدملی باید ۱۰ رقم باشد');
        if (!callerCanManageZone($caller, $zone, $province, $region)) errorResponse('مجاز به مدیریت این حوزه نیستید', 403);

        getDB()->prepare("
            DELETE FROM security_officers
            WHERE national_code=:nc AND zone_type=:zone AND province=:prov AND region=:reg
        ")->execute([':nc' => $nc, ':zone' => $zone, ':prov' => $province, ':reg' => $region]);

        jsonResponse(['status' => true, 'message' => 'مسئول حراست حذف شد']);
    }
}