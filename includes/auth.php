<?php
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
    ensureAdminSchema($GLOBALS['pdo']);
}

function resetCurrentUserCache(): void {
    $GLOBALS['auth_user_cache_loaded'] = false;
    $GLOBALS['auth_user_cache'] = null;
}

function currentUser(): ?array {
    if (($GLOBALS['auth_user_cache_loaded'] ?? false) === true) {
        return $GLOBALS['auth_user_cache'] ?? null;
    }

    $sessionUser = $_SESSION['user'] ?? null;
    if (!is_array($sessionUser) || empty($sessionUser['id'])) {
        $GLOBALS['auth_user_cache_loaded'] = true;
        $GLOBALS['auth_user_cache'] = null;
        return null;
    }

    $pdo = $GLOBALS['pdo'] ?? null;
    if (!$pdo instanceof PDO) {
        $GLOBALS['auth_user_cache_loaded'] = true;
        $GLOBALS['auth_user_cache'] = $sessionUser;
        return $sessionUser;
    }

    $fresh = fetchOne($pdo, 'SELECT id, login, email, role FROM users WHERE id = :id', [
        'id' => (int)$sessionUser['id'],
    ]);
    if (!$fresh) {
        unset($_SESSION['user']);
        $GLOBALS['auth_user_cache_loaded'] = true;
        $GLOBALS['auth_user_cache'] = null;
        return null;
    }

    $user = [
        'id' => (int)$fresh['id'],
        'login' => $fresh['login'],
        'email' => $fresh['email'],
        'role' => $fresh['role'] ?? 'user',
    ];
    $_SESSION['user'] = $user;
    $GLOBALS['auth_user_cache_loaded'] = true;
    $GLOBALS['auth_user_cache'] = $user;
    return $user;
}

function isLoggedIn(): bool {
    return currentUser() !== null;
}

function isAdmin(): bool {
    return isLoggedIn() && (currentUser()['role'] ?? 'user') === 'admin';
}

function canManageRecord(array $record): bool {
    if (!isLoggedIn()) {
        return false;
    }
    if (isAdmin()) {
        return true;
    }
    return isset($record['created_by']) && (int)$record['created_by'] === (int)currentUser()['id'];
}

function loginUser(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'login' => $user['login'],
        'email' => $user['email'],
        'role' => $user['role'] ?? 'user',
    ];
    resetCurrentUserCache();
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
    resetCurrentUserCache();
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && $token !== '' && hash_equals(csrfToken(), $token);
}
