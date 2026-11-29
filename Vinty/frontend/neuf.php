
<?php
require_once __DIR__ . '/db.php';

// Récupération des filtres
$q = trim($_GET['q'] ?? '');
$cat = $_GET['cat'] ?? '';
$ville = trim($_GET['ville'] ?? '');

// Récupération des catégories
$stmtCategories = $pdo->query(
    "SELECT id, nom FROM categories ORDER BY nom ASC"
);
$categories = $stmtCategories->fetchAll();

// Construction de la requête des annonces
$sql = "SELECT
            a.id,
            a.titre,
            a.description,
            a.prix,
            a.ville,
            a.image,
            a.etat,
            a.created_at,
            a.categorie_id,
            c.nom AS categorie_nom
        FROM annonces a
        INNER JOIN categories c ON a.categorie_id = c.id
        WHERE a.type_annonce = 'neuf'
        AND a.statut = 'Publiée'";

$params = [];

// Recherche par titre ou description
if ($q !== '') {
    $sql .= " AND (a.titre LIKE :q OR a.description LIKE :q)";
    $params['q'] = "%$q%";
}

// Filtre par catégorie
if ($cat !== '' && ctype_digit($cat)) {
    $sql .= " AND a.categorie_id = :cat";
    $params['cat'] = (int) $cat;
}

// Filtre par ville
if ($ville !== '') {
    $sql .= " AND a.ville LIKE :ville";
    $params['ville'] = "%$ville%";
}

$sql .= " ORDER BY a.created_at DESC, a.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$annonces = $stmt->fetchAll();

// Récupération des villes disponibles
$stmtVilles = $pdo->query(
    "SELECT DISTINCT ville
     FROM annonces
     WHERE type_annonce = 'neuf'
     AND statut = 'Publiée'
     AND ville IS NOT NULL
     AND ville <> ''
     ORDER BY ville ASC"
);
$villes = $stmtVilles->fetchAll(PDO::FETCH_COLUMN);

// Fonction de sécurité pour afficher le texte
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vinty - Produits Neufs</title>

    <link rel="stylesheet" href="css/accueil.css">
    <link rel="stylesheet" href="css/neuf.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <!-- NAVBAR -->
    <header class="navbar">

        <a href="accueil.php" class="nav-brand"
           style="text-decoration:none; color:inherit;">

            <div class="logo-icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>

            <span class="logo-text">Vinty</span>
        </a>

        <div class="nav-actions">

            <a href="accueil.php" class="btn-icon"
               style="text-decoration:none;">
                <i class="fa-solid fa-house"></i> Accueil
            </a>

            <a href="neuf.php" class="btn-primary"
               style="text-decoration:none;">
                <i class="fa-solid fa-tag"></i> Neuf
            </a>

            <a href="occasion.php" class="btn-icon"
               style="text-decoration:none;">
                <i class="fa-solid fa-recycle"></i> Occasion
            </a>

            <button class="btn-icon" type="button">
                <i class="fa-solid fa-globe"></i> FR
            </button>

            <a href="deposer-annonce.php" class="btn-primary"
               style="text-decoration:none;">
                <i class="fa-solid fa-plus"></i> Déposer une annonce
            </a>

            <a href="messages.php" class="btn-chat-nav"
               style="text-decoration:none;">
                <i class="fa-regular fa-comments"></i>
            </a>

            <a href="compte.php" class="btn-account"
               style="text-decoration:none;">
                <i class="fa-regular fa-user"></i>
            </a>

        </div>
    </header>


    <!-- BARRE DE RECHERCHE -->
    <form class="filter-bar" action="neuf.php" method="GET">

        <div class="filter-inputs">

            <div class="input-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    name="q"
                    placeholder="Rechercher un produit neuf..."
                    value="<?= e($q) ?>">
            </div>

            <div class="input-wrapper">
                <i class="fa-solid fa-list"></i>

                <select name="cat">
                    <option value="">Toutes les catégories</option>

                    <?php foreach ($categories as $c): ?>
                        <option
                            value="<?= e($c['id']) ?>"
                            <?= $cat == $c['id'] ? 'selected' : '' ?>>

                            <?= e($c['nom']) ?>

                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="input-wrapper">
                <i class="fa-solid fa-location-dot"></i>

                <input
                    type="text"
                    name="ville"
                    placeholder="Ville ou région"
                    value="<?= e($ville) ?>">
            </div>

        </div>

        <button type="submit" class="btn-search">
            Rechercher
        </button>

    </form>


    <!-- BANNIÈRE -->
    <section class="hero-banner">

        <div class="hero-content">

            <span class="hero-badge">
                <i class="fa-solid fa-star"></i>
                100% Produits neufs
            </span>

            <h1>Découvrez les nouveautés Vinty</h1>

            <p>
                Découvrez les produits neufs disponibles partout au Maroc.
            </p>

            <a href="#produits" class="hero-btn">
                Découvrir les produits
            </a>

        </div>

    </section>


    <!-- CATÉGORIES -->
    <section class="categories-section">

        <div class="container">

            <div class="section-header">
                <h2>Explorer par catégorie</h2>
            </div>

            <div class="categories-grid-neuf">

                <?php foreach ($categories as $c): ?>

                    <a
                        href="neuf.php?cat=<?= e($c['id']) ?>#produits"
                        class="category-card-neuf">

                        <div class="cat-icon bg-purple">
                            <i class="fa-solid fa-layer-group"></i>
                        </div>

                        <span><?= e($c['nom']) ?></span>

                    </a>

                <?php endforeach; ?>

            </div>

        </div>

    </section>


    <!-- PRODUITS -->
    <section class="shop-section" id="produits">

        <div class="container shop-layout">

            <!-- FILTRES -->
            <aside class="filters">

                <h3>Filtres</h3>

                <form action="neuf.php" method="GET">

                    <div class="filter-group">

                        <label for="filter-category">
                            Catégorie
                        </label>

                        <select name="cat" id="filter-category">

                            <option value="">Toutes les catégories</option>

                            <?php foreach ($categories as $c): ?>

                                <option
                                    value="<?= e($c['id']) ?>"
                                    <?= $cat == $c['id'] ? 'selected' : '' ?>>

                                    <?= e($c['nom']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <div class="filter-group">

                        <label for="filter-price-min">
                            Prix minimum (DH)
                        </label>

                        <input
                            type="number"
                            name="prix_min"
                            id="filter-price-min"
                            min="0"
                            placeholder="Prix minimum">

                    </div>


                    <div class="filter-group">

                        <label for="filter-city">
                            Ville
                        </label>

                        <select name="ville" id="filter-city">

                            <option value="">Toutes les villes</option>

                            <?php foreach ($villes as $v): ?>

                                <option
                                    value="<?= e($v) ?>"
                                    <?= $ville === $v ? 'selected' : '' ?>>

                                    <?= e($v) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <button type="submit" class="reset-btn">
                        Appliquer les filtres
                    </button>

                </form>

                <a href="neuf.php" class="reset-btn"
                   style="display:block; text-align:center; text-decoration:none;">
                    Réinitialiser
                </a>

            </aside>


            <!-- LISTE DES PRODUITS -->
            <div class="products-area">

                <div class="products-header">

                    <h2 class="section-title">
                        Produits neufs
                    </h2>

                    <span class="products-count">
                        <?= count($annonces) ?> produit(s)
                    </span>

                </div>


                <div class="products-grid">

                    <?php if (!empty($annonces)): ?>

                        <?php foreach ($annonces as $a): ?>

                            <article class="product-card">

                                <div class="product-image-wrap">

                                    <?php if (!empty($a['image'])): ?>

                                        <img
                                            src="<?= e($a['image']) ?>"
                                            alt="<?= e($a['titre']) ?>"
                                            loading="lazy">

                                    <?php else: ?>

                                        <div class="no-image">
                                            <i class="fa-regular fa-image"></i>
                                            <span>Pas d'image</span>
                                        </div>

                                    <?php endif; ?>

                                    <span class="badge-neuf">
                                        NEUF
                                    </span>

                                </div>


                                <div class="product-info">

                                    <h3 class="product-name">
                                        <?= e($a['titre']) ?>
                                    </h3>

                                    <p class="product-category">
                                        <?= e($a['categorie_nom']) ?>
                                    </p>

                                    <p class="product-price">
                                        <?= number_format((float) $a['prix'], 2, ',', ' ') ?>
                                        DH
                                    </p>

                                    <p class="product-city">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?= e($a['ville']) ?>
                                    </p>

                                    <p class="product-state">
                                        État : <?= e($a['etat']) ?>
                                    </p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="no-results">
                            Aucun produit neuf ne correspond à votre recherche.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </section>


    <script src="js/neuf.js"></script>

</body>
</html>
