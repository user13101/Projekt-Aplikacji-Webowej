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
?>
