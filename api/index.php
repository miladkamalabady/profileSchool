<?php

// Include bootstrap and routing in the same error boundary; missing secrets
// must return controlled JSON rather than an uncaught PHP fatal error.
try {
// Load local deployment settings before helper/database constants are initialized.
// Existing process environment always takes precedence over .env.
$envFile = __DIR__ . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $entry) {
        $entry = trim($entry);
        if ($entry === '' || $entry[0] === '#') continue;
        $parts = explode('=', $entry, 2);
        if (count($parts) !== 2) continue;
        $key = trim($parts[0]);
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $key)) continue;
        if (getenv($key) === false) {
            $value = trim($parts[1]);
            putenv($key . '=' . trim($value, "\"'"));
        }
    }
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/SystemController.php';
require_once __DIR__ . '/controllers/SecurityController.php';
require_once __DIR__ . '/controllers/AccessRequestController.php';
require_once __DIR__ . '/controllers/AccessRequestSubmitController.php';
require_once __DIR__ . '/controllers/AccessRequestApprovalController.php';
require_once __DIR__ . '/controllers/AdminController.php';
require_once __DIR__ . '/controllers/AdminAssignmentController.php';
require_once __DIR__ . '/controllers/AdminAssignmentWriteController.php';
require_once __DIR__ . '/controllers/NotificationController.php';

setCorsHeaders();

$uri = strtok($_SERVER['REQUEST_URI'], '?');
$uri = preg_replace('#^/apiherasat#', '', $uri);
$uri = rtrim($uri, '/');

    $user                 = new UserController();
    $system               = new SystemController();
    $admin                = new AdminController();
    $adminAssignment      = new AdminAssignmentController();
    $adminAssignmentWrite = new AdminAssignmentWriteController();

    // Dynamic admin routes with :id
    if (preg_match('#^/Admin/UpdateRole/(\d+)$#', $uri, $m)) {
        $admin->updateRole((int)$m[1]); exit;
    }
    if (preg_match('#^/Admin/DeleteRole/(\d+)$#', $uri, $m)) {
        $admin->deleteRole((int)$m[1]); exit;
    }

    switch ($uri) {

        // ===== احراز هویت SSO =====
        case '/User/SSOLogin':          $user->ssoLogin();          break;
        case '/User/Me':               $user->me();               break;
        case '/User/Logout':           $user->logout();           break;
        case '/User/GetManager':       $user->getManager();       break;
        case '/User/SetManager':       $user->setManager();       break;
        case '/User/GetByNationalCode':$user->getByNationalCode();break;
        case '/User/GetInfo':          $user->getInfo();          break;

        // ===== سامانه‌ها و نقش‌ها =====
        case '/System/GetList':           $system->getList();           break;
        case '/System/GetRoles':          $system->getRoles();          break;
        case '/System/SetManagers':       $system->setManagers();       break;
        case '/System/GetProjectManager': $system->getProjectManager(); break;
        case '/System/AdminGetAll':       $system->adminGetAll();       break;
        case '/System/AdminAdd':          $system->adminAdd();          break;
        case '/System/AdminUpdate':       $system->adminUpdate();       break;
        case '/System/AdminDelete':       $system->adminDelete();       break;
        case '/System/AdminToggle':       $system->adminToggle();       break;

        // ===== مدیریت ادمین =====
        case '/Admin/GetRequestFilterOptions':       $admin->getRequestFilterOptions();              break;
        case '/Admin/FindUserByNationalCode':         $admin->findUserByNationalCode();              break;
        case '/Admin/GetAllUsers':                   $adminAssignment->getAllUsers();                 break;
        case '/Admin/GetAllRequests':                $admin->getAllRequests();                        break;
        case '/Admin/GetAllRoles':                   $admin->getAllRoles();                           break;
        case '/Admin/CreateRole':                    $admin->createRole();                            break;
        case '/Admin/UpdateUserRoles':               $admin->updateUserRoles();                       break;
        case '/Admin/ToggleRole':                    $admin->toggleRole();                            break;
        case '/Admin/GetRequestDetail':              $admin->getRequestDetail();                      break;
        case '/Admin/SetProjectManager':             $adminAssignmentWrite->setProjectManager();     break;
        case '/Admin/RemoveProjectManager':          $adminAssignment->removeProjectManager();        break;
        case '/Admin/SetSecurityOfficer':            $adminAssignmentWrite->setSecurityOfficer();    break;
        case '/Admin/RemoveSecurityOfficer':         $adminAssignment->removeSecurityOfficer();       break;
        case '/Admin/GetProvinces':                  $admin->getProvinces();                          break;
        case '/Admin/GetRegions':                    $admin->getRegions();                            break;
        case '/Admin/GetMyAdminInfo':                $admin->getMyAdminInfo();                        break;
        case '/Admin/GetAdminAssignments':           $admin->getAdminAssignments();                   break;
        case '/Admin/SetAdminAssignment':            $admin->setAdminAssignment();                    break;
        case '/Admin/RemoveAdminAssignment':         $admin->removeAdminAssignment();                 break;
        case '/Admin/SetUserZone':                   $admin->setUserZone();                           break;

        // ===== مسئولین حراست =====
        case '/Security/GetOfficer': (new SecurityController())->getOfficer(); break;
        case '/Security/SetOfficer': (new SecurityController())->setOfficer(); break;

        // ===== درخواست‌های دسترسی =====
        case '/AccessRequest/Submit':    (new AccessRequestSubmitController())->submit();         break;
        case '/AccessRequest/GetList':   (new AccessRequestController())->getList();              break;
        case '/AccessRequest/GetInbox':  (new AccessRequestController())->getInbox();             break;
        case '/AccessRequest/GetById':   (new AccessRequestApprovalController())->getById();      break;
        case '/AccessRequest/DoAction':  (new AccessRequestApprovalController())->doAction();     break;
        case '/AccessRequest/Cancel':    (new AccessRequestController())->cancel();               break;
        case '/AccessRequest/GetArchive':(new AccessRequestController())->getArchive();           break;

        // ===== تنظیمات اطلاع‌رسانی بله =====
        case '/Notification/GetSettings': (new NotificationController())->getSettings(); break;
        case '/Notification/SaveSettings':(new NotificationController())->saveSettings();break;
        case '/Notification/FetchToken':  (new NotificationController())->fetchToken();  break;
        case '/Notification/PanelReminder': (new NotificationController())->panelReminder(); break;
        case '/Notification/TestSend':    (new NotificationController())->testSend();    break;

        default:
            errorResponse('مسیر یافت نشد', 404);
    }

} catch (PDOException $e) {
    error_log('Database error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['status' => false, 'message' => 'خطای داخلی سرور', 'error_code' => 'DATABASE_ERROR'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Unhandled API error: ' . $e->getMessage());
    $isConfigError = $e instanceof RuntimeException
        && (strpos($e->getMessage(), 'must be configured') !== false);
    http_response_code($isConfigError ? 503 : 500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => false,
        'message' => $isConfigError ? 'تنظیمات ضروری سرور تکمیل نشده است' : 'خطای داخلی سرور',
        'error_code' => $isConfigError ? 'SERVER_CONFIG_MISSING' : 'INTERNAL_ERROR',
    ], JSON_UNESCAPED_UNICODE);
}