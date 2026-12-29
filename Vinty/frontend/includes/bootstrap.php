<?php
/* ============================================================
   VINTY — fichier commun (session, base de données, outils)
   À inclure en première ligne de chaque page :
   require_once __DIR__ . '/includes/bootstrap.php';
   ============================================================ */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/i18n.php';

/* ---------- Sécurité d'affichage ---------- */
function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

/* ---------- CSRF ---------- */
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok($token = null) {
    $token = $token ?? ($_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? ''));
    return hash_equals($_SESSION['csrf'] ?? '', (string)$token);
}

/* ---------- Langue (changée par ?setlang=fr|en|ar) ---------- */
if (empty($_SESSION['lang'])) $_SESSION['lang'] = 'fr';
if (isset($_GET['setlang']) && in_array($_GET['setlang'], ['fr','en','ar'], true)) {
    $_SESSION['lang'] = $_GET['setlang'];
    $q = $_GET; unset($q['setlang']);
    $self = strtok($_SERVER['REQUEST_URI'], '?');
    header('Location: ' . $self . ($q ? '?' . http_build_query($q) : '')); exit;
}

/* ---------- Utilisateur connecté ---------- */
function require_login() {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
}
function profile_complete($user) {
    if (!$user) return false;
    foreach (['firstname', 'lastname', 'address', 'email', 'phone', 'id_front', 'id_back'] as $field) {
        if (trim((string)($user[$field] ?? '')) === '') return false;
    }
    return true;
}
function require_complete_profile() {
    if (empty($_SESSION['user_id'])) { header('Location: login.php?mode=login'); exit; }
    if (!profile_complete(current_user())) { header('Location: login.php?complete=1'); exit; }
}
function current_user() {
    global $pdo;
    static $u = false;
    if ($u !== false) return $u;
    if (empty($_SESSION['user_id'])) return $u = null;
    $st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([(int)$_SESSION['user_id']]);
    $u = $st->fetch() ?: null;
    if (!$u) { unset($_SESSION['user_id']); }
    return $u;
}
function flash($type, $msg) { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function take_flash() { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

/* ---------- Catégories ---------- */
const CAT_ICONS = [
    'Véhicules' => 'fa-car', 'Immobilier' => 'fa-house', 'Animaux' => 'fa-paw',
    'High-Tech' => 'fa-laptop', 'Mode femme' => 'fa-shirt', 'Mode homme' => 'fa-user-tie',
    'Chaussures' => 'fa-shoe-prints', 'Maison' => 'fa-couch', 'Accessoires' => 'fa-bag-shopping',
];
const CAT_COLORS = ['bg-blue','bg-green','bg-purple','bg-orange','bg-pink','bg-teal'];

/** Arbre des catégories : [['id','nom','children'=>[['id','nom'],…]], …] */
function categories_tree() {
    global $pdo;
    static $tree = null;
    if ($tree !== null) return $tree;
    $rows = $pdo->query('SELECT id, nom, parent_id FROM categories ORDER BY nom')->fetchAll();
    $tree = [];
    foreach ($rows as $r) if ($r['parent_id'] === null) $tree[$r['id']] = ['id' => (int)$r['id'], 'nom' => $r['nom'], 'children' => []];
    foreach ($rows as $r) if ($r['parent_id'] !== null && isset($tree[$r['parent_id']]))
        $tree[$r['parent_id']]['children'][] = ['id' => (int)$r['id'], 'nom' => $r['nom']];
    return array_values($tree);
}
/** Libellé « Parent > Sous-catégorie » d'une catégorie (ou '') */
function category_label($id) {
    global $pdo;
    if (!$id) return '';
    $st = $pdo->prepare('SELECT c.nom, p.nom AS parent FROM categories c LEFT JOIN categories p ON p.id = c.parent_id WHERE c.id = ?');
    $st->execute([(int)$id]);
    $r = $st->fetch();
    if (!$r) return '';
    $parent = $r['parent'] ? category_name($r['parent']) : '';
    $name = category_name($r['nom']);
    return $parent ? $parent . ' > ' . $name : $name;
}

/* ---------- Annonces : une seule requête pour toutes les pages ---------- */
function fetch_annonces(array $o = []) {
    global $pdo;
    $uid = (int)($_SESSION['user_id'] ?? 0);
    $sql = "SELECT a.*, c.nom AS categorie_nom,
                   COALESCE(NULLIF(CONCAT_WS(' ', u.firstname, u.lastname), ''), 'Vendeur') AS vendeur,
                   (SELECT COUNT(*) FROM favoris f WHERE f.annonce_id = a.id AND f.user_id = :uid AND f.type = 'favori') AS is_fav
            FROM annonces a
            INNER JOIN categories c ON a.categorie_id = c.id
            LEFT JOIN users u ON a.user_id = u.id
            WHERE a.statut = 'Publiée'";
    $p = ['uid' => $uid];
    if (!empty($o['type']))  { $sql .= ' AND a.type_annonce = :type'; $p['type'] = $o['type']; }
    if (!empty($o['q']))     { $sql .= ' AND (a.titre LIKE :q1 OR a.description LIKE :q2)'; $p['q1'] = $p['q2'] = '%' . $o['q'] . '%'; }
    if (!empty($o['cat']))   { $sql .= ' AND (a.categorie_id = :c1 OR c.parent_id = :c2)'; $p['c1'] = $p['c2'] = (int)$o['cat']; }
    if (!empty($o['ville'])) { $sql .= ' AND a.ville LIKE :ville'; $p['ville'] = '%' . $o['ville'] . '%'; }
    if (!empty($o['exclude'])) { $sql .= ' AND a.id <> :ex'; $p['ex'] = (int)$o['exclude']; }
    $sql .= ' ORDER BY a.created_at DESC, a.id DESC';
    if (!empty($o['limit'])) $sql .= ' LIMIT ' . (int)$o['limit'];
    $st = $pdo->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

/** Carte d'annonce (variant : 'annonce' | 'neuf' | 'occasion') */
function render_card(array $a, $variant = 'annonce') {
    $img   = $a['image'] ?: '';
    $fav   = !empty($a['is_fav']);
    $href  = 'annonce.php?id=' . (int)$a['id'];
    $price = number_format((float)$a['prix'], 0, ',', ' ') . ' DH';
    $badge = $a['type_annonce'] === 'neuf'
        ? '<span class="badge badge-neuf">' . e(t('badge_new')) . '</span>'
        : '<span class="badge badge-occasion">' . e(t('badge_used')) . '</span>';
    $favBtn = '<button type="button" class="fav-btn' . ($fav ? ' active' : '') . '" data-id="' . (int)$a['id']
            . '" aria-label="' . e(t('favorite')) . '">' . ($fav ? '♥' : '♡') . '</button>';
    $title = ad_title($a);
    $cart = '<button type="button" class="btn-add-cart" title="' . e(t('add_cart')) . '" data-id="' . (int)$a['id']
          . '" data-nom="' . e($title) . '" data-prix="' . (float)$a['prix'] . '" data-image="' . e($img ?: 'img/logo_login.jpeg')
          . '" data-ville="' . e($a['ville']) . '" data-seller="' . (int)$a['user_id'] . '" data-livraison="' . (int)$a['livraison']
          . '" data-frais="' . (float)$a['frais_livraison'] . '"><i class="fa-solid fa-cart-plus"></i></button>';
    $ship = '';

    if ($variant === 'annonce') {
        $bg = $img ? "background-image:url('" . e($img) . "')" : '';
        return '<article class="annonce-card reveal"><a class="card-link" href="' . $href . '" aria-label="' . e($title) . '"></a>'
             . '<div class="annonce-img" style="' . $bg . '">' . $badge . $favBtn . $cart . '</div>'
             . '<div class="annonce-info"><h3>' . e($title) . '</h3><p class="price">' . $price . '</p>'
             . '<div class="location"><i class="fa-solid fa-location-dot"></i> ' . e($a['ville']) . '</div>' . $ship . '</div></article>';
    }
    // neuf / occasion
    $imgTag = $img ? '<img src="' . e($img) . '" alt="' . e($title) . '" loading="lazy">'
                   : '<div class="no-image"><i class="fa-regular fa-image"></i></div>';
    $pill = $variant === 'neuf'
        ? '<span class="badge-neuf">' . e(t('badge_new')) . '</span>'
        : '<span class="badge-occasion">' . e(t('badge_used')) . '</span>';
    $extra = $variant === 'occasion'
        ? '<p class="product-city"><i class="fa-solid fa-location-dot"></i> ' . e($a['ville']) . '</p>'
          . '<p class="product-etat"><i class="fa-solid fa-circle-check"></i> ' . e($a['etat']) . '</p>'
          . '<p class="product-seller"><i class="fa-solid fa-user"></i> ' . e($a['vendeur']) . '</p>'
        : '<p class="product-city"><i class="fa-solid fa-location-dot"></i> ' . e($a['ville']) . '</p>'
          . '<p class="product-seller"><i class="fa-solid fa-user"></i> ' . e($a['vendeur']) . '</p>';
    return '<article class="product-card reveal"><a class="card-link" href="' . $href . '" aria-label="' . e($title) . '"></a>'
         . '<div class="product-image-wrap">' . $imgTag . $pill . $favBtn . $cart . '</div>'
         . '<div class="product-info"><h3 class="product-name">' . e($title) . '</h3>'
         . '<p class="product-category">' . e(category_name($a['categorie_nom'])) . '</p>' . $extra
         . $ship . '<p class="product-price">' . $price . '</p></div></article>';
}


/* ---------- Avatars (initiale sur fond dégradé, ou photo) ---------- */
function initials_of($name) { $n = trim((string)$name); return mb_strtoupper(mb_substr($n !== '' ? $n : 'V', 0, 1)); }
function avatar_url($file) {
    return ($file && is_file(__DIR__ . '/../uploads/avatars/' . basename($file))) ? 'uploads/avatars/' . rawurlencode(basename($file)) : '';
}

/* ---------- Messages non lus (pastille de la barre de navigation) ---------- */
function unread_total() {
    global $pdo;
    $uid = (int)($_SESSION['user_id'] ?? 0);
    if (!$uid) return 0;
    $st = $pdo->prepare('SELECT COUNT(*) FROM messages m JOIN conversations c ON c.id = m.conversation_id
                         WHERE (c.user1_id = ? OR c.user2_id = ?) AND m.sender_id <> ? AND m.read_at IS NULL');
    $st->execute([$uid, $uid, $uid]);
    return (int)$st->fetchColumn();
}
