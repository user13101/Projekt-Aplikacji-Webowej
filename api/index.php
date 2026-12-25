<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/handlers.php';

try {
    $method = apiMethod();
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }

    $route = apiRoute();
    $segments = $route === '/' ? [] : array_map('rawurldecode', explode('/', trim($route, '/')));
    $count = count($segments);
    $resource = $segments[0] ?? '';

    if ($count === 0) {
        apiRequireMethod('GET');
        apiRespond(200, [
            'name' => 'Kocie Centrum API',
            'version' => '1.0',
            'documentation' => 'docs/openapi.yaml',
            'postman' => 'docs/Kocie-Centrum.postman_collection.json',
        ]);
    }

    if ($resource === 'auth') {
        if ($count === 2 && $segments[1] === 'me') {
            handleAuthMe();
        }
        if ($count === 2 && $segments[1] === 'register') {
            handleAuthRegister($pdo);
        }
        if ($count === 2 && $segments[1] === 'login') {
            handleAuthLogin($pdo);
        }
        if ($count === 2 && $segments[1] === 'logout') {
            handleAuthLogout();
        }
        apiError('Nie znaleziono zasobu API.', 404);
    }

    if ($resource === 'cats') {
        if ($count === 1) {
            handleCatsCollection($pdo);
        }
        if ($count === 2 && ctype_digit($segments[1])) {
            handleCatItem($pdo, (int)$segments[1]);
        }
        apiError('Nie znaleziono zasobu API.', 404);
    }

    if ($resource === 'products') {
        if ($count === 1) {
            handleProductsCollection($pdo);
        }
        if ($count === 2 && ctype_digit($segments[1])) {
            handleProductItem($pdo, (int)$segments[1]);
        }
        apiError('Nie znaleziono zasobu API.', 404);
    }

    if ($resource === 'cart') {
        if ($count === 1) {
            handleCart($pdo);
        }
        if ($count === 2 && $segments[1] === 'items') {
            handleCartItems($pdo);
        }
        if ($count === 3 && $segments[1] === 'items' && ctype_digit($segments[2])) {
            handleCartItem($pdo, (int)$segments[2]);
        }
        apiError('Nie znaleziono zasobu API.', 404);
    }

    if ($resource === 'adoption-requests' && $count === 1) {
        handleAdoptionRequests($pdo);
    }

    if ($resource === 'contact-messages' && $count === 1) {
        handleContactMessages($pdo);
    }

    if ($resource === 'blog-posts') {
        if ($count === 1) {
            handleBlogPosts($pdo);
        }
        if ($count === 2 && ctype_digit($segments[1])) {
            handleBlogPost($pdo, (int)$segments[1]);
        }
        apiError('Nie znaleziono zasobu API.', 404);
    }

    if ($resource === 'testimonials' && $count === 1) {
        handleTestimonials($pdo);
    }

    apiError('Nie znaleziono zasobu API.', 404);
} catch (PDOException $e) {
    error_log('API database error: ' . $e->getMessage());
    apiError('Wystąpił błąd bazy danych.', 500);
} catch (Throwable $e) {
    error_log('API error: ' . $e->getMessage());
    apiError('Wystąpił nieoczekiwany błąd serwera.', 500);
}
