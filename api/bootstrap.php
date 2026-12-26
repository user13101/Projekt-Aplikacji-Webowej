<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

ini_set('serialize_precision', '-1');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function apiRespond(int $status, mixed $data): never {
    http_response_code($status);
    if ($data !== null) {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    exit;
}

function apiError(string $message, int $status, array $errors = []): never {
    $payload = ['error' => $message];
    if ($errors !== []) {
        $payload['errors'] = $errors;
    }
    apiRespond($status, $payload);
}

function apiMethod(): string {
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function apiRequireMethod(string ...$methods): string {
    $method = apiMethod();
    if (!in_array($method, $methods, true)) {
        header('Allow: ' . implode(', ', $methods));
        apiError('Metoda HTTP nie jest obsługiwana dla tego zasobu.', 405);
    }
    return $method;
}

function apiRoute(): string {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = rtrim(dirname($scriptName), '/');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $route = $base !== '' && str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    if (str_starts_with($route, '/index.php')) {
        $route = substr($route, strlen('/index.php'));
    }
    $route = '/' . trim($route, '/');
    return $route === '//' ? '/' : $route;
}

function apiBody(): array {
    static $body = null;
    if ($body !== null) {
        return $body;
    }
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        $body = $_POST;
        return $body;
    }
    $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
    $trimmed = ltrim($raw);
    if (str_contains($contentType, 'application/json') || str_starts_with($trimmed, '{') || str_starts_with($trimmed, '[')) {
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded) || (array_is_list($decoded) && $decoded !== [])) {
            apiError('Nieprawidłowy format JSON.', 400);
        }
        $body = $decoded;
        return $body;
    }
    parse_str($raw, $parsed);
    $body = is_array($parsed) ? $parsed : [];
    return $body;
}

function apiString(array $data, string $key): string {
    $value = $data[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function apiBoolInt(mixed $value): ?int {
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }
    if ($value === 0 || $value === 1 || $value === '0' || $value === '1') {
        return (int)$value;
    }
    if (is_string($value)) {
        $normalized = strtolower(trim($value));
        if ($normalized === 'true') {
            return 1;
        }
        if ($normalized === 'false') {
            return 0;
        }
    }
    return null;
}

function apiCsrfTokenFrom(array $data): string {
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (is_string($header) && $header !== '') {
        return $header;
    }
    $token = $data['csrf_token'] ?? '';
    return is_string($token) ? $token : '';
}

function apiRequireCsrf(?array $body = null): void {
    $data = $body ?? apiBody();
    $token = apiCsrfTokenFrom($data);
    if ($token === '' || !hash_equals(csrfToken(), $token)) {
        apiError('Nieprawidłowy lub brakujący token CSRF.', 403);
    }
}

function apiRequireAuth(): array {
    if (!isLoggedIn()) {
        apiError('Wymagane zalogowanie.', 401);
    }
    return currentUser();
}

function apiRequireAdmin(): array {
    $user = apiRequireAuth();
    if (($user['role'] ?? 'user') !== 'admin') {
        apiError('Wymagane uprawnienia administratora.', 403);
    }
    return $user;
}

function apiCanManage(array $user, array $record): bool {
    if (($user['role'] ?? 'user') === 'admin') {
        return true;
    }
    return isset($record['created_by']) && (int)$record['created_by'] === (int)$user['id'];
}

function apiUserPayload(array $user): array {
    return [
        'id' => (int)$user['id'],
        'login' => $user['login'],
        'email' => $user['email'],
        'role' => $user['role'] ?? 'user',
    ];
}

function apiCatPayload(array $cat): array {
    return [
        'id' => (int)$cat['id'],
        'name' => $cat['name'],
        'breed' => $cat['breed'],
        'age' => (int)$cat['age'],
        'temperament' => $cat['temperament'],
        'status' => $cat['status'],
        'short_description' => $cat['short_description'],
        'description' => $cat['description'],
        'image' => $cat['image'],
        'featured' => (bool)$cat['featured'],
        'views' => (int)($cat['views'] ?? 0),
        'created_by' => isset($cat['created_by']) ? (int)$cat['created_by'] : null,
    ];
}

function apiProductPayload(array $product): array {
    return [
        'id' => (int)$product['id'],
        'name' => $product['name'],
        'category' => $product['category'],
        'description' => $product['description'],
        'price' => round((float)$product['price'], 2),
        'image' => $product['image'],
        'featured' => (bool)$product['featured'],
        'created_by' => isset($product['created_by']) ? (int)$product['created_by'] : null,
    ];
}

function apiBlogPostPayload(array $post): array {
    return [
        'id' => (int)$post['id'],
        'title' => $post['title'],
        'category' => $post['category'],
        'excerpt' => $post['excerpt'],
        'content' => $post['content'],
        'created_at' => $post['created_at'],
    ];
}

function apiTestimonialPayload(array $item): array {
    return [
        'id' => (int)$item['id'],
        'author' => $item['author'],
        'role' => $item['role'],
        'content' => $item['content'],
    ];
}
