<?php
$pageTitle = 'Kocie Centrum | Logowanie';
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = postString('login');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!verifyCsrf()) {
        $error = 'Sesja wygasła lub formularz jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
    } elseif ($login === '' || $password === '') {
        $error = 'Podaj login i hasło.';
    } else {
        $user = fetchOne($pdo, 'SELECT id, login, email, password, role FROM users WHERE login = :login LIMIT 1', ['login' => $login]);
        if ($user && password_verify($password, $user['password'])) {
            loginUser($user);
            header('Location: index.php', true, 303);
            exit;
        }
        $error = 'Nieprawidłowy login lub hasło.';
    }
}
require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Konto</span>
        <h1>Zaloguj się</h1>
        <p>Wpisz swój login i hasło, aby wrócić do Kociego Centrum.</p>
    </div>
</section>
<section class="section">
    <div class="container auth-wrap">
        <article class="glass-card auth-card">
            <div class="card-body">
                <h2>Logowanie</h2>
                <?php if ($error): ?><div class="alert error"><?php echo esc($error); ?></div><?php endif; ?>
                <form class="styled-form" method="post" action="">
                    <?php echo csrfField(); ?>
                    <label>Login *
                        <input type="text" name="login" value="<?php echo esc($login); ?>" required maxlength="50" autocomplete="username">
                    </label>
                    <label>Hasło *
                        <input type="password" name="password" required autocomplete="current-password">
                    </label>
                    <button class="btn btn-primary" type="submit">Zaloguj się</button>
                </form>
                <p class="auth-alt">Nie masz jeszcze konta? <a href="rejestracja.php">Zarejestruj się</a></p>
            </div>
        </article>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
