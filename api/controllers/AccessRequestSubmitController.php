<?php

require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../BaleHelper.php';

/**
 * Submit endpoint for access requests.
 *
 * A requester must not create another request for the same system, access role
 * and access level while an earlier request is still pending or has already
 * been approved. Rejected/returned requests do not block a new submission.
 */
class AccessRequestSubmitController {

    private static function findExistingRequest(
        PDO $db,
        string $nationalCode,
        string $systemCode,
        string $accessRole,
        string $accessLevel
    ): ?array {
        $stmt = $db->prepare("
            SELECT id, letter_number, status
            FROM access_requests
            WHERE requester_national_code = :nc
              AND system_code = :system_code
              AND access_role = :access_role
              AND access_level = :access_level
              AND status IN ('pending', 'approved')
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmt->execute([
            ':nc'           => $nationalCode,
            ':system_code'  => $systemCode,
            ':access_role'  => $accessRole,
            ':access_level' => $accessLevel,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private static function duplicateMessage(array $existing): string {
        $letter = trim((string)($existing['letter_number'] ?? ''));
        $suffix = $letter ? " (شماره درخواست: {$letter})" : '';

        if (($existing['status'] ?? '') === 'approved') {
            return 'برای این سامانه با همین نقش و سطح دسترسی قبلاً درخواست داده‌اید و درخواست شما تأیید شده است.' . $suffix;
        }

        return 'برای این سامانه با همین نقش و سطح دسترسی قبلاً درخواست داده‌اید و درخواست شما هنوز در حال بررسی است.' . $suffix;
    }

    public function submit() {
        requireMethod('POST');
        $user = requireAuth();
        $b    = getRequestBody();

        $required = [
            'subject',
            'classification_level',
            'access_zone',
            'access_level',
            'system_code',
            'access_role',
        ];
        foreach ($required as $field) {
            if (empty(trim($b[$field] ?? ''))) {
                errorResponse("فیلد {$field} الزامی است");
            }
        }

        // Only these trusted SSO organizational post codes may submit
        // requests when the requester is identified as school staff.
        $schoolManagerPosts = ['13947', '13946', '13948', '1527', '1509'];
        if ((int)($user['is_school_staff'] ?? 0) === 1
            && !in_array((string)($user['org_position_code'] ?? ''), $schoolManagerPosts, true)) {
            errorResponse('ثبت درخواست در سطح مدرسه فقط برای پست‌های سازمانی مدیر مدرسه مجاز است', 403);
        }

        // Server-side zone restriction; ignore location fields sent by clients.
        requireAllowedRequestZone($user, trim((string)$b['access_zone']));

        if ((int)($b['manager_is_manual'] ?? 0) === 1) {
            if (empty(trim($b['automation_letter_number'] ?? ''))) {
                errorResponse('شماره نامه اتوماسیون الزامی است');
            }
            if (empty(trim($b['automation_letter_date'] ?? ''))) {
                errorResponse('تاریخ نامه اتوماسیون الزامی است');
            }
        }

        $nationalCode = trim((string)($user['national_code'] ?? ''));
        $systemCode   = trim((string)$b['system_code']);
        $accessRole   = trim((string)$b['access_role']);
        $accessLevel  = trim((string)$b['access_level']);
        $db           = getDB();

        // Reject an already-open or approved request for the same effective access.
        $existing = self::findExistingRequest(
            $db,
            $nationalCode,
            $systemCode,
            $accessRole,
            $accessLevel
        );
        if ($existing) {
            errorResponse(self::duplicateMessage($existing), 409);
        }

        $requesterPersonnelCode = trim($b['requester_personnel_code'] ?? '')
            ?: ($user['personnel_code'] ?? '');
        $requesterUnitDes = trim($b['requester_unit_des'] ?? '')
            ?: trim($b['requester_service_location'] ?? '')
            ?: trim($b['service_location'] ?? '');
        if (!$requesterUnitDes && $requesterPersonnelCode) {
            $requesterUnitDes = self::fetchUnitDes((string)$requesterPersonnelCode);
        }

        $db->prepare("
            INSERT INTO access_requests (
                letter_number, letter_date,
                automation_letter_number, automation_letter_date,
                subject, classification_level, access_zone, access_level,
                system_code, system_title, access_role, entry_gateway, username,
                requester_national_code, requester_full_name, requester_personnel_code,
                requester_position, requester_province, requester_region, requester_unit_des, requester_mobile,
                manager_national_code, manager_full_name, manager_position,
                manager_is_manual, status, current_step
            ) VALUES (
                :ln, :ld,
                :aln, :ald,
                :subj, :cl, :az, :al,
                :sc, :st, :ar, :eg, :un,
                :rnc, :rfn, :rpc,
                :rpos, :rprov, :rreg, :runit, :rmob,
                :mnc, :mfn, :mpos,
                :mim, 'pending', 0
            )
        ")->execute([
            ':ln'    => trim($b['letter_number']            ?? ''),
            ':ld'    => trim($b['letter_date']              ?? ''),
            ':aln'   => trim($b['automation_letter_number'] ?? ''),
            ':ald'   => trim($b['automation_letter_date']   ?? ''),
            ':subj'  => trim($b['subject']),
            ':cl'    => trim($b['classification_level']),
            ':az'    => trim($b['access_zone']),
            ':al'    => $accessLevel,
            ':sc'    => $systemCode,
            ':st'    => trim($b['system_title']             ?? ''),
            ':ar'    => $accessRole,
            ':eg'    => trim($b['entry_gateway']            ?? ''),
            ':un'    => trim($b['username']                 ?? ''),
            ':rnc'   => $nationalCode,
            ':rfn'   => trim($b['requester_full_name']      ?? '') ?: trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
            ':rpc'   => $requesterPersonnelCode,
            ':rpos'  => trim($b['requester_position']       ?? '') ?: ($user['position']      ?? ''),
            ':rprov' => $user['province_code'] ?? '',
            ':rreg'  => $user['region_code'] ?? '',
            ':runit' => $requesterUnitDes,
            ':rmob'  => trim($b['requester_mobile']         ?? '') ?: ($user['mobile']        ?? ''),
            ':mnc'   => trim($b['manager_national_code']    ?? ''),
            ':mfn'   => trim($b['manager_full_name']        ?? ''),
            ':mpos'  => trim($b['manager_position']         ?? ''),
            ':mim'   => (int)($b['manager_is_manual']       ?? 0),
        ]);

        $id = (int)$db->lastInsertId();

        $letterNumber = trim($b['letter_number'] ?? '');
        if (!$letterNumber) {
            $letterNumber = 'REQ-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
            $db->prepare("UPDATE access_requests SET letter_number = :ln WHERE id = :id")
               ->execute([':ln' => $letterNumber, ':id' => $id]);
        }

        try {
            BaleHelper::notifySubmit([
                'requester_full_name'   => $b['requester_full_name'] ?? trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')),
                'subject'               => $b['subject'] ?? '',
                'system_title'          => $b['system_title'] ?? '',
                'requester_mobile'      => $b['requester_mobile'] ?? $user['mobile'] ?? '',
                'manager_national_code' => $b['manager_national_code'] ?? '',
                'manager_full_name'     => $b['manager_full_name'] ?? '',
                'manager_position'      => $b['manager_position'] ?? '',
            ], $letterNumber);
        } catch (Throwable $e) {}

        jsonResponse([
            'status'        => true,
            'id'            => $id,
            'letter_number' => $letterNumber,
            'message'       => 'درخواست با موفقیت ثبت شد',
        ]);
    }

    private static function fetchUnitDes(string $personnelCode): string {
        $apiToken = getenv('UNIT_DES_API_TOKEN');
        if (!$apiToken) return '';
        try {
            $ch = curl_init('http://192.168.0.113:5100/api/hokm/SignificationList');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode(['empId' => $personnelCode]),
                CURLOPT_HTTPHEADER     => [
                    'token: ' . $apiToken,
                    'Content-Type: application/json',
                ],
                CURLOPT_TIMEOUT        => 5,
                CURLOPT_CONNECTTIMEOUT => 3,
            ]);
            $response = curl_exec($ch);
            $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code !== 200 || !$response) return '';
            $data = json_decode($response, true);
            if (!is_array($data) || empty($data[0]['UnitDes'])) return '';
            return (string)$data[0]['UnitDes'];
        } catch (Throwable $e) {
            return '';
        }
    }
}