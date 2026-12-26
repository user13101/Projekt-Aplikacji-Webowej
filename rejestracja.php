<?php
$pageTitle = 'Kocie Centrum | Rejestracja';
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$errors = [];
$login = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = postString('login');
    $email = postString('email');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $passwordConfirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    if (!verifyCsrf()) {
        $errors[] = 'Sesja wygasła lub formularz jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
    } else {
        if ($login === '') {
            $errors[] = 'Podaj login.';
        } elseif (mb_strlen($login) > 50) {
            $errors[] = 'Login może mieć maksymalnie 50 znaków.';
        } else {
            $existing = fetchOne($pdo, 'SELECT id FROM users WHERE login = :login LIMIT 1', ['login' => $login]);
            if ($existing) {
                $errors[] = 'Ten login jest już zajęty. Wybierz inny.';
            }
        }

        if ($email === '') {
            $errors[] = 'Podaj adres e-mail.';
        } elseif (mb_strlen($email) > 150) {
            $errors[] = 'Adres e-mail może mieć maksymalnie 150 znaków.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Podaj poprawny adres e-mail.';
        }

        if (mb_strlen($password) < 8) {
            $errors[] = 'Hasło musi mieć co najmniej 8 znaków.';
        } elseif ($password !== $passwordConfirm) {
            $errors[] = 'Hasła nie są takie same.';
        }

if (!$errors) {
            try {
                $stmt = $pdo->prepare('INSERT INTO users (login, email, password) VALUES (:login, :email, :password)');
                $stmt->execute([
                    'login' => $login,
                    'email' => $email,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                loginUser([
                    'id' => (int)$pdo->lastInsertId(),
                    'login' => $login,
                    'email' => $email,
                    'role' => 'user',
                ]);
                header('Location: index.php', true, 303);
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'Ten login jest już zajęty. Wybierz inny.';
                } else {
                    $errors[] = 'Nie udało się utworzyć konta. Spróbuj ponownie później.';
                }
            }
        }
    }
}
            }
        }
    }
}
require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Konto</span>
        <h1>Załóż konto w Kocim Centrum</h1>
        <p>Wystarczy login, adres e-mail i hasło, aby dołączyć do społeczności miłośników kotów.</p>
    </div>
</section>
<section class="section">
    <div class="container auth-wrap">
        <article class="glass-card auth-card">
            <div class="card-body">
                <h2>Rejestracja</h2>
                <?php if ($errors): ?>
                    <div class="alert error">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo esc($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form class="styled-form" method="post" action="">
                    <?php echo csrfField(); ?>
                    <label>Login *
                        <input type="text" name="login" value="<?php echo esc($login); ?>" required maxlength="50" autocomplete="username">
                    </label>
                    <label>Adres e-mail *
                        <input type="email" name="email" value="<?php echo esc($email); ?>" required maxlength="150" autocomplete="email">
                    </label>
                    <label>Hasło *
                        <input type="password" name="password" required minlength="8" autocomplete="new-password">
                        <span class="form-hint">Minimum 8 znaków.</span>
                    </label>
                    <label>Powtórz hasło *
                        <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password">
                    </label>
                    <button class="btn btn-primary" type="submit">Załóż konto</button>
                </form>
                <p class="auth-alt">Masz już konto? <a href="logowanie.php">Zaloguj się</a></p>
            </div>
        </article>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
