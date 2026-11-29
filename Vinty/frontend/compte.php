<?php
/* =========================================================
   SESSION
   ========================================================= */
if (session_status() === PHP_SESSION_NONE) session_start();
 
 require_once __DIR__ . '/db.php';

/* =========================================================
   FONCTIONS UTILITAIRES
   ========================================================= */
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/* =========================================================
   UTILISATEUR CONNECTÉ (depuis login.php)
   ========================================================= */
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user = &$_SESSION['user'];

/* Normalisation : login.php stocke firstname / lastname / phone */
$user['prenom']     = $user['prenom']     ?? ($user['firstname'] ?? '');
$user['nom']        = $user['nom']        ?? ($user['lastname']  ?? '');
$user['telephone']  = $user['telephone']  ?? ($user['phone']     ?? '');
$user['email']      = $user['email']      ?? '';
$user['address']    = $user['address']    ?? '';
$user['hide_phone'] = $user['hide_phone'] ?? 0;
$user['avatar']     = $user['avatar']     ?? null;
$user['created_at'] = $user['created_at'] ?? date('Y-m-d H:i:s');

/* =========================================================
   DONNÉES SIMULÉES
   ========================================================= */
if (!isset($_SESSION['historique'])) {
    $_SESSION['historique'] = [
        ['id'=>1,'titre'=>'iPhone 13 Pro 128Go','prix'=>5200,'ville'=>'Casablanca','categorie'=>'Électronique','image'=>null,'statut'=>'active','created_at'=>'2025-01-05 09:30:00'],
        ['id'=>2,'titre'=>'Vélo de ville','prix'=>850,'ville'=>'Rabat','categorie'=>'Sport','image'=>null,'statut'=>'vendu','created_at'=>'2024-12-22 14:15:00'],
        ['id'=>3,'titre'=>'Canapé 3 places','prix'=>1800,'ville'=>'Marrakech','categorie'=>'Maison','image'=>null,'statut'=>'active','created_at'=>'2024-11-10 18:40:00'],
    ];
}
if (!isset($_SESSION['favoris'])) {
    $_SESSION['favoris'] = [
        ['id'=>101,'titre'=>'MacBook Air M2','prix'=>7800,'ville'=>'Casablanca','vendeur'=>'Karim B.','image'=>null,'created_at'=>'2025-01-02 10:00:00'],
        ['id'=>102,'titre'=>'Appareil photo Canon EOS','prix'=>3200,'ville'=>'Fès','vendeur'=>'Sofia L.','image'=>null,'created_at'=>'2024-12-28 16:30:00'],
    ];
}
if (!isset($_SESSION['enregistrees'])) {
    $_SESSION['enregistrees'] = [
        ['id'=>201,'titre'=>'Machine à café Nespresso','prix'=>950,'ville'=>'Tanger','vendeur'=>'Ahmed T.','image'=>null,'created_at'=>'2024-12-15 11:00:00'],
    ];
}

/* =========================================================
   DÉCONNEXION
   ========================================================= */
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: login.php');
    exit;
}

/* =========================================================
   TRAITEMENT POST
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $_SESSION['flash'] = ['type'=>'error','msg'=>'Jeton CSRF invalide.'];
        header('Location: compte.php'); exit;
    }

    $action = $_POST['action'] ?? '';

    /* ---- Upload avatar ---- */
    if ($action === 'upload_avatar' && !empty($_FILES['avatar']['tmp_name'])) {
        if ($_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $mime = @mime_content_type($_FILES['avatar']['tmp_name']);
            if (isset($allowed[$mime]) && $_FILES['avatar']['size'] <= 2*1024*1024) {
                $dir = __DIR__ . '/uploads/avatars';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $filename = 'u'.$user['id'].'_'.bin2hex(random_bytes(6)).'.'.$allowed[$mime];
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $dir.'/'.$filename)) {
                    if (!empty($user['avatar']) && file_exists($dir.'/'.$user['avatar'])) @unlink($dir.'/'.$user['avatar']);
                    $user['avatar'] = $filename;
                    $_SESSION['flash'] = ['type'=>'success','msg'=>'Photo de profil mise à jour.'];
                }
            } else {
                $_SESSION['flash'] = ['type'=>'error','msg'=>'Image invalide (JPG/PNG/WEBP, max 2 Mo).'];
            }
        }
        header('Location: compte.php'); exit;
    }

    /* ---- Enregistrer téléphone + visibilité ---- */
    if ($action === 'save_infos') {
        $user['telephone']  = trim($_POST['telephone'] ?? '');
        $user['phone']      = $user['telephone'];  // garder les 2 clés synchronisées
        $user['hide_phone'] = isset($_POST['hide_phone']) ? 1 : 0;
        $_SESSION['flash']  = ['type'=>'success','msg'=>'Informations enregistrées.'];
        header('Location: compte.php'); exit;
    }

    /* ---- Retirer un favori ---- */
    if ($action === 'remove_favori') {
        $id = (int)($_POST['id'] ?? 0);
        $_SESSION['favoris'] = array_values(array_filter($_SESSION['favoris'], fn($a)=>(int)$a['id']!==$id));
        $_SESSION['flash'] = ['type'=>'success','msg'=>'Annonce retirée des favoris.'];
        header('Location: compte.php'); exit;
    }

    /* ---- Retirer une annonce enregistrée ---- */
    if ($action === 'remove_enregistree') {
        $id = (int)($_POST['id'] ?? 0);
        $_SESSION['enregistrees'] = array_values(array_filter($_SESSION['enregistrees'], fn($a)=>(int)$a['id']!==$id));
        $_SESSION['flash'] = ['type'=>'success','msg'=>'Annonce retirée des enregistrements.'];
        header('Location: compte.php'); exit;
    }
}

/* =========================================================
   RELIRE APRÈS TRAITEMENT
   ========================================================= */
$historique   = $_SESSION['historique'];
$favoris      = $_SESSION['favoris'];
$enregistrees = $_SESSION['enregistrees'];

function avatar_url($user) {
    if (!empty($user['avatar']) && file_exists(__DIR__.'/uploads/avatars/'.$user['avatar'])) {
        return 'uploads/avatars/' . rawurlencode($user['avatar']);
    }
    $name = urlencode(trim($user['prenom'].'+'.$user['nom']));
    return 'https://ui-avatars.com/api/?name='.$name.'&background=6a5cff&color=fff&size=200';
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vinty - Mon compte</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/compte.css">
</head>
<body>

<!-- NAVBAR -->
<header class="navbar">
    <a href="accueil.php" class="nav-brand">
        <div class="logo-icon"><i class="fa-solid fa-layer-group"></i></div>
        <span class="logo-text">Vinty</span>
    </a>
    <div class="nav-actions">
        <button class="btn-icon"><i class="fa-solid fa-globe"></i> FR</button>
        <a href="ajouter_annonce.php"><button class="btn-primary">
            <i class="fa-solid fa-plus"></i> Déposer une annonce</button></a>
        <a href="chat.php"><button class="btn-chat-nav"><i class="fa-regular fa-comments"></i></button></a>
    </div>
</header>

<!-- PAGE CENTRÉE -->
<div class="page">

    <?php if ($flash): ?>
        <div class="flash <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>

    <!-- CARTE PROFIL -->
    <section class="profile-card">
        <form action="compte.php" method="post" enctype="multipart/form-data" id="avatarForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_avatar">

            <div class="avatar-block">
                <div class="avatar-wrap">
                    <img src="<?= e(avatar_url($user)) ?>" alt="Photo" id="avatarImg">
                </div>
                <button type="button" class="btn-plus" id="btnPlus" title="Ajouter / changer la photo">
                    <i class="fa-solid fa-plus"></i>
                </button>
            </div>

            <input type="file" name="avatar" id="avatarInput"
                   accept="image/jpeg,image/png,image/webp" hidden>
        </form>

        <div class="profile-info">
            <h1><?= e(trim($user['prenom'] . ' ' . $user['nom'])) ?></h1>
            <p><i class="fa-regular fa-envelope"></i><?= e($user['email']) ?></p>
            <p><i class="fa-solid fa-phone"></i>
                <?php if (!empty($user['hide_phone'])): ?>
                    <em style="color:#999">Numéro masqué</em>
                <?php else: ?>
                    <?= e($user['telephone'] ?: 'Non renseigné') ?>
                <?php endif; ?>
            </p>
            <small>Membre depuis le <?= e(date('d/m/Y', strtotime($user['created_at']))) ?></small>
        </div>
    </section>

    <!-- ONGLETS -->
    <nav class="tabs">
        <button data-tab="infos" class="active"><i class="fa-regular fa-id-card"></i> Mes informations</button>
        <button data-tab="favoris"><i class="fa-regular fa-heart"></i> Favoris (<?= count($favoris) ?>)</button>
        <button data-tab="enregistrees"><i class="fa-solid fa-bookmark"></i> Enregistrées (<?= count($enregistrees) ?>)</button>
        <button data-tab="historique"><i class="fa-solid fa-clock-rotate-left"></i> Historique (<?= count($historique) ?>)</button>
    </nav>

    <!-- MES INFORMATIONS -->
    <section id="infos" class="panel active">
        <h2>Mes informations personnelles</h2>
        <form action="compte.php" method="post" class="info-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_infos">

            <div class="field">
                <label>Nom</label>
                <input type="text" value="<?= e($user['nom']) ?>" readonly>
                <span class="readonly-note"><i class="fa-solid fa-lock"></i> Non modifiable (défini à l'inscription)</span>
            </div>

            <div class="field">
                <label>Prénom</label>
                <input type="text" value="<?= e($user['prenom']) ?>" readonly>
                <span class="readonly-note"><i class="fa-solid fa-lock"></i> Non modifiable (défini à l'inscription)</span>
            </div>

            <div class="field">
                <label>Adresse email</label>
                <input type="text" value="<?= e($user['email']) ?>" readonly>
                <span class="readonly-note"><i class="fa-solid fa-lock"></i> Non modifiable (défini à l'inscription)</span>
            </div>

            <div class="field">
                <label>Numéro de téléphone</label>
                <input type="text" name="telephone"
                       value="<?= e($user['telephone']) ?>"
                       placeholder="06XXXXXXXX" maxlength="20">

                <!-- ✅ CASE À COCHER POUR CACHER LE NUMÉRO -->
                <label class="toggle-phone">
                    <input type="checkbox" name="hide_phone" value="1"
                        <?= !empty($user['hide_phone']) ? 'checked' : '' ?>>
                    Cacher mon numéro de téléphone sur mon profil
                </label>
                <small style="font-size:11.5px;color:#999;margin-top:4px;display:block;">
                    <i class="fa-solid fa-circle-info"></i>
                    Si activé, ton numéro restera visible uniquement par toi. Les autres utilisateurs verront "Numéro masqué".
                </small>
            </div>

            <div class="btn-save-wrap">
                <button class="btn-save" type="submit">
                    <i class="fa-solid fa-floppy-disk"></i> Enregistrer
                </button>
            </div>
        </form>

        <!-- ============================================== -->
        <!-- CARTE D'IDENTITÉ (photos uploadées à l'inscription) -->
        <!-- ============================================== -->
        <div class="id-card-section">
            <h3><i class="fa-solid fa-id-card"></i> Pièce d'identité</h3>
            <div class="id-imgs">
                <figure>
                    <?php if (!empty($user['id_front'])): ?>
                        <img src="<?= e($user['id_front']) ?>" alt="Recto">
                    <?php else: ?>
                        <div class="empty-img"><i class="fa-regular fa-image"></i></div>
                    <?php endif; ?>
                    <figcaption>Recto</figcaption>
                </figure>
                <figure>
                    <?php if (!empty($user['id_back'])): ?>
                        <img src="<?= e($user['id_back']) ?>" alt="Verso">
                    <?php else: ?>
                        <div class="empty-img"><i class="fa-regular fa-image"></i></div>
                    <?php endif; ?>
                    <figcaption>Verso</figcaption>
                </figure>
            </div>
        </div>
    </section>

    <!-- FAVORIS -->
    <section id="favoris" class="panel">
        <h2>Mes annonces favorites</h2>
        <?php if (!$favoris): ?>
            <div class="empty">
                <i class="fa-regular fa-heart"></i>
                Vous n'avez encore aucune annonce en favori.
            </div>
        <?php else: ?>
            <div class="cards">
            <?php foreach ($favoris as $a): ?>
                <article class="card">
                    <div class="thumb">
                        <?= !empty($a['image']) ? '<img src="'.e($a['image']).'" alt="">'
                            : '<i class="fa-solid fa-box"></i>' ?>
                    </div>
                    <h4><?= e($a['titre']) ?></h4>
                    <p class="price"><?= number_format($a['prix'], 0, ',', ' ') ?> DH</p>
                    <small>Vendeur : <?= e($a['vendeur']) ?></small>
                    <small><i class="fa-solid fa-location-dot"></i> <?= e($a['ville']) ?></small>
                    <form action="compte.php" method="post"
                          onsubmit="return confirm('Retirer cette annonce des favoris ?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_favori">
                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                        <button class="btn-remove"><i class="fa-solid fa-heart-crack"></i> Retirer des favoris</button>
                    </form>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- ENREGISTRÉES -->
    <section id="enregistrees" class="panel">
        <h2>Mes annonces enregistrées</h2>
        <?php if (!$enregistrees): ?>
            <div class="empty">
                <i class="fa-solid fa-bookmark"></i>
                Vous n'avez encore aucune annonce enregistrée.
            </div>
        <?php else: ?>
            <div class="cards">
            <?php foreach ($enregistrees as $a): ?>
                <article class="card">
                    <div class="thumb">
                        <?= !empty($a['image']) ? '<img src="'.e($a['image']).'" alt="">'
                            : '<i class="fa-solid fa-box"></i>' ?>
                    </div>
                    <h4><?= e($a['titre']) ?></h4>
                    <p class="price"><?= number_format($a['prix'], 0, ',', ' ') ?> DH</p>
                    <small>Vendeur : <?= e($a['vendeur']) ?></small>
                    <small><i class="fa-solid fa-location-dot"></i> <?= e($a['ville']) ?></small>
                    <form action="compte.php" method="post"
                          onsubmit="return confirm('Retirer cette annonce des enregistrements ?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove_enregistree">
                        <input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
                        <button class="btn-remove"><i class="fa-solid fa-bookmark"></i> Retirer</button>
                    </form>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- HISTORIQUE -->
    <section id="historique" class="panel">
        <h2>Historique de mes annonces publiées</h2>
        <?php if (!$historique): ?>
            <div class="empty">
                <i class="fa-solid fa-clock-rotate-left"></i>
                Vous n'avez encore publié aucune annonce.
            </div>
        <?php else: ?>
            <div class="cards">
            <?php foreach ($historique as $a): ?>
                <article class="card">
                    <div class="thumb">
                        <?= !empty($a['image']) ? '<img src="'.e($a['image']).'" alt="">'
                            : '<i class="fa-solid fa-box"></i>' ?>
                    </div>
                    <h4><?= e($a['titre']) ?></h4>
                    <p class="price"><?= number_format($a['prix'], 0, ',', ' ') ?> DH</p>
                    <span class="status-badge <?= $a['statut'] === 'vendu' ? 'status-vendu' : 'status-active' ?>">
                        <?= $a['statut'] === 'vendu' ? 'Vendu' : 'En ligne' ?>
                    </span>
                    <small><?= e($a['ville']) ?> · <?= e(date('d/m/Y', strtotime($a['created_at']))) ?></small>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<!-- FOOTER : DÉCONNEXION -->
<div class="logout-bar">
    <a href="compte.php?action=logout" class="btn-logout"
       onclick="return confirm('Voulez-vous vraiment vous déconnecter ?')">
        <i class="fa-solid fa-right-from-bracket"></i> Se déconnecter
    </a>
</div>

<script src="compte.js"></script>
</body>
</html>