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
