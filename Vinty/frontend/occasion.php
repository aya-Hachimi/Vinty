<?php
require_once __DIR__ . '/includes/bootstrap.php';

$q     = trim($_GET['q'] ?? '');
$cat   = ctype_digit($_GET['cat'] ?? '') ? $_GET['cat'] : '';
$ville = trim($_GET['ville'] ?? '');
$annonces = fetch_annonces(['type' => 'occasion', 'q' => $q, 'cat' => $cat, 'ville' => $ville]);
$tree = categories_tree();

$pageTitle = 'Vinty - ' . t('used_products_page');
$pageCss   = [];
$active    = 'occasion';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';

$filterAction = 'occasion.php';
$filterPlaceholder = "Rechercher un produit d'occasion...";
include __DIR__ . '/includes/filter_bar.php';
?>
    <section class="hero-occasion">
        <div class="hero-content">
            <span class="hero-badge"><i class="fa-solid fa-recycle"></i> <?= e(t('used_discover')) ?></span>
            <h1><?= e(t('used_discover')) ?></h1>
            <p><?= e(t('used_discover')) ?></p>
            <a href="#produits" class="hero-btn"><?= e(t('see_occurrences')) ?></a>
        </div>
    </section>

    <section class="categories-occasion">
        <div class="container">
            <div class="section-header"><h2><?= e(t('explore_categories')) ?></h2></div>
            <div class="categories-grid-occasion">
                <?php foreach ($tree as $c): ?>
                    <a href="occasion.php?cat=<?= (int)$c['id'] ?>#produits" class="cat-card-occasion">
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
                    <h2 class="section-title"><?= e(t('used_products_page')) ?></h2>
                    <span class="products-count"><?= count($annonces) ?> produit(s)</span>
                </div>
                <div class="products-grid">
                    <?php if ($annonces): foreach ($annonces as $a) echo render_card($a, 'occasion');
                    else: ?><p class="no-results">Aucun produit d'occasion ne correspond à votre recherche.</p><?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<?php include __DIR__ . '/includes/foot.php'; ?>
