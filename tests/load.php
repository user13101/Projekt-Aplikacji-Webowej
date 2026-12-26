<?php
declare(strict_types=1);

$base = rtrim($argv[1] ?? 'http://localhost/kocie-centrum', '/');
$total = max(1, (int)($argv[2] ?? 500));
$concurrency = max(1, (int)($argv[3] ?? 10));
$paths = ['/index.php', '/cats.php', '/shop.php', '/api/cats'];

if (!extension_loaded('curl')) {
    fwrite(STDERR, "Brak rozszerzenia PHP curl.\n");
    exit(2);
}

function loadRequestHandle(string $url): CurlHandle
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => ['Accept: text/html,application/json'],
    ]);
    return $ch;
}

function loadMeasure(CurlHandle $ch, string $path): array
{
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $timeMs = (float)curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000;
    $errno = curl_errno($ch);
    return [
        'path' => $path,
        'ok' => $errno === 0 && $code === 200,
        'code' => $code,
        'errno' => $errno,
        'time_ms' => $timeMs,
    ];
}

function loadPercentile(array $sorted, float $p): float
{
    if ($sorted === []) {
        return 0.0;
    }
    $index = (int)ceil($p * count($sorted)) - 1;
    $index = max(0, min($index, count($sorted) - 1));
    return $sorted[$index];
}

foreach ($paths as $path) {
    $ch = loadRequestHandle($base . $path);
    curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($code !== 200) {
        fwrite(STDERR, "Warmup nie powiódł się dla $path (HTTP $code).\n");
        exit(2);
    }
}

$mh = curl_multi_init();
$active = [];
$results = [];
$dispatched = 0;
$started = microtime(true);

$addNext = static function () use (&$active, $mh, $base, $paths, &$dispatched): void {
    $path = $paths[$dispatched % count($paths)];
    $ch = loadRequestHandle($base . $path);
    curl_multi_add_handle($mh, $ch);
    $active[(int)$ch] = ['handle' => $ch, 'path' => $path];
    $dispatched++;
};

while ($dispatched < $concurrency && $dispatched < $total) {
    $addNext();
}

do {
    do {
        $status = curl_multi_exec($mh, $running);
    } while ($status === CURLM_CALL_MULTI_PERFORM);

    while ($info = curl_multi_info_read($mh)) {
        $ch = $info['handle'];
        $key = (int)$ch;
        if (isset($active[$key])) {
            $results[] = loadMeasure($ch, $active[$key]['path']);
            curl_multi_remove_handle($mh, $ch);
            unset($active[$key]);
        }
        curl_close($ch);
        if ($dispatched < $total) {
            $addNext();
        }
    }

    if ($running > 0) {
        curl_multi_select($mh, 0.05);
    }
} while ($running > 0 || $active !== []);

$elapsed = microtime(true) - $started;
curl_multi_close($mh);

$times = array_column($results, 'time_ms');
sort($times, SORT_NUMERIC);
$errors = count(array_filter($results, static fn(array $r): bool => !$r['ok']));
$mean = $times !== [] ? array_sum($times) / count($times) : 0.0;
$rps = $elapsed > 0 ? count($results) / $elapsed : 0.0;

printf("Test obciążeniowy: %s\n", $base);
printf("Endpointy: %s\n", implode(', ', $paths));
printf("Żądania: %d, współbieżność: %d, czas: %.3f s, przepustowość: %.1f req/s\n", count($results), $concurrency, $elapsed, $rps);
printf("Czasy [ms]: min %.2f, średnia %.2f, p50 %.2f, p95 %.2f, p99 %.2f, max %.2f\n",
    $times[0], $mean, loadPercentile($times, 0.50), loadPercentile($times, 0.95), loadPercentile($times, 0.99), $times[count($times) - 1]);
printf("Błędy HTTP/połączenia: %d\n", $errors);
echo "Endpoint | Żądania | Średni [ms] | p95 [ms] | Błędy\n";
foreach ($paths as $path) {
    $rows = array_values(array_filter($results, static fn(array $r): bool => $r['path'] === $path));
    if ($rows === []) {
        continue;
    }
    $pathTimes = array_column($rows, 'time_ms');
    sort($pathTimes, SORT_NUMERIC);
    $pathErrors = count(array_filter($rows, static fn(array $r): bool => !$r['ok']));
    printf("%s | %d | %.2f | %.2f | %d\n", $path, count($rows), array_sum($pathTimes) / count($pathTimes), loadPercentile($pathTimes, 0.95), $pathErrors);
}

exit($errors > 0 ? 1 : 0);
