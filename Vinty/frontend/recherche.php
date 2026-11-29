<?php
// ==========================================
// 1. CONNEXION À LA BASE DE DONNÉES
// ==========================================
// Modifie ces informations avec tes vrais identifiants
$host = 'localhost';
$dbname = 'vinty_db'; // Le nom de ta base de données
$user = 'root';       // Ton utilisateur MySQL (souvent 'root')
$pass = '';           // Ton mot de passe (souvent vide sur XAMPP/WAMP)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}

// ==========================================
// 2. RÉCUPÉRATION DES FILTRES DE L'URL
// ==========================================
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['cat']) ? trim($_GET['cat']) : '';
$city = isset($_GET['ville']) ? trim($_GET['ville']) : '';

// ==========================================
// 3. CONSTRUCTION DE LA REQUÊTE SQL
// ==========================================
// On commence par une requête de base
$sql = "SELECT * FROM annonces WHERE 1=1";
$params = [];

// Si l'utilisateur a tapé une recherche
if (!empty($query)) {
    $sql .= " AND (titre LIKE :query OR description LIKE :query)";
    $params[':query'] = '%' . $query . '%';
}

// Si l'utilisateur a choisi une catégorie
if (!empty($category)) {
    $sql .= " AND categorie = :category";
    $params[':category'] = $category;
}

// Si l'utilisateur a choisi une ville
if (!empty($city)) {
    $sql .= " AND ville LIKE :city";
    $params[':city'] = '%' . $city . '%';
}

// On trie par les plus récentes
$sql .= " ORDER BY id DESC";

// On exécute la requête
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$annonces = $stmt->fetchAll(PDO::FETCH_ASSOC);

// On prépare le titre de la page
$titre_page = "Résultats de recherche";
if (!empty($query) || !empty($category)) {
    $titre_page = "Résultats pour : " . htmlspecialchars($query ?: $category);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vinty — <?= $titre_page ?></title>
    
    <!-- Ton fichier CSS principal -->
    <link rel="stylesheet" href="css/accueil.css">
    <!-- Icônes FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* Styles pour la grille d'annonces (identiques à ton HTML) */
        .ads-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            padding: 40px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .ad-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            border: 1px solid #e2e8f0;
            display: flex;
            flex-direction: column;
        }
        
        .ad-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0,0,0,0.1);
        }
        
        .ad-card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #f1f5f9;
        }
        
        .ad-card-info {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        
        .ad-card h3 {
            font-size: 16px;
            margin-bottom: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            color: #0f172a;
        }
        
        .ad-card .price {
            color: #4f46e5;
            font-weight: 700;
            font-size: 20px;
            margin-bottom: 10px;
        }
        
        .ad-card .meta {
            font-size: 13px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
            margin-top: 10px;
        }

        .no-ads {
            text-align: center;
            padding: 100px 20px;
            color: #64748b;
            font-size: 18px;
            grid-column: 1 / -1;
        }
        
        .page-title {
            text-align: center;
            padding: 40px 20px 0;
            font-size: 28px;
            color: #0f172a;
        }
    </style>
</head>
<body>
    <!-- Ta barre de navigation (injectée par common.js si besoin, ou à mettre ici) -->
    <header id="top"></header>
    
    <!-- Titre de la page -->
    <h1 class="page-title"><?= $titre_page ?></h1>

    <!-- Le conteneur des annonces -->
    <div class="ads-grid" id="ads-container">
        
        <?php if (count($annonces) > 0): ?>
            <!-- On boucle sur chaque annonce trouvée dans la base de données -->
            <?php foreach ($annonces as $a): ?>
                <a href="annonce.php?id=<?= $a['id'] ?>" class="ad-card">
                    
                    <!-- Gestion de l'image -->
                    <?php if (!empty($a['image'])): ?>
                        <img src="<?= htmlspecialchars($a['image']) ?>" alt="<?= htmlspecialchars($a['titre']) ?>">
                    <?php else: ?>
                        <div style="height:200px; background:#e2e8f0; display:flex; align-items:center; justify-content:center; color:#94a3b8;">Pas de photo</div>
                    <?php endif; ?>

                    <div class="ad-card-info">
                        <div>
                            <h3><?= htmlspecialchars($a['titre']) ?></h3>
                            <p class="price"><?= number_format($a['prix'], 0, ',', ' ') ?> MAD</p>
                        </div>
                        <div class="meta">
                            <span><i class="fa-solid fa-tag"></i> <?= htmlspecialchars($a['categorie'] ?? 'Général') ?></span>
                            <span><i class="fa-solid fa-location-dot"></i> <?= htmlspecialchars($a['ville'] ?? 'Maroc') ?></span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>

        <?php else: ?>
            <!-- Si aucune annonce n'est trouvée -->
            <p class="no-ads">😕 Aucune annonce trouvée pour votre recherche.</p>
        <?php endif; ?>

    </div>
</body>
</html>