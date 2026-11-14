<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

class SecurityController {

    /**
     * GET /Security/GetOfficer?zone=region|province|headquarter
     * کدملی مسئول حراست برای حوزه مشخص
     */
    public function getOfficer() {
        requireMethod('GET');
        requireAuth();

        $zone = trim(getQueryParam('zone', ''));
        $allowed = ['region', 'province', 'headquarter'];
        if (!in_array($zone, $allowed))
            errorResponse('حوزه باید یکی از region، province یا headquarter باشد');

        $db   = getDB();
        $stmt = $db->prepare("
            SELECT national_code FROM security_officers
            WHERE zone_type = :zone LIMIT 1
        ");
        $stmt->execute([':zone' => $zone]);
        $row = $stmt->fetch();

        if (!$row) {
            jsonResponse(['status' => true, 'officer' => null]);
            return;
        }

        $stmt = $db->prepare("
            SELECT national_code,
                   CONCAT(first_name, ' ', last_name) AS full_name,
                   position
            FROM users
            WHERE national_code = :nc LIMIT 1
        ");
        $stmt->execute([':nc' => $row['national_code']]);
        $officer = $stmt->fetch();

        jsonResponse([
            'status'  => true,
            'officer' => $officer ?: null,
        ]);
    }

    /**
     * POST /Security/SetOfficer
     * body: { zone_type, national_code }
     * ثبت یا بروزرسانی مسئول حراست برای یک حوزه
     */
    public function setOfficer() {
        requireMethod('POST');
        requireAdmin();
        // Legacy endpoint cannot represent province/region scope reliably.
        // Use /Admin/SetSecurityOfficer which validates assigned admin scope.
        errorResponse('از مسیر مدیریت حراست استفاده کنید', 410);

        $body     = getRequestBody();
        $zone     = trim($body['zone_type']     ?? '');
        $nc       = trim($body['national_code'] ?? '');

        $allowed = ['region', 'province', 'headquarter'];
        if (!in_array($zone, $allowed))
            errorResponse('حوزه باید یکی از region، province یا headquarter باشد');

        if (!preg_match('/^\d{10}$/', $nc))
            errorResponse('کدملی باید ۱۰ رقم باشد');

        getDB()->prepare("
            INSERT INTO security_officers (zone_type, national_code)
            VALUES (:zone, :nc)
            ON DUPLICATE KEY UPDATE national_code = :nc2
        ")->execute([':zone' => $zone, ':nc' => $nc, ':nc2' => $nc]);

        jsonResponse(['status' => true, 'message' => 'مسئول حراست با موفقیت ثبت شد']);
    }
}
