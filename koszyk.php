<?php
$pageTitle = 'Kocie Centrum | Koszyk';
$reactPage = true;
require_once 'config/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (!isLoggedIn()) {
    header('Location: logowanie.php');
    exit;
}

ensureCartTable($pdo);
$userId = (int)currentUser()['id'];
$errors = [];
$statusMessages = [
    'zaktualizowano' => 'Zaktualizowano ilość produktu w koszyku.',
    'usunieto' => 'Produkt został usunięty z koszyka.',
    'wyczyszczono' => 'Koszyk został opróżniony.',
];
$message = '';
if (isset($_GET['status']) && is_string($_GET['status'])) {
    $message = $statusMessages[$_GET['status']] ?? '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Sesja wygasła lub formularz jest nieprawidłowy. Odśwież stronę i spróbuj ponownie.';
    } else {
        $action = postString('action');
        $productId = (int)($_POST['product_id'] ?? 0);

        if ($action === 'add') {
            $product = fetchOne($pdo, 'SELECT id FROM products WHERE id = :id', ['id' => $productId]);
            if (!$product) {
                $errors[] = 'Wybrany produkt nie istnieje.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO cart_items (user_id, product_id, quantity)
                     VALUES (:user_id, :product_id, :quantity)
                     ON DUPLICATE KEY UPDATE quantity = LEAST(quantity + :quantity_add, 99)'
                );
                $stmt->execute([
                    'user_id' => $userId,
                    'product_id' => $productId,
                    'quantity' => 1,
                    'quantity_add' => 1,
                ]);
                header('Location: shop.php?koszyk=1', true, 303);
                exit;
            }
        } elseif ($action === 'update') {
            $quantity = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 99],
            ]);
            if ($quantity === false) {
                $errors[] = 'Wybierz ilość od 1 do 99.';
            } else {
                $stmt = $pdo->prepare('UPDATE cart_items SET quantity = :quantity WHERE user_id = :user_id AND product_id = :product_id');
                $stmt->execute([
                    'quantity' => $quantity,
                    'user_id' => $userId,
                    'product_id' => $productId,
                ]);
                header('Location: koszyk.php?status=zaktualizowano', true, 303);
                exit;
            }
        } elseif ($action === 'remove') {
            $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :user_id AND product_id = :product_id');
            $stmt->execute(['user_id' => $userId, 'product_id' => $productId]);
            header('Location: koszyk.php?status=usunieto', true, 303);
            exit;
        } elseif ($action === 'clear') {
            $stmt = $pdo->prepare('DELETE FROM cart_items WHERE user_id = :user_id');
            $stmt->execute(['user_id' => $userId]);
            header('Location: koszyk.php?status=wyczyszczono', true, 303);
            exit;
        } else {
            $errors[] = 'Nieprawidłowa operacja koszyka.';
        }
    }
}

$stmt = $pdo->prepare(
    'SELECT p.id, p.name, p.category, p.description, p.price, p.image, ci.quantity
     FROM cart_items ci
     INNER JOIN products p ON p.id = ci.product_id
     WHERE ci.user_id = :user_id
     ORDER BY ci.id DESC'
);
$stmt->execute(['user_id' => $userId]);
$items = $stmt->fetchAll();
$totalQuantity = 0;
$totalPrice = 0.0;
foreach ($items as $item) {
    $quantity = (int)$item['quantity'];
    $totalQuantity += $quantity;
    $totalPrice += (float)$item['price'] * $quantity;
}

require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Sklep</span>
        <h1>Twój koszyk</h1>
        <p>Produkty dodane do koszyka są przypisane do Twojego konta.</p>
    </div>
</section>
<section class="section">
    <div id="react-cart-root">
    <div class="container">
        <?php if ($message): ?>
            <div class="alert success"><?php echo esc($message); ?></div>
        <?php endif; ?>
        <?php if ($errors): ?>
            <div class="alert error">
                <?php foreach ($errors as $error): ?><div><?php echo esc($error); ?></div><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!$items): ?>
            <div class="glass-card cart-empty">
                <div class="card-body">
                    <h2>Koszyk jest pusty</h2>
                    <p>Dodaj produkty ze sklepu, aby zobaczyć je tutaj.</p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="shop.php">Przejdź do sklepu</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="cart-list">
                <?php foreach ($items as $item): ?>
                    <?php $quantity = (int)$item['quantity']; ?>
                    <article class="glass-card cart-item">
                        <img class="cart-thumb" src="<?php echo esc($item['image']); ?>" alt="<?php echo esc($item['name']); ?>" width="96" height="96" loading="lazy">
                        <div class="cart-info">
                            <span class="tag"><?php echo esc($item['category']); ?></span>
                            <h3><?php echo esc($item['name']); ?></h3>
                            <p><?php echo esc($item['description']); ?></p>
                            <strong><?php echo number_format((float)$item['price'], 2, ',', ' '); ?> zł / szt.</strong>
                        </div>
                        <div class="cart-controls">
                            <div class="cart-actions-row">
                                <form class="cart-qty-form" method="post" action="koszyk.php">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?php echo (int)$item['id']; ?>">
                                    <input type="number" name="quantity" value="<?php echo $quantity; ?>" min="1" max="99" required aria-label="Ilość: <?php echo esc($item['name']); ?>">
                                    <button class="btn btn-ghost" type="submit">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                                        Zmień
                                    </button>
                                </form>
                                <form class="cart-remove-form" method="post" action="koszyk.php">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?php echo (int)$item['id']; ?>">
                                    <button class="btn btn-ghost" type="submit">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
                                        Usuń
                                    </button>
                                </form>
                            </div>
                            <strong><?php echo number_format((float)$item['price'] * $quantity, 2, ',', ' '); ?> zł</strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="glass-card cart-summary">
                <div>
                    <span>Liczba produktów: </span>
                    <strong><?php echo $totalQuantity; ?></strong>
                </div>
                <div>
                    <span>Razem: </span>
                    <strong><?php echo number_format($totalPrice, 2, ',', ' '); ?> zł</strong>
                </div>
                <div class="cart-summary-actions">
                    <a class="btn btn-ghost" href="shop.php">Kontynuuj zakupy</a>
                    <form class="cart-clear-form" method="post" action="koszyk.php">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="action" value="clear">
                        <button class="btn btn-ghost" type="submit">Wyczyść koszyk</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
