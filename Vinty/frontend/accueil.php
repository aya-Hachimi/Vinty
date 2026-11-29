<?php
// ============================================================
// DONNÉES FICTIVES (neuf + occasion mélangés)
// Plus tard : SELECT * FROM produits (sans filtre type_produit)
// ============================================================
$produits = [
    // NEUF
    ['id'=>1,'type'=>'neuf','nom'=>'Robe fleurie été 2025','prix'=>249,'image'=>'https://picsum.photos/seed/robe1/500/600','ville'=>'Casablanca'],
    ['id'=>2,'type'=>'neuf','nom'=>'Sneakers AirMax Pro','prix'=>599,'image'=>'https://picsum.photos/seed/sneaker1/500/600','ville'=>'Rabat'],
    ['id'=>3,'type'=>'neuf','nom'=>'Casque Bluetooth Premium','prix'=>349,'image'=>'https://picsum.photos/seed/casque1/500/600','ville'=>'Marrakech'],
    ['id'=>4,'type'=>'neuf','nom'=>'Sac à main cuir','prix'=>450,'image'=>'https://picsum.photos/seed/sac1/500/600','ville'=>'Casablanca'],
    // OCCASION
    ['id'=>5,'type'=>'occasion','nom'=>'iPhone 12 Pro 128 Go','prix'=>4200,'image'=>'https://picsum.photos/seed/iphone12/500/600','ville'=>'Casablanca'],
    ['id'=>6,'type'=>'occasion','nom'=>'MacBook Air M1','prix'=>7500,'image'=>'https://picsum.photos/seed/macbook/500/600','ville'=>'Rabat'],
    ['id'=>7,'type'=>'occasion','nom'=>'Canapé 3 places velours','prix'=>1800,'image'=>'https://picsum.photos/seed/canape/500/600','ville'=>'Casablanca'],
    ['id'=>8,'type'=>'occasion','nom'=>'Nike Air Max 90','prix'=>600,'image'=>'https://picsum.photos/seed/nike90/500/600','ville'=>'Tanger'],
];

$nouveaux  = array_filter($produits, fn($p) => $p['type'] === 'neuf');
$occasions = array_filter($produits, fn($p) => $p['type'] === 'occasion');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vinty - Accueil</title>
    <link rel="stylesheet" href="css/accueil.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

    <!-- NAVBAR -->
    <header class="navbar">
        <div class="nav-brand">
            <div class="logo-icon"><i class="fa-solid fa-layer-group"></i></div>
            <span class="logo-text">Vinty</span>
        </div>

        <div class="nav-actions">
            <a href="neuf.php" class="btn-icon" style="text-decoration:none;" title="Produits neufs">
                <i class="fa-solid fa-tag"></i> Neuf
            </a>
            <a href="occasion.php" class="btn-icon" style="text-decoration:none;" title="Produits d'occasion">
                <i class="fa-solid fa-recycle"></i> Occasion
            </a>

            <button class="btn-icon" title="Langues">
                <i class="fa-solid fa-globe"></i> FR
            </button>
            <a href="deposer-annonce.php" class="btn-primary" style="text-decoration:none;">
                <i class="fa-solid fa-plus"></i> Déposer une annonce
            </a>
            <a href="messages.php" class="btn-chat-nav" style="text-decoration:none;" title="Messagerie">
                <i class="fa-regular fa-comments"></i>
            </a>
            <a href="compte.php" class="btn-account" title="Mon Compte" style="text-decoration:none;">
                <i class="fa-regular fa-user"></i>
            </a>
        </div>
    </header>

    <!-- FILTRES -->
    <form class="filter-bar" action="accueil.php" method="GET">
        <div class="filter-inputs">
            <div class="input-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" name="q" placeholder="Que recherchez-vous ?">
            </div>
            <div class="input-wrapper category-trigger" id="openSidebarBtn">
                <i class="fa-solid fa-list"></i>
                <span id="selectedCategoryText" style="flex:1; color:#64748b; font-size:14px;">Toutes les catégories</span>
                <input type="hidden" name="cat" id="categoryInput">
                <i class="fa-solid fa-chevron-down" style="font-size:12px; color:#94a3b8;"></i>
            </div>
            <div class="input-wrapper city-container">
                <i class="fa-solid fa-location-dot"></i>
                <input type="text" id="cityInput" name="ville" placeholder="Ville ou région" autocomplete="off">
                <div id="cityList" class="city-list"></div>
            </div>
        </div>
        <button type="submit" class="btn-search">Rechercher</button>
    </form>

    <main class="main-container">
        <div class="left-content">

            <!-- ACCÈS RAPIDES NEUF / OCCASION -->
            <section class="access-banner">
                <a href="neuf.php" class="access-card access-neuf">
                    <div class="access-icon"><i class="fa-solid fa-tag"></i></div>
                    <div>
                        <h3>Produits neufs</h3>
                        <p>Découvrez les nouveautés Vinty</p>
                    </div>
                    <i class="fa-solid fa-arrow-right access-arrow"></i>
                </a>
                <a href="occasion.php" class="access-card access-occasion">
                    <div class="access-icon"><i class="fa-solid fa-recycle"></i></div>
                    <div>
                        <h3>Produits d'occasion</h3>
                        <p>Donnez une seconde vie aux objets</p>
                    </div>
                    <i class="fa-solid fa-arrow-right access-arrow"></i>
                </a>
            </section>

            <!-- CATÉGORIES -->
            <div class="section-header">
                <h2>Explorer par catégories</h2>
                <a href="#" class="see-all">Tout voir <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="categories-grid">
                <div class="category-card">
                    <div class="cat-icon bg-blue"><i class="fa-solid fa-car"></i></div>
                    <span>Véhicules</span>
                </div>
                <div class="category-card">
                    <div class="cat-icon bg-green"><i class="fa-solid fa-house"></i></div>
                    <span>Immobilier</span>
                </div>
                <div class="category-card">
                    <div class="cat-icon bg-purple"><i class="fa-solid fa-laptop"></i></div>
                    <span>High-Tech</span>
                </div>
                <div class="category-card">
                    <div class="cat-icon bg-orange"><i class="fa-solid fa-couch"></i></div>
                    <span>Maison</span>
                </div>
                <div class="category-card">
                    <div class="cat-icon bg-pink"><i class="fa-solid fa-shirt"></i></div>
                    <span>Mode</span>
                </div>
                <div class="category-card">
                    <div class="cat-icon bg-teal"><i class="fa-solid fa-briefcase"></i></div>
                    <span>Emploi</span>
                </div>
            </section>

            <!-- NOUVEAUX PRODUITS -->
            <div class="section-header mt-4">
                <h2>Nouveaux produits</h2>
                <a href="neuf.php" class="see-all">Voir tout <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="annonces-grid">
                <?php foreach (array_slice($nouveaux, 0, 4) as $p): ?>
                    <div class="annonce-card">
                        <div class="annonce-img" style="background-image: url('<?= htmlspecialchars($p['image']) ?>');">
                            <span class="badge badge-neuf">NEUF</span>
                        </div>
                        <div class="annonce-info">
                            <h3><?= htmlspecialchars($p['nom']) ?></h3>
                            <p class="price"><?= number_format($p['prix'], 0, ',', ' ') ?> DH</p>
                            <div class="location"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($p['ville']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <!-- PRODUITS D'OCCASION -->
            <div class="section-header mt-4">
                <h2>Produits d'occasion</h2>
                <a href="occasion.php" class="see-all">Voir tout <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <section class="annonces-grid">
                <?php foreach (array_slice($occasions, 0, 4) as $p): ?>
                    <div class="annonce-card">
                        <div class="annonce-img" style="background-image: url('<?= htmlspecialchars($p['image']) ?>');">
                            <span class="badge badge-occasion">OCCASION</span>
                        </div>
                        <div class="annonce-info">
                            <h3><?= htmlspecialchars($p['nom']) ?></h3>
                            <p class="price"><?= number_format($p['prix'], 0, ',', ' ') ?> DH</p>
                            <div class="location"><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($p['ville']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

        </div>
    </main>

    <!-- SIDEBAR -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <aside class="sidebar" id="categorySidebar">
        <div class="sidebar-header">
            <h2 id="sidebarTitle">Catégories</h2>
            <button class="close-btn" id="closeSidebarBtn"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="sidebar-content" id="sidebarContent"></div>
    </aside>

    <script src="js/accueil.js"></script>
</body>
</html>