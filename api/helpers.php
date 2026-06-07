<?php

function setCorsHeaders() {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function jsonResponse($data, int $status = 200) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function errorResponse(string $message, int $status = 400) {
    jsonResponse(['status' => false, 'message' => $message], $status);
}

function getRequestBody(): array {
    $body = file_get_contents('php://input');
    if (empty($body)) return $_REQUEST;
    $data = json_decode($body, true);
    return is_array($data) ? $data : $_REQUEST;
}

function getQueryParam(string $key, $default = null) {
    return $_GET[$key] ?? $default;
}

function requireMethod(string $method) {
    if ($_SERVER['REQUEST_METHOD'] !== strtoupper($method))
        errorResponse('Method not allowed', 405);
}

function getBearerToken(): ?string {
    // Try $_SERVER first (works with .htaccess RewriteRule passthrough)
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        $h = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }
    if (preg_match('/Bearer\s+(.+)/i', $h, $m)) return trim($m[1]);
    return null;
}

function requireAuth(): array {
    $token = getBearerToken();
    if (!$token) errorResponse('توکن ارسال نشده', 401);

    $stmt = getDB()->prepare("SELECT * FROM users WHERE token = :token LIMIT 1");
    $stmt->execute([':token' => $token]);
    $user = $stmt->fetch();

    if (!$user) errorResponse('توکن نامعتبر است', 401);
    return $user;
}

function requireAdmin(): array {
    $user = requireAuth();
    if (!(int)$user['is_admin']) errorResponse('دسترسی مجاز نیست', 403);
    return $user;
}
