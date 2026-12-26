<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: logowanie.php');
    exit;
}

$deleted = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    $id = (int)($_POST['id'] ?? 0);
    $product = fetchOne($pdo, 'SELECT * FROM products WHERE id = :id', ['id' => $id]);
    if ($product && canManageRecord($product)) {
        $pdo->prepare('DELETE FROM products WHERE id = :id')->execute(['id' => $id]);
        $deleted = true;
    }
}

header('Location: shop.php' . ($deleted ? '?usunieto=1' : ''), true, 303);
exit;
