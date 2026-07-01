<?php

require_once __DIR__ . '/BaleService.php';

class NotificationService {

    private static function getTemplate($db, string $eventType): ?string {
        $stmt = $db->prepare(
            "SELECT body FROM notification_templates WHERE event_type = :et AND is_active = 1 LIMIT 1"
        );
        $stmt->execute([':et' => $eventType]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return ($row && !empty($row['body'])) ? $row['body'] : null;
    }

    private static function fill(string $tpl, array $vars): string {
        foreach ($vars as $key => $val) {
            $tpl = str_replace('{' . $key . '}', (string)$val, $tpl);
        }
        return $tpl;
    }

    private static function send($db, string $eventType, array $phones, array $vars): void {
        $tpl = self::getTemplate($db, $eventType);
        if (!$tpl) return;
        $msg = self::fill($tpl, $vars);
        foreach (array_unique($phones) as $phone) {
            if ($phone) BaleService::sendMessage($phone, $msg);
        }
    }

    private static function getMobile($db, string $nc): string {
        if (!$nc) return '';
        $stmt = $db->prepare("SELECT mobile FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nc]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row['mobile'] ?? '';
    }

    private static function getFullName($db, string $nc): string {
        if (!$nc) return '';
        $stmt = $db->prepare("SELECT full_name FROM users WHERE national_code = :nc LIMIT 1");
        $stmt->execute([':nc' => $nc]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return trim($row['full_name'] ?? '');
    }

    // موبایل مدیر(های) بالادستی برای یک درخواست (مرحله ۰)
    private static function getManagerPhones($db, array $req): array {
        $phones = [];
        // مدیر ثبت‌شده در فرم
        if (!empty($req['manager_national_code'])) {
            $m = self::getMobile($db, $req['manager_national_code']);
            if ($m) $phones[] = $m;
        }
        // مدیر از جدول user_managers
        $stmt = $db->prepare("
            SELECT u.mobile FROM user_managers um
            JOIN users u ON u.national_code = um.manager_national_code
            WHERE um.national_code = :nc AND u.mobile != ''
        ");
        $stmt->execute([':nc' => $req['requester_national_code']]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $phones[] = $r['mobile'];
        }
        return $phones;
    }

    // موبایل مدیران پروژه برای یک درخواست (مرحله ۱)
    private static function getPMPhones($db, array $req): array {
        $stmt = $db->prepare("
            SELECT DISTINCT u.mobile
            FROM system_managers sm
            JOIN users u ON u.national_code = sm.national_code
            WHERE sm.system_code = :sc
              AND sm.zone_type   = :az
              AND (sm.zone_type = 'headquarter' OR sm.province_code = :prov)
              AND (sm.zone_type != 'region'     OR sm.region_code   = :reg)
              AND u.mobile != ''
        ");
        $stmt->execute([
            ':sc'   => $req['system_code'],
            ':az'   => $req['access_zone'],
            ':prov' => $req['requester_province'] ?? '',
            ':reg'  => $req['requester_region']   ?? '',
        ]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'mobile');
    }

    // موبایل مسئولین حراست برای یک درخواست (مرحله ۲)
    private static function getSOPhones($db, array $req): array {
        $stmt = $db->prepare("
            SELECT DISTINCT u.mobile
            FROM security_officers so
            JOIN users u ON u.national_code = so.national_code
            WHERE so.zone_type = :az
              AND (so.province = '' OR so.province = :prov)
              AND (so.region   = '' OR so.region   = :reg)
              AND u.mobile != ''
        ");
        $stmt->execute([
            ':az'   => $req['access_zone'],
            ':prov' => $req['requester_province'] ?? '',
            ':reg'  => $req['requester_region']   ?? '',
        ]);
        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'mobile');
    }

    /**
     * پس از ثبت درخواست
     * - submit_manager  → به مدیر بالادستی
     * - submit_confirm  → به درخواست‌دهنده
     */
    public static function onSubmit($db, array $req): void {
        $approverName = trim($req['manager_full_name'] ?? '');
        if (!$approverName) {
            $approverName = self::getFullName($db, $req['manager_national_code'] ?? '');
        }
        if (!$approverName) {
            $approverName = $req['manager_national_code'] ?? '';
        }

        $vars = [
            'requester_name' => $req['requester_full_name'] ?? '',
            'letter_number'  => $req['letter_number']       ?? '',
            'request_id'     => $req['letter_number']       ?? '',
            'subject'        => $req['subject']             ?? '',
            'system_title'   => $req['system_title']        ?? '',
            'system'         => $req['system_title']        ?? '',
            'approver_name'  => $approverName,
            'actor_name'     => $req['requester_full_name'] ?? '',
        ];

        self::send($db, 'submit_manager', self::getManagerPhones($db, $req), $vars);

        $requesterPhone = $req['requester_mobile'] ?? '';
        if ($requesterPhone) {
            self::send($db, 'submit_confirm', [$requesterPhone], $vars);
        }
    }

    /**
     * پس از اقدام روی درخواست
     * @param string $action  approved | rejected | returned
     * @param int    $oldStep مرحله قبل از اقدام
     * @param int    $newStep مرحله بعد از اقدام
     * @param string $newStatus وضعیت جدید
     * @param string $actorName نام اقدام‌کننده
     */
    public static function onAction($db, array $req, string $action, int $oldStep, int $newStep, string $newStatus, string $actorName): void {
        $vars = [
            'requester_name' => $req['requester_full_name'] ?? '',
            'letter_number'  => $req['letter_number']       ?? '',
            'subject'        => $req['subject']             ?? '',
            'system_title'   => $req['system_title']        ?? '',
            'actor_name'     => $actorName,
        ];
        $requesterPhone = $req['requester_mobile'] ?? '';

        if ($action === 'approved') {
            if ($newStatus === 'approved') {
                // تأیید نهایی
                if ($requesterPhone) self::send($db, 'approved_final', [$requesterPhone], $vars);
            } else {
                // تأیید مرحله‌ای
                if ($requesterPhone) self::send($db, 'approved_step', [$requesterPhone], $vars);
                if ($newStep === 1) self::send($db, 'approved_next', self::getPMPhones($db, $req), $vars);
                if ($newStep === 2) self::send($db, 'approved_next', self::getSOPhones($db, $req), $vars);
            }

        } elseif ($action === 'rejected') {
            if ($requesterPhone) self::send($db, 'rejected', [$requesterPhone], $vars);

        } elseif ($action === 'returned') {
            if ($requesterPhone) self::send($db, 'returned', [$requesterPhone], $vars);
            // به مرحله قبل هم پیام بده
            if ($oldStep > 0) {
                if ($newStep === 0) self::send($db, 'returned_prev', self::getManagerPhones($db, $req), $vars);
                if ($newStep === 1) self::send($db, 'returned_prev', self::getPMPhones($db, $req), $vars);
            }
        }
    }
}
