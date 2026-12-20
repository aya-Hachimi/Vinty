<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$stat = $pdo->query("SELECT COUNT(*) AS n, SUM(livraison) AS l FROM annonces WHERE statut = 'Publiée'")->fetch();
$nbUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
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
            <span class="hero-pill"><i class="fa-solid fa-wand-magic-sparkles"></i> Livraison disponible partout au Maroc</span>
            <h1>Achète, vends et <em>reçois chez toi.</em></h1>
            <p>Des milliers d'objets neufs et d'occasion, des vendeurs vérifiés, la messagerie avec appel vocal et la livraison à ta porte.</p>
            <div class="hero-cta">
                <a href="neuf.php" class="btn-primary"><i class="fa-solid fa-bag-shopping"></i> Explorer les annonces</a>
                <a href="deposer-annonce.php" class="btn-ghost"><i class="fa-solid fa-plus"></i> Vendre un objet</a>
            </div>
            <div class="hero-stats">
                <div class="hero-stat"><b><?= (int)$stat['n'] ?></b><span>annonces en ligne</span></div>
                <div class="hero-stat"><b><?= (int)$stat['l'] ?></b><span>avec livraison</span></div>
                <div class="hero-stat"><b><?= $nbUsers ?></b><span>membres</span></div>
            </div>
        </div>
        <div class="hero-visual">
            <div class="hero-ring"></div><div class="hero-ring r2"></div>
            <img class="hero-logo" src="img/logo_login.jpeg" alt="Vinty">
            <div class="hero-chip c1"><i class="fa-solid fa-truck-fast"></i> Livraison</div>
            <div class="hero-chip c2"><i class="fa-solid fa-phone"></i> Appel vocal</div>
            <div class="hero-chip c3"><i class="fa-solid fa-heart"></i> Favoris</div>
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
                    <div><h3>Produits neufs</h3><p>Découvrez les nouveautés Vinty</p></div>
                    <i class="fa-solid fa-arrow-right access-arrow"></i>
                </a>
                <a href="occasion.php" class="access-card access-occasion">
                    <div class="access-icon"><i class="fa-solid fa-recycle"></i></div>
                    <div><h3>Produits d'occasion</h3><p>Donnez une seconde vie aux objets</p></div>
                    <i class="fa-solid fa-arrow-right access-arrow"></i>
                </a>
            </section>

            <div class="section-header">
                <h2>Explorer par catégories</h2>
                <a href="categorie.php" class="see-all">Tout voir <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="categories-grid">
                <?php foreach ($six as $i => $id): $c = $tree[$id]; ?>
                    <a class="category-card reveal" href="categorie.php?cat=<?= (int)$c['id'] ?>" style="text-decoration:none">
                        <div class="cat-icon <?= CAT_COLORS[$i % count(CAT_COLORS)] ?>"><i class="fa-solid <?= e(CAT_ICONS[$c['nom']] ?? 'fa-layer-group') ?>"></i></div>
                        <span><?= e($c['nom']) ?></span>
                    </a>
                <?php endforeach; ?>
            </section>

            <div class="section-header mt-4">
                <h2>Nouveaux produits</h2>
                <a href="neuf.php" class="see-all">Voir tout <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="annonces-grid">
                <?php foreach ($nouveaux as $a) echo render_card($a, 'annonce'); ?>
            </section>

            <div class="section-header mt-4">
                <h2>Produits d'occasion</h2>
                <a href="occasion.php" class="see-all">Voir tout <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="annonces-grid">
                <?php foreach ($occasions as $a) echo render_card($a, 'annonce'); ?>
            </section>

        </div>
    </main>
<?php include __DIR__ . '/includes/foot.php'; ?>
