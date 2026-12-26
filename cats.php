<?php
$pageTitle = 'Kocie Centrum | Baza kotów';
$reactPage = true;
require_once 'config/db.php';
require_once 'includes/functions.php';
$cats = fetchAll($pdo, "SELECT * FROM cats ORDER BY name ASC");
$totalCatViews = 0;
$mostViewedName = '';
$mostViewedViews = 0;
$availableCats = 0;
foreach ($cats as $cat) {
    $views = (int)($cat['views'] ?? 0);
    $totalCatViews += $views;
    if ($views > $mostViewedViews) {
        $mostViewedViews = $views;
        $mostViewedName = $cat['name'];
    }
    if ($cat['status'] === 'Dostępny') {
        $availableCats++;
    }
}
require_once 'includes/header.php';
?>
<section class="page-hero compact">
    <div class="container">
        <span class="eyebrow">Baza kotów</span>
        <h1>Poznaj nasze koty i ich osobowości</h1>
        <p>Każdy profil zawiera rasę, wiek, temperament, status adopcji oraz formularz adopcyjny dostępny od razu na stronie kota.</p>
        <?php if (isLoggedIn()): ?>
            <div class="hero-actions">
                <a class="btn btn-primary" href="dodaj_kota.php">Dodaj kota</a>
            </div>
        <?php endif; ?>
    </div>
</section>
<section class="section">
    <div id="react-cats-root">
    <?php if (($_GET['usunieto'] ?? '') === '1'): ?>
        <div class="container">
            <div class="alert success">Kot został usunięty.</div>
        </div>
    <?php endif; ?>
    <div class="container stats-grid">
        <div class="stat-card">
            <strong><?php echo count($cats); ?></strong>
            <span>kotów w bazie</span>
        </div>
        <div class="stat-card">
            <strong><?php echo $availableCats; ?></strong>
            <span>dostępnych do adopcji</span>
        </div>
        <div class="stat-card">
            <strong><?php echo $totalCatViews; ?></strong>
            <span>łącznych wyświetleń profili</span>
        </div>
        <div class="stat-card">
            <strong><?php echo $mostViewedViews > 0 ? esc($mostViewedName) : '—'; ?></strong>
            <span>najczęściej oglądany kot</span>
        </div>
    </div>
    <div class="container filter-bar">
        <input type="text" id="catSearch" placeholder="Wyszukaj kota po imieniu lub rasie..." aria-label="Wyszukaj kota">
        <select id="statusFilter" aria-label="Filtruj po statusie">
            <option value="all">Wszystkie statusy</option>
            <option value="Dostępny">Dostępny</option>
            <option value="W trakcie adopcji">W trakcie adopcji</option>
            <option value="Zarezerwowany">Zarezerwowany</option>
        </select>
    </div>
    <div class="container card-grid three" id="catGrid">
        <?php foreach ($cats as $cat): ?>
            <article class="glass-card cat-item" data-name="<?php echo esc(strtolower($cat['name'])); ?>" data-breed="<?php echo esc(strtolower($cat['breed'])); ?>" data-status="<?php echo esc($cat['status']); ?>">
                <?php echo favButton('cat', (int)$cat['id'], $cat['name']); ?>
                <img class="card-thumb" src="<?php echo esc($cat['image']); ?>" alt="<?php echo esc($cat['name']); ?>" width="600" height="420" loading="lazy">
                <div class="card-body">
                    <div class="tag-row">
                        <span class="tag"><?php echo esc($cat['status']); ?></span>
                        <span class="tag soft"><?php echo esc($cat['temperament']); ?></span>
                    </div>
                    <h3><?php echo esc($cat['name']); ?></h3>
                    <p><?php echo esc($cat['short_description']); ?></p>
                    <div class="meta-list">
                        <span>Rasa: <?php echo esc($cat['breed']); ?></span>
                        <span>Wiek: <?php echo esc(wiekKota((int)$cat['age'])); ?></span>
                        <span>Wyświetlenia: <?php echo (int)($cat['views'] ?? 0); ?></span>
                    </div>
                    <a class="btn btn-primary" href="cat.php?id=<?php echo (int)$cat['id']; ?>"><?php echo $cat['status'] === 'Dostępny' ? 'Poznaj i adoptuj' : 'Zobacz profil'; ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    </div>
</section>
<?php require_once 'includes/footer.php'; ?>
