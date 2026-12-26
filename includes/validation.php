<?php
declare(strict_types=1);

function apiBoolInt(mixed $value): ?int {
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }
    if ($value === 0 || $value === 1 || $value === '0' || $value === '1') {
        return (int)$value;
    }
    if (is_string($value)) {
        $normalized = strtolower(trim($value));
        if ($normalized === 'true') {
            return 1;
        }
        if ($normalized === 'false') {
            return 0;
        }
    }
    return null;
}

function apiCanManage(array $user, array $record): bool {
    if (($user['role'] ?? 'user') === 'admin') {
        return true;
    }
    return isset($record['created_by']) && (int)$record['created_by'] === (int)$user['id'];
}

function validateCartQuantity(mixed $value): ?int {
    $quantity = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
    return $quantity === false ? null : (int)$quantity;
}

function validateCatPayload(array $payload, ?array $existing = null): array {
    $fields = ['name', 'breed', 'age', 'temperament', 'status', 'short_description', 'description', 'image', 'featured'];
    $data = [];
    foreach ($fields as $field) {
        if (array_key_exists($field, $payload)) {
            $data[$field] = $payload[$field];
        } elseif ($existing !== null) {
            $data[$field] = $field === 'featured' ? (bool)$existing[$field] : $existing[$field];
        } else {
            $data[$field] = $field === 'featured' ? false : '';
        }
    }

    $name = is_string($data['name']) ? trim($data['name']) : '';
    $breed = is_string($data['breed']) ? trim($data['breed']) : '';
    $temperament = is_string($data['temperament']) ? trim($data['temperament']) : '';
    $status = is_string($data['status']) ? trim($data['status']) : '';
    $shortDescription = is_string($data['short_description']) ? trim($data['short_description']) : '';
    $description = is_string($data['description']) ? trim($data['description']) : '';
    $image = is_string($data['image']) ? trim($data['image']) : '';
    $featured = apiBoolInt($data['featured']);
    $age = filter_var($data['age'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 40]]);
    $statuses = ['Dostępny', 'W trakcie adopcji', 'Zarezerwowany'];
    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Podaj imię kota.';
    } elseif (mb_strlen($name) > 100) {
        $errors['name'] = 'Imię kota może mieć maksymalnie 100 znaków.';
    }
    if ($breed === '') {
        $errors['breed'] = 'Podaj rasę kota.';
    } elseif (mb_strlen($breed) > 100) {
        $errors['breed'] = 'Rasa może mieć maksymalnie 100 znaków.';
    }
    if ($age === false) {
        $errors['age'] = 'Podaj wiek kota jako liczbę całkowitą od 0 do 40 lat.';
    }
    if ($temperament === '') {
        $errors['temperament'] = 'Podaj temperament kota.';
    } elseif (mb_strlen($temperament) > 150) {
        $errors['temperament'] = 'Temperament może mieć maksymalnie 150 znaków.';
    }
    if (!in_array($status, $statuses, true)) {
        $errors['status'] = 'Wybierz poprawny status adopcji.';
    }
    if ($shortDescription === '') {
        $errors['short_description'] = 'Podaj krótki opis kota.';
    } elseif (mb_strlen($shortDescription) > 255) {
        $errors['short_description'] = 'Krótki opis może mieć maksymalnie 255 znaków.';
    }
    if ($description === '') {
        $errors['description'] = 'Podaj pełny opis kota.';
    } elseif (mb_strlen($description) > 5000) {
        $errors['description'] = 'Pełny opis może mieć maksymalnie 5000 znaków.';
    }
    if ($image === '') {
        $errors['image'] = 'Podaj ścieżkę lub adres zdjęcia kota.';
    } elseif (mb_strlen($image) > 255) {
        $errors['image'] = 'Ścieżka do zdjęcia może mieć maksymalnie 255 znaków.';
    }
    if ($featured === null) {
        $errors['featured'] = 'Pole featured musi być wartością logiczną.';
    }

    return [
        'data' => [
            'name' => $name,
            'breed' => $breed,
            'age' => $age === false ? 0 : $age,
            'temperament' => $temperament,
            'status' => $status,
            'short_description' => $shortDescription,
            'description' => $description,
            'image' => $image,
            'featured' => $featured ?? 0,
        ],
        'errors' => $errors,
    ];
}

function validateProductPayload(array $payload, ?array $existing = null): array {
    $fields = ['name', 'category', 'description', 'price', 'image', 'featured'];
    $data = [];
    foreach ($fields as $field) {
        if (array_key_exists($field, $payload)) {
            $data[$field] = $payload[$field];
        } elseif ($existing !== null) {
            $data[$field] = $field === 'featured' ? (bool)$existing[$field] : $existing[$field];
        } else {
            $data[$field] = $field === 'featured' ? false : '';
        }
    }

    $name = is_string($data['name']) ? trim($data['name']) : '';
    $category = is_string($data['category']) ? trim($data['category']) : '';
    $description = is_string($data['description']) ? trim($data['description']) : '';
    $image = is_string($data['image']) ? trim($data['image']) : '';
    $featured = apiBoolInt($data['featured']);
    $priceRaw = $data['price'];
    $priceInput = is_string($priceRaw) || is_int($priceRaw) || is_float($priceRaw)
        ? str_replace(',', '.', trim((string)$priceRaw))
        : '';
    $price = null;
    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Podaj nazwę produktu.';
    } elseif (mb_strlen($name) > 160) {
        $errors['name'] = 'Nazwa produktu może mieć maksymalnie 160 znaków.';
    }
    if ($category === '') {
        $errors['category'] = 'Podaj kategorię produktu.';
    } elseif (mb_strlen($category) > 100) {
        $errors['category'] = 'Kategoria może mieć maksymalnie 100 znaków.';
    }
    if ($description === '') {
        $errors['description'] = 'Podaj opis produktu.';
    } elseif (mb_strlen($description) > 255) {
        $errors['description'] = 'Opis produktu może mieć maksymalnie 255 znaków.';
    }
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $priceInput)) {
        $errors['price'] = 'Podaj poprawną cenę, np. 49,99.';
    } else {
        $price = number_format((float)$priceInput, 2, '.', '');
    }
    if ($image === '') {
        $errors['image'] = 'Podaj ścieżkę lub adres zdjęcia produktu.';
    } elseif (mb_strlen($image) > 255) {
        $errors['image'] = 'Ścieżka do zdjęcia może mieć maksymalnie 255 znaków.';
    }
    if ($featured === null) {
        $errors['featured'] = 'Pole featured musi być wartością logiczną.';
    }

    return [
        'data' => [
            'name' => $name,
            'category' => $category,
            'description' => $description,
            'price' => $price ?? '0.00',
            'image' => $image,
            'featured' => $featured ?? 0,
        ],
        'errors' => $errors,
    ];
}
