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
    $cat = fetchOne($pdo, 'SELECT * FROM cats WHERE id = :id', ['id' => $id]);
    if ($cat && canManageRecord($cat)) {
        $pdo->prepare('DELETE FROM cats WHERE id = :id')->execute(['id' => $id]);
        $deleted = true;
    }
}

header('Location: cats.php' . ($deleted ? '?usunieto=1' : ''), true, 303);
exit;
