<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cat = fetchOne($pdo, "SELECT * FROM cats WHERE id = :id", ['id' => $id]);
if (!$cat) {
    header('Location: cats.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    ensureCatViewsColumn($pdo);
    $stmt = $pdo->prepare('UPDATE cats SET views = views + 1 WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $cat['views'] = (int)($cat['views'] ?? 0) + 1;
}

$canAdopt = $cat['status'] === 'Dostępny';
$message = '';
$errors = [];
$form = ['name' => '', 'email' => '', 'phone' => '', 'city' => '', 'message' => ''];

if (isset($_GET['wyslano'])) {
    $message = 'Dziękujemy! Zgłoszenie adopcyjne zostało zapisane. Skontaktujemy się z Tobą w sprawie kolejnych kroków.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canAdopt) {
        $errors[] = 'Ten kot nie jest obecnie dostępny do adopcji.';
    } elseif (!verifyCsrf()) {
        $errors[] = 'Sesja wygasła lub formularz jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
    } else {
        $form['name'] = postString('name');
        $form['email'] = postString('email');
        $form['phone'] = postString('phone');
        $form['city'] = postString('city');
        $form['message'] = postString('message');

        if ($form['name'] === '') {
            $errors[] = 'Podaj imię i nazwisko.';
        } elseif (mb_strlen($form['name']) > 120) {
            $errors[] = 'Imię i nazwisko może mieć maksymalnie 120 znaków.';
        }
        if ($form['email'] === '') {
            $errors[] = 'Podaj adres e-mail.';
        } elseif (mb_strlen($form['email']) > 150) {
            $errors[] = 'Adres e-mail może mieć maksymalnie 150 znaków.';
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Podaj poprawny adres e-mail.';
        }
        if (mb_strlen($form['phone']) > 60) {
            $errors[] = 'Telefon może mieć maksymalnie 60 znaków.';
        }
        if (mb_strlen($form['city']) > 120) {
            $errors[] = 'Miasto może mieć maksymalnie 120 znaków.';
        }
        if (mb_strlen($form['message']) > 5000) {
            $errors[] = 'Wiadomość może mieć maksymalnie 5000 znaków.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare("INSERT INTO adoption_requests (name, email, phone, city, cat_name, message) VALUES (:name, :email, :phone, :city, :cat_name, :message)");
            $stmt->execute([
                'name' => $form['name'],
                'email' => $form['email'],
                'phone' => $form['phone'],
                'city' => $form['city'],
                'cat_name' => $cat['name'],
                'message' => $form['message'],
            ]);
            header('Location: cat.php?id=' . (int)$cat['id'] . '&wyslano=1#adopcja', true, 303);
            exit;
        }
    }
}

$pageTitle = 'Kocie Centrum | ' . $cat['name'];
require_once 'includes/header.php';
?>
<section class="section">
    <div class="container detail-layout">
        <div class="detail-image">
            <img src="<?php echo esc($cat['image']); ?>" alt="<?php echo esc($cat['name']); ?>" width="900" height="700">
        </div>
        <div class="detail-copy">
            <span class="eyebrow">Profil kota</span>
            <h1><?php echo esc($cat['name']); ?></h1>
            <p class="lead"><?php echo esc($cat['description']); ?></p>
            <div class="detail-grid">
                <article><strong>Rasa: </strong><span><?php echo esc($cat['breed']); ?></span></article>
                <article><strong>Wiek: </strong><span><?php echo esc(wiekKota((int)$cat['age'])); ?></span></article>
                <article><strong>Temperament: </strong><span><?php echo esc($cat['temperament']); ?></span></article>
                <article><strong>Status: </strong><span><?php echo esc($cat['status']); ?></span></article>
                <article><strong>Wyświetlenia: </strong><span><?php echo (int)($cat['views'] ?? 0); ?></span></article>
            </div>
            <div class="hero-actions">
                <?php echo favButton('cat', (int)$cat['id'], $cat['name'], 'fav-btn-hero', true); ?>
                <?php if ($canAdopt): ?>
                    <a class="btn btn-primary" href="#adopcja">Wypełnij formularz adopcyjny</a>
                <?php endif; ?>
                <?php if (canManageRecord($cat)): ?>
                    <a class="btn btn-ghost" href="dodaj_kota.php?id=<?php echo (int)$cat['id']; ?>">Edytuj kota</a>
                    <form method="post" action="usun_kota.php" onsubmit="return confirm('Czy na pewno usunąć?');">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
                        <button class="btn btn-danger" type="submit">Usuń kota</button>
                    </form>
                <?php endif; ?>
                <a class="btn btn-ghost" href="cats.php">Wróć do listy</a>
            </div>
        </div>
    </div>
</section>

<section class="section adoption-section" id="adopcja">
    <div class="container">
        <?php if ($canAdopt): ?>
            <div class="section-head">
                <div>
                    <span class="eyebrow">Adopcja</span>
                    <h2>Adoptuj kota: <?php echo esc($cat['name']); ?></h2>
                    <p class="section-sub">Wypełnij formularz, a zgłoszenie trafi bezpośrednio do naszego zespołu.</p>
                </div>
            </div>
            <div class="adoption-layout">
                <div class="glass-card">
                    <div class="card-body">
                        <h2>Jak wygląda proces?</h2>
                        <ol class="step-list">
                            <li>Wybierz kota z bazy.</li>
                            <li>Wypełnij formularz adopcyjny.</li>
                            <li>Poczekaj na kontakt opiekuna.</li>
                            <li>Umów spotkanie i przygotuj dom.</li>
                        </ol>
                        <img src="assets/img/cat-adopt.svg" alt="Ilustracja kota czekającego na adopcję" width="640" height="480" loading="lazy">
                    </div>
                </div>
                <div class="glass-card">
                    <div class="card-body">
                        <h2>Wyślij zgłoszenie</h2>
                        <?php if ($message): ?><div class="alert success"><?php echo esc($message); ?></div><?php endif; ?>
                        <?php if ($errors): ?>
                            <div class="alert error">
                                <?php foreach ($errors as $error): ?><div><?php echo esc($error); ?></div><?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <form class="styled-form" method="post" action="cat.php?id=<?php echo (int)$cat['id']; ?>">
                            <?php echo csrfField(); ?>
                            <div class="selected-cat">
                                <span>Wybrany kot</span>
                                <strong><?php echo esc($cat['name']); ?></strong>
                            </div>
                            <label>Imię i nazwisko *
                                <input type="text" name="name" value="<?php echo esc($form['name']); ?>" required maxlength="120" autocomplete="name">
                            </label>
                            <label>Adres e-mail *
                                <input type="email" name="email" value="<?php echo esc($form['email']); ?>" required maxlength="150" autocomplete="email">
                            </label>
                            <label>Telefon
                                <input type="text" name="phone" value="<?php echo esc($form['phone']); ?>" maxlength="60" autocomplete="tel">
                            </label>
                            <label>Miasto
                                <input type="text" name="city" value="<?php echo esc($form['city']); ?>" maxlength="120" autocomplete="address-level2">
                            </label>
                            <label>Dlaczego chcesz adoptować kota?
                                <textarea name="message" rows="5" maxlength="5000"><?php echo esc($form['message']); ?></textarea>
                            </label>
                            <button class="btn btn-primary" type="submit">Wyślij zgłoszenie</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="glass-card">
                <div class="card-body">
                    <span class="eyebrow">Adopcja</span>
                    <h2>Kot <?php echo esc($cat['name']); ?> nie jest obecnie dostępny do adopcji</h2>
                    <p>Obecny status: <strong><?php echo esc($cat['status']); ?></strong>. Sprawdź pozostałe koty — być może któryś z nich czeka właśnie na Ciebie.</p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="cats.php">Zobacz dostępne koty</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
