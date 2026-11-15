<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

class SystemController {

    // GET /System/GetList
    public function getList() {
        requireMethod('GET');

        $stmt = getDB()->prepare("
            SELECT code, name, gateway,
                   manager_nc_region, manager_nc_province, manager_nc_headquarter
            FROM systems
            WHERE is_active = 1
            ORDER BY name
        ");
        $stmt->execute();

        jsonResponse([
            'status' => true,
            'data'   => $stmt->fetchAll(),
        ]);
    }

    // GET /System/GetRoles?system_code=SYS001&access_zone=region
    public function getRoles() {
        requireMethod('GET');

        $systemCode = trim(getQueryParam('system_code', ''));
        if (!$systemCode)
            errorResponse('کد سامانه الزامی است');

        $user = requireAuth();
        $zone = trim((string)getQueryParam('access_zone', ''));
        // Do not let callers obtain role options from a higher organizational level.
        if ($zone === '') {
            $allowed = getAllowedRequestZones($user);
            $zone = $allowed[0] ?? '';
            if ($zone === '') errorResponse('سطح سازمانی شما قابل تشخیص نیست', 403);
        }
        requireAllowedRequestZone($user, $zone);
        $zoneMap = ['headquarter' => 1, 'province' => 2, 'region' => 3];

        if ($zone && isset($zoneMap[$zone])) {
            $typeId = $zoneMap[$zone];
            $stmt   = getDB()->prepare("
                SELECT role_name
                FROM system_roles
                WHERE system_code = :sc AND is_active = 1
                  AND (UserType_Id IS NULL OR UserType_Id = :type)
                ORDER BY id
            ");
            $stmt->execute([':sc' => $systemCode, ':type' => $typeId]);
        } else {
            $stmt = getDB()->prepare("
                SELECT role_name
                FROM system_roles
                WHERE system_code = :sc AND is_active = 1
                ORDER BY id
            ");
            $stmt->execute([':sc' => $systemCode]);
        }

        jsonResponse([
            'status' => true,
            'data'   => array_column($stmt->fetchAll(), 'role_name'),
        ]);
    }

    /**
     * POST /System/SetManagers
     * body: { system_code, manager_nc_region, manager_nc_province, manager_nc_headquarter }
     * ثبت یا بروزرسانی کدملی مدیران پروژه برای یک سامانه
     */
    public function setManagers() {
        requireMethod('POST');
        requireAdmin();

        $body       = getRequestBody();
        $systemCode = trim($body['system_code'] ?? '');
        if (!$systemCode)
            errorResponse('کد سامانه الزامی است');

        $ncRegion      = trim($body['manager_nc_region']      ?? '') ?: null;
        $ncProvince    = trim($body['manager_nc_province']    ?? '') ?: null;
        $ncHeadquarter = trim($body['manager_nc_headquarter'] ?? '') ?: null;

        foreach ([$ncRegion, $ncProvince, $ncHeadquarter] as $nc) {
            if ($nc !== null && !preg_match('/^\d{10}$/', $nc))
                errorResponse('کدملی باید ۱۰ رقم باشد');
        }

        $db   = getDB();
        $stmt = $db->prepare("SELECT id FROM systems WHERE code = :code");
        $stmt->execute([':code' => $systemCode]);
        if (!$stmt->fetch())
            errorResponse('سامانه یافت نشد', 404);

        $db->prepare("
            UPDATE systems SET
                manager_nc_region      = :reg,
                manager_nc_province    = :prov,
                manager_nc_headquarter = :hq
            WHERE code = :code
        ")->execute([
            ':reg'  => $ncRegion,
            ':prov' => $ncProvince,
            ':hq'   => $ncHeadquarter,
            ':code' => $systemCode,
        ]);

        jsonResponse(['status' => true, 'message' => 'مدیران پروژه با موفقیت ثبت شدند']);
    }

    /**
     * GET /System/GetProjectManager?system_code=SYS001&zone=region
     * کدملی مدیر پروژه برای یک سامانه و حوزه مشخص
     * zone: region | province | headquarter
     */
    public function getProjectManager() {
        requireMethod('GET');

        $systemCode = trim(getQueryParam('system_code', ''));
        $zone       = trim(getQueryParam('zone', ''));

        if (!$systemCode || !$zone)
            errorResponse('کد سامانه و حوزه الزامی است');

        $allowed = ['region' => 'manager_nc_region', 'province' => 'manager_nc_province', 'headquarter' => 'manager_nc_headquarter'];
        if (!isset($allowed[$zone]))
            errorResponse('حوزه باید یکی از region، province یا headquarter باشد');

        $col  = $allowed[$zone];
        $db   = getDB();

        $stmt = $db->prepare("SELECT {$col} AS manager_nc FROM systems WHERE code = :code AND is_active = 1");
        $stmt->execute([':code' => $systemCode]);
        $sys = $stmt->fetch();

        if (!$sys || !$sys['manager_nc']) {
            jsonResponse(['status' => true, 'manager' => null]);
            return;
        }

        $stmt = $db->prepare("
            SELECT national_code,
                   CONCAT(first_name, ' ', last_name) AS full_name,
                   position
            FROM users
            WHERE national_code = :nc
            LIMIT 1
        ");
        $stmt->execute([':nc' => $sys['manager_nc']]);
        $manager = $stmt->fetch();

        jsonResponse([
            'status'  => true,
            'manager' => $manager ?: null,
        ]);
    }

    // GET /System/AdminGetAll — لیست همه سامانه‌ها با تعداد درخواست (همه ادمین‌ها برای تخصیص PM)
    public function adminGetAll() {
        requireMethod('GET');
        requireAnyAdmin();

        $stmt = getDB()->prepare("
            SELECT s.id, s.code, s.name, s.gateway, s.is_active,
                   COUNT(ar.id) AS request_count
            FROM systems s
            LEFT JOIN access_requests ar ON ar.system_code = s.code
            GROUP BY s.id
            ORDER BY s.name
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) $r['request_count'] = (int)$r['request_count'];
        jsonResponse(['status' => true, 'data' => $rows]);
    }

    // POST /System/AdminAdd — افزودن سامانه (فقط ادمین)
    public function adminAdd() {
        requireMethod('POST');
        requireAdmin();

        $b       = getRequestBody();
        $code    = trim($b['code']    ?? '');
        $name    = trim($b['name']    ?? '');
        $gateway = trim($b['gateway'] ?? '');

        if (!$code) errorResponse('کد سامانه الزامی است');
        if (!$name) errorResponse('نام سامانه الزامی است');
        if (strlen($code) > 20) errorResponse('کد سامانه حداکثر ۲۰ کاراکتر');

        $db = getDB();

        $chk = $db->prepare("SELECT id FROM systems WHERE code = :code LIMIT 1");
        $chk->execute([':code' => $code]);
        if ($chk->fetch()) errorResponse('کد سامانه تکراری است');

        $db->prepare("INSERT INTO systems (code, name, gateway, is_active) VALUES (:code, :name, :gateway, 1)")
           ->execute([':code' => $code, ':name' => $name, ':gateway' => $gateway]);

        $id = (int)$db->lastInsertId();
        jsonResponse(['status' => true, 'data' => [
            'id' => $id, 'code' => $code, 'name' => $name,
            'gateway' => $gateway, 'is_active' => 1, 'request_count' => 0,
        ]]);
    }

    // POST /System/AdminUpdate - edit system metadata (server snapshot parity)
    public function adminUpdate() {
        requireMethod('POST');
        requireAdmin();
        $b = getRequestBody();
        $id = (int)($b['id'] ?? 0);
        $name = trim($b['name'] ?? '');
        $gateway = trim($b['gateway'] ?? '');
        if (!$id) errorResponse('شناسه سامانه الزامی است');
        if (!$name) errorResponse('نام سامانه الزامی است');
        $db = getDB();
        $stmt = $db->prepare('SELECT id FROM systems WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) errorResponse('سامانه یافت نشد', 404);
        $db->prepare('UPDATE systems SET name = :name, gateway = :gateway WHERE id = :id')
           ->execute([':name' => $name, ':gateway' => $gateway, ':id' => $id]);
        $stmt = $db->prepare("SELECT s.id, s.code, s.name, s.gateway, s.is_active,
                   COUNT(ar.id) AS request_count FROM systems s
                   LEFT JOIN access_requests ar ON ar.system_code = s.code
                   WHERE s.id = :id GROUP BY s.id");
        $stmt->execute([':id' => $id]);
        $system = $stmt->fetch();
        $system['request_count'] = (int)$system['request_count'];
        jsonResponse(['status' => true, 'data' => $system]);
    }

    // POST /System/AdminToggle — تغییر وضعیت فعال/غیرفعال سامانه (فقط ادمین)
    public function adminToggle() {
        requireMethod('POST');
        requireAdmin();

        $b      = getRequestBody();
        $id     = (int)($b['id']        ?? 0);
        $active = (int)($b['is_active'] ?? 0) ? 1 : 0;
        if (!$id) errorResponse('شناسه سامانه الزامی است');

        $db = getDB();
        $stmt = $db->prepare("SELECT id FROM systems WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        if (!$stmt->fetch()) errorResponse('سامانه یافت نشد', 404);

        $db->prepare("UPDATE systems SET is_active = :active WHERE id = :id")
           ->execute([':active' => $active, ':id' => $id]);

        jsonResponse(['status' => true, 'is_active' => $active]);
    }

    // POST /System/AdminDelete — حذف سامانه فقط اگر درخواستی نداشته باشد (فقط ادمین)
    public function adminDelete() {
        requireMethod('POST');
        requireAdmin();

        $b  = getRequestBody();
        $id = (int)($b['id'] ?? 0);
        if (!$id) errorResponse('شناسه سامانه الزامی است');

        $db = getDB();

        $stmt = $db->prepare("SELECT code, name FROM systems WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $sys = $stmt->fetch();
        if (!$sys) errorResponse('سامانه یافت نشد', 404);

        $stmt = $db->prepare("SELECT COUNT(*) FROM access_requests WHERE system_code = :code");
        $stmt->execute([':code' => $sys['code']]);
        $count = (int)$stmt->fetchColumn();

        if ($count > 0)
            errorResponse("سامانه «{$sys['name']}» دارای {$count} درخواست ثبت‌شده است و قابل حذف نیست");

        $db->prepare("DELETE FROM systems WHERE id = :id")->execute([':id' => $id]);
        jsonResponse(['status' => true, 'message' => 'سامانه حذف شد']);
    }
}
