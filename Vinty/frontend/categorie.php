
<?php
require_once __DIR__ . '/db.php';

// Récupération des filtres
$recherche = trim($_GET['q'] ?? '');
$categorie = trim($_GET['cat'] ?? '');
$ville = trim($_GET['ville'] ?? '');

$rechercheAffichee = $recherche !== ''
    ? $recherche
    : 'Toutes les annonces';

// Protection HTML
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Récupération des catégories
$stmtCategories = $pdo->query(
    "SELECT id, nom FROM categories ORDER BY nom"
);
$categories = $stmtCategories->fetchAll();

// Requête des annonces
$sql = "
    SELECT
        a.id,
        a.titre,
        a.description,
        a.prix,
        a.ville,
        a.image,
        a.etat,
        a.created_at,
        c.nom AS categorie
    FROM annonces a
    INNER JOIN categories c ON a.categorie_id = c.id
    WHERE a.statut = 'Publiée'
";

$params = [];

if ($recherche !== '') {
    $sql .= " AND (a.titre LIKE :q OR a.description LIKE :q)";
    $params['q'] = '%' . $recherche . '%';
}

if ($categorie !== '') {
    $sql .= " AND c.nom = :categorie";
    $params['categorie'] = $categorie;
}

if ($ville !== '') {
    $sql .= " AND a.ville LIKE :ville";
    $params['ville'] = '%' . $ville . '%';
}

$sql .= " ORDER BY a.created_at DESC, a.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$annonces = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Résultats de recherche - Vinty</title>

    <link rel="stylesheet" href="css/accueil.css">
    <link rel="stylesheet" href="css/categorie.css">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body>

    <!-- NAVIGATION -->
    <header class="navbar">

        <div class="nav-brand" onclick="window.location.href='accueil.php'">
            <div class="logo-icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <span class="logo-text">Vinty</span>
        </div>

        <div class="nav-actions">

            <button class="btn-icon" title="Langues">
                <i class="fa-solid fa-globe"></i> FR
            </button>

            <button class="btn-primary" title="Ajouter une annonce">
                <i class="fa-solid fa-plus"></i>
                Déposer une annonce
            </button>

            <button class="btn-chat-nav" title="Messagerie">
                <i class="fa-regular fa-comments"></i>
            </button>

            <button class="btn-account" title="Mon Compte">
                <i class="fa-regular fa-user"></i>
            </button>

        </div>
    </header>


    <!-- BARRE DE RECHERCHE -->
    <section class="filter-bar">

        <form action="categorie.php" method="GET" class="filter-inputs">

            <div class="input-wrapper">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    name="q"
                    placeholder="Que recherchez-vous ?"
                    value="<?= e($recherche) ?>"
                >
            </div>

            <div class="input-wrapper">
                <i class="fa-solid fa-list"></i>

                <select name="cat">
                    <option value="">Toutes les catégories</option>

                    <?php foreach ($categories as $cat): ?>
                        <option
                            value="<?= e($cat['nom']) ?>"
                            <?= $categorie === $cat['nom'] ? 'selected' : '' ?>
                        >
                            <?= e($cat['nom']) ?>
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
                >
            </div>

            <button type="submit" class="btn-search">
                Rechercher
            </button>

        </form>
    </section>


    <!-- CONTENU PRINCIPAL -->
    <main class="main-container">

        <div class="left-content">

            <div class="page-header">

                <h1>
                    Résultats pour :
                    <span class="search-title">
                        "<?= e($rechercheAffichee) ?>"
                    </span>
                </h1>

                <p>
                    <?= count($annonces) ?> annonce(s) trouvée(s)
                </p>

            </div>


            <!-- AFFICHAGE DES ANNONCES -->
            <?php if (!empty($annonces)): ?>

                <section class="results-grid">

                    <?php foreach ($annonces as $annonce): ?>

                        <article class="annonce-card">

                            <div class="annonce-img"
                                 style="background-image: url('<?= e($annonce['image']) ?>');">

                                <span class="badge">
                                    <?= e($annonce['categorie']) ?>
                                </span>

                            </div>

                            <div class="annonce-info">

                                <h3><?= e($annonce['titre']) ?></h3>

                                <p class="price">
                                    <?= number_format((float)$annonce['prix'], 0, ',', ' ') ?> DH
                                </p>

                                <div class="location">
                                    <i class="fa-solid fa-location-dot"></i>
                                    <?= e($annonce['ville']) ?>
                                </div>

                                <p class="etat">
                                    <?= e($annonce['etat']) ?>
                                </p>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </section>

            <?php else: ?>

                <div class="no-results">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <h2>Aucune annonce trouvée</h2>
                    <p>Essayez de modifier vos critères de recherche.</p>
                </div>

            <?php endif; ?>

        </div>

    </main>

    <script src="js/categorie.js"></script>

</body>
</html>
