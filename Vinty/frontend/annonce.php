<?php
require_once __DIR__ . '/includes/bootstrap.php';
$uid = (int)($_SESSION['user_id'] ?? 0);
$id  = (int)($_GET['id'] ?? 0);
$reviewError = '';
$reviewSuccess = '';
$flashMessage = take_flash();
if ($flashMessage && ($flashMessage['type'] ?? '') === 'success') $reviewSuccess = (string)($flashMessage['msg'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'review') {
    if (!$uid) { header('Location: login.php'); exit; }
    if (!csrf_ok()) {
        $reviewError = 'Session expirée. Rechargez la page et réessayez.';
    } else {
        $note = filter_var($_POST['note'] ?? null, FILTER_VALIDATE_INT);
        $commentaire = trim((string)($_POST['commentaire'] ?? ''));
        $owner = $pdo->prepare('SELECT user_id FROM annonces WHERE id = ?');
        $owner->execute([$id]);
        $ownerId = $owner->fetchColumn();
        if (!$ownerId) {
            http_response_code(404);
            $reviewError = 'Annonce introuvable.';
        } elseif ((int)$ownerId === $uid) {
            $reviewError = 'Vous ne pouvez pas noter votre propre annonce.';
        } elseif ($note === false || $note < 1 || $note > 5) {
            $reviewError = 'Choisissez une note entre 1 et 5.';
        } elseif ($commentaire === '' || mb_strlen($commentaire) > 1000) {
            $reviewError = 'Le commentaire est obligatoire (1000 caractères maximum).';
        } else {
            $photoPath = null;
            $photoUpload = $_FILES['photo'] ?? null;
            if ($photoUpload && $photoUpload['error'] !== UPLOAD_ERR_NO_FILE) {
                if ($photoUpload['error'] !== UPLOAD_ERR_OK || $photoUpload['size'] > 5 * 1024 * 1024) {
                    $reviewError = 'La photo doit faire 5 Mo maximum.';
                } else {
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($photoUpload['tmp_name']);
                    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
                    if (!$extension) {
                        $reviewError = 'Choisissez une photo JPG, PNG ou WEBP.';
                    } else {
                        $directory = __DIR__ . '/uploads/avis';
                        if (!is_dir($directory)) mkdir($directory, 0755, true);
                        $filename = 'review_' . $uid . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
                        if (move_uploaded_file($photoUpload['tmp_name'], $directory . '/' . $filename)) {
                            $photoPath = 'uploads/avis/' . $filename;
                        } else {
                            $reviewError = 'Impossible d’enregistrer la photo.';
                        }
                    }
                }
            }
            if (!$reviewError) {
                $save = $pdo->prepare('INSERT INTO avis_annonces (annonce_id, user_id, note, commentaire, photo) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), photo = COALESCE(VALUES(photo), photo), updated_at = CURRENT_TIMESTAMP');
                $save->execute([$id, $uid, $note, $commentaire, $photoPath]);
                flash('success', 'Votre avis a été enregistré.');
                header('Location: annonce.php?id=' . $id . '#avis'); exit;
            }
        }
    }
}

$st = $pdo->prepare("SELECT a.*, u.firstname, u.lastname,
        (SELECT COUNT(*) FROM favoris f WHERE f.annonce_id = a.id AND f.user_id = :u1 AND f.type = 'favori')      AS is_fav,
        (SELECT COUNT(*) FROM favoris f WHERE f.annonce_id = a.id AND f.user_id = :u2 AND f.type = 'enregistree') AS is_saved
    FROM annonces a
    LEFT JOIN users u ON u.id = a.user_id
    WHERE a.id = :id");
$st->execute(['u1' => $uid, 'u2' => $uid, 'id' => $id]);
$a = $st->fetch();
if (!$a) { http_response_code(404); }

$similaires = $a ? fetch_annonces(['cat' => $a['categorie_id'], 'exclude' => $id, 'limit' => 5]) : [];
$vendeur = $a ? trim($a['firstname'] . ' ' . $a['lastname']) : '';
$mine = $a && (int)$a['user_id'] === $uid;
$avis = [];
$reviewSummary = ['count' => 0, 'average' => null];
$myReview = null;
if ($a) {
    $reviews = $pdo->prepare('SELECT r.*, u.firstname, u.lastname FROM avis_annonces r LEFT JOIN users u ON u.id = r.user_id WHERE r.annonce_id = ? ORDER BY r.created_at DESC');
    $reviews->execute([$id]);
    $avis = $reviews->fetchAll();
    $summary = $pdo->prepare('SELECT COUNT(*) AS total, AVG(note) AS average FROM avis_annonces WHERE annonce_id = ?');
    $summary->execute([$id]);
    $row = $summary->fetch();
    $reviewSummary = ['count' => (int)$row['total'], 'average' => $row['average'] !== null ? (float)$row['average'] : null];
    if ($uid) {
        $mineReview = $pdo->prepare('SELECT note, commentaire, photo FROM avis_annonces WHERE annonce_id = ? AND user_id = ?');
        $mineReview->execute([$id, $uid]);
        $myReview = $mineReview->fetch() ?: null;
    }
}

$adTitle = $a ? ad_title($a) : '';
$pageTitle = $adTitle ? $adTitle . ' - Vinty' : t('ad_not_found') . ' - Vinty';
$pageCss   = ['css/annonce.css'];
$pageJs    = ['js/avis.js'];
$active    = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';
?>
<main class="detail">
<?php if (!$a): ?>
    <div class="no-results"><i class="fa-solid fa-face-frown"></i><h2><?= e(t('ad_not_found')) ?></h2>
        <p><a href="accueil.php" class="see-all" style="justify-content:center"><?= e(t('back_home')) ?></a></p></div>
<?php else: ?>
    <button class="detail-back" type="button"
            onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '<?= $a['type_annonce'] === 'neuf' ? 'neuf.php' : 'occasion.php' ?>'; }">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Retour
    </button>

    <div class="detail-grid">
        <div class="detail-photo">
            <?php if ($a['image']): ?><img src="<?= e($a['image']) ?>" alt="<?= e($adTitle) ?>">
            <?php else: ?><div class="no-image"><i class="fa-regular fa-image"></i></div><?php endif; ?>
        </div>

        <div class="detail-info">
            <h1><?= e($adTitle) ?></h1>
            <div class="detail-price"><?= number_format((float)$a['prix'], 0, ',', ' ') ?> DH</div>
            <div class="chips">
                <span class="chip <?= e($a['type_annonce']) ?>"><?= $a['type_annonce'] === 'neuf' ? e(t('badge_new')) : e(t('badge_used')) ?></span>
                <span class="chip"><i class="fa-solid fa-circle-check"></i> <?= e($a['etat']) ?></span>
                <span class="chip"><i class="fa-solid fa-location-dot"></i> <?= e($a['ville']) ?></span>
                <span class="chip"><i class="fa-regular fa-clock"></i> <?= e(date('d/m/Y', strtotime($a['created_at']))) ?></span>
            </div>

            <p class="detail-desc"><?= e(ad_description($a) ?: t('description_missing')) ?></p>

            <div class="seller-box">
                <div class="seller-avatar"><?= e(mb_strtoupper(mb_substr($vendeur ?: 'V', 0, 1))) ?></div>
                <b><?= e($vendeur ?: 'Vendeur') ?></b>
            </div>

            <div class="detail-actions">
                <?php if (!$mine && $a['type_annonce'] === 'occasion'): ?>
                    <a class="btn-act main" href="messages.php?seller=<?= (int)$a['user_id'] ?>&ad=<?= (int)$a['id'] ?>"><i class="fa-regular fa-comments"></i> <?= e(t('contact')) ?></a>
                <?php elseif ($mine): ?>
                    <a class="btn-act" href="compte.php#historique"><i class="fa-solid fa-list"></i> Votre annonce</a>
                <?php endif; ?>
                <button type="button" class="btn-act" data-add-cart data-id="<?= (int)$a['id'] ?>" data-nom="<?= e($adTitle) ?>"
                        data-prix="<?= (float)$a['prix'] ?>" data-image="<?= e($a['image'] ?: 'img/logo_login.jpeg') ?>" data-ville="<?= e($a['ville']) ?>"
                        data-seller="<?= (int)$a['user_id'] ?>" data-livraison="<?= (int)$a['livraison'] ?>" data-frais="<?= (float)$a['frais_livraison'] ?>">
                    <i class="fa-solid fa-cart-plus"></i> <?= e(t('nav_cart')) ?></button>
                <button type="button" class="btn-act fav-btn fav-detail <?= $a['is_fav'] ? 'on active' : '' ?>" data-id="<?= (int)$a['id'] ?>" data-type="favori"><i class="fa-solid fa-heart"></i> <?= e(t('favorites')) ?></button>
                <button type="button" class="btn-act fav-btn fav-detail <?= $a['is_saved'] ? 'on active' : '' ?>" data-id="<?= (int)$a['id'] ?>" data-type="enregistree"><i class="fa-solid fa-bookmark"></i> <?= e(t('save')) ?></button>
                <button type="button" class="btn-act review-toggle" aria-controls="avis" aria-expanded="<?= $reviewError ? 'true' : 'false' ?>">
                    <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
                    <span>Avis (<?= $reviewSummary['count'] ?>)</span>
                    <?php if ($reviewSummary['average'] !== null): ?><span class="review-toggle-stars" aria-label="Note moyenne <?= number_format($reviewSummary['average'], 1, ',', ' ') ?> sur 5">
                        <?php for ($star = 1; $star <= 5; $star++): ?><i class="fa-<?= $star <= (int)round($reviewSummary['average']) ? 'solid' : 'regular' ?> fa-star" aria-hidden="true"></i><?php endfor; ?>
                    </span><?php endif; ?>
                </button>
            </div>
        </div>
    </div>

    <section class="reviews <?= $reviewError ? 'is-open' : '' ?>" id="avis" <?= $reviewError ? '' : 'hidden' ?>>
        <div class="section-header"><h2>Avis sur cette annonce</h2></div>
        <?php if ($reviewSuccess): ?><div class="review-success" role="status"><?= e($reviewSuccess) ?></div><?php endif; ?>
        <p class="reviews-summary">
            <strong><?= $reviewSummary['count'] ?></strong> avis
            <?php if ($reviewSummary['average'] !== null): ?>
                &middot; Moyenne <strong><?= number_format($reviewSummary['average'], 1, ',', ' ') ?>/5</strong>
            <?php endif; ?>
        </p>
        <?php if ($reviewError): ?><div class="alert-error" role="alert"><?= e($reviewError) ?></div><?php endif; ?>
        <?php foreach ($avis as $review): ?>
            <article class="review-card">
                <div class="review-stars" aria-label="Note <?= (int)$review['note'] ?> sur 5">
                    <?php for ($star = 1; $star <= 5; $star++): ?>
                        <i class="fa-<?= $star <= (int)$review['note'] ? 'solid' : 'regular' ?> fa-star" aria-hidden="true"></i>
                    <?php endfor; ?>
                </div>
                <p><?= nl2br(e($review['commentaire'])) ?></p>
                <?php if (!empty($review['photo'])): ?><a class="review-photo-link" href="<?= e($review['photo']) ?>" target="_blank" rel="noopener"><img class="review-photo" src="<?= e($review['photo']) ?>" alt="Photo ajoutée à l’avis de <?= e(trim(($review['firstname'] ?? '') . ' ' . ($review['lastname'] ?? '')) ?: 'Membre') ?>" loading="lazy"></a><?php endif; ?>
                <small><?= e(trim(($review['firstname'] ?? '') . ' ' . ($review['lastname'] ?? '')) ?: 'Membre') ?> &middot; <?= e(date('d/m/Y', strtotime($review['created_at']))) ?></small>
            </article>
        <?php endforeach; ?>
        <?php if (!$avis): ?><p class="reviews-empty">Pas encore d'avis. Soyez le premier à partager votre expérience.</p><?php endif; ?>

        <?php if (!$uid): ?>
            <p class="reviews-login"><a href="login.php">Connectez-vous</a> pour laisser un avis.</p>
        <?php elseif (!$mine): ?>
            <form class="review-form" method="post" enctype="multipart/form-data" action="annonce.php?id=<?= (int)$id ?>#avis">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="review">
                <h3><?= $myReview ? 'Modifier votre avis' : 'Laisser un avis' ?></h3>
                <span class="review-field-label" id="review-note-label">Votre note</span>
                <div class="star-picker" role="radiogroup" aria-labelledby="review-note-label">
                    <?php for ($score = 5; $score >= 1; $score--): ?>
                        <label class="star-choice <?= $score <= (int)($myReview['note'] ?? 0) ? 'is-selected' : '' ?>" title="<?= $score ?>/5">
                            <input type="radio" name="note" value="<?= $score ?>" <?= (int)($myReview['note'] ?? 0) === $score ? 'checked' : '' ?> required>
                            <span><i class="fa-solid fa-star" aria-hidden="true"></i></span>
                        </label>
                    <?php endfor; ?>
                </div>
                <label for="review-comment">Votre commentaire</label>
                <textarea id="review-comment" name="commentaire" rows="4" maxlength="1000" required><?= e($myReview['commentaire'] ?? '') ?></textarea>
                <label for="review-photo">Ajouter une photo</label>
                <label class="review-photo-picker" for="review-photo">
                    <i class="fa-regular fa-image" aria-hidden="true"></i>
                    <span>Choisir un fichier</span>
                    <input id="review-photo" class="review-photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                </label>
                <span class="review-photo-name" aria-live="polite">Aucun fichier choisi</span>
                <?php if (!empty($myReview['photo'])): ?><p class="review-existing-photo">Photo actuelle : <a href="<?= e($myReview['photo']) ?>" target="_blank" rel="noopener">voir la photo</a>. En choisir une nouvelle la remplacera.</p><?php endif; ?>
                <button class="btn-act main" type="submit"><?= $myReview ? 'Mettre à jour mon avis' : 'Publier mon avis' ?></button>
            </form>
        <?php endif; ?>
    </section>

    <?php if ($similaires): ?>
        <section class="similar">
            <div class="section-header"><h2><?= e(t('similar_ads')) ?></h2></div>
            <div class="annonces-grid"><?php foreach ($similaires as $s) echo render_card($s, 'annonce'); ?></div>
        </section>
    <?php endif; ?>
<?php endif; ?>
</main>
<?php include __DIR__ . '/includes/foot.php'; ?>
