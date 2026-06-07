<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

class AdminController {

    // GET /Admin/GetAllUsers
    public function getAllUsers() {
        requireMethod('GET');
        requireAdmin();

        $db = getDB();

        $stmt = $db->prepare("
            SELECT id, national_code,
                   CONCAT(first_name, ' ', last_name) AS full_name,
                   first_name, last_name, position, personnel_code,
                   province, region, mobile, is_admin, last_login
            FROM users
            ORDER BY last_name, first_name
        ");
        $stmt->execute();
        $users = $stmt->fetchAll();

        // مدیران پروژه از جدول systems
        $pmRows = $db->query("
            SELECT code AS system_code, name AS system_name,
                   manager_nc_region      AS nc_region,
                   manager_nc_province    AS nc_province,
                   manager_nc_headquarter AS nc_hq
            FROM systems
            WHERE manager_nc_region IS NOT NULL
               OR manager_nc_province IS NOT NULL
               OR manager_nc_headquarter IS NOT NULL
        ")->fetchAll();

        $pmMap = [];
        $zoneLabel = ['nc_region' => 'منطقه', 'nc_province' => 'استان', 'nc_hq' => 'ستاد'];
        $zoneKey   = ['nc_region' => 'region',  'nc_province' => 'province',  'nc_hq' => 'headquarter'];
        foreach ($pmRows as $s) {
            foreach ($zoneLabel as $col => $label) {
                if ($s[$col]) {
                    $pmMap[$s[$col]][] = ['label' => 'مدیر پروژه ' . $label, 'zone' => $zoneKey[$col], 'system' => $s['system_name'], 'system_code' => $s['system_code']];
                }
            }
        }

        // مسئولین حراست از جدول security_officers
        $soMap = [];
        $soRows = $db->query("SELECT national_code, zone_type, province, region FROM security_officers")->fetchAll();
        $soLabel = ['region' => 'منطقه', 'province' => 'استان', 'headquarter' => 'ستاد'];
        foreach ($soRows as $so) {
            $loc   = array_filter([$so['province'], $so['region']]);
            $label = 'مسئول حراست ' . ($soLabel[$so['zone_type']] ?? $so['zone_type'])
                   . ($loc ? ' (' . implode(' / ', $loc) . ')' : '');
            $soMap[$so['national_code']][] = [
                'label'    => $label,
                'zone'     => $so['zone_type'],
                'province' => $so['province'] ?? '',
                'region'   => $so['region']   ?? '',
            ];
        }

        foreach ($users as &$r) {
            $r['is_admin'] = (bool)$r['is_admin'];
            $nc = $r['national_code'];
            $roles = [];
            if ($r['is_admin'])       $roles[] = ['type' => 'admin',          'label' => 'ادمین سامانه'];
            if (isset($pmMap[$nc]))   $roles = array_merge($roles, array_map(fn($x) => array_merge($x, ['type' => 'project_manager']), $pmMap[$nc]));
            if (isset($soMap[$nc]))   $roles = array_merge($roles, array_map(fn($x) => array_merge($x, ['type' => 'security']),        $soMap[$nc]));
            if (empty($roles))        $roles[] = ['type' => 'user', 'label' => 'کاربر عادی'];
            $r['roles'] = $roles;
        }

        jsonResponse(['status' => true, 'data' => $users]);
    }

    // GET /Admin/GetAllRequests
    public function getAllRequests() {
        requireMethod('GET');
        requireAdmin();

        $db = getDB();

        $stmt = $db->prepare("
            SELECT ar.*,
                   CONCAT(u.first_name, ' ', u.last_name) AS user_full_name,
                   s.name AS system_name,
                   s.manager_nc_region      AS sys_mgr_region,
                   s.manager_nc_province    AS sys_mgr_province,
                   s.manager_nc_headquarter AS sys_mgr_hq
            FROM access_requests ar
            LEFT JOIN users u ON u.national_code = ar.requester_national_code
            LEFT JOIN systems s ON s.code = ar.system_code
            ORDER BY ar.created_at DESC
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll();

        // برای هر درخواست در انتظار، تعیین اینکه الان در کارتابل چه کسی است
        foreach ($rows as &$r) {
            $r['inbox_holder_nc']   = null;
            $r['inbox_holder_name'] = null;
            $r['inbox_step_label']  = null;

            if ($r['status'] !== 'pending') continue;

            $step = (int)$r['current_step'];
            $zone = $r['access_zone'] ?? '';

            if ($step === 0) {
                // مدیر بالادستی
                $mnc = $r['manager_national_code'] ?? null;
                if ($mnc) {
                    $um = $db->prepare("SELECT CONCAT(first_name,' ',last_name) AS fn FROM users WHERE national_code=:nc LIMIT 1");
                    $um->execute([':nc' => $mnc]);
                    $ur = $um->fetch();
                    $r['inbox_holder_nc']   = $mnc;
                    $r['inbox_holder_name'] = $ur ? $ur['fn'] : $mnc;
                    $r['inbox_step_label']  = 'مدیر بالادستی';
                }
            } elseif ($step === 1) {
                // مدیر پروژه
                $colMap = ['region' => 'sys_mgr_region', 'province' => 'sys_mgr_province', 'headquarter' => 'sys_mgr_hq'];
                $zoneLabels = ['region' => 'منطقه', 'province' => 'استان', 'headquarter' => 'ستاد'];
                $col = $colMap[$zone] ?? null;
                $mnc = $col ? ($r[$col] ?? null) : null;
                if ($mnc) {
                    $um = $db->prepare("SELECT CONCAT(first_name,' ',last_name) AS fn FROM users WHERE national_code=:nc LIMIT 1");
                    $um->execute([':nc' => $mnc]);
                    $ur = $um->fetch();
                    $r['inbox_holder_nc']   = $mnc;
                    $r['inbox_holder_name'] = $ur ? $ur['fn'] : $mnc;
                    $r['inbox_step_label']  = 'مدیر پروژه ' . ($zoneLabels[$zone] ?? $zone);
                }
            } elseif ($step === 2) {
                // مسئول حراست — با در نظر گرفتن استان/منطقه
                $reqProv = $r['requester_province'] ?? '';
                $reqReg  = $r['requester_region']   ?? '';
                $so = $db->prepare("
                    SELECT so.national_code, so.province, so.region,
                           CONCAT(u.first_name,' ',u.last_name) AS fn
                    FROM security_officers so
                    LEFT JOIN users u ON u.national_code = so.national_code
                    WHERE so.zone_type = :zone
                      AND (so.province = '' OR so.province = :prov)
                      AND (so.region   = '' OR so.region   = :reg)
                    ORDER BY LENGTH(so.province) DESC, LENGTH(so.region) DESC
                    LIMIT 1
                ");
                $so->execute([':zone' => $zone, ':prov' => $reqProv, ':reg' => $reqReg]);
                $sr = $so->fetch();
                if ($sr) {
                    $r['inbox_holder_nc']   = $sr['national_code'];
                    $r['inbox_holder_name'] = $sr['fn'] ?: $sr['national_code'];
                    $r['inbox_step_label']  = 'مسئول حراست';
                }
            }

            // پاک‌سازی فیلدهای کمکی سیستم
            unset($r['sys_mgr_region'], $r['sys_mgr_province'], $r['sys_mgr_hq']);
        }

        jsonResponse(['status' => true, 'data' => $rows]);
    }

    // GET /Admin/GetRequestDetail?id=xxx
    public function getRequestDetail() {
        requireMethod('GET');
        requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        if (!$id) errorResponse('شناسه درخواست الزامی است');

        $db = getDB();

        $stmt = $db->prepare("
            SELECT ar.*,
                   CONCAT(u.first_name, ' ', u.last_name) AS user_full_name,
                   COALESCE(NULLIF(ar.requester_position,''), u.position) AS requester_position_resolved,
                   s.name AS system_name
            FROM access_requests ar
            LEFT JOIN users u ON u.national_code = ar.requester_national_code
            LEFT JOIN systems s ON s.code = ar.system_code
            WHERE ar.id = :id LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) $row['requester_position'] = $row['requester_position_resolved'] ?? $row['requester_position'];
        if (!$row) errorResponse('درخواست یافت نشد', 404);

        $hStmt = $db->prepare("
            SELECT step, role_name, approver_national_code, approver_name,
                   action, comment, created_at
            FROM access_request_history
            WHERE request_id = :id
            ORDER BY created_at ASC
        ");
        $hStmt->execute([':id' => $id]);

        jsonResponse([
            'status'  => true,
            'data'    => $row,
            'history' => $hStmt->fetchAll(),
        ]);
    }

    // GET /Admin/GetAllRoles
    public function getAllRoles() {
        requireMethod('GET');
        requireAdmin();

        $stmt = getDB()->prepare("
            SELECT sr.id, sr.system_code, s.name AS system_name,
                   sr.role_name, sr.is_active
            FROM system_roles sr
            LEFT JOIN systems s ON s.code = sr.system_code
            ORDER BY s.name, sr.role_name
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) $r['is_active'] = (bool)$r['is_active'];
        jsonResponse(['status' => true, 'data' => $rows]);
    }

    // POST /Admin/CreateRole
    public function createRole() {
        requireMethod('POST');
        requireAdmin();

        $b          = getRequestBody();
        $systemCode = trim($b['system_code'] ?? $b['systemCode'] ?? '');
        $systemId   = (int)($b['systemId'] ?? 0);
        $roleName   = trim($b['name'] ?? $b['role_name'] ?? '');

        if (!$roleName) errorResponse('نام نقش الزامی است');

        $db = getDB();
        if (!$systemCode && $systemId) {
            $s = $db->prepare("SELECT code FROM systems WHERE id = :id LIMIT 1");
            $s->execute([':id' => $systemId]);
            $sys = $s->fetch();
            if ($sys) $systemCode = $sys['code'];
        }
        if (!$systemCode) errorResponse('کد سامانه الزامی است');

        $db->prepare("INSERT INTO system_roles (system_code, role_name, is_active) VALUES (:code, :name, 1)")
           ->execute([':code' => $systemCode, ':name' => $roleName]);
        $id = (int)$db->lastInsertId();

        jsonResponse(['status' => true, 'data' => [
            'id'          => $id,
            'system_code' => $systemCode,
            'role_name'   => $roleName,
            'is_active'   => true,
        ]]);
    }

    // PUT /Admin/UpdateRole/:id
    public function updateRole(int $id) {
        requireAdmin();

        $b        = getRequestBody();
        $roleName = trim($b['name'] ?? $b['role_name'] ?? '');
        if (!$roleName) errorResponse('نام نقش الزامی است');

        getDB()->prepare("UPDATE system_roles SET role_name = :name WHERE id = :id")
               ->execute([':name' => $roleName, ':id' => $id]);

        jsonResponse(['status' => true, 'message' => 'نقش به‌روز شد']);
    }

    // DELETE /Admin/DeleteRole/:id
    public function deleteRole(int $id) {
        requireAdmin();

        getDB()->prepare("DELETE FROM system_roles WHERE id = :id")
               ->execute([':id' => $id]);

        jsonResponse(['status' => true, 'message' => 'نقش حذف شد']);
    }

    // POST /Admin/SetProjectManager  body:{national_code, system_code, zone_type}
    public function setProjectManager() {
        requireMethod('POST');
        requireAdmin();

        $b    = getRequestBody();
        $nc   = trim($b['national_code'] ?? '');
        $code = trim($b['system_code']   ?? '');
        $zone = trim($b['zone_type']     ?? '');

        $colMap = ['region' => 'manager_nc_region', 'province' => 'manager_nc_province', 'headquarter' => 'manager_nc_headquarter'];
        if (!isset($colMap[$zone]))              errorResponse('حوزه نامعتبر است');
        if (!$code)                              errorResponse('کد سامانه الزامی است');
        if (!preg_match('/^\d{10}$/', $nc))      errorResponse('کدملی باید ۱۰ رقم باشد');

        $col = $colMap[$zone];
        getDB()->prepare("UPDATE systems SET {$col} = :nc WHERE code = :code")
               ->execute([':nc' => $nc, ':code' => $code]);

        jsonResponse(['status' => true, 'message' => 'مدیر پروژه تنظیم شد']);
    }

    // POST /Admin/RemoveProjectManager  body:{system_code, zone_type}
    public function removeProjectManager() {
        requireMethod('POST');
        requireAdmin();

        $b    = getRequestBody();
        $code = trim($b['system_code'] ?? '');
        $zone = trim($b['zone_type']   ?? '');

        $colMap = ['region' => 'manager_nc_region', 'province' => 'manager_nc_province', 'headquarter' => 'manager_nc_headquarter'];
        if (!isset($colMap[$zone])) errorResponse('حوزه نامعتبر است');
        if (!$code)                 errorResponse('کد سامانه الزامی است');

        $col = $colMap[$zone];
        getDB()->prepare("UPDATE systems SET {$col} = NULL WHERE code = :code")
               ->execute([':code' => $code]);

        jsonResponse(['status' => true, 'message' => 'مدیر پروژه حذف شد']);
    }

    // GET /Admin/GetProvinces  — کدهایی که دو رقم آخرشان 00 است استان هستند
    public function getProvinces() {
        requireMethod('GET');
        requireAdmin();

        $stmt = getDB()->query("
            SELECT code, name FROM zones
            WHERE code LIKE '%00'
            ORDER BY name
        ");
        jsonResponse(['status' => true, 'data' => $stmt->fetchAll()]);
    }

    // GET /Admin/GetRegions?province_code=1400  — مناطق زیر یک استان
    public function getRegions() {
        requireMethod('GET');
        requireAdmin();

        $provCode = trim($_GET['province_code'] ?? '');

        if ($provCode) {
            // پیشوند استان = همه کاراکترها به جز دو رقم آخر
            $prefix = substr($provCode, 0, -2);
            $stmt   = getDB()->prepare("
                SELECT code, name FROM zones
                WHERE code NOT LIKE '%00'
                  AND code LIKE :prefix
                ORDER BY name
            ");
            $stmt->execute([':prefix' => $prefix . '%']);
        } else {
            $stmt = getDB()->query("SELECT code, name FROM zones WHERE code NOT LIKE '%00' ORDER BY name");
        }

        jsonResponse(['status' => true, 'data' => $stmt->fetchAll()]);
    }

    // POST /Admin/SetSecurityOfficer  body:{national_code, zone_type, province?, region?}
    public function setSecurityOfficer() {
        requireMethod('POST');
        requireAdmin();

        $b        = getRequestBody();
        $nc       = trim($b['national_code'] ?? '');
        $zone     = trim($b['zone_type']     ?? '');
        $province = trim($b['province']      ?? '');
        $region   = trim($b['region']        ?? '');

        if (!in_array($zone, ['region', 'province', 'headquarter'])) errorResponse('حوزه نامعتبر است');
        if ($zone === 'province' && !$province)                       errorResponse('انتخاب استان الزامی است');
        if ($zone === 'region'   && (!$province || !$region))         errorResponse('انتخاب استان و منطقه الزامی است');
        if (!preg_match('/^\d{10}$/', $nc))                          errorResponse('کدملی باید ۱۰ رقم باشد');

        getDB()->prepare("
            INSERT INTO security_officers (zone_type, province, region, national_code)
            VALUES (:zone, :prov, :reg, :nc)
            ON DUPLICATE KEY UPDATE national_code = :nc2
        ")->execute([':zone' => $zone, ':prov' => $province, ':reg' => $region, ':nc' => $nc, ':nc2' => $nc]);

        jsonResponse(['status' => true, 'message' => 'مسئول حراست تنظیم شد']);
    }

    // POST /Admin/RemoveSecurityOfficer  body:{zone_type, national_code, province?, region?}
    public function removeSecurityOfficer() {
        requireMethod('POST');
        requireAdmin();

        $b        = getRequestBody();
        $zone     = trim($b['zone_type']     ?? '');
        $nc       = trim($b['national_code'] ?? '');
        $province = trim($b['province']      ?? '');
        $region   = trim($b['region']        ?? '');

        if (!in_array($zone, ['region', 'province', 'headquarter'])) errorResponse('حوزه نامعتبر است');

        $sql    = 'DELETE FROM security_officers WHERE zone_type = :zone AND province = :prov AND region = :reg';
        $params = [':zone' => $zone, ':prov' => $province, ':reg' => $region];
        if ($nc) { $sql .= ' AND national_code = :nc'; $params[':nc'] = $nc; }

        getDB()->prepare($sql)->execute($params);

        jsonResponse(['status' => true, 'message' => 'مسئول حراست حذف شد']);
    }

    // POST /Admin/UpdateUserRoles
    public function updateUserRoles() {
        requireMethod('POST');
        requireAdmin();

        $b       = getRequestBody();
        $userId  = $b['userId'] ?? '';
        $roles   = (array)($b['roles'] ?? []);
        $isAdmin = in_array('ADMIN', $roles) ? 1 : 0;

        $db = getDB();
        // userId can be numeric id or national_code string
        if (is_numeric($userId) && strlen($userId) !== 10) {
            $db->prepare("UPDATE users SET is_admin = :ia WHERE id = :id")
               ->execute([':ia' => $isAdmin, ':id' => (int)$userId]);
        } else {
            $db->prepare("UPDATE users SET is_admin = :ia WHERE national_code = :nc")
               ->execute([':ia' => $isAdmin, ':nc' => (string)$userId]);
        }

        jsonResponse(['status' => true, 'message' => 'نقش‌های کاربر به‌روز شد']);
    }
}
