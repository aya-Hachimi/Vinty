<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$q     = trim($_GET['q'] ?? '');
$cat   = ctype_digit($_GET['cat'] ?? '') ? $_GET['cat'] : '';
$ville = trim($_GET['ville'] ?? '');
$annonces = fetch_annonces(['type' => 'occasion', 'q' => $q, 'cat' => $cat, 'ville' => $ville]);
$tree = categories_tree();

$pageTitle = "Vinty - Produits d'occasion";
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
            <span class="hero-badge"><i class="fa-solid fa-recycle"></i> Achetez malin, vendez malin</span>
            <h1>Donnez une seconde vie aux objets</h1>
            <p>Découvrez des produits d'occasion disponibles partout au Maroc.</p>
            <a href="#produits" class="hero-btn">Voir les occasions</a>
        </div>
    </section>

    <section class="categories-occasion">
        <div class="container">
            <div class="section-header"><h2>Explorer par catégorie</h2></div>
            <div class="categories-grid-occasion">
                <?php foreach ($tree as $c): ?>
                    <a href="occasion.php?cat=<?= (int)$c['id'] ?>#produits" class="cat-card-occasion">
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
                    <h2 class="section-title">Produits d'occasion</h2>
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
