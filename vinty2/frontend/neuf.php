<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$q     = trim($_GET['q'] ?? '');
$cat   = ctype_digit($_GET['cat'] ?? '') ? $_GET['cat'] : '';
$ville = trim($_GET['ville'] ?? '');
$annonces = fetch_annonces(['type' => 'neuf', 'q' => $q, 'cat' => $cat, 'ville' => $ville]);
$tree = categories_tree();

$pageTitle = 'Vinty - Produits Neufs';
$pageCss   = [];
$active    = 'neuf';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';

$filterAction = 'neuf.php';
$filterPlaceholder = 'Rechercher un produit neuf...';
include __DIR__ . '/includes/filter_bar.php';
?>
    <section class="hero-banner">
        <div class="hero-content">
            <span class="hero-badge"><i class="fa-solid fa-star"></i> 100% Produits neufs</span>
            <h1>Découvrez les nouveautés Vinty</h1>
            <p>Découvrez les produits neufs disponibles partout au Maroc.</p>
            <a href="#produits" class="hero-btn">Découvrir les produits</a>
        </div>
    </section>

    <section class="categories-section">
        <div class="container">
            <div class="section-header"><h2>Explorer par catégorie</h2></div>
            <div class="categories-grid-neuf">
                <?php foreach ($tree as $c): ?>
                    <a href="neuf.php?cat=<?= (int)$c['id'] ?>#produits" class="category-card-neuf">
                        <div class="cat-icon bg-purple"><i class="fa-solid <?= e(CAT_ICONS[$c['nom']] ?? 'fa-layer-group') ?>"></i></div>
                        <span><?= e($c['nom']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="shop-section" id="produits">
        <div class="container shop-layout no-aside">
            <div class="products-area">
                <div class="products-header">
                    <h2 class="section-title">Produits neufs</h2>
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
