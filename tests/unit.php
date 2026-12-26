<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/validation.php';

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

// Testy czystej logiki walidacji i uprawnień API (includes/validation.php)
check('apiBoolInt true', apiBoolInt(true), 1);
check('apiBoolInt false', apiBoolInt(false), 0);
check('apiBoolInt 1', apiBoolInt(1), 1);
check('apiBoolInt "0"', apiBoolInt('0'), 0);
check('apiBoolInt " TRUE "', apiBoolInt(' TRUE '), 1);
check('apiBoolInt "false"', apiBoolInt('false'), 0);
check('apiBoolInt niepoprawne', apiBoolInt('tak'), null);
check('apiBoolInt tablica', apiBoolInt([]), null);

check('apiCanManage właściciel', apiCanManage(['id' => 5, 'role' => 'user'], ['created_by' => 5]), true);
check('apiCanManage inny użytkownik', apiCanManage(['id' => 5, 'role' => 'user'], ['created_by' => 6]), false);
check('apiCanManage administrator', apiCanManage(['id' => 5, 'role' => 'admin'], ['created_by' => 6]), true);
check('apiCanManage brak właściciela', apiCanManage(['id' => 5, 'role' => 'user'], []), false);

check('validateCartQuantity 1', validateCartQuantity(1), 1);
check('validateCartQuantity "99"', validateCartQuantity('99'), 99);
check('validateCartQuantity 0', validateCartQuantity(0), null);
check('validateCartQuantity "100"', validateCartQuantity('100'), null);
check('validateCartQuantity "abc"', validateCartQuantity('abc'), null);
check('validateCartQuantity null', validateCartQuantity(null), null);

$validCat = [
    'name' => '  Mruczek  ',
    'breed' => 'Dachowiec',
    'age' => '4',
    'temperament' => 'Spokojny',
    'status' => 'Dostępny',
    'short_description' => 'Krótki opis',
    'description' => 'Pełny opis kota',
    'image' => 'assets/img/cat.svg',
    'featured' => 'true',
];
$validCatResult = validateCatPayload($validCat);
check('validateCatPayload poprawne dane', $validCatResult['errors'], []);
check('validateCatPayload trim imienia', $validCatResult['data']['name'], 'Mruczek');
check('validateCatPayload wiek jako int', $validCatResult['data']['age'], 4);
check('validateCatPayload featured jako int', $validCatResult['data']['featured'], 1);

$invalidCatResult = validateCatPayload(['name' => '', 'age' => 41, 'status' => 'Nieznany', 'featured' => 'xyz']);
check('validateCatPayload wymagane pola', array_keys($invalidCatResult['errors']), ['name', 'breed', 'age', 'temperament', 'status', 'short_description', 'description', 'image', 'featured']);
check('validateCatPayload komunikat imienia', $invalidCatResult['errors']['name'], 'Podaj imię kota.');
check('validateCatPayload komunikat wieku', $invalidCatResult['errors']['age'], 'Podaj wiek kota jako liczbę całkowitą od 0 do 40 lat.');
check('validateCatPayload komunikat statusu', $invalidCatResult['errors']['status'], 'Wybierz poprawny status adopcji.');
check('validateCatPayload komunikat featured', $invalidCatResult['errors']['featured'], 'Pole featured musi być wartością logiczną.');

$existingCat = [
    'name' => 'Luna', 'breed' => 'Brytyjski', 'age' => 2, 'temperament' => 'Czuła',
    'status' => 'Dostępny', 'short_description' => 'Opis', 'description' => 'Długi opis',
    'image' => 'assets/img/cat.svg', 'featured' => 1,
];
$patchedCat = validateCatPayload(['status' => 'Zarezerwowany'], $existingCat);
check('validateCatPayload PATCH zachowuje pola', $patchedCat['errors'], []);
check('validateCatPayload PATCH zmienia status', $patchedCat['data']['status'], 'Zarezerwowany');
check('validateCatPayload PATCH zachowuje nazwę', $patchedCat['data']['name'], 'Luna');
check('validateCatPayload PATCH zachowuje featured', $patchedCat['data']['featured'], 1);

$validProduct = [
    'name' => 'Drapak',
    'category' => 'Drapaki',
    'description' => 'Opis produktu',
    'price' => '149,99',
    'image' => 'assets/img/drapak.jpg',
    'featured' => 'false',
];
$validProductResult = validateProductPayload($validProduct);
check('validateProductPayload poprawne dane', $validProductResult['errors'], []);
check('validateProductPayload cena z przecinkiem', $validProductResult['data']['price'], '149.99');
check('validateProductPayload featured false', $validProductResult['data']['featured'], 0);

$invalidProductResult = validateProductPayload(['name' => 'Produkt', 'category' => 'Test', 'description' => 'Opis', 'price' => 'abc', 'image' => 'x.jpg']);
check('validateProductPayload zła cena', $invalidProductResult['errors']['price'], 'Podaj poprawną cenę, np. 49,99.');

$existingProduct = [
    'name' => 'Produkt', 'category' => 'Test', 'description' => 'Opis',
    'price' => '49.99', 'image' => 'x.jpg', 'featured' => 0,
];
$patchedProduct = validateProductPayload(['featured' => true], $existingProduct);
check('validateProductPayload PATCH zachowuje cenę', $patchedProduct['data']['price'], '49.99');
check('validateProductPayload PATCH ustawia featured', $patchedProduct['data']['featured'], 1);

echo "\nWynik: $passed zaliczonych, $failed niezaliczonych\n";
exit($failed > 0 ? 1 : 0);
