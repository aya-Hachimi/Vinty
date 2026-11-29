
<?php
require_once __DIR__ . '/db.php';

// Fonction de sécurité
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Récupération des filtres
$q = trim($_GET['q'] ?? '');
$cat = $_GET['cat'] ?? '';
$ville = trim($_GET['ville'] ?? '');
$prixMin = $_GET['prix_min'] ?? '';
$prixMax = $_GET['prix_max'] ?? '';
$etat = $_GET['etat'] ?? '';

// Récupération des catégories
$stmtCategories = $pdo->query(
    "SELECT id, nom FROM categories ORDER BY nom ASC"
);
$categories = $stmtCategories->fetchAll();

// Icônes des catégories
$icones = [
    'Véhicules' => 'fa-car',
    'Immobilier' => 'fa-house',
    'Animaux' => 'fa-paw',
    'High-Tech' => 'fa-laptop',
    'Mode femme' => 'fa-shirt',
    'Mode homme' => 'fa-user-tie',
    'Chaussures' => 'fa-shoe-prints',
    'Maison' => 'fa-couch',
    'Accessoires' => 'fa-bag-shopping'
];

// Récupération des villes
$stmtVilles = $pdo->query(
    "SELECT DISTINCT ville
     FROM annonces
     WHERE type_annonce = 'occasion'
     AND statut = 'Publiée'
     AND ville IS NOT NULL
     AND ville <> ''
     ORDER BY ville ASC"
);
$villes = $stmtVilles->fetchAll(PDO::FETCH_COLUMN);

// Récupération des états disponibles
$stmtEtats = $pdo->query(
    "SELECT DISTINCT etat
     FROM annonces
     WHERE type_annonce = 'occasion'
     AND statut = 'Publiée'
     AND etat IS NOT NULL
     ORDER BY etat ASC"
);
$etats = $stmtEtats->fetchAll(PDO::FETCH_COLUMN);


// Construction de la requête SQL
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
            c.nom AS categorie_nom,
            COALESCE(
                NULLIF(CONCAT_WS(' ', u.firstname, u.lastname), ''),
                'Vendeur'
            ) AS vendeur
        FROM annonces a
        INNER JOIN categories c
            ON a.categorie_id = c.id
        LEFT JOIN users u
            ON a.user_id = u.id
        WHERE a.type_annonce = 'occasion'
        AND a.statut = 'Publiée'";

$params = [];

// Recherche par titre ou description
if ($q !== '') {
    $sql .= " AND (
        a.titre LIKE :q1
        OR a.description LIKE :q2
    )";

    $params['q1'] = "%$q%";
    $params['q2'] = "%$q%";
}

// Filtre par catégorie
if ($cat !== '' && ctype_digit($cat)) {
    $sql .= " AND a.categorie_id = :cat";
    $params['cat'] = (int)$cat;
}

// Filtre par ville
if ($ville !== '') {
    $sql .= " AND a.ville LIKE :ville";
    $params['ville'] = "%$ville%";
}

// Prix minimum
if ($prixMin !== '' && is_numeric($prixMin) && $prixMin >= 0) {
    $sql .= " AND a.prix >= :prixMin";
    $params['prixMin'] = (float)$prixMin;
}

// Prix maximum
if ($prixMax !== '' && is_numeric($prixMax) && $prixMax >= 0) {
    $sql .= " AND a.prix <= :prixMax";
    $params['prixMax'] = (float)$prixMax;
}

// Filtre par état
if ($etat !== '') {
    $sql .= " AND a.etat = :etat";
    $params['etat'] = $etat;
}

// Tri par date de publication
$sql .= " ORDER BY a.created_at DESC, a.id DESC";

// Exécution de la requête
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$annonces = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Vinty - Produits d'occasion</title>

    <link rel="stylesheet" href="css/accueil.css">
    <link rel="stylesheet" href="css/occasion.css">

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

            <a href="neuf.php" class="btn-icon"
               style="text-decoration:none;">
                <i class="fa-solid fa-tag"></i> Neuf
            </a>

            <a href="occasion.php" class="btn-primary"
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
    <form class="filter-bar" action="occasion.php" method="GET">

        <div class="filter-inputs">

            <div class="input-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    name="q"
                    placeholder="Rechercher un produit d'occasion..."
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
                    value="<?= e($ville) ?>"
                    autocomplete="off">
            </div>

        </div>

        <button type="submit" class="btn-search">
            Rechercher
        </button>

    </form>


    <!-- BANNIÈRE -->
    <section class="hero-occasion">

        <div class="hero-content">

            <span class="hero-badge">
                <i class="fa-solid fa-recycle"></i>
                Achetez malin, vendez malin
            </span>

            <h1>Donnez une seconde vie aux objets</h1>

            <p>
                Découvrez des produits d'occasion disponibles partout au Maroc.
            </p>

            <a href="#produits" class="hero-btn">
                Voir les occasions
            </a>

        </div>

    </section>


    <!-- CATÉGORIES -->
    <section class="categories-occasion">

        <div class="container">

            <div class="section-header">
                <h2>Explorer par catégorie</h2>
            </div>

            <div class="categories-grid-occasion">

                <?php foreach ($categories as $c): ?>

                    <a
                        href="occasion.php?cat=<?= e($c['id']) ?>#produits"
                        class="cat-card-occasion">

                        <div class="cat-icon bg-purple">
                            <i class="fa-solid <?= e($icones[$c['nom']] ?? 'fa-layer-group') ?>"></i>
                        </div>

                        <span><?= e($c['nom']) ?></span>

                    </a>

                <?php endforeach; ?>

            </div>

        </div>

    </section>


    <!-- FILTRES ET PRODUITS -->
    <section class="shop-section" id="produits">

        <div class="container shop-layout">

            <!-- FILTRES -->
            <aside class="filters">

                <h3>Filtres</h3>

                <form action="occasion.php" method="GET">

                    <!-- Conserver la recherche -->
                    <input type="hidden" name="q" value="<?= e($q) ?>">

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


                    <div class="filter-group">

                        <label>Prix (DH)</label>

                        <div class="price-inputs">

                            <input
                                type="number"
                                name="prix_min"
                                value="<?= e($prixMin) ?>"
                                placeholder="Min"
                                min="0">

                            <span>—</span>

                            <input
                                type="number"
                                name="prix_max"
                                value="<?= e($prixMax) ?>"
                                placeholder="Max"
                                min="0">

                        </div>

                    </div>


                    <div class="filter-group">

                        <label for="filter-etat">
                            État du produit
                        </label>

                        <select name="etat" id="filter-etat">

                            <option value="">Tous les états</option>

                            <?php foreach ($etats as $eEtat): ?>

                                <option
                                    value="<?= e($eEtat) ?>"
                                    <?= $etat === $eEtat ? 'selected' : '' ?>>

                                    <?= e($eEtat) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>


                    <button type="submit" class="reset-btn">
                        Appliquer les filtres
                    </button>

                </form>

                <a href="occasion.php"
                   class="reset-btn"
                   style="display:block; text-align:center; text-decoration:none;">

                    Réinitialiser

                </a>

            </aside>


            <!-- PRODUITS -->
            <div class="products-area">

                <div class="products-header">

                    <h2 class="section-title">
                        Produits d'occasion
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

                                    <span class="badge-occasion">
                                        OCCASION
                                    </span>

                                    <button
                                        class="fav-btn"
                                        type="button"
                                        aria-label="Ajouter aux favoris">

                                        ♡

                                    </button>

                                </div>


                                <div class="product-info">

                                    <h3 class="product-name">
                                        <?= e($a['titre']) ?>
                                    </h3>

                                    <p class="product-category">
                                        <?= e($a['categorie_nom']) ?>
                                    </p>

                                    <p class="product-city">
                                        <i class="fa-solid fa-location-dot"></i>
                                        <?= e($a['ville']) ?>
                                    </p>

                                    <p class="product-etat">
                                        <i class="fa-solid fa-check-circle"></i>
                                        <?= e($a['etat']) ?>
                                    </p>

                                    <p class="product-seller">
                                        <i class="fa-solid fa-user"></i>
                                        <?= e($a['vendeur']) ?>
                                    </p>

                                    <p class="product-price">
                                        <?= number_format((float)$a['prix'], 2, ',', ' ') ?>
                                        DH
                                    </p>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <p class="no-results">
                            Aucun produit d'occasion ne correspond à votre recherche.
                        </p>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </section>


    <script src="js/occasion.js"></script>

</body>
</html>
