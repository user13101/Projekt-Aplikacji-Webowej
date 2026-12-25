<?php
require_once __DIR__ . '/../includes/functions.php';

$passed = 0;
$failed = 0;

function check(string $name, mixed $actual, mixed $expected): void {
    global $passed, $failed;
    if ($actual === $expected) {
        $passed++;
        echo "OK: $name\n";
    } else {
        $failed++;
        echo "FAIL: $name (oczekiwano " . var_export($expected, true) . ", otrzymano " . var_export($actual, true) . ")\n";
    }
}

date_default_timezone_set('Europe/Warsaw');

check('esc dla HTML', esc('<b>"test"</b>'), '&lt;b&gt;&quot;test&quot;&lt;/b&gt;');

check('wiekKota 1', wiekKota(1), '1 rok');
check('wiekKota 2', wiekKota(2), '2 lata');
check('wiekKota 5', wiekKota(5), '5 lat');
check('wiekKota 12', wiekKota(12), '12 lat');
check('wiekKota 22', wiekKota(22), '22 lata');
check('wiekKota 0', wiekKota(0), '0 lat');

check('odmiana 1', odmiana(1, 'kot', 'koty', 'kotów'), '1 kot');
check('odmiana 2', odmiana(2, 'kot', 'koty', 'kotów'), '2 koty');
check('odmiana 5', odmiana(5, 'kot', 'koty', 'kotów'), '5 kotów');
check('odmiana 12', odmiana(12, 'kot', 'koty', 'kotów'), '12 kotów');
check('odmiana 22', odmiana(22, 'kot', 'koty', 'kotów'), '22 koty');

check('czasTemu dzisiaj', czasTemu(date('Y-m-d')), 'dzisiaj');
check('czasTemu wczoraj', czasTemu(date('Y-m-d', strtotime('-1 day'))), 'wczoraj');
check('czasTemu 2 dni', czasTemu(date('Y-m-d', strtotime('-2 days'))), '2 dni temu');
check('czasTemu 7 dni', czasTemu(date('Y-m-d', strtotime('-7 days'))), '1 tydzień temu');
check('czasTemu 14 dni', czasTemu(date('Y-m-d', strtotime('-14 days'))), '2 tygodnie temu');
check('czasTemu 60 dni', czasTemu(date('Y-m-d', strtotime('-60 days'))), '2 miesiące temu');
check('czasTemu 400 dni', czasTemu(date('Y-m-d', strtotime('-400 days'))), '1 rok temu');

$_POST = ['name' => '  Kot Testowy  ', 'array' => ['x']];
check('postString trim', postString('name'), 'Kot Testowy');
check('postString tablica', postString('array'), '');
check('postString brak', postString('missing'), '');

$button = favButton('cat', 7, 'Kot "Testowy"');
check('favButton typ', str_contains($button, 'data-fav-type="cat"'), true);
check('favButton id', str_contains($button, 'data-fav-id="7"'), true);
check('favButton escapowanie', str_contains($button, 'Kot &quot;Testowy&quot;'), true);

echo "\nWynik: $passed zaliczonych, $failed niezaliczonych\n";
exit($failed > 0 ? 1 : 0);
