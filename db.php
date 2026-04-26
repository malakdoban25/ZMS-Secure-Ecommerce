<?php
if (session_status() === PHP_SESSION_NONE) {
    $https_on = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $forwarded_proto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $secure_cookie = $https_on || $forwarded_proto === 'https';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure_cookie,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function db(): mysqli
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    $conn = new mysqli("127.0.0.1", "root", "", "webapp");

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");

    return $conn;
}

function require_login(): int
{
    if (!isset($_SESSION['user_id'])) {
        if (request_wants_json()) {
            json_response([
                'ok' => false,
                'message' => 'Your session expired. Please log in again.',
            ], 401);
        }
        header("Location: login.php");
        exit();
    }

    return (int) $_SESSION['user_id'];
}

function redirect_if_logged_in(string $location = 'profile.php'): void
{
    if (isset($_SESSION['user_id'])) {
        header("Location: " . $location);
        exit();
    }
}

function redirect_with_message(string $location, string $message): void
{
    if (request_wants_json()) {
        json_response([
            'ok' => false,
            'message' => $message,
            'redirect' => $location,
        ], 400);
    }

    $_SESSION['cart_msg'] = $message;
    header("Location: " . $location);
    exit();
}

function set_flash_message(string $message): void
{
    $_SESSION['cart_msg'] = $message;
}

function consume_flash_message(): ?string
{
    $message = $_SESSION['cart_msg'] ?? null;
    unset($_SESSION['cart_msg']);

    return $message;
}

function request_wants_json(): bool
{
    $requested_with = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
    $accept = strtolower($_SERVER['HTTP_ACCEPT'] ?? '');

    return $requested_with === 'xmlhttprequest' || str_contains($accept, 'application/json');
}

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit();
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_token_is_valid(?string $token): bool
{
    if (!is_string($token) || $token === '') {
        return false;
    }

    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
}

function require_valid_csrf(string $fallback_location = 'index.php'): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (csrf_token_is_valid($token)) {
        return;
    }

    if (request_wants_json()) {
        json_response([
            'ok' => false,
            'message' => 'Your session token expired. Refresh the page and try again.',
        ], 419);
    }

    set_flash_message('Your session token expired. Please try again.');
    header('Location: ' . app_url($fallback_location));
    exit();
}

function app_base_url(): string
{
    $https_on = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $forwarded_proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
    $scheme = ($https_on || strtolower($forwarded_proto) === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $script_dir = rtrim($script_dir, '/.');

    return $scheme . '://' . $host . $script_dir;
}

function app_base_path(): string
{
    $script_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $script_dir = rtrim($script_dir, '/.');

    return $script_dir === '' ? '' : $script_dir;
}

function app_url(string $path = ''): string
{
    $base_path = app_base_path();
    $normalized = ltrim($path, '/');

    if ($normalized === '') {
        return ($base_path === '' ? '/' : $base_path . '/');
    }

    return ($base_path === '' ? '' : $base_path) . '/' . $normalized;
}

function app_absolute_url(string $path = ''): string
{
    $base_url = rtrim(app_base_url(), '/');
    $normalized = ltrim($path, '/');

    if ($normalized === '') {
        return $base_url . '/';
    }

    return $base_url . '/' . $normalized;
}

function product_image_url(?string $path): ?string
{
    $path = trim((string) $path);

    if ($path === '') {
        return null;
    }

    if (preg_match('/^(https?:)?\/\//i', $path) === 1 || str_starts_with($path, 'data:')) {
        return $path;
    }

    return app_url(ltrim($path, '/'));
}

function table_exists(mysqli $conn, string $table_name): bool
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM information_schema.tables
        WHERE table_schema = DATABASE() AND table_name = ?
    ");
    $stmt->bind_param("s", $table_name);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return !empty($result['total']);
}

function column_exists(mysqli $conn, string $table_name, string $column_name): bool
{
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = ?
          AND column_name = ?
    ");
    $stmt->bind_param("ss", $table_name, $column_name);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return !empty($result['total']);
}
