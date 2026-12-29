<?php
require_once __DIR__ . '/includes/bootstrap.php';

$q     = trim($_GET['q'] ?? '');
$cat   = ctype_digit($_GET['cat'] ?? '') ? $_GET['cat'] : '';
$ville = trim($_GET['ville'] ?? '');
$annonces = fetch_annonces(['q' => $q, 'cat' => $cat, 'ville' => $ville]);

$parts = array_filter([$q, $cat ? category_label($cat) : '', $ville]);
$titreRecherche = $parts ? implode(' · ', $parts) : t('all_ads');

$pageTitle = t('search_results') . ' - Vinty';
$pageCss   = [];
$active    = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';

$filterAction = 'categorie.php';
include __DIR__ . '/includes/filter_bar.php';
?>
    <main class="main-container">
        <div class="left-content">
            <div class="page-header">
                <h1><?= e(t('search_results')) ?> <span class="search-title">« <?= e($titreRecherche) ?> »</span></h1>
                <p><?= count($annonces) ?> <?= e(t('ads_found')) ?></p>
            </div>

            <?php if ($annonces): ?>
                <section class="results-grid">
                    <?php foreach ($annonces as $a) echo render_card($a, 'annonce'); ?>
                </section>
            <?php else: ?>
                <div class="no-results">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <h2><?= e(t('no_ad')) ?></h2>
                    <p><?= e(t('change_filters')) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </main>
<?php include __DIR__ . '/includes/foot.php'; ?>
