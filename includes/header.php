<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

if (!isset($pageTitle)) {
    $pageTitle = 'Kocie Centrum';
}
$current = basename($_SERVER['PHP_SELF']);
$authUser = currentUser();
$cartCount = 0;
if ($authUser && isset($pdo)) {
    $cartCount = cartItemCount($pdo, (int)$authUser['id']);
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php if (!empty($baseHref)): ?><base href="<?php echo htmlspecialchars($baseHref, ENT_QUOTES, 'UTF-8'); ?>"><?php endif; ?>
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <meta name="description" content="Rozbudowana strona o kotach zgodna z XAMPP: adopcje, blog, galeria, sklep i panel opinii.">
    <script>(function(){try{var t=localStorage.getItem('theme');if(t==='dark'||t==='light'){document.documentElement.dataset.theme=t}}catch(e){}})();</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo (int)(@filemtime(__DIR__ . '/../assets/css/style.css') ?: time()); ?>">
    <?php if (!empty($reactPage)): ?>
        <link rel="stylesheet" href="assets/react/app.css?v=<?php echo (int)(@filemtime(__DIR__ . '/../assets/react/app.css') ?: time()); ?>">
    <?php endif; ?>
</head>
<body>
<a class="skip-link" href="#main-content">Przejdź do treści</a>
<div class="site-shell">
<header class="site-header">
    <div class="container nav-wrap">
        <a class="brand" href="index.php" aria-label="Kocie Centrum - strona główna">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M17 24L12 7L27 18H37L52 7L47 24C51.4 28 54 33.4 54 39C54 50.6 44.2 58 32 58C19.8 58 10 50.6 10 39C10 33.4 12.6 28 17 24Z" stroke="currentColor" stroke-width="4" stroke-linejoin="round"/>
                    <path d="M23 36C24.7 36 26 34.7 26 33C26 31.3 24.7 30 23 30C21.3 30 20 31.3 20 33C20 34.7 21.3 36 23 36Z" fill="currentColor"/>
                    <path d="M41 36C42.7 36 44 34.7 44 33C44 31.3 42.7 30 41 30C39.3 30 38 31.3 38 33C38 34.7 39.3 36 41 36Z" fill="currentColor"/>
                    <path d="M32 36V42" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                    <path d="M26 45C28 47 30 48 32 48C34 48 36 47 38 45" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
                    <path d="M14 39H4" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                    <path d="M60 39H50" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>Kocie Centrum</strong>
                <small>portal miłośników kotów</small>
            </span>
        </a>

        <nav class="primary-nav" id="primaryNav" aria-label="Główna nawigacja">
            <a href="index.php" class="<?php echo $current === 'index.php' ? 'active' : ''; ?>">Start</a>
            <a href="cats.php" class="<?php echo $current === 'cats.php' ? 'active' : ''; ?>">Koty</a>
            <a href="blog.php" class="<?php echo $current === 'blog.php' ? 'active' : ''; ?>">Poradnik</a>
            <a href="shop.php" class="<?php echo $current === 'shop.php' ? 'active' : ''; ?>">Sklep</a>
            <a href="contact.php" class="<?php echo $current === 'contact.php' ? 'active' : ''; ?>">Kontakt</a>
        </nav>

        <div class="header-actions">
            <?php if ($authUser): ?>
                <a class="theme-toggle cart-link" href="koszyk.php" aria-label="Koszyk (<?php echo $cartCount; ?>)" title="Koszyk">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="9" cy="21" r="1"/>
                        <circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    <span class="cart-count" <?php echo $cartCount === 0 ? 'hidden' : ''; ?>><?php echo $cartCount; ?></span>
                </a>
            <?php endif; ?>
            <a class="theme-toggle favorites-link" href="favorites.php" aria-label="Ulubione" title="Ulubione">
                <span aria-hidden="true">❤</span>
                <span class="favorites-count" data-favorites-count hidden>0</span>
            </a>
            <button class="theme-toggle" id="themeToggle" type="button" aria-label="Przełącz motyw" aria-pressed="false">
                <svg class="icon-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                </svg>
                <svg class="icon-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="5"/>
                    <line x1="12" y1="1" x2="12" y2="3"/>
                    <line x1="12" y1="21" x2="12" y2="23"/>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                    <line x1="1" y1="12" x2="3" y2="12"/>
                    <line x1="21" y1="12" x2="23" y2="12"/>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                </svg>
            </button>
            <button class="mobile-toggle" id="mobileToggle" type="button" aria-expanded="false" aria-controls="primaryNav">Menu</button>
            <?php if ($authUser): ?>
                <details class="profile-menu">
                    <summary class="profile-trigger" aria-label="Menu profilu: <?php echo esc($authUser['login']); ?>">
                        <span class="profile-avatar" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="12" cy="8" r="4" stroke="currentColor" stroke-width="2"/>
                                <path d="M4 20C4.8 15.8 7.8 13.5 12 13.5C16.2 13.5 19.2 15.8 20 20" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <span class="profile-name"><?php echo esc($authUser['login']); ?></span>
                    </summary>
                    <div class="profile-dropdown">
                        <p class="profile-login"><?php echo esc($authUser['login']); ?></p>
                        <p class="profile-email"><?php echo esc($authUser['email']); ?></p>
                        <?php if (isAdmin()): ?>
                            <a class="profile-admin" href="admin.php">Panel administratora</a>
                        <?php endif; ?>
                        <form method="post" action="wyloguj.php">
                            <?php echo csrfField(); ?>
                            <button class="profile-logout" type="submit">Wyloguj się</button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a class="auth-login" href="logowanie.php">Zaloguj</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main id="main-content">
