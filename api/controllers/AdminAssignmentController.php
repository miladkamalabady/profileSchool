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

    // GET /Admin/GetAllUsers?search=&province_code=&region_code=&role=&limit=1000
    // Apply scope and filters before fetching related roles. Never return more than 1000 users.
    public function getAllUsers() {
        requireMethod('GET');
        $caller = requireAnyAdmin();
        $db = getDB();
        $limit = min(1000, max(1, (int)($_GET['limit'] ?? 1000)));
        $search = trim((string)($_GET['search'] ?? ''));
        $province = trim((string)($_GET['province_code'] ?? ''));
        $region = trim((string)($_GET['region_code'] ?? ''));
        $role = trim((string)($_GET['role'] ?? ''));

        if (strlen($search) > 400) errorResponse('عبارت جستجو طولانی است');
        if (($province !== '' && !preg_match('/^[0-9]{1,12}$/', $province))
          || ($region !== '' && !preg_match('/^[0-9]{1,12}$/', $region))) {
            errorResponse('کد استان یا منطقه نامعتبر است');
        }
        $allowedRoles = ['', 'superadmin', 'admin_headquarter', 'admin_province',
                         'admin_region', 'project_manager', 'security', 'user'];
        if (!in_array($role, $allowedRoles, true)) errorResponse('نقش نامعتبر است');

        $conditions = [];
        $params = [];
        if (!$caller['is_superadmin']) {
            $scopes = [];
            foreach ($caller['assignments'] as $i => $a) {
                if ($a['level'] === 'headquarter') {
                    $scopes = ['1=1'];
                    $params = [];
                    break;
                }
                if ($a['level'] === 'province') {
                    $key = ':scope_province_' . $i;
                    $scopes[] = 'u.province_code = ' . $key;
                    $params[$key] = $a['province_code'];
                } elseif ($a['level'] === 'region') {
                    $p = ':scope_region_province_' . $i;
                    $g = ':scope_region_' . $i;
                    $scopes[] = '(u.province_code = ' . $p . ' AND u.region_code = ' . $g . ')';
                    $params[$p] = $a['province_code'];
                    $params[$g] = $a['region_code'];
                }
            }
            $conditions[] = $scopes ? '(' . implode(' OR ', $scopes) . ')' : '0=1';
        }
        if ($search !== '') {
            $conditions[] = "(u.national_code LIKE :national_code_search
                         OR u.first_name LIKE :first_name_search
                         OR u.last_name LIKE :last_name_search
                         OR CONCAT_WS(' ',u.first_name,u.last_name) LIKE :full_name_search)";
            $like = '%' . $search . '%';
            $params[':national_code_search'] = $like;
            $params[':first_name_search'] = $like;
            $params[':last_name_search'] = $like;
            $params[':full_name_search'] = $like;
        }
        if ($province !== '') {
            $conditions[] = 'u.province_code = :selected_province';
            $params[':selected_province'] = $province;
        }
        if ($region !== '') {
            $conditions[] = 'u.region_code = :selected_region';
            $params[':selected_region'] = $region;
            if ($province === '') {
                // Region alone still operates inside the caller's server-side scope.
                // It is not used to widen access.
            }
        }
        if ($role === 'superadmin') {
            $conditions[] = 'u.is_admin = 1';
        } elseif (strpos($role, 'admin_') === 0) {
            $level = substr($role, 6);
            $conditions[] = "EXISTS (SELECT 1 FROM admin_assignments aa
                              WHERE aa.national_code = u.national_code AND aa.level = :role_level)";
            $params[':role_level'] = $level;
        } elseif ($role === 'project_manager') {
            $conditions[] = "EXISTS (SELECT 1 FROM system_managers sm WHERE sm.national_code = u.national_code)";
        } elseif ($role === 'security') {
            $conditions[] = "EXISTS (SELECT 1 FROM security_officers so WHERE so.national_code = u.national_code)";
        } elseif ($role === 'user') {
            $conditions[] = "u.is_admin = 0
                 AND NOT EXISTS (SELECT 1 FROM admin_assignments aa WHERE aa.national_code = u.national_code)
                 AND NOT EXISTS (SELECT 1 FROM system_managers sm WHERE sm.national_code = u.national_code)
                 AND NOT EXISTS (SELECT 1 FROM security_officers so WHERE so.national_code = u.national_code)";
        }

        $where = $conditions ? implode(' AND ', $conditions) : '1=1';
        $stmt = $db->prepare("
            SELECT u.id, u.national_code,
                   CONCAT(u.first_name,' ',u.last_name) AS full_name,
                   u.first_name, u.last_name, u.position, u.org_position_code,
                   u.location, u.personnel_code,
                   u.province_code, u.region_code, u.mobile, u.is_admin, u.last_login,
                   COALESCE(zp.name,u.province_code) AS province_name,
                   COALESCE(zr.name,u.region_code) AS region_name
            FROM users u
            LEFT JOIN zones zp ON zp.code = u.province_code
            LEFT JOIN zones zr ON zr.code = u.region_code
            WHERE $where
            ORDER BY u.last_name, u.first_name, u.id
            LIMIT :user_limit
        ");
        foreach ($params as $key => $value) $stmt->bindValue($key, $value);
        $stmt->bindValue(':user_limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$users) jsonResponse(['status' => true, 'data' => [], 'limit' => $limit, 'has_more' => false]);

        $codes = array_values(array_unique(array_column($users, 'national_code')));
        $holders = implode(',', array_fill(0, count($codes), '?'));
        $pmStmt = $db->prepare("
            SELECT sm.system_code, s.name AS system_name, sm.national_code,
                   sm.zone_type, sm.province_code, sm.region_code,
                   zp.name AS province_name, zr.name AS region_name
            FROM system_managers sm
            LEFT JOIN systems s ON s.code = sm.system_code
            LEFT JOIN zones zp ON zp.code = sm.province_code
            LEFT JOIN zones zr ON zr.code = sm.region_code
            WHERE sm.national_code IN ($holders)
        ");
        $pmStmt->execute($codes);
        $pmMap = [];
        $zoneLabel = ['headquarter' => 'ستاد', 'province' => 'استان', 'region' => 'منطقه'];
        foreach ($pmStmt->fetchAll(PDO::FETCH_ASSOC) as $pm) {
            $loc = array_filter([$pm['province_name'], $pm['region_name']]);
            $systemTitle = trim((string)($pm['system_name'] ?? '')) ?: $pm['system_code'];
            $pmMap[$pm['national_code']][] = [
                'type' => 'project_manager',
                'label' => 'مدیر پروژه ' . $systemTitle . ' - ' . ($zoneLabel[$pm['zone_type']] ?? '')
                         . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'zone' => $pm['zone_type'],
                'province_code' => $pm['province_code'],
                'region_code' => $pm['region_code'],
                'system' => $systemTitle,
                'system_code' => $pm['system_code'],
            ];
        }
        $soStmt = $db->prepare("
            SELECT so.national_code, so.zone_type, so.province, so.region,
                   zp.name AS province_name, zr.name AS region_name
            FROM security_officers so
            LEFT JOIN zones zp ON zp.code = so.province
            LEFT JOIN zones zr ON zr.code = so.region
            WHERE so.national_code IN ($holders)
        ");
        $soStmt->execute($codes);
        $soMap = [];
        $soLabel = ['region' => 'منطقه', 'province' => 'استان', 'headquarter' => 'ستاد'];
        foreach ($soStmt->fetchAll(PDO::FETCH_ASSOC) as $so) {
            $loc = array_filter([$so['province_name'] ?? $so['province'],
                                  $so['region_name'] ?? $so['region']]);
            $soMap[$so['national_code']][] = [
                'type' => 'security',
                'label' => 'مسئول حراست ' . ($soLabel[$so['zone_type']] ?? '')
                         . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'zone' => $so['zone_type'],
                'province' => $so['province'] ?? '',
                'region' => $so['region'] ?? '',
            ];
        }
        $aaStmt = $db->prepare("
            SELECT aa.national_code, aa.level, aa.province_code, aa.region_code,
                   zp.name AS province_name, zr.name AS region_name
            FROM admin_assignments aa
            LEFT JOIN zones zp ON zp.code = aa.province_code
            LEFT JOIN zones zr ON zr.code = aa.region_code
            WHERE aa.national_code IN ($holders)
        ");
        $aaStmt->execute($codes);
        $adminMap = [];
        $adminLabel = ['headquarter' => 'ادمین ستاد', 'province' => 'ادمین استان', 'region' => 'ادمین منطقه'];
        foreach ($aaStmt->fetchAll(PDO::FETCH_ASSOC) as $ar) {
            $loc = array_filter([$ar['province_name'], $ar['region_name']]);
            $adminMap[$ar['national_code']][] = [
                'type' => 'admin_' . $ar['level'],
                'label' => ($adminLabel[$ar['level']] ?? '')
                         . ($loc ? ' (' . implode(' / ', $loc) . ')' : ''),
                'level' => $ar['level'],
                'province_code' => $ar['province_code'],
                'region_code' => $ar['region_code'],
                'province_name' => $ar['province_name'] ?? '',
                'region_name' => $ar['region_name'] ?? '',
            ];
        }

        foreach ($users as &$user) {
            $user['is_admin'] = (bool)$user['is_admin'];
            $nc = $user['national_code'];
            $roles = [];
            if ($user['is_admin']) $roles[] = ['type' => 'superadmin', 'label' => 'سوپر ادمین'];
            if (isset($adminMap[$nc])) $roles = array_merge($roles, $adminMap[$nc]);
            if (isset($pmMap[$nc])) $roles = array_merge($roles, $pmMap[$nc]);
            if (isset($soMap[$nc])) $roles = array_merge($roles, $soMap[$nc]);
            if (empty($roles)) $roles[] = ['type' => 'user', 'label' => 'کاربر عادی'];
            $user['roles'] = $roles;
        }
        unset($user);
        jsonResponse(['status' => true, 'data' => $users, 'limit' => $limit,
                      'has_more' => count($users) === $limit]);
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