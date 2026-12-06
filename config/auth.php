<?php

require_once __DIR__ . '/app.php';

const SESSION_IDLE_TIMEOUT = 1800;

if (session_status() === PHP_SESSION_NONE) {
    if (ini_set('session.gc_maxlifetime', (string) SESSION_IDLE_TIMEOUT) === false) {
        error_log('Unable to align PHP session garbage collection with the inactivity timeout.');
    }
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

$now = time();
if (isset($_SESSION['user_id'], $_SESSION['user_role'])) {
    $lastActivity = filter_var($_SESSION['last_activity'] ?? null, FILTER_VALIDATE_INT);
    if ($lastActivity !== false && $lastActivity > 0 && $now - $lastActivity >= SESSION_IDLE_TIMEOUT) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['session_expired'] = true;
    } else {
        $_SESSION['last_activity'] = $now;
    }
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['user_role']);
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'full_name' => $_SESSION['user_name'] ?? '',
        'role' => $_SESSION['user_role'],
    ];
}

function require_login(): void
{
    global $conn;

    if (!is_logged_in()) {
        if (!empty($_SESSION['session_expired'])) {
            unset($_SESSION['session_expired']);
            set_flash('warning', 'Your session expired after 30 minutes of inactivity. Please log in again.');
        } else {
            set_flash('warning', 'Please log in to continue.');
        }
        redirect('auth/login.php');
    }

    if (!isset($conn) || !$conn instanceof mysqli) {
        require_once __DIR__ . '/db.php';
    }

    $userId = (int) $_SESSION['user_id'];
    $account = $conn->execute_query(
        'SELECT account_status FROM users WHERE id = ? LIMIT 1',
        [$userId]
    )->fetch_assoc();

    if (!$account || $account['account_status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['user_role'], $_SESSION['user_name']);
        set_flash('warning', 'Your account is inactive. Contact an administrator.');
        redirect('auth/login.php');
    }
}

function require_role(string $role): void
{
    require_login();

    if ($_SESSION['user_role'] !== $role) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function require_member(): void
{
    require_login();

    if ($_SESSION['user_role'] !== 'member') {
        http_response_code(403);
        exit('Only member accounts can perform this action.');
    }
}

function require_trainer(): void
{
    require_login();

    if ($_SESSION['user_role'] !== 'trainer') {
        http_response_code(403);
        exit('Only trainer accounts can perform this action.');
    }
}

function require_admin_or_trainer(): void
{
    require_login();

    if (!in_array($_SESSION['user_role'], ['admin', 'trainer'], true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function current_trainer_id(): ?int
{
    global $conn;
    $user = current_user();
    if (!$user || $user['role'] !== 'trainer' || !isset($conn) || !$conn instanceof mysqli) {
        return null;
    }

    $userId = (int) $user['id'];
    $trainer = $conn->execute_query(
        'SELECT id FROM trainers WHERE user_id = ? AND status = "active" LIMIT 1',
        [$userId]
    )->fetch_assoc();

    return $trainer ? (int) $trainer['id'] : null;
}

function has_active_membership(int $userId, ?string $date = null): bool
{
    global $conn;

    if (!isset($conn) || !$conn instanceof mysqli) {
        return false;
    }

    $date ??= date('Y-m-d');

    $membership = $conn->execute_query(
        'SELECT id FROM user_memberships
         WHERE user_id = ? AND status = "active"
           AND start_date <= ? AND end_date >= ?
         LIMIT 1',
        [$userId, $date, $date]
    )->fetch_assoc();

    return (bool) $membership;
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}
