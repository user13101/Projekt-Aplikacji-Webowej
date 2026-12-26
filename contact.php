<?php
$pageTitle = 'Kocie Centrum | Kontakt';
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$message = '';
$errors = [];
$form = ['name' => '', 'email' => '', 'topic' => '', 'content' => ''];

if (isset($_GET['wyslano']) && $_GET['wyslano'] === '1') {
    $message = 'Wiadomość została zapisana w bazie danych.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = postString('name');
    $form['email'] = postString('email');
    $form['topic'] = postString('topic');
    $form['content'] = postString('content');

    if (!verifyCsrf()) {
        $errors[] = 'Sesja wygasła lub formularz jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
    } else {
        if ($form['name'] === '') {
            $errors[] = 'Podaj imię.';
        } elseif (mb_strlen($form['name']) > 120) {
            $errors[] = 'Imię może mieć maksymalnie 120 znaków.';
        }
        if ($form['email'] === '') {
            $errors[] = 'Podaj adres e-mail.';
        } elseif (mb_strlen($form['email']) > 150) {
            $errors[] = 'Adres e-mail może mieć maksymalnie 150 znaków.';
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Podaj poprawny adres e-mail.';
        }
        if (mb_strlen($form['topic']) > 180) {
            $errors[] = 'Temat może mieć maksymalnie 180 znaków.';
        }
        if ($form['content'] === '') {
            $errors[] = 'Podaj treść wiadomości.';
        } elseif (mb_strlen($form['content']) > 5000) {
            $errors[] = 'Wiadomość może mieć maksymalnie 5000 znaków.';
        }
        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, topic, content) VALUES (:name, :email, :topic, :content)');
            $stmt->execute([
                'name' => $form['name'],
                'email' => $form['email'],
                'topic' => $form['topic'],
                'content' => $form['content'],
            ]);
            header('Location: contact.php?wyslano=1', true, 303);
            exit;
        }
    }
}

require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Kontakt</span>
        <h1>Skontaktuj się z Kocim Centrum</h1>
        <p>Formularz kontaktowy zapisuje zapytania w bazie, dzięki czemu możesz je przeglądać w panelu.</p>
    </div>
</section>
<section class="section">
    <div class="container adoption-layout">
        <article class="glass-card">
            <div class="card-body">
                <h2>Dane kontaktowe</h2>
                <p>E-mail: kontakt@kociecentrum.local</p>
                <p>Telefon: +48 555 222 111</p>
                <p>Godziny: pon.-pt. 9:00–18:00</p>
                <img src="assets/img/cat-contact.svg" alt="Ilustracja kota z listem" width="640" height="480" loading="lazy">
            </div>
        </article>
        <article class="glass-card">
            <div class="card-body">
                <h2>Napisz wiadomość</h2>
                <?php if ($message): ?><div class="alert success"><?php echo esc($message); ?></div><?php endif; ?>
                <?php if ($errors): ?>
                    <div class="alert error">
                        <?php foreach ($errors as $error): ?><div><?php echo esc($error); ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form class="styled-form" method="post" action="contact.php">
                    <?php echo csrfField(); ?>
                    <label>Imię *
                        <input type="text" name="name" value="<?php echo esc($form['name']); ?>" required maxlength="120" autocomplete="name">
                    </label>
                    <label>E-mail *
                        <input type="email" name="email" value="<?php echo esc($form['email']); ?>" required maxlength="150" autocomplete="email">
                    </label>
                    <label>Temat
                        <input type="text" name="topic" value="<?php echo esc($form['topic']); ?>" maxlength="180">
                    </label>
                    <label>Treść wiadomości *
                        <textarea name="content" rows="6" required maxlength="5000"><?php echo esc($form['content']); ?></textarea>
                    </label>
                    <button class="btn btn-primary" type="submit">Wyślij wiadomość</button>
                </form>
            </div>
        </article>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
