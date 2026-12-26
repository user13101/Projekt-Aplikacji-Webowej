<?php
$pageTitle = 'Kocie Centrum | Dodaj produkt';
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: logowanie.php');
    exit;
}

$errors = [];
$form = [
    'name' => '',
    'category' => '',
    'description' => '',
    'price' => '',
    'image' => 'assets/img/koc.jpg',
    'featured' => '0',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = postString('name');
    $form['category'] = postString('category');
    $form['description'] = postString('description');
    $form['price'] = postString('price');
    $form['image'] = postString('image');
    $form['featured'] = isset($_POST['featured']) ? '1' : '0';

    if (!verifyCsrf()) {
        $errors[] = 'Sesja wygasła lub formularz jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
    } else {
        if ($form['name'] === '') {
            $errors[] = 'Podaj nazwę produktu.';
        } elseif (mb_strlen($form['name']) > 160) {
            $errors[] = 'Nazwa produktu może mieć maksymalnie 160 znaków.';
        }

        if ($form['category'] === '') {
            $errors[] = 'Podaj kategorię produktu.';
        } elseif (mb_strlen($form['category']) > 100) {
            $errors[] = 'Kategoria może mieć maksymalnie 100 znaków.';
        }

        if ($form['description'] === '') {
            $errors[] = 'Podaj opis produktu.';
        } elseif (mb_strlen($form['description']) > 255) {
            $errors[] = 'Opis produktu może mieć maksymalnie 255 znaków.';
        }

        $priceInput = str_replace(',', '.', $form['price']);
        $price = null;
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $priceInput)) {
            $errors[] = 'Podaj poprawną cenę, np. 49,99.';
        } else {
            $price = number_format((float)$priceInput, 2, '.', '');
        }

        if ($form['image'] === '') {
            $errors[] = 'Podaj ścieżkę lub adres zdjęcia produktu.';
        } elseif (mb_strlen($form['image']) > 255) {
            $errors[] = 'Ścieżka do zdjęcia może mieć maksymalnie 255 znaków.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO products (name, category, description, price, image, featured, created_by)
                     VALUES (:name, :category, :description, :price, :image, :featured, :created_by)'
                );
                $stmt->execute([
                    'name' => $form['name'],
                    'category' => $form['category'],
                    'description' => $form['description'],
                    'price' => $price,
                    'image' => $form['image'],
                    'featured' => $form['featured'] === '1' ? 1 : 0,
                    'created_by' => (int)currentUser()['id'],
                ]);
                header('Location: shop.php?dodano=1', true, 303);
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Nie udało się dodać produktu. Spróbuj ponownie później.';
            }
        }
    }
}

require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Sklep</span>
        <h1>Dodaj produkt do sklepu</h1>
        <p>Wpisz dane nowego akcesorium. Po zapisaniu produkt od razu pojawi się w ofercie sklepu.</p>
    </div>
</section>
<section class="section">
    <div class="container auth-wrap">
        <article class="glass-card form-card">
            <div class="card-body">
                <h2>Nowy produkt</h2>
                <?php if ($errors): ?>
                    <div class="alert error">
                        <?php foreach ($errors as $error): ?><div><?php echo esc($error); ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form class="styled-form" method="post" action="dodaj_produkt.php">
                    <?php echo csrfField(); ?>
                    <div class="form-grid">
                        <label>Nazwa produktu *
                            <input type="text" name="name" value="<?php echo esc($form['name']); ?>" required maxlength="160" autocomplete="off">
                        </label>
                        <label>Kategoria *
                            <input type="text" name="category" value="<?php echo esc($form['category']); ?>" list="categoryOptions" required maxlength="100" autocomplete="off">
                            <datalist id="categoryOptions">
                                <option value="Legowiska"></option>
                                <option value="Drapaki"></option>
                                <option value="Zabawki"></option>
                                <option value="Akcesoria"></option>
                                <option value="Tekstylia"></option>
                            </datalist>
                        </label>
                        <label>Cena (zł) *
                            <input type="text" name="price" value="<?php echo esc($form['price']); ?>" required maxlength="12" inputmode="decimal" placeholder="np. 59,99">
                        </label>
                        <label>Ścieżka lub adres zdjęcia *
                            <input type="text" name="image" value="<?php echo esc($form['image']); ?>" required maxlength="255">
                            <span class="form-hint">Np. assets/img/koc.jpg lub pełny adres URL zdjęcia.</span>
                        </label>
                        <label class="full">Opis produktu *
                            <textarea name="description" rows="4" required maxlength="255"><?php echo esc($form['description']); ?></textarea>
                        </label>
                        <label class="checkbox-label full">
                            <input type="checkbox" name="featured" value="1" <?php echo $form['featured'] === '1' ? 'checked' : ''; ?>>
                            Oznacz jako bestseller
                        </label>
                    </div>
                    <div class="hero-actions">
                        <button class="btn btn-primary" type="submit">Dodaj produkt</button>
                        <a class="btn btn-ghost" href="shop.php">Wróć do sklepu</a>
                    </div>
                </form>
            </div>
        </article>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
