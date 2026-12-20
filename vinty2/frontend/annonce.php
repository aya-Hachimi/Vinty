<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$uid = (int)$_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("SELECT a.*, c.nom AS categorie_nom, c.parent_id, u.firstname, u.lastname, u.phone, u.hide_phone,
        (SELECT COUNT(*) FROM favoris f WHERE f.annonce_id = a.id AND f.user_id = :u1 AND f.type = 'favori')      AS is_fav,
        (SELECT COUNT(*) FROM favoris f WHERE f.annonce_id = a.id AND f.user_id = :u2 AND f.type = 'enregistree') AS is_saved
    FROM annonces a
    INNER JOIN categories c ON c.id = a.categorie_id
    LEFT JOIN users u ON u.id = a.user_id
    WHERE a.id = :id");
$st->execute(['u1' => $uid, 'u2' => $uid, 'id' => $id]);
$a = $st->fetch();
if (!$a) { http_response_code(404); }

$similaires = $a ? fetch_annonces(['cat' => $a['categorie_id'], 'exclude' => $id, 'limit' => 5]) : [];
$vendeur = $a ? trim($a['firstname'] . ' ' . $a['lastname']) : '';
$mine = $a && (int)$a['user_id'] === $uid;

$pageTitle = $a ? $a['titre'] . ' - Vinty' : 'Annonce introuvable - Vinty';
$pageCss   = [];
$active    = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';
?>
<main class="detail">
<?php if (!$a): ?>
    <div class="no-results"><i class="fa-solid fa-face-frown"></i><h2>Annonce introuvable</h2>
        <p><a href="accueil.php" class="see-all" style="justify-content:center">Retour à l'accueil</a></p></div>
<?php else: ?>
    <div class="crumbs">
        <a href="accueil.php">Accueil</a> /
        <a href="<?= $a['type_annonce'] === 'neuf' ? 'neuf.php' : 'occasion.php' ?>"><?= $a['type_annonce'] === 'neuf' ? 'Neuf' : 'Occasion' ?></a> /
        <a href="categorie.php?cat=<?= (int)$a['categorie_id'] ?>"><?= e($a['categorie_nom']) ?></a>
    </div>

    <div class="detail-grid">
        <div class="detail-photo">
            <?php if ($a['image']): ?><img src="<?= e($a['image']) ?>" alt="<?= e($a['titre']) ?>">
            <?php else: ?><div class="no-image"><i class="fa-regular fa-image"></i></div><?php endif; ?>
        </div>

        <div class="detail-info">
            <h1><?= e($a['titre']) ?></h1>
            <div class="detail-price"><?= number_format((float)$a['prix'], 0, ',', ' ') ?> DH</div>
            <div class="chips">
                <span class="chip <?= e($a['type_annonce']) ?>"><?= $a['type_annonce'] === 'neuf' ? 'NEUF' : 'OCCASION' ?></span>
                <span class="chip"><i class="fa-solid fa-circle-check"></i> <?= e($a['etat']) ?></span>
                <span class="chip"><i class="fa-solid fa-location-dot"></i> <?= e($a['ville']) ?></span>
                <span class="chip"><i class="fa-regular fa-clock"></i> <?= e(date('d/m/Y', strtotime($a['created_at']))) ?></span>
            </div>

            <p class="detail-desc"><?= e($a['description'] ?: 'Aucune description.') ?></p>

            <?php if ($a['livraison']): ?>
                <div class="ship-box"><i class="fa-solid fa-truck-fast"></i><div><b><?= (float)$a['frais_livraison'] > 0 ? 'Livraison : ' . number_format((float)$a['frais_livraison'], 0, ',', ' ') . ' DH' : 'Livraison gratuite' ?></b><small>Choisis la livraison à domicile au moment de commander · paiement à la réception</small></div></div>
            <?php else: ?>
                <div class="ship-box no"><i class="fa-solid fa-handshake"></i><div><b>Retrait chez le vendeur</b><small>Ce vendeur ne propose pas la livraison — conviens d'un lieu via la messagerie</small></div></div>
            <?php endif; ?>
            <div class="seller-box">
                <div class="seller-avatar"><?= e(mb_strtoupper(mb_substr($vendeur ?: 'V', 0, 1))) ?></div>
                <div>
                    <b><?= e($vendeur ?: 'Vendeur') ?></b>
                    <small><?= $a['hide_phone'] ? 'Numéro masqué — utilisez la messagerie' : e($a['phone'] ?: 'Téléphone non renseigné') ?></small>
                </div>
            </div>

            <div class="detail-actions">
                <?php if (!$mine): ?>
                    <a class="btn-act main" href="messages.php?seller=<?= (int)$a['user_id'] ?>&ad=<?= (int)$a['id'] ?>"><i class="fa-regular fa-comments"></i> Contacter</a>
                <?php else: ?>
                    <a class="btn-act" href="compte.php#historique"><i class="fa-solid fa-list"></i> Votre annonce</a>
                <?php endif; ?>
                <button type="button" class="btn-act" data-add-cart data-id="<?= (int)$a['id'] ?>" data-nom="<?= e($a['titre']) ?>"
                        data-prix="<?= (float)$a['prix'] ?>" data-image="<?= e($a['image'] ?: 'img/logo_login.jpeg') ?>" data-ville="<?= e($a['ville']) ?>"
                        data-seller="<?= (int)$a['user_id'] ?>" data-livraison="<?= (int)$a['livraison'] ?>" data-frais="<?= (float)$a['frais_livraison'] ?>">
                    <i class="fa-solid fa-cart-plus"></i> Panier</button>
                <button type="button" class="btn-act fav-btn fav-detail <?= $a['is_fav'] ? 'on active' : '' ?>" data-id="<?= (int)$a['id'] ?>" data-type="favori"><i class="fa-solid fa-heart"></i> Favori</button>
                <button type="button" class="btn-act fav-btn fav-detail <?= $a['is_saved'] ? 'on active' : '' ?>" data-id="<?= (int)$a['id'] ?>" data-type="enregistree"><i class="fa-solid fa-bookmark"></i> Enregistrer</button>
            </div>
        </div>
    </div>

    <?php if ($similaires): ?>
        <section class="similar">
            <div class="section-header"><h2>Annonces similaires</h2></div>
            <div class="annonces-grid"><?php foreach ($similaires as $s) echo render_card($s, 'annonce'); ?></div>
        </section>
    <?php endif; ?>
<?php endif; ?>
</main>
<?php include __DIR__ . '/includes/foot.php'; ?>
