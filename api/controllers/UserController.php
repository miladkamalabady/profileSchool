<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

class UserController {

    /**
     * POST /User/SSOLogin
     * body: { national_code, first_name, last_name, position, personnel_code, province_code, region_code, mobile }
     * اگر کاربر وجود داشت اطلاعاتش به‌روز می‌شه، وگرنه ثبت می‌شه
     * در هر صورت توکن جدید برمی‌گرده
     */
    public function ssoLogin() {
        requireMethod('POST');

        $body = getRequestBody();

        $nationalCode   = trim($body['national_code']   ?? '');
        $firstName      = trim($body['first_name']      ?? '');
        $lastName       = trim($body['last_name']       ?? '');
        $position       = trim($body['position']        ?? '');
        $personnelCode  = trim($body['personnel_code']  ?? '');
        $provinceCode   = trim($body['province_code']   ?? '');
        $regionCode     = trim($body['region_code']     ?? '');
        $mobile         = trim($body['mobile']          ?? '');

        if (!$nationalCode || !$firstName || !$lastName)
            errorResponse('کدملی، نام و نام خانوادگی الزامی است');

        if (!preg_match('/^\d{10}$/', $nationalCode))
            errorResponse('کدملی باید ۱۰ رقم باشد');

        $token = bin2hex(random_bytes(32));
        $db    = getDB();

        $stmt = $db->prepare("SELECT id FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nationalCode]);
        $existing = $stmt->fetch();

        if ($existing) {
            $db->prepare("
                UPDATE users SET
                    first_name = :fn, last_name = :ln, position = :pos,
                    personnel_code = :pc, province_code = :pcode, region_code = :rcode,
                    mobile = :mob, token = :token, last_login = NOW()
                WHERE national_code = :nc
            ")->execute([
                ':fn'    => $firstName,  ':ln'    => $lastName,
                ':pos'   => $position,   ':pc'    => $personnelCode,
                ':pcode' => $provinceCode, ':rcode' => $regionCode,
                ':mob'   => $mobile,     ':token' => $token,
                ':nc'    => $nationalCode,
            ]);
            $userId = $existing['id'];
        } else {
            $db->prepare("
                INSERT INTO users
                    (national_code, first_name, last_name, position, personnel_code,
                     province_code, region_code, mobile, token, last_login)
                VALUES
                    (:nc, :fn, :ln, :pos, :pc, :pcode, :rcode, :mob, :token, NOW())
            ")->execute([
                ':nc'    => $nationalCode, ':fn'    => $firstName,
                ':ln'    => $lastName,     ':pos'   => $position,
                ':pc'    => $personnelCode,':pcode' => $provinceCode,
                ':rcode' => $regionCode,   ':mob'   => $mobile,
                ':token' => $token,
            ]);
            $userId = (int)$db->lastInsertId();
        }

        jsonResponse([
            'status' => true,
            'token'  => $token,
            'user'   => [
                'id'            => $userId,
                'national_code' => $nationalCode,
                'first_name'    => $firstName,
                'last_name'     => $lastName,
                'full_name'     => $firstName . ' ' . $lastName,
                'position'      => $position,
                'personnel_code'=> $personnelCode,
                'province_code' => $provinceCode,
                'region_code'   => $regionCode,
                'mobile'        => $mobile,
            ],
        ]);
    }

    /**
     * GET /User/Me
     * Header: Authorization: Bearer <token>
     */
    public function me() {
        requireMethod('GET');
        $user = requireAuth();

        jsonResponse([
            'status' => true,
            'user'   => [
                'id'             => (int)$user['id'],
                'national_code'  => $user['national_code'],
                'first_name'     => $user['first_name'],
                'last_name'      => $user['last_name'],
                'full_name'      => $user['first_name'] . ' ' . $user['last_name'],
                'position'       => $user['position'],
                'personnel_code' => $user['personnel_code'],
                'province_code'  => $user['province_code'] ?? '',
                'region_code'    => $user['region_code']   ?? '',
                'mobile'         => $user['mobile'],
                'is_admin'       => (bool)$user['is_admin'],
            ],
        ]);
    }

    /**
     * GET /User/GetByNationalCode?national_code=xxx
     * کاربر را از دیتابیس herasat بر اساس کدملی برمی‌گرداند و توکن جدید صادر می‌کند
     */
    public function getByNationalCode() {
        requireMethod('GET');

        $nationalCode = trim(getQueryParam('national_code', ''));
        if (!$nationalCode)
            errorResponse('کد ملی الزامی است');

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nationalCode]);
        $user = $stmt->fetch();

        if (!$user)
            errorResponse('کاربر با این کد ملی یافت نشد', 404);

        $token = bin2hex(random_bytes(32));
        $db->prepare("UPDATE users SET token = :token, last_login = NOW() WHERE national_code = :nc")
           ->execute([':token' => $token, ':nc' => $nationalCode]);

        // بررسی نقش ادمین: سوپر ادمین یا ادمین استان/منطقه
        $aStmt = $db->prepare("SELECT COUNT(*) FROM admin_assignments WHERE national_code = :nc");
        $aStmt->execute([':nc' => $nationalCode]);
        $isAnyAdmin = (bool)$user['is_admin'] || ((int)$aStmt->fetchColumn() > 0);

        jsonResponse([
            'status'       => true,
            'token'        => $token,
            'is_any_admin' => $isAnyAdmin,
            'user'         => [
                'id'             => (int)$user['id'],
                'national_code'  => $user['national_code'],
                'first_name'     => $user['first_name'],
                'last_name'      => $user['last_name'],
                'full_name'      => $user['first_name'] . ' ' . $user['last_name'],
                'position'       => $user['position'],
                'personnel_code' => $user['personnel_code'],
                'province_code'  => $user['province_code'] ?? '',
                'region_code'    => $user['region_code']   ?? '',
                'mobile'         => $user['mobile'],
                'is_admin'       => (bool)$user['is_admin'],
                'is_any_admin'   => $isAnyAdmin,
            ],
        ]);
    }

    /**
     * GET /User/GetInfo?national_code=xxx
     * اطلاعات کاربر را برمی‌گرداند بدون صدور توکن جدید (برای جستجوی مدیر)
     */
    public function getInfo() {
        requireMethod('GET');

        $nationalCode = trim(getQueryParam('national_code', ''));
        if (!$nationalCode)
            errorResponse('کد ملی الزامی است');

        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nationalCode]);
        $user = $stmt->fetch();

        if (!$user)
            errorResponse('کاربر با این کد ملی یافت نشد', 404);

        jsonResponse([
            'status' => true,
            'user'   => [
                'id'             => (int)$user['id'],
                'national_code'  => $user['national_code'],
                'first_name'     => $user['first_name'],
                'last_name'      => $user['last_name'],
                'full_name'      => $user['first_name'] . ' ' . $user['last_name'],
                'position'       => $user['position'],
                'personnel_code' => $user['personnel_code'],
                'mobile'         => $user['mobile'],
            ],
        ]);
    }

    /**
     * GET /User/GetManager?national_code=xxx
     * مدیر بالادستی کاربر را از جدول user_managers برمی‌گرداند
     */
    public function getManager() {
        requireMethod('GET');

        $nationalCode = trim(getQueryParam('national_code', ''));
        if (!$nationalCode)
            errorResponse('کد ملی الزامی است');

        $db = getDB();

        // کدملی مدیر را از جدول نگاشت پیدا کن
        $stmt = $db->prepare("
            SELECT manager_national_code
            FROM user_managers
            WHERE national_code = :nc
            LIMIT 1
        ");
        $stmt->execute([':nc' => $nationalCode]);
        $row = $stmt->fetch();

        if (!$row) {
            jsonResponse(['status' => true, 'manager' => null]);
            return;
        }

        // اطلاعات مدیر را از جدول users بگیر
        $stmt = $db->prepare("
            SELECT national_code,
                   CONCAT(first_name, ' ', last_name) AS full_name,
                   position
            FROM users
            WHERE national_code = :mnc
            LIMIT 1
        ");
        $stmt->execute([':mnc' => $row['manager_national_code']]);
        $manager = $stmt->fetch();

        jsonResponse([
            'status'  => true,
            'manager' => $manager ?: null,
        ]);
    }

    /**
     * POST /User/SetManager
     * body: { national_code, manager_national_code }
     * ثبت یا بروزرسانی مدیر بالادستی یک کاربر
     */
    public function setManager() {
        requireMethod('POST');

        $body                = getRequestBody();
        $nationalCode        = trim($body['national_code']         ?? '');
        $managerNationalCode = trim($body['manager_national_code'] ?? '');

        if (!$nationalCode || !$managerNationalCode)
            errorResponse('کدملی کاربر و کدملی مدیر الزامی است');

        if (!preg_match('/^\d{10}$/', $nationalCode) || !preg_match('/^\d{10}$/', $managerNationalCode))
            errorResponse('کدملی باید ۱۰ رقم باشد');

        $db = getDB();

        $db->prepare("
            INSERT INTO user_managers (national_code, manager_national_code)
            VALUES (:nc, :mnc)
            ON DUPLICATE KEY UPDATE manager_national_code = :mnc2
        ")->execute([
            ':nc'   => $nationalCode,
            ':mnc'  => $managerNationalCode,
            ':mnc2' => $managerNationalCode,
        ]);

        jsonResponse(['status' => true, 'message' => 'مدیر بالادستی با موفقیت ثبت شد']);
    }

    /**
     * POST /User/Logout
     */
    public function logout() {
        requireMethod('POST');
        $token = getBearerToken();
        if ($token) {
            getDB()->prepare("UPDATE users SET token = NULL WHERE token = :token")
                   ->execute([':token' => $token]);
        }
        jsonResponse(['status' => true]);
    }
}
