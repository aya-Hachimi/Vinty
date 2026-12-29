<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$me = (int)$_SESSION['user_id'];

/* « Contacter le vendeur » depuis une annonce : crée la conversation puis l'ouvre */
if (isset($_GET['seller']) && ctype_digit($_GET['seller']) && (int)$_GET['seller'] !== $me) {
    $other = (int)$_GET['seller'];
    $adId = ctype_digit($_GET['ad'] ?? '') ? (int)$_GET['ad'] : 0;
    $stAd = $pdo->prepare('SELECT user_id FROM annonces WHERE id = ? AND user_id = ? AND statut = ? AND type_annonce = ?');
    $stAd->execute([$adId, $other, html_entity_decode('Publi&eacute;e', ENT_QUOTES, 'UTF-8'), 'occasion']);
    if ($stAd->fetch()) {
        [$a, $b] = $me < $other ? [$me, $other] : [$other, $me];
        $pdo->prepare('INSERT IGNORE INTO conversations (user1_id, user2_id, annonce_id) VALUES (?,?,?)')->execute([$a, $b, $adId ?: null]);
        $pdo->prepare('UPDATE conversations SET annonce_id = ? WHERE user1_id = ? AND user2_id = ?')->execute([$adId ?: null, $a, $b]);
        $st = $pdo->prepare('SELECT id FROM conversations WHERE user1_id = ? AND user2_id = ?'); $st->execute([$a, $b]);
        header('Location: messages.php?contact=' . (int)$st->fetchColumn()); exit;
    }
}

$pageTitle = 'Messagerie - Vinty';
$pageCss   = ['css/messages.css'];
$bodyClass = 'messages-page';
include __DIR__ . '/includes/head.php';
?>
<div class="messenger" id="messenger">
    <aside class="m-side">
        <div class="m-side-top">
            <a href="accueil.php" class="m-iconbtn" title="Retour à l'accueil"><i class="fa-solid fa-arrow-left"></i></a>
            <h2><?= e(t('messages')) ?></h2>
            <button type="button" class="m-iconbtn" data-theme-toggle title="Thème"><i class="fa-solid fa-moon"></i></button>
        </div>
        <div class="m-search"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="convSearch" placeholder="<?= e(t('search_conversation')) ?>"></div>
        <div class="m-list" id="convList"></div>
    </aside>

    <section class="m-main">
        <div class="m-empty" id="emptyState">
            <div class="m-empty-ico"><i class="fa-regular fa-comments"></i></div>
            <h3><?= e(t('your_messages')) ?></h3>
            <p><?= e(t('choose_conversation')) ?></p>
        </div>

        <div class="m-chat" id="chatPane" hidden>
            <header class="m-head">
                <button type="button" class="m-iconbtn m-back" id="btnBackList" aria-label="Retour"><i class="fa-solid fa-arrow-left"></i></button>
                <div class="m-user" id="headUser"><div class="m-avatar" id="headAvatar"></div><div><h3 id="headName"></h3><small id="headSub"><?= e(t('vinty_messaging')) ?></small></div></div>
                <div class="m-head-actions">
                    <div class="m-menu-wrap">
                        <button type="button" class="m-iconbtn" id="btnMenu" title="Plus"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                        <div class="m-dropdown" id="menuDrop">
                            <button type="button" id="btnReport"><i class="fa-solid fa-flag"></i> <?= e(t('report_user')) ?></button>
                            <button type="button" id="btnBlock" class="danger"><i class="fa-solid fa-ban"></i> <span><?= e(t('block')) ?></span></button>
                        </div>
                    </div>
                </div>
            </header>
            <div class="m-msgs" id="msgs"></div>
            <div class="m-blocked" id="blockedBar" hidden></div>
            <footer class="m-composer" id="composer">
                <button type="button" class="m-tool" id="btnPhoto" title="Envoyer une photo"><i class="fa-solid fa-image"></i></button>
                <input type="file" id="fileInput" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                <input type="text" id="msgInput" placeholder="<?= e(t('write_message')) ?>" maxlength="2000" autocomplete="off">
                <button type="button" class="m-tool" id="btnMic" title="Message vocal"><i class="fa-solid fa-microphone"></i></button>
                <button type="button" class="m-send" id="btnSend" title="Envoyer"><i class="fa-solid fa-paper-plane"></i></button>
            </footer>
            <div class="m-rec" id="recBar" hidden>
                <span class="dot"></span><b id="recTime">0:00</b><span class="grow"><?= e(t('recording_voice')) ?></span>
                <button type="button" class="m-tool" id="recCancel" title="Annuler"><i class="fa-solid fa-trash"></i></button>
                <button type="button" class="m-send" id="recSend" title="Envoyer"><i class="fa-solid fa-paper-plane"></i></button>
            </div>
        </div>
    </section>
</div>

<!-- Signalement d'un utilisateur -->
<div class="m-modal" id="reportModal" hidden>
    <div class="m-modal-card">
        <div class="m-modal-ico"><i class="fa-solid fa-flag"></i></div>
        <h3><?= e(t('report')) ?> <span id="reportName"></span></h3>
        <p><?= e(t('report_text')) ?></p>
        <select id="reportMotif">
            <option><?= e(t('spam')) ?></option><option><?= e(t('scam')) ?></option><option><?= e(t('harassment')) ?></option><option><?= e(t('fake_profile')) ?></option><option><?= e(t('inappropriate')) ?></option><option><?= e(t('other')) ?></option>
        </select>
        <textarea id="reportDetails" rows="4" maxlength="1000" placeholder="<?= e(t('report_details')) ?>"></textarea>
        <div class="m-modal-btns"><button type="button" class="m-btn ghost" id="reportCancel"><?= e(t('cancel')) ?></button><button type="button" class="m-btn" id="reportSend"><?= e(t('send')) ?> <?= e(t('report')) ?></button></div>
    </div>
</div>

<div class="m-dropdown ctx" id="ctxMenu">
    <button type="button" id="ctxCopy"><i class="fa-regular fa-copy"></i> <?= e(t('copy')) ?></button>
    <button type="button" id="ctxEdit"><i class="fa-solid fa-pen"></i> <?= e(t('edit')) ?></button>
    <button type="button" id="ctxDelete" class="danger"><i class="fa-solid fa-trash"></i> <?= e(t('delete')) ?></button>
</div>
<script>window.CHAT = { me: <?= $me ?>, conv: <?= (int)($_GET['contact'] ?? 0) ?> };</script>
<?php
$pageJs = ['js/cart.js?v=20261229-contact-open'];
include __DIR__ . '/includes/foot.php';
