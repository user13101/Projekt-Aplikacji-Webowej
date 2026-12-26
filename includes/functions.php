<?php
function fetchAll(PDO $pdo, string $sql): array {
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll();
}

function fetchOne(PDO $pdo, string $sql, array $params = []): ?array {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $result = $stmt->fetch();
    return $result ?: null;
}

function esc(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function wiekKota(int $lat): string {
    if ($lat === 1) {
        return '1 rok';
    }
    $r = $lat % 10;
    $setki = $lat % 100;
    if ($r >= 2 && $r <= 4 && ($setki < 12 || $setki > 14)) {
        return $lat . ' lata';
    }
    return $lat . ' lat';
}

function odmiana(int $liczba, string $pojedyncza, string $mnoga2, string $mnoga5): string {
    if ($liczba === 1) {
        return $liczba . ' ' . $pojedyncza;
    }
    $r = $liczba % 10;
    $setki = $liczba % 100;
    if ($r >= 2 && $r <= 4 && ($setki < 12 || $setki > 14)) {
        return $liczba . ' ' . $mnoga2;
    }
    return $liczba . ' ' . $mnoga5;
}

function postString(string $key): string {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function ensureCatViewsColumn(PDO $pdo): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $stmt = $pdo->query("SHOW COLUMNS FROM cats LIKE 'views'");
    if (!$stmt->fetch()) {
        $pdo->exec('ALTER TABLE cats ADD COLUMN views INT NOT NULL DEFAULT 0 AFTER featured');
    }
    $ensured = true;
}

function ensureCartTable(PDO $pdo): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $stmt = $pdo->query("SHOW TABLES LIKE 'cart_items'");
    if (!$stmt->fetchColumn()) {
        $pdo->exec('CREATE TABLE cart_items (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            product_id INT(11) NOT NULL,
            quantity INT(11) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_product (user_id, product_id),
            KEY cart_user (user_id),
            KEY cart_product (product_id),
            CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');
    } else {
        $foreignKeys = [
            'fk_cart_user' => ['user_id', 'users'],
            'fk_cart_product' => ['product_id', 'products'],
        ];
        foreach ($foreignKeys as $name => [$column, $refTable]) {
            $check = $pdo->prepare(
                'SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table
                 AND COLUMN_NAME = :column AND REFERENCED_TABLE_NAME = :ref'
            );
            $check->execute(['table' => 'cart_items', 'column' => $column, 'ref' => $refTable]);
            if ((int)$check->fetchColumn() === 0) {
                $pdo->exec("DELETE ci FROM cart_items ci LEFT JOIN `$refTable` r ON r.id = ci.`$column` WHERE r.id IS NULL");
                $pdo->exec("ALTER TABLE cart_items ADD CONSTRAINT `$name` FOREIGN KEY (`$column`) REFERENCES `$refTable` (`id`) ON DELETE CASCADE");
            }
        }
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['cart_table_ready'] = true;
    }
    $ensured = true;
}

function cartItemCount(PDO $pdo, int $userId): int {
    ensureCartTable($pdo);
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = :user_id');
    $stmt->execute(['user_id' => $userId]);
    return (int)$stmt->fetchColumn();
}

function cartAddButton(int $productId): string {
    if (isLoggedIn()) {
        return '<form class="cart-add-form" method="post" action="koszyk.php">'
            . csrfField()
            . '<input type="hidden" name="action" value="add">'
            . '<input type="hidden" name="product_id" value="' . $productId . '">'
            . '<button class="btn btn-primary" type="submit">Dodaj do koszyka</button>'
            . '</form>';
    }
    return '<a class="btn btn-primary" href="logowanie.php">Zaloguj, aby kupić</a>';
}

function favButton(string $type, int $id, string $name, string $extraClass = '', bool $withLabel = false): string {
    $type = $type === 'product' ? 'product' : 'cat';
    $classes = 'fav-btn' . ($extraClass !== '' ? ' ' . $extraClass : '');
    $label = 'Dodaj do ulubionych: ' . $name;
    $html = '<button class="' . esc($classes) . '" type="button" data-favorite data-fav-type="' . $type . '" data-fav-id="' . $id . '" data-fav-name="' . esc($name) . '" aria-label="' . esc($label) . '" aria-pressed="false" title="' . esc($label) . '">';
    $html .= '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
    if ($withLabel) {
        $html .= '<span class="fav-btn-label">Do ulubionych</span>';
    }
    return $html . '</button>';
}

function ensureAdminSchema(PDO $pdo): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $columns = [
        'users' => ['role' => "ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user' AFTER password"],
        'cats' => ['created_by' => 'ALTER TABLE cats ADD COLUMN created_by INT NULL AFTER id'],
        'products' => ['created_by' => 'ALTER TABLE products ADD COLUMN created_by INT NULL AFTER id'],
        'blog_posts' => ['created_by' => 'ALTER TABLE blog_posts ADD COLUMN created_by INT NULL AFTER id'],
        'testimonials' => ['created_by' => 'ALTER TABLE testimonials ADD COLUMN created_by INT NULL AFTER id'],
    ];
    foreach ($columns as $table => $definitions) {
        foreach ($definitions as $column => $sql) {
            $exists = $pdo->query("SHOW COLUMNS FROM `$table` LIKE '$column'")->fetch();
            if (!$exists) {
                $pdo->exec($sql);
            }
        }
    }
    $admin = $pdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetch();
    if (!$admin) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE login = 'admin' LIMIT 1");
        $stmt->execute();
        $existing = $stmt->fetch();
        if ($existing) {
            $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = :id")->execute(['id' => $existing['id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (login, email, password, role) VALUES ('admin', 'admin@kociecentrum.local', :password, 'admin')");
            $stmt->execute(['password' => password_hash('AdminAdmin', PASSWORD_DEFAULT)]);
        }
    }
    $ensured = true;
}

function czasTemu(string $data): string {
    $timestamp = strtotime($data);
    if ($timestamp === false) {
        return $data;
    }
    $dataObj = new DateTimeImmutable(date('Y-m-d', $timestamp));
    $dzis = new DateTimeImmutable('today');
    $diff = (int)$dzis->diff($dataObj)->format('%r%a');
    if ($diff > 0) {
        return date('d.m.Y', $timestamp);
    }
    $dni = abs($diff);
    if ($dni === 0) {
        return 'dzisiaj';
    }
    if ($dni === 1) {
        return 'wczoraj';
    }
    if ($dni < 7) {
        return odmiana($dni, 'dzień', 'dni', 'dni') . ' temu';
    }
    if ($dni < 30) {
        return odmiana(intdiv($dni, 7), 'tydzień', 'tygodnie', 'tygodni') . ' temu';
    }
    if ($dni < 365) {
        return odmiana(intdiv($dni, 30), 'miesiąc', 'miesiące', 'miesięcy') . ' temu';
    }
    return odmiana(intdiv($dni, 365), 'rok', 'lata', 'lat') . ' temu';
}
?>
