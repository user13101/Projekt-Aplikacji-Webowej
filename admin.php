<?php
$pageTitle = 'Kocie Centrum | Panel administratora';
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: logowanie.php');
    exit;
}

if (!isAdmin()) {
    http_response_code(403);
    require_once 'includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="alert error">Brak uprawnień do panelu administratora.</div>
        </div>
    </section>
    <?php
    require_once 'includes/footer.php';
    exit;
}

$sections = [
    'cats' => 'Koty',
    'products' => 'Produkty',
    'blog' => 'Poradniki',
    'testimonials' => 'Opinie',
    'adoptions' => 'Adopcje',
    'messages' => 'Kontakt',
    'users' => 'Użytkownicy',
];
$section = isset($_GET['section']) && is_string($_GET['section']) && isset($sections[$_GET['section']]) ? $_GET['section'] : 'cats';
$statusMessages = [
    'dodano' => 'Rekord został dodany.',
    'zapisano' => 'Zmiany zostały zapisane.',
    'usunieto' => 'Rekord został usunięty.',
    'rola' => 'Rola użytkownika została zaktualizowana.',
];
$message = isset($_GET['status']) && is_string($_GET['status']) ? ($statusMessages[$_GET['status']] ?? '') : '';
$errors = [];
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$currentAdminId = (int)currentUser()['id'];
$form = null;
$statuses = ['Dostępny', 'W trakcie adopcji', 'Zarezerwowany'];

function adminString(array $data, string $key): string {
    $value = $data[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function adminRedirect(string $section, string $status): never {
    header('Location: admin.php?section=' . rawurlencode($section) . '&status=' . rawurlencode($status), true, 303);
    exit;
}

function adminValidateCat(array $input): array {
    $name = adminString($input, 'name');
    $breed = adminString($input, 'breed');
    $age = filter_var(adminString($input, 'age'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 40]]);
    $temperament = adminString($input, 'temperament');
    $status = adminString($input, 'status');
    $shortDescription = adminString($input, 'short_description');
    $description = adminString($input, 'description');
    $image = adminString($input, 'image');
    $featured = isset($input['featured']) ? 1 : 0;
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
    if (!in_array($status, ['Dostępny', 'W trakcie adopcji', 'Zarezerwowany'], true)) {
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
            'featured' => $featured,
        ],
        'errors' => $errors,
    ];
}

function adminValidateProduct(array $input): array {
    $name = adminString($input, 'name');
    $category = adminString($input, 'category');
    $description = adminString($input, 'description');
    $priceInput = str_replace(',', '.', adminString($input, 'price'));
    $image = adminString($input, 'image');
    $featured = isset($input['featured']) ? 1 : 0;
    $errors = [];
    $price = null;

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

    return [
        'data' => [
            'name' => $name,
            'category' => $category,
            'description' => $description,
            'price' => $price ?? '0.00',
            'image' => $image,
            'featured' => $featured,
        ],
        'errors' => $errors,
    ];
}

function adminValidateBlogPost(array $input): array {
    $title = adminString($input, 'title');
    $category = adminString($input, 'category');
    $excerpt = adminString($input, 'excerpt');
    $content = adminString($input, 'content');
    $createdAt = adminString($input, 'created_at');
    $errors = [];

    if ($title === '') {
        $errors['title'] = 'Podaj tytuł wpisu.';
    } elseif (mb_strlen($title) > 180) {
        $errors['title'] = 'Tytuł może mieć maksymalnie 180 znaków.';
    }
    if ($category === '') {
        $errors['category'] = 'Podaj kategorię wpisu.';
    } elseif (mb_strlen($category) > 100) {
        $errors['category'] = 'Kategoria może mieć maksymalnie 100 znaków.';
    }
    if ($excerpt === '') {
        $errors['excerpt'] = 'Podaj krótki opis wpisu.';
    } elseif (mb_strlen($excerpt) > 255) {
        $errors['excerpt'] = 'Krótki opis może mieć maksymalnie 255 znaków.';
    }
    if ($content === '') {
        $errors['content'] = 'Podaj treść wpisu.';
    } elseif (mb_strlen($content) > 10000) {
        $errors['content'] = 'Treść wpisu może mieć maksymalnie 10000 znaków.';
    }
    $date = DateTime::createFromFormat('Y-m-d', $createdAt);
    if (!$date || $date->format('Y-m-d') !== $createdAt) {
        $errors['created_at'] = 'Podaj poprawną datę wpisu.';
    }

    return [
        'data' => [
            'title' => $title,
            'category' => $category,
            'excerpt' => $excerpt,
            'content' => $content,
            'created_at' => $createdAt,
        ],
        'errors' => $errors,
    ];
}

function adminValidateTestimonial(array $input): array {
    $author = adminString($input, 'author');
    $role = adminString($input, 'role');
    $content = adminString($input, 'content');
    $errors = [];

    if ($author === '') {
        $errors['author'] = 'Podaj autora opinii.';
    } elseif (mb_strlen($author) > 120) {
        $errors['author'] = 'Autor może mieć maksymalnie 120 znaków.';
    }
    if ($role === '') {
        $errors['role'] = 'Podaj rolę autora.';
    } elseif (mb_strlen($role) > 120) {
        $errors['role'] = 'Rola może mieć maksymalnie 120 znaków.';
    }
    if ($content === '') {
        $errors['content'] = 'Podaj treść opinii.';
    } elseif (mb_strlen($content) > 5000) {
        $errors['content'] = 'Treść opinii może mieć maksymalnie 5000 znaków.';
    }

    return [
        'data' => [
            'author' => $author,
            'role' => $role,
            'content' => $content,
        ],
        'errors' => $errors,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Sesja wygasła lub formularz jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
    } else {
        $action = postString('action');
        $id = (int)($_POST['id'] ?? 0);

        if ($action === 'delete') {
            $tables = [
                'cats' => 'cats',
                'products' => 'products',
                'blog' => 'blog_posts',
                'testimonials' => 'testimonials',
                'adoptions' => 'adoption_requests',
                'messages' => 'contact_messages',
            ];
            if (!isset($tables[$section]) || $id <= 0) {
                $errors[] = 'Nieprawidłowa operacja usuwania.';
            } else {
                $stmt = $pdo->prepare('DELETE FROM `' . $tables[$section] . '` WHERE id = :id');
                $stmt->execute(['id' => $id]);
                adminRedirect($section, 'usunieto');
            }
        } elseif ($action === 'role' && $section === 'users') {
            $role = postString('role');
            if (!in_array($role, ['user', 'admin'], true)) {
                $errors[] = 'Wybierz poprawną rolę.';
            } elseif ($id === $currentAdminId) {
                $errors[] = 'Nie możesz zmienić roli własnego konta.';
            } else {
                $target = fetchOne($pdo, 'SELECT id, role FROM users WHERE id = :id', ['id' => $id]);
                if (!$target) {
                    $errors[] = 'Nie znaleziono użytkownika.';
                } elseif ($target['role'] === 'admin' && $role !== 'admin') {
                    $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
                    if ($adminCount <= 1) {
                        $errors[] = 'Nie można odebrać roli ostatniemu administratorowi.';
                    }
                }
                if (!$errors) {
                    $pdo->prepare('UPDATE users SET role = :role WHERE id = :id')->execute(['role' => $role, 'id' => $id]);
                    adminRedirect('users', 'rola');
                }
            }
        } elseif ($action === 'save') {
            if ($section === 'cats') {
                $validated = adminValidateCat($_POST);
                if ($validated['errors']) {
                    $errors = array_values($validated['errors']);
                    $form = $_POST;
                    $editId = $id;
                } else {
                    $data = $validated['data'];
                    if ($id > 0) {
                        if (!fetchOne($pdo, 'SELECT id FROM cats WHERE id = :id', ['id' => $id])) {
                            $errors[] = 'Nie znaleziono kota.';
                            $form = $_POST;
                            $editId = $id;
                        } else {
                            $data['id'] = $id;
                            $pdo->prepare(
                                'UPDATE cats SET name = :name, breed = :breed, age = :age, temperament = :temperament, status = :status,
                                 short_description = :short_description, description = :description, image = :image, featured = :featured
                                 WHERE id = :id'
                            )->execute($data);
                            adminRedirect('cats', 'zapisano');
                        }
                    } else {
                        $data['created_by'] = $currentAdminId;
                        $pdo->prepare(
                            'INSERT INTO cats (name, breed, age, temperament, status, short_description, description, image, featured, created_by)
                             VALUES (:name, :breed, :age, :temperament, :status, :short_description, :description, :image, :featured, :created_by)'
                        )->execute($data);
                        adminRedirect('cats', 'dodano');
                    }
                }
            } elseif ($section === 'products') {
                $validated = adminValidateProduct($_POST);
                if ($validated['errors']) {
                    $errors = array_values($validated['errors']);
                    $form = $_POST;
                    $editId = $id;
                } else {
                    $data = $validated['data'];
                    if ($id > 0) {
                        if (!fetchOne($pdo, 'SELECT id FROM products WHERE id = :id', ['id' => $id])) {
                            $errors[] = 'Nie znaleziono produktu.';
                            $form = $_POST;
                            $editId = $id;
                        } else {
                            $data['id'] = $id;
                            $pdo->prepare(
                                'UPDATE products SET name = :name, category = :category, description = :description,
                                 price = :price, image = :image, featured = :featured WHERE id = :id'
                            )->execute($data);
                            adminRedirect('products', 'zapisano');
                        }
                    } else {
                        $data['created_by'] = $currentAdminId;
                        $pdo->prepare(
                            'INSERT INTO products (name, category, description, price, image, featured, created_by)
                             VALUES (:name, :category, :description, :price, :image, :featured, :created_by)'
                        )->execute($data);
                        adminRedirect('products', 'dodano');
                    }
                }
            } elseif ($section === 'blog') {
                $validated = adminValidateBlogPost($_POST);
                if ($validated['errors']) {
                    $errors = array_values($validated['errors']);
                    $form = $_POST;
                    $editId = $id;
                } else {
                    $data = $validated['data'];
                    if ($id > 0) {
                        if (!fetchOne($pdo, 'SELECT id FROM blog_posts WHERE id = :id', ['id' => $id])) {
                            $errors[] = 'Nie znaleziono wpisu.';
                            $form = $_POST;
                            $editId = $id;
                        } else {
                            $data['id'] = $id;
                            $pdo->prepare(
                                'UPDATE blog_posts SET title = :title, category = :category, excerpt = :excerpt,
                                 content = :content, created_at = :created_at WHERE id = :id'
                            )->execute($data);
                            adminRedirect('blog', 'zapisano');
                        }
                    } else {
                        $data['created_by'] = $currentAdminId;
                        $pdo->prepare(
                            'INSERT INTO blog_posts (title, category, excerpt, content, created_at, created_by)
                             VALUES (:title, :category, :excerpt, :content, :created_at, :created_by)'
                        )->execute($data);
                        adminRedirect('blog', 'dodano');
                    }
                }
            } elseif ($section === 'testimonials') {
                $validated = adminValidateTestimonial($_POST);
                if ($validated['errors']) {
                    $errors = array_values($validated['errors']);
                    $form = $_POST;
                    $editId = $id;
                } else {
                    $data = $validated['data'];
                    if ($id > 0) {
                        if (!fetchOne($pdo, 'SELECT id FROM testimonials WHERE id = :id', ['id' => $id])) {
                            $errors[] = 'Nie znaleziono opinii.';
                            $form = $_POST;
                            $editId = $id;
                        } else {
                            $data['id'] = $id;
                            $pdo->prepare(
                                'UPDATE testimonials SET author = :author, role = :role, content = :content WHERE id = :id'
                            )->execute($data);
                            adminRedirect('testimonials', 'zapisano');
                        }
                    } else {
                        $data['created_by'] = $currentAdminId;
                        $pdo->prepare(
                            'INSERT INTO testimonials (author, role, content, created_by)
                             VALUES (:author, :role, :content, :created_by)'
                        )->execute($data);
                        adminRedirect('testimonials', 'dodano');
                    }
                }
            } else {
                $errors[] = 'Nieprawidłowa operacja zapisu.';
            }
        } else {
            $errors[] = 'Nieprawidłowa operacja.';
        }
    }
}

if (in_array($section, ['cats', 'products', 'blog', 'testimonials'], true) && $form === null && $editId > 0) {
    $tables = ['cats' => 'cats', 'products' => 'products', 'blog' => 'blog_posts', 'testimonials' => 'testimonials'];
    $record = fetchOne($pdo, 'SELECT * FROM `' . $tables[$section] . '` WHERE id = :id', ['id' => $editId]);
    if ($record) {
        $form = $record;
    } else {
        $errors[] = 'Nie znaleziono rekordu do edycji.';
        $editId = 0;
    }
}

if ($section === 'cats' && $form === null) {
    $form = [
        'name' => '',
        'breed' => '',
        'age' => '',
        'temperament' => '',
        'status' => 'Dostępny',
        'short_description' => '',
        'description' => '',
        'image' => 'assets/img/cat.svg',
        'featured' => '0',
    ];
}
if ($section === 'products' && $form === null) {
    $form = [
        'name' => '',
        'category' => '',
        'description' => '',
        'price' => '',
        'image' => 'assets/img/koc.jpg',
        'featured' => '0',
    ];
}
if ($section === 'blog' && $form === null) {
    $form = [
        'title' => '',
        'category' => '',
        'excerpt' => '',
        'content' => '',
        'created_at' => date('Y-m-d'),
    ];
}
if ($section === 'testimonials' && $form === null) {
    $form = [
        'author' => '',
        'role' => '',
        'content' => '',
    ];
}
if (in_array($section, ['cats', 'products'], true)) {
    $form['featured'] = (string)($form['featured'] ?? '0');
}

$cats = $section === 'cats' ? fetchAll($pdo, 'SELECT * FROM cats ORDER BY id DESC') : [];
$products = $section === 'products' ? fetchAll($pdo, 'SELECT * FROM products ORDER BY id DESC') : [];
$posts = $section === 'blog' ? fetchAll($pdo, 'SELECT * FROM blog_posts ORDER BY created_at DESC, id DESC') : [];
$testimonials = $section === 'testimonials' ? fetchAll($pdo, 'SELECT * FROM testimonials ORDER BY id DESC') : [];
$adoptions = $section === 'adoptions' ? fetchAll($pdo, 'SELECT * FROM adoption_requests ORDER BY id DESC') : [];
$messages = $section === 'messages' ? fetchAll($pdo, 'SELECT * FROM contact_messages ORDER BY id DESC') : [];
$users = $section === 'users' ? fetchAll($pdo, 'SELECT id, login, email, role, created_at FROM users ORDER BY id ASC') : [];

require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Administracja</span>
        <h1>Panel administratora</h1>
        <p>Zarządzaj kotami, produktami, poradnikami, opiniami, zgłoszeniami i użytkownikami.</p>
    </div>
</section>
<section class="section">
    <div class="container">
        <nav class="admin-tabs" aria-label="Sekcje panelu">
            <?php foreach ($sections as $key => $label): ?>
                <a href="admin.php?section=<?php echo esc($key); ?>" class="<?php echo $section === $key ? 'active' : ''; ?>"><?php echo esc($label); ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if ($message): ?><div class="alert success"><?php echo esc($message); ?></div><?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert error">
                <?php foreach ($errors as $error): ?><div><?php echo esc($error); ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($section === 'cats'): ?>
            <div class="glass-card admin-form-card" id="form">
                <div class="card-body">
                    <h2><?php echo $editId > 0 ? 'Edytuj kota' : 'Dodaj kota'; ?></h2>
                    <form class="styled-form" method="post" action="admin.php?section=cats">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="save">
                        <?php if ($editId > 0): ?><input type="hidden" name="id" value="<?php echo $editId; ?>"><?php endif; ?>
                        <div class="form-grid">
                            <label>Imię *
                                <input type="text" name="name" value="<?php echo esc((string)($form['name'] ?? '')); ?>" required maxlength="100">
                            </label>
                            <label>Rasa *
                                <input type="text" name="breed" value="<?php echo esc((string)($form['breed'] ?? '')); ?>" required maxlength="100">
                            </label>
                            <label>Wiek (lata) *
                                <input type="number" name="age" value="<?php echo esc((string)($form['age'] ?? '')); ?>" required min="0" max="40" step="1">
                            </label>
                            <label>Status adopcji *
                                <select name="status" required>
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?php echo esc($status); ?>" <?php echo ($form['status'] ?? '') === $status ? 'selected' : ''; ?>><?php echo esc($status); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="full">Temperament *
                                <input type="text" name="temperament" value="<?php echo esc((string)($form['temperament'] ?? '')); ?>" required maxlength="150">
                            </label>
                            <label class="full">Krótki opis *
                                <textarea name="short_description" rows="2" required maxlength="255"><?php echo esc((string)($form['short_description'] ?? '')); ?></textarea>
                            </label>
                            <label class="full">Pełny opis *
                                <textarea name="description" rows="6" required maxlength="5000"><?php echo esc((string)($form['description'] ?? '')); ?></textarea>
                            </label>
                            <label class="full">Ścieżka lub adres zdjęcia *
                                <input type="text" name="image" value="<?php echo esc((string)($form['image'] ?? '')); ?>" required maxlength="255">
                            </label>
                            <label class="checkbox-label full">
                                <input type="checkbox" name="featured" value="1" <?php echo $form['featured'] === '1' ? 'checked' : ''; ?>>
                                Wyróżnij kota na stronie głównej
                            </label>
                        </div>
                        <div class="hero-actions">
                            <button class="btn btn-primary" type="submit"><?php echo $editId > 0 ? 'Zapisz zmiany' : 'Dodaj kota'; ?></button>
                            <?php if ($editId > 0): ?><a class="btn btn-ghost" href="admin.php?section=cats">Anuluj</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            <div class="glass-card">
                <div class="card-body">
                    <h2>Koty w bazie</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Kot</th><th>Status</th><th>Wyróżniony</th><th>Dodał</th><th>Akcje</th></tr></thead>
                            <tbody>
                            <?php foreach ($cats as $cat): ?>
                                <tr>
                                    <td><?php echo (int)$cat['id']; ?></td>
                                    <td><strong><?php echo esc($cat['name']); ?></strong><br><span class="admin-meta"><?php echo esc($cat['breed']); ?></span></td>
                                    <td><?php echo esc($cat['status']); ?></td>
                                    <td><?php echo (int)$cat['featured'] === 1 ? 'Tak' : 'Nie'; ?></td>
                                    <td><?php echo (int)($cat['created_by'] ?? 0) ?: '—'; ?></td>
                                    <td>
                                        <div class="admin-actions">
                                            <a class="btn btn-ghost" href="admin.php?section=cats&edit=<?php echo (int)$cat['id']; ?>#form">Edytuj</a>
                                            <form method="post" action="admin.php?section=cats" onsubmit="return confirm('Czy na pewno usunąć?');">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
                                                <button class="btn btn-danger" type="submit">Usuń</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif ($section === 'products'): ?>
            <div class="glass-card admin-form-card" id="form">
                <div class="card-body">
                    <h2><?php echo $editId > 0 ? 'Edytuj produkt' : 'Dodaj produkt'; ?></h2>
                    <form class="styled-form" method="post" action="admin.php?section=products">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="save">
                        <?php if ($editId > 0): ?><input type="hidden" name="id" value="<?php echo $editId; ?>"><?php endif; ?>
                        <div class="form-grid">
                            <label>Nazwa produktu *
                                <input type="text" name="name" value="<?php echo esc((string)($form['name'] ?? '')); ?>" required maxlength="160">
                            </label>
                            <label>Kategoria *
                                <input type="text" name="category" value="<?php echo esc((string)($form['category'] ?? '')); ?>" required maxlength="100">
                            </label>
                            <label>Cena (zł) *
                                <input type="text" name="price" value="<?php echo esc((string)($form['price'] ?? '')); ?>" required maxlength="12" inputmode="decimal" placeholder="np. 59,99">
                            </label>
                            <label>Ścieżka lub adres zdjęcia *
                                <input type="text" name="image" value="<?php echo esc((string)($form['image'] ?? '')); ?>" required maxlength="255">
                            </label>
                            <label class="full">Opis produktu *
                                <textarea name="description" rows="4" required maxlength="255"><?php echo esc((string)($form['description'] ?? '')); ?></textarea>
                            </label>
                            <label class="checkbox-label full">
                                <input type="checkbox" name="featured" value="1" <?php echo $form['featured'] === '1' ? 'checked' : ''; ?>>
                                Oznacz jako bestseller
                            </label>
                        </div>
                        <div class="hero-actions">
                            <button class="btn btn-primary" type="submit"><?php echo $editId > 0 ? 'Zapisz zmiany' : 'Dodaj produkt'; ?></button>
                            <?php if ($editId > 0): ?><a class="btn btn-ghost" href="admin.php?section=products">Anuluj</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            <div class="glass-card">
                <div class="card-body">
                    <h2>Produkty w sklepie</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Produkt</th><th>Kategoria</th><th>Cena</th><th>Bestseller</th><th>Dodał</th><th>Akcje</th></tr></thead>
                            <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td><?php echo (int)$product['id']; ?></td>
                                    <td><strong><?php echo esc($product['name']); ?></strong></td>
                                    <td><?php echo esc($product['category']); ?></td>
                                    <td><?php echo number_format((float)$product['price'], 2, ',', ' '); ?> zł</td>
                                    <td><?php echo (int)$product['featured'] === 1 ? 'Tak' : 'Nie'; ?></td>
                                    <td><?php echo (int)($product['created_by'] ?? 0) ?: '—'; ?></td>
                                    <td>
                                        <div class="admin-actions">
                                            <a class="btn btn-ghost" href="admin.php?section=products&edit=<?php echo (int)$product['id']; ?>#form">Edytuj</a>
                                            <form method="post" action="admin.php?section=products" onsubmit="return confirm('Czy na pewno usunąć?');">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int)$product['id']; ?>">
                                                <button class="btn btn-danger" type="submit">Usuń</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif ($section === 'blog'): ?>
            <div class="glass-card admin-form-card" id="form">
                <div class="card-body">
                    <h2><?php echo $editId > 0 ? 'Edytuj wpis' : 'Dodaj wpis'; ?></h2>
                    <form class="styled-form" method="post" action="admin.php?section=blog">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="save">
                        <?php if ($editId > 0): ?><input type="hidden" name="id" value="<?php echo $editId; ?>"><?php endif; ?>
                        <div class="form-grid">
                            <label>Tytuł *
                                <input type="text" name="title" value="<?php echo esc((string)($form['title'] ?? '')); ?>" required maxlength="180">
                            </label>
                            <label>Kategoria *
                                <input type="text" name="category" value="<?php echo esc((string)($form['category'] ?? '')); ?>" required maxlength="100">
                            </label>
                            <label>Data publikacji *
                                <input type="date" name="created_at" value="<?php echo esc((string)($form['created_at'] ?? '')); ?>" required>
                            </label>
                            <label class="full">Krótki opis *
                                <textarea name="excerpt" rows="2" required maxlength="255"><?php echo esc((string)($form['excerpt'] ?? '')); ?></textarea>
                            </label>
                            <label class="full">Treść *
                                <textarea name="content" rows="8" required maxlength="10000"><?php echo esc((string)($form['content'] ?? '')); ?></textarea>
                            </label>
                        </div>
                        <div class="hero-actions">
                            <button class="btn btn-primary" type="submit"><?php echo $editId > 0 ? 'Zapisz zmiany' : 'Dodaj wpis'; ?></button>
                            <?php if ($editId > 0): ?><a class="btn btn-ghost" href="admin.php?section=blog">Anuluj</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            <div class="glass-card">
                <div class="card-body">
                    <h2>Wpisy poradnika</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Tytuł</th><th>Kategoria</th><th>Data</th><th>Akcje</th></tr></thead>
                            <tbody>
                            <?php foreach ($posts as $post): ?>
                                <tr>
                                    <td><?php echo (int)$post['id']; ?></td>
                                    <td><strong><?php echo esc($post['title']); ?></strong></td>
                                    <td><?php echo esc($post['category']); ?></td>
                                    <td><?php echo esc($post['created_at']); ?></td>
                                    <td>
                                        <div class="admin-actions">
                                            <a class="btn btn-ghost" href="admin.php?section=blog&edit=<?php echo (int)$post['id']; ?>#form">Edytuj</a>
                                            <form method="post" action="admin.php?section=blog" onsubmit="return confirm('Czy na pewno usunąć?');">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int)$post['id']; ?>">
                                                <button class="btn btn-danger" type="submit">Usuń</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif ($section === 'testimonials'): ?>
            <div class="glass-card admin-form-card" id="form">
                <div class="card-body">
                    <h2><?php echo $editId > 0 ? 'Edytuj opinię' : 'Dodaj opinię'; ?></h2>
                    <form class="styled-form" method="post" action="admin.php?section=testimonials">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="save">
                        <?php if ($editId > 0): ?><input type="hidden" name="id" value="<?php echo $editId; ?>"><?php endif; ?>
                        <div class="form-grid">
                            <label>Autor *
                                <input type="text" name="author" value="<?php echo esc((string)($form['author'] ?? '')); ?>" required maxlength="120">
                            </label>
                            <label>Rola *
                                <input type="text" name="role" value="<?php echo esc((string)($form['role'] ?? '')); ?>" required maxlength="120">
                            </label>
                            <label class="full">Treść opinii *
                                <textarea name="content" rows="4" required maxlength="5000"><?php echo esc((string)($form['content'] ?? '')); ?></textarea>
                            </label>
                        </div>
                        <div class="hero-actions">
                            <button class="btn btn-primary" type="submit"><?php echo $editId > 0 ? 'Zapisz zmiany' : 'Dodaj opinię'; ?></button>
                            <?php if ($editId > 0): ?><a class="btn btn-ghost" href="admin.php?section=testimonials">Anuluj</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
            <div class="glass-card">
                <div class="card-body">
                    <h2>Opinie na stronie głównej</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Autor</th><th>Rola</th><th>Treść</th><th>Akcje</th></tr></thead>
                            <tbody>
                            <?php foreach ($testimonials as $item): ?>
                                <tr>
                                    <td><?php echo (int)$item['id']; ?></td>
                                    <td><strong><?php echo esc($item['author']); ?></strong></td>
                                    <td><?php echo esc($item['role']); ?></td>
                                    <td><?php echo esc($item['content']); ?></td>
                                    <td>
                                        <div class="admin-actions">
                                            <a class="btn btn-ghost" href="admin.php?section=testimonials&edit=<?php echo (int)$item['id']; ?>#form">Edytuj</a>
                                            <form method="post" action="admin.php?section=testimonials" onsubmit="return confirm('Czy na pewno usunąć?');">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
                                                <button class="btn btn-danger" type="submit">Usuń</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif ($section === 'adoptions'): ?>
            <div class="glass-card">
                <div class="card-body">
                    <h2>Zgłoszenia adopcyjne</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Osoba</th><th>Kot</th><th>Wiadomość</th><th>Data</th><th>Akcje</th></tr></thead>
                            <tbody>
                            <?php foreach ($adoptions as $item): ?>
                                <tr>
                                    <td><?php echo (int)$item['id']; ?></td>
                                    <td><strong><?php echo esc($item['name']); ?></strong><br><span class="admin-meta"><?php echo esc($item['email']); ?><?php echo $item['phone'] ? ' · ' . esc($item['phone']) : ''; ?></span></td>
                                    <td><?php echo esc($item['cat_name']); ?></td>
                                    <td><?php echo esc($item['message']); ?></td>
                                    <td><?php echo esc($item['created_at']); ?></td>
                                    <td>
                                        <form method="post" action="admin.php?section=adoptions" onsubmit="return confirm('Czy na pewno usunąć?');">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
                                            <button class="btn btn-danger" type="submit">Usuń</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif ($section === 'messages'): ?>
            <div class="glass-card">
                <div class="card-body">
                    <h2>Wiadomości kontaktowe</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Osoba</th><th>Temat</th><th>Treść</th><th>Data</th><th>Akcje</th></tr></thead>
                            <tbody>
                            <?php foreach ($messages as $item): ?>
                                <tr>
                                    <td><?php echo (int)$item['id']; ?></td>
                                    <td><strong><?php echo esc($item['name']); ?></strong><br><span class="admin-meta"><?php echo esc($item['email']); ?></span></td>
                                    <td><?php echo esc($item['topic']); ?></td>
                                    <td><?php echo esc($item['content']); ?></td>
                                    <td><?php echo esc($item['created_at']); ?></td>
                                    <td>
                                        <form method="post" action="admin.php?section=messages" onsubmit="return confirm('Czy na pewno usunąć?');">
                                            <?php echo csrfField(); ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo (int)$item['id']; ?>">
                                            <button class="btn btn-danger" type="submit">Usuń</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php elseif ($section === 'users'): ?>
            <div class="glass-card">
                <div class="card-body">
                    <h2>Użytkownicy</h2>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>ID</th><th>Login</th><th>E-mail</th><th>Rola</th><th>Data utworzenia</th><th>Akcje</th></tr></thead>
                            <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo (int)$user['id']; ?></td>
                                    <td><strong><?php echo esc($user['login']); ?></strong></td>
                                    <td><?php echo esc($user['email']); ?></td>
                                    <td><?php echo $user['role'] === 'admin' ? 'Administrator' : 'Użytkownik'; ?></td>
                                    <td><?php echo esc($user['created_at']); ?></td>
                                    <td>
                                        <?php if ((int)$user['id'] === $currentAdminId): ?>
                                            <span class="admin-meta">Twoje konto</span>
                                        <?php else: ?>
                                            <form method="post" action="admin.php?section=users" class="admin-actions">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="action" value="role">
                                                <input type="hidden" name="id" value="<?php echo (int)$user['id']; ?>">
                                                <select name="role" aria-label="Rola użytkownika <?php echo esc($user['login']); ?>">
                                                    <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>Użytkownik</option>
                                                    <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Administrator</option>
                                                </select>
                                                <button class="btn btn-ghost" type="submit">Zapisz rolę</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
