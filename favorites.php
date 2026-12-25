<?php
$pageTitle = 'Kocie Centrum | Ulubione';
require_once 'config/db.php';
require_once 'includes/functions.php';
$cats = fetchAll($pdo, "SELECT * FROM cats ORDER BY name ASC");
$products = fetchAll($pdo, "SELECT * FROM products ORDER BY featured DESC, price ASC");
require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Ulubione</span>
        <h1>Twoje ulubione koty i produkty</h1>
        <p>Kliknij serduszko przy kocie lub produkcie, aby zapisać go na tej liście.</p>
    </div>
</section>
<section class="section" id="favoritesPage">
    <div class="container favorites-section">
        <div class="section-head">
            <div>
                <span class="eyebrow">Koty</span>
                <h2>Ulubione koty</h2>
            </div>
            <a class="text-link" href="cats.php">Wszystkie koty</a>
        </div>
        <div class="card-grid three">
            <?php foreach ($cats as $cat): ?>
                <article class="glass-card favorite-item" data-fav-type="cat" data-fav-id="<?php echo (int)$cat['id']; ?>">
                    <?php echo favButton('cat', (int)$cat['id'], $cat['name']); ?>
                    <img class="card-thumb" src="<?php echo esc($cat['image']); ?>" alt="<?php echo esc($cat['name']); ?>" width="600" height="420" loading="lazy">
                    <div class="card-body">
                        <div class="tag-row">
                            <span class="tag"><?php echo esc($cat['breed']); ?></span>
                            <span class="tag soft"><?php echo esc($cat['status']); ?></span>
                        </div>
                        <h3><?php echo esc($cat['name']); ?></h3>
                        <p><?php echo esc($cat['short_description']); ?></p>
                        <a class="btn btn-ghost" href="cat.php?id=<?php echo (int)$cat['id']; ?>">Profil kota</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="favorites-empty" data-favorites-empty="cats" hidden>Nie masz jeszcze ulubionych kotów. Kliknij serduszko na karcie kota, aby go dodać.</p>
    </div>

    <div class="container favorites-section">
        <div class="section-head">
            <div>
                <span class="eyebrow">Sklep</span>
                <h2>Ulubione produkty</h2>
            </div>
            <a class="text-link" href="shop.php">Wszystkie produkty</a>
        </div>
        <div class="card-grid three">
            <?php foreach ($products as $product): ?>
                <article class="glass-card product-card favorite-item" data-fav-type="product" data-fav-id="<?php echo (int)$product['id']; ?>">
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
                            <button class="btn btn-primary add-cart" type="button" data-product="<?php echo esc($product['name']); ?>">Dodaj</button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="favorites-empty" data-favorites-empty="products" hidden>Nie masz jeszcze ulubionych produktów. Kliknij serduszko na karcie produktu, aby go dodać.</p>
    </div>
</section>
<div class="cart-toast" id="cartToast" aria-live="polite"></div>
<?php require_once 'includes/footer.php'; ?>
