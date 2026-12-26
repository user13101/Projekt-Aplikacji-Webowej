<?php
declare(strict_types=1);

function handleAuthMe(): void {
    apiRequireMethod('GET');
    $user = currentUser();
    apiRespond(200, [
        'user' => $user ? apiUserPayload($user) : null,
        'csrf_token' => csrfToken(),
    ]);
}

function handleAuthRegister(PDO $pdo): void {
    apiRequireMethod('POST');
    $data = apiBody();
    apiRequireCsrf($data);

    $login = apiString($data, 'login');
    $email = apiString($data, 'email');
    $password = is_string($data['password'] ?? null) ? $data['password'] : '';
    $passwordConfirm = is_string($data['password_confirm'] ?? null) ? $data['password_confirm'] : '';
    $errors = [];

    if ($login === '') {
        $errors['login'] = 'Podaj login.';
    } elseif (mb_strlen($login) > 50) {
        $errors['login'] = 'Login może mieć maksymalnie 50 znaków.';
    } elseif (fetchOne($pdo, 'SELECT id FROM users WHERE login = :login LIMIT 1', ['login' => $login])) {
        $errors['login'] = 'Ten login jest już zajęty.';
    }

    if ($email === '') {
        $errors['email'] = 'Podaj adres e-mail.';
    } elseif (mb_strlen($email) > 150) {
        $errors['email'] = 'Adres e-mail może mieć maksymalnie 150 znaków.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Podaj poprawny adres e-mail.';
    }

    if (mb_strlen($password) < 8) {
        $errors['password'] = 'Hasło musi mieć co najmniej 8 znaków.';
    } elseif ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Hasła nie są takie same.';
    }

    if ($errors !== []) {
        apiError('Popraw dane rejestracji.', 422, $errors);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO users (login, email, password) VALUES (:login, :email, :password)');
        $stmt->execute([
            'login' => $login,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            apiError('Ten login jest już zajęty.', 409, ['login' => 'Ten login jest już zajęty.']);
        }
        error_log('API register error: ' . $e->getMessage());
        apiError('Nie udało się utworzyć konta.', 500);
    }

    $user = [
        'id' => (int)$pdo->lastInsertId(),
        'login' => $login,
        'email' => $email,
        'role' => 'user',
    ];
    loginUser($user);
    apiRespond(201, [
        'user' => apiUserPayload($user),
        'csrf_token' => csrfToken(),
    ]);
}

function handleAuthLogin(PDO $pdo): void {
    apiRequireMethod('POST');
    $data = apiBody();
    apiRequireCsrf($data);

    $login = apiString($data, 'login');
    $password = is_string($data['password'] ?? null) ? $data['password'] : '';
    $errors = [];
    if ($login === '') {
        $errors['login'] = 'Podaj login.';
    }
    if ($password === '') {
        $errors['password'] = 'Podaj hasło.';
    }
    if ($errors !== []) {
        apiError('Podaj login i hasło.', 422, $errors);
    }

    $user = fetchOne($pdo, 'SELECT id, login, email, password, role FROM users WHERE login = :login LIMIT 1', ['login' => $login]);
    if (!$user || !password_verify($password, $user['password'])) {
        apiError('Nieprawidłowy login lub hasło.', 401);
    }

    loginUser($user);
    apiRespond(200, [
        'user' => apiUserPayload($user),
        'csrf_token' => csrfToken(),
    ]);
}

function handleAuthLogout(): void {
    apiRequireMethod('POST');
    apiRequireCsrf();
    apiRequireAuth();
    logoutUser();
    apiRespond(200, ['message' => 'Wylogowano pomyślnie.']);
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

function handleCatsCollection(PDO $pdo): void {
    $method = apiRequireMethod('GET', 'POST');
    if ($method === 'GET') {
        $q = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(name LIKE :q1 OR breed LIKE :q2)';
            $params['q1'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        if ($status !== '') {
            $where[] = 'status = :status';
            $params['status'] = $status;
        }
        $sql = 'SELECT * FROM cats' . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY name ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $cats = array_map('apiCatPayload', $stmt->fetchAll());
        apiRespond(200, ['cats' => $cats, 'count' => count($cats)]);
    }

    $user = apiRequireAuth();
    apiRequireCsrf();
    $validated = validateCatPayload(apiBody());
    if ($validated['errors'] !== []) {
        apiError('Popraw dane kota.', 422, $validated['errors']);
    }
    $data = $validated['data'];
    $data['created_by'] = (int)$user['id'];
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO cats (name, breed, age, temperament, status, short_description, description, image, featured, created_by)
             VALUES (:name, :breed, :age, :temperament, :status, :short_description, :description, :image, :featured, :created_by)'
        );
        $stmt->execute($data);
    } catch (PDOException $e) {
        error_log('API cat create error: ' . $e->getMessage());
        apiError('Nie udało się dodać kota.', 500);
    }
    $cat = fetchOne($pdo, 'SELECT * FROM cats WHERE id = :id', ['id' => (int)$pdo->lastInsertId()]);
    apiRespond(201, ['cat' => apiCatPayload($cat)]);
}

function handleCatItem(PDO $pdo, int $id): void {
    $method = apiRequireMethod('GET', 'PUT', 'PATCH', 'DELETE');
    $user = null;
    $body = null;
    if ($method !== 'GET') {
        $user = apiRequireAuth();
        $body = apiBody();
        apiRequireCsrf($body);
    }

    $cat = fetchOne($pdo, 'SELECT * FROM cats WHERE id = :id', ['id' => $id]);
    if (!$cat) {
        apiError('Nie znaleziono kota.', 404);
    }
    if ($method === 'GET') {
        apiRespond(200, ['cat' => apiCatPayload($cat)]);
    }
    if (!apiCanManage($user, $cat)) {
        apiError('Brak uprawnień do zarządzania tym kotem.', 403);
    }
    if ($method === 'DELETE') {
        $stmt = $pdo->prepare('DELETE FROM cats WHERE id = :id');
        $stmt->execute(['id' => $id]);
        apiRespond(200, ['message' => 'Kot został usunięty.']);
    }

    $validated = validateCatPayload($body, $method === 'PATCH' ? $cat : null);
    if ($validated['errors'] !== []) {
        apiError('Popraw dane kota.', 422, $validated['errors']);
    }
    $data = $validated['data'];
    $data['id'] = $id;
    try {
        $stmt = $pdo->prepare(
            'UPDATE cats SET name = :name, breed = :breed, age = :age, temperament = :temperament, status = :status,
             short_description = :short_description, description = :description, image = :image, featured = :featured
             WHERE id = :id'
        );
        $stmt->execute($data);
    } catch (PDOException $e) {
        error_log('API cat update error: ' . $e->getMessage());
        apiError('Nie udało się zaktualizować kota.', 500);
    }
    $updated = fetchOne($pdo, 'SELECT * FROM cats WHERE id = :id', ['id' => $id]);
    apiRespond(200, ['cat' => apiCatPayload($updated)]);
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

function handleProductsCollection(PDO $pdo): void {
    $method = apiRequireMethod('GET', 'POST');
    if ($method === 'GET') {
        $q = trim((string)($_GET['q'] ?? ''));
        $category = trim((string)($_GET['category'] ?? ''));
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(name LIKE :q1 OR description LIKE :q2)';
            $params['q1'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        if ($category !== '') {
            $where[] = 'category = :category';
            $params['category'] = $category;
        }
        $sql = 'SELECT * FROM products' . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY featured DESC, price ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $products = array_map('apiProductPayload', $stmt->fetchAll());
        apiRespond(200, ['products' => $products, 'count' => count($products)]);
    }

    $user = apiRequireAuth();
    apiRequireCsrf();
    $validated = validateProductPayload(apiBody());
    if ($validated['errors'] !== []) {
        apiError('Popraw dane produktu.', 422, $validated['errors']);
    }
    $data = $validated['data'];
    $data['created_by'] = (int)$user['id'];
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO products (name, category, description, price, image, featured, created_by)
             VALUES (:name, :category, :description, :price, :image, :featured, :created_by)'
        );
        $stmt->execute($data);
    } catch (PDOException $e) {
        error_log('API product create error: ' . $e->getMessage());
        apiError('Nie udało się dodać produktu.', 500);
    }
    $product = fetchOne($pdo, 'SELECT * FROM products WHERE id = :id', ['id' => (int)$pdo->lastInsertId()]);
    apiRespond(201, ['product' => apiProductPayload($product)]);
}

function handleProductItem(PDO $pdo, int $id): void {
    $method = apiRequireMethod('GET', 'PUT', 'PATCH', 'DELETE');
    $user = null;
    $body = null;
    if ($method !== 'GET') {
        $user = apiRequireAuth();
        $body = apiBody();
        apiRequireCsrf($body);
    }

    $product = fetchOne($pdo, 'SELECT * FROM products WHERE id = :id', ['id' => $id]);
    if (!$product) {
        apiError('Nie znaleziono produktu.', 404);
    }
    if ($method === 'GET') {
        apiRespond(200, ['product' => apiProductPayload($product)]);
    }
    if (!apiCanManage($user, $product)) {
        apiError('Brak uprawnień do zarządzania tym produktem.', 403);
    }
    if ($method === 'DELETE') {
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
        apiRespond(200, ['message' => 'Produkt został usunięty.']);
    }

    $validated = validateProductPayload($body, $method === 'PATCH' ? $product : null);
    if ($validated['errors'] !== []) {
        apiError('Popraw dane produktu.', 422, $validated['errors']);
    }
    $data = $validated['data'];
    $data['id'] = $id;
    try {
        $stmt = $pdo->prepare(
            'UPDATE products SET name = :name, category = :category, description = :description,
             price = :price, image = :image, featured = :featured WHERE id = :id'
        );
        $stmt->execute($data);
    } catch (PDOException $e) {
        error_log('API product update error: ' . $e->getMessage());
        apiError('Nie udało się zaktualizować produktu.', 500);
    }
    $updated = fetchOne($pdo, 'SELECT * FROM products WHERE id = :id', ['id' => $id]);
    apiRespond(200, ['product' => apiProductPayload($updated)]);
}

function apiCartItemPayload(array $row): array {
    $quantity = (int)$row['quantity'];
    $price = round((float)$row['price'], 2);
    return [
        'product_id' => (int)$row['id'],
        'name' => $row['name'],
        'category' => $row['category'],
        'description' => $row['description'],
        'price' => $price,
        'image' => $row['image'],
        'quantity' => $quantity,
        'line_total' => round($price * $quantity, 2),
    ];
}

function apiCartPayload(PDO $pdo, int $userId): array {
    ensureCartTable($pdo);
    $stmt = $pdo->prepare(
        'SELECT p.id, p.name, p.category, p.description, p.price, p.image, ci.quantity
         FROM cart_items ci
         INNER JOIN products p ON p.id = ci.product_id
         WHERE ci.user_id = :user_id
         ORDER BY ci.id DESC'
    );
    $stmt->execute(['user_id' => $userId]);
    $items = [];
    $totalQuantity = 0;
    $totalPrice = 0.0;
    foreach ($stmt->fetchAll() as $row) {
        $item = apiCartItemPayload($row);
        $items[] = $item;
        $totalQuantity += $item['quantity'];
        $totalPrice += (float)$row['price'] * $item['quantity'];
    }
    return [
        'items' => $items,
        'item_count' => count($items),
        'total_quantity' => $totalQuantity,
        'total_price' => round($totalPrice, 2),
    ];
}

function handleCart(PDO $pdo): void {
    $method = apiRequireMethod('GET', 'DELETE');
    $user = apiRequireAuth();
    $userId = (int)$user['id'];
    ensureCartTable($pdo);
    if ($method === 'GET') {
        apiRespond(200, ['cart' => apiCartPayload($pdo, $userId)]);
    }
    apiRequireCsrf();
    $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :user_id');
    $stmt->execute(['user_id' => $userId]);
    apiRespond(200, [
        'message' => 'Koszyk został opróżniony.',
        'cart' => apiCartPayload($pdo, $userId),
    ]);
}

function handleCartItems(PDO $pdo): void {
    apiRequireMethod('POST');
    $user = apiRequireAuth();
    $userId = (int)$user['id'];
    $data = apiBody();
    apiRequireCsrf($data);

    $productId = filter_var($data['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $quantityValue = array_key_exists('quantity', $data) ? $data['quantity'] : 1;
    $quantity = filter_var($quantityValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
    $errors = [];
    if ($productId === false) {
        $errors['product_id'] = 'Podaj poprawny identyfikator produktu.';
    } elseif (!fetchOne($pdo, 'SELECT id FROM products WHERE id = :id', ['id' => $productId])) {
        $errors['product_id'] = 'Wybrany produkt nie istnieje.';
    }
    if ($quantity === false) {
        $errors['quantity'] = 'Wybierz ilość od 1 do 99.';
    }
    if ($errors !== []) {
        apiError('Popraw dane koszyka.', 422, $errors);
    }

    ensureCartTable($pdo);
    $stmt = $pdo->prepare(
        'INSERT INTO cart_items (user_id, product_id, quantity)
         VALUES (:user_id, :product_id, :quantity)
         ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + :quantity_add, 99)'
    );
    $stmt->execute([
        'user_id' => $userId,
        'product_id' => $productId,
        'quantity' => $quantity,
        'quantity_add' => $quantity,
    ]);
    apiRespond(200, [
        'message' => 'Produkt został dodany do koszyka.',
        'cart' => apiCartPayload($pdo, $userId),
    ]);
}

function handleCartItem(PDO $pdo, int $productId): void {
    $method = apiRequireMethod('GET', 'PUT', 'PATCH', 'DELETE');
    $user = apiRequireAuth();
    $userId = (int)$user['id'];
    ensureCartTable($pdo);
    $stmt = $pdo->prepare(
        'SELECT p.id, p.name, p.category, p.description, p.price, p.image, ci.quantity
         FROM cart_items ci
         INNER JOIN products p ON p.id = ci.product_id
         WHERE ci.user_id = :user_id AND ci.product_id = :product_id'
    );
    $stmt->execute(['user_id' => $userId, 'product_id' => $productId]);
    $row = $stmt->fetch();
    if (!$row) {
        apiError('Nie znaleziono produktu w koszyku.', 404);
    }
    if ($method === 'GET') {
        apiRespond(200, ['item' => apiCartItemPayload($row)]);
    }
    $data = apiBody();
    apiRequireCsrf($data);
    if ($method === 'DELETE') {
        $delete = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :user_id AND product_id = :product_id');
        $delete->execute(['user_id' => $userId, 'product_id' => $productId]);
        apiRespond(200, [
            'message' => 'Produkt został usunięty z koszyka.',
            'cart' => apiCartPayload($pdo, $userId),
        ]);
    }
    $quantity = filter_var($data['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
    if ($quantity === false) {
        apiError('Wybierz ilość od 1 do 99.', 422, ['quantity' => 'Wybierz ilość od 1 do 99.']);
    }
    $update = $pdo->prepare('UPDATE cart_items SET quantity = :quantity WHERE user_id = :user_id AND product_id = :product_id');
    $update->execute([
        'quantity' => $quantity,
        'user_id' => $userId,
        'product_id' => $productId,
    ]);
    apiRespond(200, [
        'message' => 'Zaktualizowano ilość produktu w koszyku.',
        'cart' => apiCartPayload($pdo, $userId),
    ]);
}

function handleAdoptionRequests(PDO $pdo): void {
    apiRequireMethod('POST');
    $data = apiBody();
    apiRequireCsrf($data);

    $errors = [];
    $cat = null;
    if (array_key_exists('cat_id', $data) && $data['cat_id'] !== null && $data['cat_id'] !== '') {
        $catId = filter_var($data['cat_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($catId === false) {
            $errors['cat_id'] = 'Podaj poprawny identyfikator kota.';
        } else {
            $cat = fetchOne($pdo, 'SELECT * FROM cats WHERE id = :id', ['id' => $catId]);
            if (!$cat) {
                $errors['cat_id'] = 'Nie znaleziono kota.';
            }
        }
    } elseif (apiString($data, 'cat_name') !== '') {
        $cat = fetchOne($pdo, 'SELECT * FROM cats WHERE name = :name LIMIT 1', ['name' => apiString($data, 'cat_name')]);
        if (!$cat) {
            $errors['cat_name'] = 'Nie znaleziono kota o podanej nazwie.';
        }
    } else {
        $errors['cat_id'] = 'Podaj identyfikator kota.';
    }
    if ($cat && $cat['status'] !== 'Dostępny') {
        $errors['cat_id'] = 'Ten kot nie jest obecnie dostępny do adopcji.';
    }

    $name = apiString($data, 'name');
    $email = apiString($data, 'email');
    $phone = apiString($data, 'phone');
    $city = apiString($data, 'city');
    $message = apiString($data, 'message');

    if ($name === '') {
        $errors['name'] = 'Podaj imię i nazwisko.';
    } elseif (mb_strlen($name) > 120) {
        $errors['name'] = 'Imię i nazwisko może mieć maksymalnie 120 znaków.';
    }
    if ($email === '') {
        $errors['email'] = 'Podaj adres e-mail.';
    } elseif (mb_strlen($email) > 150) {
        $errors['email'] = 'Adres e-mail może mieć maksymalnie 150 znaków.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Podaj poprawny adres e-mail.';
    }
    if (mb_strlen($phone) > 60) {
        $errors['phone'] = 'Telefon może mieć maksymalnie 60 znaków.';
    }
    if (mb_strlen($city) > 120) {
        $errors['city'] = 'Miasto może mieć maksymalnie 120 znaków.';
    }
    if (mb_strlen($message) > 5000) {
        $errors['message'] = 'Wiadomość może mieć maksymalnie 5000 znaków.';
    }
    if ($errors !== []) {
        apiError('Popraw dane zgłoszenia adopcyjnego.', 422, $errors);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO adoption_requests (name, email, phone, city, cat_name, message)
         VALUES (:name, :email, :phone, :city, :cat_name, :message)'
    );
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'phone' => $phone,
        'city' => $city,
        'cat_name' => $cat['name'],
        'message' => $message,
    ]);
    $id = (int)$pdo->lastInsertId();
    apiRespond(201, [
        'message' => 'Zgłoszenie adopcyjne zostało zapisane.',
        'adoption_request' => [
            'id' => $id,
            'cat_id' => (int)$cat['id'],
            'cat_name' => $cat['name'],
        ],
    ]);
}

function handleContactMessages(PDO $pdo): void {
    apiRequireMethod('POST');
    $data = apiBody();
    apiRequireCsrf($data);

    $name = apiString($data, 'name');
    $email = apiString($data, 'email');
    $topic = apiString($data, 'topic');
    $content = apiString($data, 'content');
    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Podaj imię.';
    } elseif (mb_strlen($name) > 120) {
        $errors['name'] = 'Imię może mieć maksymalnie 120 znaków.';
    }
    if ($email === '') {
        $errors['email'] = 'Podaj adres e-mail.';
    } elseif (mb_strlen($email) > 150) {
        $errors['email'] = 'Adres e-mail może mieć maksymalnie 150 znaków.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Podaj poprawny adres e-mail.';
    }
    if (mb_strlen($topic) > 180) {
        $errors['topic'] = 'Temat może mieć maksymalnie 180 znaków.';
    }
    if ($content === '') {
        $errors['content'] = 'Podaj treść wiadomości.';
    } elseif (mb_strlen($content) > 5000) {
        $errors['content'] = 'Wiadomość może mieć maksymalnie 5000 znaków.';
    }
    if ($errors !== []) {
        apiError('Popraw dane formularza kontaktowego.', 422, $errors);
    }

    $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, topic, content) VALUES (:name, :email, :topic, :content)');
    $stmt->execute([
        'name' => $name,
        'email' => $email,
        'topic' => $topic,
        'content' => $content,
    ]);
    apiRespond(201, [
        'message' => 'Wiadomość została zapisana.',
        'contact_message' => ['id' => (int)$pdo->lastInsertId()],
    ]);
}

function handleBlogPosts(PDO $pdo): void {
    apiRequireMethod('GET');
    $rows = fetchAll($pdo, 'SELECT * FROM blog_posts ORDER BY created_at DESC, id DESC');
    $posts = array_map('apiBlogPostPayload', $rows);
    apiRespond(200, ['posts' => $posts, 'count' => count($posts)]);
}

function handleBlogPost(PDO $pdo, int $id): void {
    apiRequireMethod('GET');
    $post = fetchOne($pdo, 'SELECT * FROM blog_posts WHERE id = :id', ['id' => $id]);
    if (!$post) {
        apiError('Nie znaleziono wpisu bloga.', 404);
    }
    apiRespond(200, ['post' => apiBlogPostPayload($post)]);
}

function handleTestimonials(PDO $pdo): void {
    apiRequireMethod('GET');
    $rows = fetchAll($pdo, 'SELECT * FROM testimonials ORDER BY id DESC');
    $items = array_map('apiTestimonialPayload', $rows);
    apiRespond(200, ['testimonials' => $items, 'count' => count($items)]);
}
