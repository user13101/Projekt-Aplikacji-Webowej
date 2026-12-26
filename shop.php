<?php
$pageTitle = 'Kocie Centrum | Sklep';
$reactPage = true;
require_once 'config/db.php';
require_once 'includes/functions.php';
$products = fetchAll($pdo, "SELECT * FROM products ORDER BY featured DESC, price ASC");
require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Sklep</span>
        <h1>Akcesoria inspirowane kocim stylem</h1>
        <p>Wybierz akcesoria dla swojego kota i dodaj je do koszyka po zalogowaniu.</p>
        <?php if (isLoggedIn()): ?>
            <div class="hero-actions">
                <a class="btn btn-primary" href="dodaj_produkt.php">Dodaj produkt</a>
            </div>
        <?php endif; ?>
    </div>
</section>
<section class="section">
    <div id="react-shop-root">
    <?php if (($_GET['dodano'] ?? '') === '1'): ?>
        <div class="container">
            <div class="alert success">Produkt został dodany do sklepu.</div>
        </div>
    <?php endif; ?>
    <?php if (($_GET['zapisano'] ?? '') === '1'): ?>
        <div class="container">
            <div class="alert success">Produkt został zaktualizowany.</div>
        </div>
    <?php endif; ?>
    <?php if (($_GET['usunieto'] ?? '') === '1'): ?>
        <div class="container">
            <div class="alert success">Produkt został usunięty.</div>
        </div>
    <?php endif; ?>
    <?php if (($_GET['koszyk'] ?? '') === '1'): ?>
        <div class="container">
            <div class="alert success">Produkt został dodany do koszyka. <a class="text-link" href="koszyk.php">Przejdź do koszyka</a></div>
        </div>
    <?php endif; ?>
    <div class="container card-grid three">
        <?php foreach ($products as $product): ?>
            <article class="glass-card product-card">
                <?php echo favButton('product', (int)$product['id'], $product['name']); ?>
                <img class="card-thumb" src="<?php echo esc($product['image']); ?>" alt="<?php echo esc($product['name']); ?>" width="600" height="420" loading="lazy">
                <div class="card-body">
                    <div class="tag-row">
                        <span class="tag"><?php echo esc($product['category']); ?></span>
                        <?php if ((int)$product['featured'] === 1): ?><span class="tag soft">Bestseller</span><?php endif; ?>
                    </div>
                    <h3><?php echo esc($product['name']); ?></h3>
                    <p><?php echo esc($product['description']); ?></p>
                    <div class="product-row">
                        <strong><?php echo number_format((float)$product['price'], 2, ',', ' '); ?> zł</strong>
                        <?php echo cartAddButton((int)$product['id']); ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
