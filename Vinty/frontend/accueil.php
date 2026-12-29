<?php
require_once __DIR__ . '/includes/bootstrap.php';

$isAdminDashboard = !empty($_SESSION['is_admin']);
if ($isAdminDashboard) {
    $pendingOrders = (int)$pdo->query("SELECT COUNT(*) FROM commandes WHERE statut = 'En attente'")->fetchColumn();
    $soldAds = (int)$pdo->query("SELECT COUNT(*) FROM annonces WHERE statut = 'Vendue'")->fetchColumn();
}
$nouveaux  = fetch_annonces(['type' => 'neuf',     'limit' => 5]);
$occasions = fetch_annonces(['type' => 'occasion', 'limit' => 5]);

/* 6 catégories qui changent avec le temps (rotation toutes les heures) */
$tree = categories_tree();
mt_srand(crc32(date('Y-m-d H')));
$ids = array_keys($tree); shuffle($ids);
$six = array_slice($ids, 0, 6);

$pageTitle = 'Vinty - Accueil';
$pageCss   = [];
$active    = 'home';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';

?>
    <section class="home-hero">
        <div class="hero-orb o1"></div><div class="hero-orb o2"></div>
        <div class="hero-copy">
            <h1><?= e(t('hero_title')) ?><em><?= e(t('hero_em')) ?></em></h1>
            <p><?= e(t('hero_text')) ?></p>
            <div class="hero-cta">
                <a href="neuf.php" class="btn-primary"><i class="fa-solid fa-bag-shopping"></i> <?= e(t('explore_ads')) ?></a>
                <a href="deposer-annonce.php" class="btn-ghost"><i class="fa-solid fa-plus"></i> <?= e(t('sell_object')) ?></a>
            </div>
            <?php if ($isAdminDashboard): ?>
                <div class="hero-stats">
                    <div class="hero-stat"><b><?= $pendingOrders ?></b><span><?= e(t('pending_orders')) ?></span></div>
                    <div class="hero-stat"><b><?= $soldAds ?></b><span><?= e(t('sold_ads')) ?></span></div>
                </div>
            <?php endif; ?>
        </div>
        <div class="hero-visual">
            <div class="hero-ring"></div><div class="hero-ring r2"></div>
            <img class="hero-logo" src="img/logo_login.jpeg" alt="Vinty">

            <div class="hero-chip c1"><i class="fa-solid fa-magnifying-glass"></i> Chercher</div>
            <div class="hero-chip c2"><i class="fa-solid fa-compass"></i> Trouver</div>
            <div class="hero-chip c3"><i class="fa-solid fa-bag-shopping"></i> Acheter</div>
        </div>
    </section>
<?php
$filterAction = 'categorie.php';
include __DIR__ . '/includes/filter_bar.php';
?>
    <main class="main-container">
        <div class="left-content">

            <section class="access-banner">
                <a href="neuf.php" class="access-card access-neuf">
                    <div class="access-icon"><i class="fa-solid fa-tag"></i></div>
                    <div><h3><?= e(t('new_products')) ?></h3><p><?= e(t('new_discover')) ?></p></div>
                    <i class="fa-solid fa-arrow-right access-arrow"></i>
                </a>
                <a href="occasion.php" class="access-card access-occasion">
                    <div class="access-icon"><i class="fa-solid fa-recycle"></i></div>
                    <div><h3><?= e(t('used_products')) ?></h3><p><?= e(t('used_discover')) ?></p></div>
                    <i class="fa-solid fa-arrow-right access-arrow"></i>
                </a>
            </section>

            <div class="section-header">
                <h2><?= e(t('explore_categories')) ?></h2>
                <a href="categorie.php" class="see-all">Tout voir <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="categories-grid">
                <?php foreach ($six as $i => $id): $c = $tree[$id]; ?>
                    <a class="category-card reveal" href="categorie.php?cat=<?= (int)$c['id'] ?>" style="text-decoration:none">
                        <div class="cat-icon <?= CAT_COLORS[$i % count(CAT_COLORS)] ?>"><i class="fa-solid <?= e(CAT_ICONS[$c['nom']] ?? 'fa-layer-group') ?>"></i></div>
                        <span><?= e(category_name($c['nom'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </section>

            <div class="section-header mt-4">
                <h2><?= e(t('new_products')) ?></h2>
                <a href="neuf.php" class="see-all">Voir tout <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="annonces-grid">
                <?php foreach ($nouveaux as $a) echo render_card($a, 'annonce'); ?>
            </section>

            <div class="section-header mt-4">
                <h2><?= e(t('used_products')) ?></h2>
                <a href="occasion.php" class="see-all">Voir tout <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="annonces-grid">
                <?php foreach ($occasions as $a) echo render_card($a, 'annonce'); ?>
            </section>

        </div>
    </main>

<?php include __DIR__ . '/includes/foot.php'; ?>
