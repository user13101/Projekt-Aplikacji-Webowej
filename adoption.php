<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$catName = trim((string)($_GET['cat'] ?? ''));
if ($catName !== '') {
    $cat = fetchOne($pdo, 'SELECT id FROM cats WHERE name = :name LIMIT 1', ['name' => $catName]);
    if ($cat) {
        header('Location: cat.php?id=' . (int)$cat['id'] . '#adopcja', true, 302);
        exit;
    }
}

header('Location: cats.php', true, 302);
exit;
