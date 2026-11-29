<?php
// ==========================================
// TRAITEMENT DU FORMULAIRE (Côté Serveur)
// ==========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Récupération des données du formulaire
    $titre = htmlspecialchars($_POST['titre']);
    $categorie = htmlspecialchars($_POST['categorie']);
    $etat = htmlspecialchars($_POST['etat']);
    $prix = htmlspecialchars($_POST['prix']);
    $adresse = htmlspecialchars($_POST['adresse']);
    $telephone = htmlspecialchars($_POST['telephone']);
    $description = htmlspecialchars($_POST['description']);
    
    // Gestion de la case à cocher "Masquer le numéro"
    $masquer_tel = isset($_POST['masquer_tel']) ? 1 : 0;

    // 2. Gestion de l'upload des photos (Exemple basique)
    // Normalement, tu dois vérifier l'extension, la taille, et déplacer le fichier
    $photos = $_FILES['photos'];
    // Pour l'instant, on affiche juste un message de succès (à remplacer par ton INSERT SQL)
    
    $message_succes = "Votre annonce a bien été enregistrée !";
    
    /* 
    // EXEMPLE DE REQUÊTE SQL (à décommenter quand ta BDD est prête) :
    // $sql = "INSERT INTO annonces (titre, categorie, etat, prix, adresse, telephone, masquer_tel, description) 
    //         VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    // $stmt = $pdo->prepare($sql);
    // $stmt->execute([$titre, $categorie, $etat, $prix, $adresse, $telephone, $masquer_tel, $description]);
    */
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Déposer une annonce - Vinty</title>
    
    <!-- On réutilise le CSS de l'accueil pour la Navbar et les variables de couleurs -->
    <link rel="stylesheet" href="css/accueil.css"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* =========================================
           STYLES SPÉCIFIQUES À LA PAGE DE DÉPÔT
           ========================================= */
        .deposit-container {
            max-width: 900px;
            margin: 40px auto;
            background: white;
            padding: 40px;
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            position: relative;
            z-index: 1;
        }

        .deposit-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .deposit-header h1 {
            font-size: 28px;
            color: var(--text-main);
            margin-bottom: 10px;
        }

        .deposit-header p {
            color: var(--text-muted);
        }

        /* Message de succès */
        .alert-success {
            background: #dcfce7;
            color: #16a34a;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 600;
            text-align: center;
            border: 1px solid #bbf7d0;
        }

        /* Mise en page en 2 colonnes */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-main);
        }

        .form-control {
            padding: 12px 15px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            background: #f8fafc;
            transition: 0.2s;
            outline: none;
            color: var(--text-main);
        }

        .form-control:focus {
            border-color: var(--primary);
            background: white;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        /* Zone d'upload de photos */
        .upload-zone {
            border: 2px dashed #cbd5e1;
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            background: #f8fafc;
            cursor: pointer;
            transition: 0.2s;
            position: relative;
        }

        .upload-zone:hover {
            border-color: var(--primary);
            background: #eef2ff;
        }

        .upload-zone i {
            font-size: 40px;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .upload-zone input[type="file"] {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        /* Case à cocher "Masquer le numéro" */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 5px;
            background: #f8fafc;
            padding: 10px 15px;
            border-radius: 10px;
            border: 1px solid var(--border);
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
            cursor: pointer;
        }

        .checkbox-group label {
            font-size: 13px;
            color: var(--text-muted);
            cursor: pointer;
            font-weight: 500;
        }

        /* Bouton de soumission */
        .btn-submit-ad {
            width: 100%;
            padding: 16px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
            transition: 0.2s;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
        }

        .btn-submit-ad:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
            .deposit-container { padding: 20px; margin: 20px; }
        }
    </style>
</head>
<body>

    <!-- 1. BARRE DE NAVIGATION COMPLÈTE -->
    <header class="navbar">
        <!-- Logo (clique pour retourner à l'accueil) -->
        <div class="nav-brand" onclick="window.location.href='accueil.php'" style="cursor:pointer;">
            <div class="logo-icon"><i class="fa-solid fa-layer-group"></i></div>
            <span class="logo-text">Vinty</span>
        </div>

        <div class="nav-actions">
            <!-- Retour à l'accueil -->
            <a href="accueil.php" class="btn-icon" style="text-decoration: none; color: var(--text-muted);">
                <i class="fa-solid fa-arrow-left"></i> Retour
            </a>

            <!-- Changement de langue -->
            <button class="btn-icon" title="Langues">
                <i class="fa-solid fa-globe"></i> FR
            </button>

            <!-- Mon Compte -->
            <button class="btn-account" title="Mon Compte">
                <i class="fa-regular fa-user"></i>
            </button>
        </div>
    </header>

    
    <main>
        <div class="deposit-container">
            
            <div class="deposit-header">
                <h1>Déposer une annonce</h1>
                <p>Remplissez les informations ci-dessous pour publier votre annonce.</p>
            </div>

            <!-- Message de succès après envoi -->
            <?php if(isset($message_succes)): ?>
                <div class="alert-success">
                    <i class="fa-solid fa-check-circle"></i> <?= $message_succes ?>
                </div>
            <?php endif; ?>

            <!-- Le formulaire d'ajout d'annonce -->
            <!-- L'attribut enctype est OBLIGATOIRE pour l'upload de fichiers -->
            <form action="" method="POST" enctype="multipart/form-data">
                
                <div class="form-grid">
                    
                    <!-- Photos (Pleine largeur) -->
                    <div class="form-group full-width">
                        <label>Photos de l'annonce (Jusqu'à 5 photos)</label>
                        <div class="upload-zone">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <p><strong>Cliquez pour uploader</strong> ou glissez vos photos ici</p>
                            <p style="font-size: 12px; color: #94a3b8; margin-top: 5px;">Format JPG, PNG (Max 5 Mo)</p>
                            <!-- L'attribut multiple permet de choisir plusieurs photos -->
                            <input type="file" name="photos[]" accept="image/*" multiple>
                        </div>
                    </div>

                    <!-- Titre -->
                    <div class="form-group full-width">
                        <label>Titre de l'annonce</label>
                        <input type="text" name="titre" class="form-control" placeholder="Ex: iPhone 13 Pro Max en excellent état" required>
                    </div>

                    <!-- Catégorie -->
                    <div class="form-group">
                        <label>Catégorie</label>
                        <select name="categorie" class="form-control" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <option value="Véhicules">Véhicules</option>
                            <option value="Immobilier">Immobilier</option>
                            <option value="High-Tech">High-Tech</option>
                            <option value="Maison">Maison</option>
                            <option value="Animaux">Animaux</option>
                            <option value="Mode">Mode</option>
                        </select>
                    </div>

                    <!-- État -->
                    <div class="form-group">
                        <label>État du produit</label>
                        <select name="etat" class="form-control" required>
                            <option value="Neuf">Neuf</option>
                            <option value="Très bon état">Très bon état</option>
                            <option value="Bon état">Bon état</option>
                            <option value="Satisfaisant">Satisfaisant</option>
                        </select>
                    </div>

                    <!-- Prix -->
                    <div class="form-group">
                        <label>Prix (en € ou MAD)</label>
                        <input type="number" name="prix" class="form-control" placeholder="Ex: 1500" required>
                    </div>

                    <!-- Adresse / Lieu -->
                    <div class="form-group">
                        <label>Adresse / Ville</label>
                        <input type="text" name="adresse" class="form-control" placeholder="Ex: Casablanca, Maarif" required>
                    </div>

                    <!-- Téléphone -->
                    <div class="form-group full-width">
                        <label>Numéro de téléphone</label>
                        <input type="tel" name="telephone" class="form-control" placeholder="Ex: 0612345678" required>
                        
                        <!-- Option pour masquer le numéro -->
                        <div class="checkbox-group">
                            <input type="checkbox" id="masquerTel" name="masquer_tel" value="1">
                            <label for="masquerTel">Masquer mon numéro de téléphone dans l'annonce (les acheteurs passeront par la messagerie)</label>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="form-group full-width">
                        <label>Description détaillée</label>
                        <textarea name="description" class="form-control" placeholder="Décrivez votre article, son histoire, les raisons de la vente, etc." required></textarea>
                    </div>

                    <!-- Bouton de soumission -->
                    <div class="full-width">
                        <button type="submit" class="btn-submit-ad">
                            <i class="fa-solid fa-paper-plane"></i> Publier mon annonce
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </main>

</body>
</html>