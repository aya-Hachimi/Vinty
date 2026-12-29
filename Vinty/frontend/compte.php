<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_complete_profile();
$user = current_user();
if (!$user) { header('Location: login.php'); exit; }
$uid = (int)$user['id'];
const ETAPES = ['En attente', 'Confirmée', 'Expédiée', 'Livrée'];

function save_image($file, $dir, $prefix) {          // enregistre une image JPG/PNG/WEBP (5 Mo max) et renvoie le nom
    if (!$file || ($file['error'] ?? 1) !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) return null;
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][mime_content_type($file['tmp_name'])] ?? null;
    if (!$ext) return null;
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    return move_uploaded_file($file['tmp_name'], $dir . '/' . $name) ? $name : null;
}

/* ---------- Actions (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('error', 'Session expirée, réessaie.'); header('Location: compte.php'); exit; }
    $action = $_POST['action'] ?? '';
    $tab = 'infos';
    $id  = (int)($_POST['id'] ?? 0);

    if ($action === 'upload_avatar') {
        $name = save_image($_FILES['avatar'] ?? null, __DIR__ . '/uploads/avatars', 'u' . $uid);
        if ($name) {
            if ($user['avatar'] && is_file(__DIR__ . '/uploads/avatars/' . basename($user['avatar']))) @unlink(__DIR__ . '/uploads/avatars/' . basename($user['avatar']));
            $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?')->execute([$name, $uid]); flash('success', 'Photo de profil mise à jour.');
        } else flash('error', 'Image invalide (JPG, PNG ou WEBP, 5 Mo max).');
    }
    elseif ($action === 'save_infos') {
        $pdo->prepare('UPDATE users SET phone = ?, address = ?, hide_phone = ? WHERE id = ?')
            ->execute([trim($_POST['telephone'] ?? ''), trim($_POST['address'] ?? ''), isset($_POST['hide_phone']) ? 1 : 0, $uid]);
        flash('success', 'Informations enregistrées.');
    }
    elseif ($action === 'remove_favori' || $action === 'remove_enregistree') {
        $type = $action === 'remove_favori' ? 'favori' : 'enregistree'; $tab = $action === 'remove_favori' ? 'favoris' : 'enregistrees';
        $pdo->prepare('DELETE FROM favoris WHERE user_id = ? AND annonce_id = ? AND type = ?')->execute([$uid, $id, $type]); flash('success', 'Annonce retirée.');
    }
    elseif ($action === 'mark_sold') { $tab = 'historique';
        $pdo->prepare("UPDATE annonces SET statut = 'Vendue' WHERE id = ? AND user_id = ?")->execute([$id, $uid]); flash('success', 'Annonce marquée comme vendue.'); }
    elseif ($action === 'delete_annonce') { $tab = 'historique';
        $pdo->prepare('DELETE FROM annonces WHERE id = ? AND user_id = ?')->execute([$id, $uid]); flash('success', 'Annonce supprimée.'); }
    elseif ($action === 'change_photo') {                       // changer la photo d'une de mes annonces
        $tab = 'historique';
        $st = $pdo->prepare('SELECT image FROM annonces WHERE id = ? AND user_id = ?'); $st->execute([$id, $uid]);
        if ($row = $st->fetch()) {
            $name = save_image($_FILES['photo'] ?? null, __DIR__ . '/uploads/annonces', 'a' . $uid);
            if ($name) {
                if ($row['image'] && strpos($row['image'], 'uploads/annonces/') === 0 && is_file(__DIR__ . '/' . $row['image'])) @unlink(__DIR__ . '/' . $row['image']);
                $pdo->prepare('UPDATE annonces SET image = ? WHERE id = ? AND user_id = ?')->execute(['uploads/annonces/' . $name, $id, $uid]); flash('success', "Photo de l'annonce modifiée.");
            } else flash('error', 'Image invalide (JPG, PNG ou WEBP, 5 Mo max).');
        }
    }
    elseif ($action === 'order_status') {                       // suivi de commande
        $tab = ($_POST['from'] ?? '') === 'recues' ? 'recues' : 'commandes';
        $st = $pdo->prepare('SELECT * FROM commandes WHERE id = ? AND (acheteur_id = ? OR vendeur_id = ?)'); $st->execute([$id, $uid, $uid]);
        if ($o = $st->fetch()) {
            $new = $_POST['statut'] ?? ''; $isSeller = (int)$o['vendeur_id'] === $uid; $cur = array_search($o['statut'], ETAPES, true);
            $ok = false;
            if ($new === 'Annulée') $ok = $o['statut'] !== 'Livrée' && $o['statut'] !== 'Annulée' && ($isSeller || $o['statut'] === 'En attente');
            elseif ($isSeller && $cur !== false && ($ni = array_search($new, ETAPES, true)) !== false && $ni === $cur + 1) $ok = true;
            if ($ok) { $pdo->prepare('UPDATE commandes SET statut = ? WHERE id = ?')->execute([$new, $id]); flash('success', 'Commande #' . $id . ' : ' . $new . '.'); }
        }
    }
    header('Location: compte.php#' . $tab); exit;
}

/* ---------- Données ---------- */
function liste_favoris($type, $uid) {
    global $pdo;
    $st = $pdo->prepare("SELECT a.*, CONCAT_WS(' ', u.firstname, u.lastname) AS vendeur FROM favoris f JOIN annonces a ON a.id = f.annonce_id
        LEFT JOIN users u ON u.id = a.user_id WHERE f.user_id = ? AND f.type = ? ORDER BY f.created_at DESC");
    $st->execute([$uid, $type]); return $st->fetchAll();
}
function liste_commandes($col, $uid) {
    global $pdo;
    $other = $col === 'acheteur_id' ? 'vendeur_id' : 'acheteur_id';
    $st = $pdo->prepare("SELECT c.*, CONCAT_WS(' ', u.firstname, u.lastname) AS autre FROM commandes c JOIN users u ON u.id = c.$other WHERE c.$col = ? ORDER BY c.id DESC");
    $st->execute([$uid]); $res = $st->fetchAll();
    foreach ($res as &$c) { $a = $pdo->prepare('SELECT * FROM commande_articles WHERE commande_id = ?'); $a->execute([$c['id']]); $c['articles'] = $a->fetchAll(); }
    return $res;
}
$favoris = liste_favoris('favori', $uid); $enregistrees = liste_favoris('enregistree', $uid);
$st = $pdo->prepare('SELECT * FROM annonces WHERE user_id = ? ORDER BY created_at DESC, id DESC'); $st->execute([$uid]); $historique = $st->fetchAll();
$mesCommandes = liste_commandes('acheteur_id', $uid); $recues = liste_commandes('vendeur_id', $uid);

$avatar = avatar_url($user['avatar']) ?: 'https://ui-avatars.com/api/?name=' . urlencode($user['firstname'] . '+' . $user['lastname']) . '&background=7c3aed&color=fff&size=200';
$flash = take_flash();

function mini_card($a, $extra) {
    $img = $a['image'] ? '<img src="' . e($a['image']) . '" alt="">' : '<i class="fa-solid fa-box"></i>';
    return '<article class="card"><a class="thumb" href="annonce.php?id=' . (int)$a['id'] . '">' . $img . '</a><h4>' . e(ad_title($a)) . '</h4><p class="price">' . number_format((float)$a['prix'], 0, ',', ' ') . ' DH</p>' . $extra . '</article>';
}
function hist_card($a) {                               // carte « mes annonces » avec changement de photo
    $vendu = $a['statut'] === 'Vendue'; $csrf = csrf_field(); $id = (int)$a['id'];
    $img = $a['image'] ? '<img src="' . e($a['image']) . '" alt="">' : '<i class="fa-solid fa-box"></i>';
    return '<article class="card"><div class="thumb"><a href="annonce.php?id=' . $id . '" style="display:contents">' . $img . '</a>'
        . '<form action="compte.php" method="post" enctype="multipart/form-data">' . $csrf . '<input type="hidden" name="action" value="change_photo"><input type="hidden" name="id" value="' . $id . '">'
        . '<input type="file" name="photo" class="photo-input" accept="image/jpeg,image/png,image/webp" hidden><button type="button" class="photo-edit"><i class="fa-solid fa-camera"></i> ' . t('change_photo') . '</button></form></div>'
        . '<h4>' . e(ad_title($a)) . '</h4><p class="price">' . number_format((float)$a['prix'], 0, ',', ' ') . ' DH</p>'
        . '<span class="status-badge ' . ($vendu ? 'status-vendu' : 'status-active') . '">' . ($vendu ? t('sold') : t('online')) . '</span>'
        . ($a['livraison'] ? '<span class="ship"><i class="fa-solid fa-truck-fast"></i> ' . ((float)$a['frais_livraison'] > 0 ? number_format((float)$a['frais_livraison'], 0, ',', ' ') . ' DH' : t('free_delivery_short')) . '</span>' : '')
        . '<small>' . e($a['ville']) . ' · ' . e(date('d/m/Y', strtotime($a['created_at']))) . '</small>'
        . '<div class="row-btns">' . ($vendu ? '' : '<form action="compte.php" method="post">' . $csrf . '<input type="hidden" name="action" value="mark_sold"><input type="hidden" name="id" value="' . $id . '"><button class="btn-mini"><i class="fa-solid fa-check"></i> ' . t('sold') . '</button></form>')
        . '<form action="compte.php" method="post" onsubmit="return confirm(\'Supprimer cette annonce ?\')">' . $csrf . '<input type="hidden" name="action" value="delete_annonce"><input type="hidden" name="id" value="' . $id . '"><button class="btn-mini danger"><i class="fa-solid fa-trash"></i></button></form></div></article>';
}
function order_html($o, $role) {                       // $role = 'acheteur' | 'vendeur'
    $cur = array_search($o['statut'], ETAPES, true); $cancel = $o['statut'] === 'Annulée';
    $h = '<div class="order"><div class="order-head"><div><b>Commande #' . (int)$o['id'] . '</b> <small>· ' . e(date('d/m/Y H:i', strtotime($o['created_at']))) . '</small></div>'
       . '<span class="pill ' . ($cancel ? 'cancel' : ($o['statut'] === 'Livrée' ? 'ok' : '')) . '">' . e(order_status_name($o['statut'])) . '</span></div>';
    if (!$cancel) { $h .= '<ul class="steps">'; foreach (ETAPES as $i => $et) $h .= '<li class="' . ($i <= $cur ? 'done' : '') . '">' . e($et === 'Expédiée' && $o['mode'] === 'retrait' ? t('ready') : order_status_name($et)) . '</li>'; $h .= '</ul>'; }
    foreach ($o['articles'] as $a) $h .= '<div class="order-line">' . ($a['image'] ? '<img src="' . e($a['image']) . '" alt="">' : '<span class="ph"></span>') . '<span>' . e($a['titre']) . ' × ' . (int)$a['qty'] . '</span><b>' . number_format($a['prix'] * $a['qty'], 0, ',', ' ') . ' DH</b></div>';
    $h .= '<div class="order-foot"><div>' . ($o['mode'] === 'livraison' ? '<i class="fa-solid fa-truck-fast"></i> Livraison à ' . e($o['adresse'] . ', ' . $o['ville']) : '<i class="fa-solid fa-handshake"></i> Retrait chez le vendeur')
       . '<br><small class="muted">' . ($role === 'vendeur' ? 'Acheteur : ' . e($o['autre']) . ' · ' . e($o['telephone']) : 'Vendeur : ' . e($o['autre'])) . ($o['note'] ? ' · « ' . e($o['note']) . ' »' : '') . '</small></div>'
       . '<div class="tot">' . number_format($o['total'], 0, ',', ' ') . ' DH <small class="muted" style="font-size:11px">(' . t('include_delivery') . ' ' . number_format($o['frais'], 0, ',', ' ') . ')</small></div></div>';
    $btns = ''; $from = $role === 'vendeur' ? 'recues' : 'commandes';
    $btn = fn($statut, $label, $cls) => '<form action="compte.php" method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="action" value="order_status"><input type="hidden" name="id" value="' . (int)$o['id'] . '"><input type="hidden" name="from" value="' . $from . '"><input type="hidden" name="statut" value="' . $statut . '"><button class="btn-mini ' . $cls . '" style="width:auto">' . $label . '</button></form> ';
    if ($role === 'vendeur' && !$cancel && $cur !== false && $cur < 3) $btns .= $btn(ETAPES[$cur + 1], 'Passer à « ' . ETAPES[$cur + 1] . ' »', 'ok');
    if (!$cancel && $o['statut'] !== 'Livrée' && ($role === 'vendeur' || $o['statut'] === 'En attente')) $btns .= $btn('Annulée', 'Annuler la commande', 'danger');
    return $h . ($btns ? '<div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">' . $btns . '</div>' : '') . '</div>';
}

$pageTitle = 'Vinty - Mon compte';
$pageCss   = [];
$active    = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';
?>
<div class="page">
    <?php if ($flash): ?><div class="flash <?= e($flash['type']) ?>"><i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i> <?= e($flash['msg']) ?></div><?php endif; ?>

    <section class="profile-card">
        <form action="compte.php" method="post" enctype="multipart/form-data" id="avatarForm">
            <?= csrf_field() ?><input type="hidden" name="action" value="upload_avatar">
            <div class="avatar-block"><div class="avatar-wrap"><img src="<?= e($avatar) ?>" alt="Photo" id="avatarImg"></div>
                <button type="button" class="btn-plus" id="btnPlus" title="Changer la photo"><i class="fa-solid fa-plus"></i></button></div>
            <input type="file" name="avatar" id="avatarInput" accept="image/jpeg,image/png,image/webp" hidden>
        </form>
        <div class="profile-info">
            <h1><?= e($user['firstname'] . ' ' . $user['lastname']) ?></h1>
            <p><i class="fa-regular fa-envelope"></i><?= e($user['email']) ?></p>
            <p><i class="fa-solid fa-phone"></i><?= $user['hide_phone'] ? 'Numéro masqué' : e($user['phone'] ?: 'Non renseigné') ?></p>
            <p><i class="fa-solid fa-location-dot"></i><?= e($user['address'] ?: 'Adresse non renseignée') ?></p>
            <small><?= e(t('member_since')) ?> <?= e(date('d/m/Y', strtotime($user['created_at']))) ?></small>
        </div>
    </section>

    <nav class="tabs">
        <button data-tab="infos" class="active"><i class="fa-regular fa-id-card"></i> <?= e(t('information')) ?></button>
        <button data-tab="favoris"><i class="fa-regular fa-heart"></i> <?= e(t('favorites')) ?> <span class="count"><?= count($favoris) ?></span></button>
        <button data-tab="enregistrees"><i class="fa-solid fa-bookmark"></i> <?= e(t('saved_ads')) ?> <span class="count"><?= count($enregistrees) ?></span></button>
        <button data-tab="historique"><i class="fa-solid fa-tags"></i> <?= e(t('my_ads')) ?> <span class="count"><?= count($historique) ?></span></button>
        <button data-tab="commandes"><i class="fa-solid fa-box"></i> <?= e(t('my_orders')) ?> <span class="count"><?= count($mesCommandes) ?></span></button>
        <button data-tab="recues"><i class="fa-solid fa-truck-ramp-box"></i> <?= e(t('received_orders')) ?> <span class="count"><?= count($recues) ?></span></button>
    </nav>

    <section id="infos" class="panel active">
        <h2><?= e(t('personal_info')) ?></h2>
        <form action="compte.php" method="post" class="info-form">
            <?= csrf_field() ?><input type="hidden" name="action" value="save_infos">
            <div class="field"><label><?= e(t('last_name')) ?></label><input type="text" value="<?= e($user['lastname']) ?>" readonly><span class="readonly-note"><i class="fa-solid fa-lock"></i> Défini à l'inscription</span></div>
            <div class="field"><label><?= e(t('first_name')) ?></label><input type="text" value="<?= e($user['firstname']) ?>" readonly><span class="readonly-note"><i class="fa-solid fa-lock"></i> Défini à l'inscription</span></div>
            <div class="field"><label><?= e(t('email_address')) ?></label><input type="text" value="<?= e($user['email']) ?>" readonly><span class="readonly-note"><i class="fa-solid fa-lock"></i> Défini à l'inscription</span></div>
            <div class="field"><label><?= e(t('address')) ?></label><input type="text" name="address" value="<?= e($user['address']) ?>" maxlength="255"></div>
            <div class="field"><label><?= e(t('phone')) ?></label><input type="tel" name="telephone" value="<?= e($user['phone']) ?>" placeholder="06XXXXXXXX" maxlength="20">
                <label class="toggle-phone"><input type="checkbox" name="hide_phone" value="1" <?= $user['hide_phone'] ? 'checked' : '' ?>> Cacher mon numéro sur mes annonces</label></div>
            <div class="btn-save-wrap"><button class="btn-save" type="submit"><i class="fa-solid fa-floppy-disk"></i> <?= e(t('save')) ?></button></div>
        </form>
        <div class="id-card-section"><h3><i class="fa-solid fa-id-card"></i> Pièce d'identité</h3><div class="id-imgs">
            <figure><?= $user['id_front'] ? '<img src="id_image.php?side=front" alt="Recto">' : '<div class="empty-img"><i class="fa-regular fa-image"></i></div>' ?><figcaption>Recto</figcaption></figure>
            <figure><?= $user['id_back'] ? '<img src="id_image.php?side=back" alt="Verso">' : '<div class="empty-img"><i class="fa-regular fa-image"></i></div>' ?><figcaption>Verso</figcaption></figure></div></div>
    </section>

    <?php foreach ([['favoris', 'Mes annonces favorites', 'remove_favori', $favoris, 'Retirer des favoris', 'fa-regular fa-heart'], ['enregistrees', 'Mes annonces enregistrées', 'remove_enregistree', $enregistrees, 'Retirer', 'fa-solid fa-bookmark']] as [$pid, $titre, $act, $liste, $lbl, $big]): ?>
    <section id="<?= $pid ?>" class="panel"><h2><?= $titre ?></h2>
        <?php if (!$liste): ?><div class="empty"><i class="<?= $big ?>"></i> Rien ici pour l'instant. <a href="accueil.php">Parcourir les annonces</a></div>
        <?php else: ?><div class="cards"><?php foreach ($liste as $a) echo mini_card($a, '<small>Vendeur : ' . e(trim($a['vendeur'])) . '</small><small><i class="fa-solid fa-location-dot"></i> ' . e($a['ville']) . '</small>'
            . '<form action="compte.php" method="post">' . csrf_field() . '<input type="hidden" name="action" value="' . $act . '"><input type="hidden" name="id" value="' . (int)$a['id'] . '"><button class="btn-remove"><i class="fa-solid fa-xmark"></i> ' . $lbl . '</button></form>'); ?></div><?php endif; ?>
    </section>
    <?php endforeach; ?>

    <section id="historique" class="panel"><h2><?= e(t('published_ads')) ?></h2>
        <?php if (!$historique): ?><div class="empty"><i class="fa-solid fa-tags"></i> Tu n'as encore publié aucune annonce. <a href="deposer-annonce.php">Déposer une annonce</a></div>
        <?php else: ?><div class="cards"><?php foreach ($historique as $a) echo hist_card($a); ?></div><?php endif; ?>
    </section>

    <section id="commandes" class="panel"><h2><?= e(t('my_orders')) ?></h2>
        <?php if (!$mesCommandes): ?><div class="empty"><i class="fa-solid fa-box"></i> Aucune commande pour l'instant. <a href="accueil.php">Découvrir les annonces</a></div>
        <?php else: foreach ($mesCommandes as $o) echo order_html($o, 'acheteur'); endif; ?>
    </section>

    <section id="recues" class="panel"><h2><?= e(t('seller_received_orders')) ?></h2>
        <?php if (!$recues): ?><div class="empty"><i class="fa-solid fa-truck-ramp-box"></i> Aucune commande reçue pour l'instant.</div>
        <?php else: foreach ($recues as $o) echo order_html($o, 'vendeur'); endif; ?>
    </section>
</div>

<div class="logout-bar"><a href="logout.php" class="btn-logout" onclick="return confirm('Veux-tu vraiment te déconnecter ?')"><i class="fa-solid fa-right-from-bracket"></i> Se déconnecter</a></div>
<?php $pageJs = []; include __DIR__ . '/includes/foot.php'; ?>
