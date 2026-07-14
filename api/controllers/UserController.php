<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

class UserController {

    private function getZoneName(PDO $db, string $code): string {
        if (!$code) return '';
        $stmt = $db->prepare("SELECT name FROM zones WHERE code = :code LIMIT 1");
        $stmt->execute([':code' => $code]);
        $row = $stmt->fetch();
        return $row ? $row['name'] : '';
    }

    /**
     * GET /User/SSOLogin?code=<oauth_code>
     * کد OAuth را به my1.medu.ir می‌فرسته، اطلاعات کاربر می‌گیره، upsert می‌کنه و توکن برمی‌گردونه
     */
    public function ssoLogin() {
        requireMethod('GET');

        $code = trim(getQueryParam('code', ''));
        if (!$code)
            errorResponse('کد SSO الزامی است');

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL            => 'https://my1.medu.ir/api/sso/UserInfo',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CUSTOMREQUEST  => 'POST',
            CURLOPT_POSTFIELDS     => '',
            CURLOPT_HTTPHEADER     => [
                'code: ' . $code,
                'Authorization: Basic MTExOjIyMg==',
                'Content-Length: 0'
            ],
        ]);
        $response = curl_exec($curl);
        curl_close($curl);

        if ($response === false)
            errorResponse('خطا در ارتباط با سرور SSO', 500);

        $result = json_decode($response, true);
        if (!$result || ($result['resultCode'] ?? 0) != 200)
            errorResponse($result['data'] ?? 'خطا در احراز هویت SSO', 401);

        $data          = $result['data'];
        $nationalCode  = (string)($data['nationalID']    ?? '');
        $firstName     = trim($data['firstName']         ?? '');
        $lastName      = trim($data['lastName']          ?? '');
        $position      = trim($data['orgPositionDesc']   ?? '');
        $personnelCode = (string)($data['personnelCode'] ?? '');
        $mobile        = trim($data['mobile']            ?? '');
        $regionId      = (string)($data['regionId']      ?? '');

        if (!$nationalCode)
            errorResponse('کد ملی از سرور SSO دریافت نشد', 500);

        // استخراج province_code و region_code از regionId
        $regionCode   = $regionId;
        $provinceCode = (strlen($regionId) >= 2) ? (substr($regionId, 0, -2) . '00') : '';

        $token = bin2hex(random_bytes(32));
        $db    = getDB();

        $stmt = $db->prepare("SELECT id, is_admin FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nationalCode]);
        $existing = $stmt->fetch();

        if ($existing) {
            $db->prepare("
                UPDATE users SET
                    first_name = :fn, last_name = :ln, position = :pos,
                    personnel_code = :pc, mobile = :mob,
                    province_code = :pcode, region_code = :rcode,
                    token = :token, last_login = NOW()
                WHERE national_code = :nc
            ")->execute([
                ':fn'    => $firstName,    ':ln'    => $lastName,
                ':pos'   => $position,     ':pc'    => $personnelCode,
                ':mob'   => $mobile,       ':pcode' => $provinceCode,
                ':rcode' => $regionCode,   ':token' => $token,
                ':nc'    => $nationalCode,
            ]);
            $userId  = (int)$existing['id'];
            $isAdmin = (bool)$existing['is_admin'];
        } else {
            $db->prepare("
                INSERT INTO users
                    (national_code, first_name, last_name, position, personnel_code,
                     mobile, province_code, region_code, token, last_login)
                VALUES
                    (:nc, :fn, :ln, :pos, :pc, :mob, :pcode, :rcode, :token, NOW())
            ")->execute([
                ':nc'    => $nationalCode, ':fn'    => $firstName,
                ':ln'    => $lastName,     ':pos'   => $position,
                ':pc'    => $personnelCode,':mob'   => $mobile,
                ':pcode' => $provinceCode, ':rcode' => $regionCode,
                ':token' => $token,
            ]);
            $userId  = (int)$db->lastInsertId();
            $isAdmin = false;
        }

        $aStmt = $db->prepare("SELECT COUNT(*) FROM admin_assignments WHERE national_code = :nc");
        $aStmt->execute([':nc' => $nationalCode]);
        $isAnyAdmin = $isAdmin || ((int)$aStmt->fetchColumn() > 0);

        $provinceName = $this->getZoneName($db, $provinceCode);
        $regionName   = $this->getZoneName($db, $regionCode);

        jsonResponse([
            'status'       => true,
            'token'        => $token,
            'is_any_admin' => $isAnyAdmin,
            'user'         => [
                'id'             => $userId,
                'national_code'  => $nationalCode,
                'first_name'     => $firstName,
                'last_name'      => $lastName,
                'full_name'      => trim($firstName . ' ' . $lastName),
                'position'       => $position,
                'personnel_code' => $personnelCode,
                'mobile'         => $mobile,
                'province_code'  => $provinceCode,
                'region_code'    => $regionCode,
                'province_name'  => $provinceName,
                'region_name'    => $regionName,
                'is_admin'       => $isAdmin,
                'is_any_admin'   => $isAnyAdmin,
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
        $db   = getDB();

        $provinceCode = $user['province_code'] ?? '';
        $regionCode   = $user['region_code']   ?? '';

        $unitDes = '';
        if (!empty($user['personnel_code'])) {
            $unitDes = self::fetchUnitDes((string)$user['personnel_code']);
        }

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
                'province_code'  => $provinceCode,
                'region_code'    => $regionCode,
                'province_name'  => $this->getZoneName($db, $provinceCode),
                'region_name'    => $this->getZoneName($db, $regionCode),
                'mobile'         => $user['mobile'],
                'is_admin'       => (bool)$user['is_admin'],
                'unit_des'       => $unitDes,
            ],
        ]);
    }

    private static function fetchUnitDes(string $personnelCode): string {
        try {
            $ch = curl_init('http://192.168.0.113:5100/api/hokm/SignificationList');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode(['empId' => $personnelCode]),
                CURLOPT_HTTPHEADER     => [
                    'token: 994a3744-30be-4d3f-b964-8f115a1abd80',
                    'Content-Type: application/json',
                ],
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_CONNECTTIMEOUT => 3,
            ]);
            $res  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code !== 200 || !$res) return '';
            $data = json_decode($res, true);
            if (!is_array($data) || empty($data[0]['UnitDes'])) return '';
            return (string)$data[0]['UnitDes'];
        } catch (Throwable $e) {
            return '';
        }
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
