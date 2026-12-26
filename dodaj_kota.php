<?php
$pageTitle = 'Kocie Centrum | Dodaj kota';
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: logowanie.php');
    exit;
}

$statuses = ['Dostępny', 'W trakcie adopcji', 'Zarezerwowany'];
$errors = [];
$editId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$existing = null;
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

if ($editId > 0) {
    $existing = fetchOne($pdo, 'SELECT * FROM cats WHERE id = :id', ['id' => $editId]);
    if (!$existing || !canManageRecord($existing)) {
        header('Location: cats.php');
        exit;
    }
    $pageTitle = 'Kocie Centrum | Edytuj kota';
    $form = [
        'name' => $existing['name'],
        'breed' => $existing['breed'],
        'age' => $existing['age'],
        'temperament' => $existing['temperament'],
        'status' => $existing['status'],
        'short_description' => $existing['short_description'],
        'description' => $existing['description'],
        'image' => $existing['image'],
        'featured' => (string)$existing['featured'],
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = postString('name');
    $form['breed'] = postString('breed');
    $form['age'] = postString('age');
    $form['temperament'] = postString('temperament');
    $form['status'] = postString('status');
    $form['short_description'] = postString('short_description');
    $form['description'] = postString('description');
    $form['image'] = postString('image');
    $form['featured'] = isset($_POST['featured']) ? '1' : '0';

    if (!verifyCsrf()) {
        $errors[] = 'Sesja wygasła lub formularz jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
    } else {
        if ($form['name'] === '') {
            $errors[] = 'Podaj imię kota.';
        } elseif (mb_strlen($form['name']) > 100) {
            $errors[] = 'Imię kota może mieć maksymalnie 100 znaków.';
        }

        if ($form['breed'] === '') {
            $errors[] = 'Podaj rasę kota.';
        } elseif (mb_strlen($form['breed']) > 100) {
            $errors[] = 'Rasa może mieć maksymalnie 100 znaków.';
        }

        $age = filter_var($form['age'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 0, 'max_range' => 40],
        ]);
        if ($age === false) {
            $errors[] = 'Podaj wiek kota jako liczbę całkowitą od 0 do 40 lat.';
        }

        if ($form['temperament'] === '') {
            $errors[] = 'Podaj temperament kota.';
        } elseif (mb_strlen($form['temperament']) > 150) {
            $errors[] = 'Temperament może mieć maksymalnie 150 znaków.';
        }

        if (!in_array($form['status'], $statuses, true)) {
            $errors[] = 'Wybierz poprawny status adopcji.';
        }

        if ($form['short_description'] === '') {
            $errors[] = 'Podaj krótki opis kota.';
        } elseif (mb_strlen($form['short_description']) > 255) {
            $errors[] = 'Krótki opis może mieć maksymalnie 255 znaków.';
        }

        if ($form['description'] === '') {
            $errors[] = 'Podaj pełny opis kota.';
        } elseif (mb_strlen($form['description']) > 5000) {
            $errors[] = 'Pełny opis może mieć maksymalnie 5000 znaków.';
        }

        if ($form['image'] === '') {
            $errors[] = 'Podaj ścieżkę lub adres zdjęcia kota.';
        } elseif (mb_strlen($form['image']) > 255) {
            $errors[] = 'Ścieżka do zdjęcia może mieć maksymalnie 255 znaków.';
        }

        if (!$errors) {
            try {
                if ($editId > 0) {
                    $stmt = $pdo->prepare(
                        'UPDATE cats SET name = :name, breed = :breed, age = :age, temperament = :temperament, status = :status,
                         short_description = :short_description, description = :description, image = :image, featured = :featured
                         WHERE id = :id'
                    );
                    $stmt->execute([
                        'name' => $form['name'],
                        'breed' => $form['breed'],
                        'age' => $age,
                        'temperament' => $form['temperament'],
                        'status' => $form['status'],
                        'short_description' => $form['short_description'],
                        'description' => $form['description'],
                        'image' => $form['image'],
                        'featured' => $form['featured'] === '1' ? 1 : 0,
                        'id' => $editId,
                    ]);
                    header('Location: cat.php?id=' . $editId, true, 303);
                    exit;
                }
                $stmt = $pdo->prepare(
                    'INSERT INTO cats (name, breed, age, temperament, status, short_description, description, image, featured, created_by)
                     VALUES (:name, :breed, :age, :temperament, :status, :short_description, :description, :image, :featured, :created_by)'
                );
                $stmt->execute([
                    'name' => $form['name'],
                    'breed' => $form['breed'],
                    'age' => $age,
                    'temperament' => $form['temperament'],
                    'status' => $form['status'],
                    'short_description' => $form['short_description'],
                    'description' => $form['description'],
                    'image' => $form['image'],
                    'featured' => $form['featured'] === '1' ? 1 : 0,
                    'created_by' => (int)currentUser()['id'],
                ]);
                $newId = (int)$pdo->lastInsertId();
                header('Location: cat.php?id=' . $newId, true, 303);
                exit;
            } catch (PDOException $e) {
                $errors[] = $editId > 0 ? 'Nie udało się zapisać kota. Spróbuj ponownie później.' : 'Nie udało się dodać kota. Spróbuj ponownie później.';
            }
        }
    }
}

require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Koty</span>
        <h1><?php echo $editId > 0 ? 'Edytuj kota' : 'Dodaj kota do bazy'; ?></h1>
        <p><?php echo $editId > 0 ? 'Zmień dane kota i zapisz zmiany.' : 'Uzupełnij profil nowego kota. Po zapisaniu pojawi się na liście i otrzyma własną stronę profilu.'; ?></p>
    </div>
</section>
<section class="section">
    <div class="container auth-wrap">
        <article class="glass-card form-card">
            <div class="card-body">
                <h2><?php echo $editId > 0 ? 'Edytuj kota' : 'Nowy kot'; ?></h2>
                <?php if ($errors): ?>
                    <div class="alert error">
                        <?php foreach ($errors as $error): ?><div><?php echo esc($error); ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form class="styled-form" method="post" action="dodaj_kota.php<?php echo $editId > 0 ? '?id=' . $editId : ''; ?>">
                    <?php echo csrfField(); ?>
                    <?php if ($editId > 0): ?><input type="hidden" name="id" value="<?php echo $editId; ?>"><?php endif; ?>
                    <div class="form-grid">
                        <label>Imię *
                            <input type="text" name="name" value="<?php echo esc($form['name']); ?>" required maxlength="100" autocomplete="off">
                        </label>
                        <label>Rasa *
                            <input type="text" name="breed" value="<?php echo esc($form['breed']); ?>" required maxlength="100" autocomplete="off">
                        </label>
                        <label>Wiek (lata) *
                            <input type="number" name="age" value="<?php echo esc($form['age']); ?>" required min="0" max="40" step="1">
                        </label>
                        <label>Status adopcji *
                            <select name="status" required>
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?php echo esc($status); ?>" <?php echo $form['status'] === $status ? 'selected' : ''; ?>><?php echo esc($status); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="full">Temperament *
                            <input type="text" name="temperament" value="<?php echo esc($form['temperament']); ?>" required maxlength="150" autocomplete="off">
                        </label>
                        <label class="full">Krótki opis *
                            <textarea name="short_description" rows="2" required maxlength="255"><?php echo esc($form['short_description']); ?></textarea>
                        </label>
                        <label class="full">Pełny opis *
                            <textarea name="description" rows="6" required maxlength="5000"><?php echo esc($form['description']); ?></textarea>
                        </label>
                        <label class="full">Ścieżka lub adres zdjęcia *
                            <input type="text" name="image" value="<?php echo esc($form['image']); ?>" required maxlength="255">
                            <span class="form-hint">Np. assets/img/cat.svg lub pełny adres URL zdjęcia.</span>
                        </label>
                        <label class="checkbox-label full">
                            <input type="checkbox" name="featured" value="1" <?php echo $form['featured'] === '1' ? 'checked' : ''; ?>>
                            Wyróżnij kota na stronie głównej
                        </label>
                    </div>
                    <div class="hero-actions">
                        <button class="btn btn-primary" type="submit"><?php echo $editId > 0 ? 'Zapisz zmiany' : 'Dodaj kota'; ?></button>
                        <a class="btn btn-ghost" href="<?php echo $editId > 0 ? 'cat.php?id=' . $editId : 'cats.php'; ?>"><?php echo $editId > 0 ? 'Anuluj' : 'Wróć do listy'; ?></a>
                    </div>
                </form>
            </div>
        </article>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
