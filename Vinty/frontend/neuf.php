<?php
require_once __DIR__ . '/includes/bootstrap.php';

$q     = trim($_GET['q'] ?? '');
$cat   = ctype_digit($_GET['cat'] ?? '') ? $_GET['cat'] : '';
$ville = trim($_GET['ville'] ?? '');
$annonces = fetch_annonces(['type' => 'neuf', 'q' => $q, 'cat' => $cat, 'ville' => $ville]);
$tree = categories_tree();

$pageTitle = 'Vinty - ' . t('new_products_page');
$pageCss   = [];
$active    = 'neuf';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';

$filterAction = 'neuf.php';
$filterPlaceholder = t('search_ph');
include __DIR__ . '/includes/filter_bar.php';
?>
    <section class="hero-banner">
        <div class="hero-content">
            <span class="hero-badge"><i class="fa-solid fa-star"></i> 100% <?= e(t('new_products_page')) ?></span>
            <h1><?= e(t('new_discover')) ?></h1>
            <p><?= e(t('new_discover')) ?></p>
            <a href="#produits" class="hero-btn"><?= e(t('discover_products')) ?></a>
        </div>
    </section>

    <section class="categories-section">
        <div class="container">
            <div class="section-header"><h2><?= e(t('explore_categories')) ?></h2></div>
            <div class="categories-grid-neuf">
                <?php foreach ($tree as $c): ?>
                    <a href="neuf.php?cat=<?= (int)$c['id'] ?>#produits" class="category-card-neuf">
                        <div class="cat-icon bg-purple"><i class="fa-solid <?= e(CAT_ICONS[$c['nom']] ?? 'fa-layer-group') ?>"></i></div>
                        <span><?= e(category_name($c['nom'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="shop-section" id="produits">
        <div class="container shop-layout no-aside">
            <div class="products-area">
                <div class="products-header">
                    <h2 class="section-title"><?= e(t('new_products_page')) ?></h2>
                    <span class="products-count"><?= count($annonces) ?> produit(s)</span>
                </div>
                <div class="products-grid">
                    <?php if ($annonces): foreach ($annonces as $a) echo render_card($a, 'neuf');
                    else: ?><p class="no-results">Aucun produit neuf ne correspond à votre recherche.</p><?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<?php include __DIR__ . '/includes/foot.php'; ?>
