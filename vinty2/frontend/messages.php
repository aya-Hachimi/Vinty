<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$me = (int)$_SESSION['user_id'];

/* « Contacter le vendeur » depuis une annonce : crée la conversation puis l'ouvre */
if (isset($_GET['seller']) && ctype_digit($_GET['seller']) && (int)$_GET['seller'] !== $me) {
    $other = (int)$_GET['seller'];
    $ok = $pdo->prepare('SELECT 1 FROM users WHERE id = ?'); $ok->execute([$other]);
    if ($ok->fetch()) {
        [$a, $b] = $me < $other ? [$me, $other] : [$other, $me];
        $pdo->prepare('INSERT IGNORE INTO conversations (user1_id, user2_id, annonce_id) VALUES (?,?,?)')->execute([$a, $b, ctype_digit($_GET['ad'] ?? '') ? (int)$_GET['ad'] : null]);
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
            <h2>Messages</h2>
            <button type="button" class="m-iconbtn" data-theme-toggle title="Thème"><i class="fa-solid fa-moon"></i></button>
        </div>
        <div class="m-search"><i class="fa-solid fa-magnifying-glass"></i><input type="text" id="convSearch" placeholder="Rechercher une discussion..."></div>
        <div class="m-list" id="convList"></div>
    </aside>

    <section class="m-main">
        <div class="m-empty" id="emptyState">
            <div class="m-empty-ico"><i class="fa-regular fa-comments"></i></div>
            <h3>Tes messages</h3>
            <p>Choisis une discussion, ou ouvre une annonce et clique sur « Contacter ».</p>
        </div>

        <div class="m-chat" id="chatPane" hidden>
            <header class="m-head">
                <button type="button" class="m-iconbtn m-back" id="btnBackList" aria-label="Retour"><i class="fa-solid fa-arrow-left"></i></button>
                <div class="m-user" id="headUser"><div class="m-avatar" id="headAvatar"></div><div><h3 id="headName"></h3><small id="headSub">Messagerie Vinty</small></div></div>
                <div class="m-head-actions">
                    <button type="button" class="m-iconbtn call" id="btnCall" title="Appel vocal"><i class="fa-solid fa-phone"></i></button>
                    <div class="m-menu-wrap">
                        <button type="button" class="m-iconbtn" id="btnMenu" title="Plus"><i class="fa-solid fa-ellipsis-vertical"></i></button>
                        <div class="m-dropdown" id="menuDrop">
                            <button type="button" id="btnReport"><i class="fa-solid fa-flag"></i> Signaler cet utilisateur</button>
                            <button type="button" id="btnBlock" class="danger"><i class="fa-solid fa-ban"></i> <span>Bloquer</span></button>
                        </div>
                    </div>
                </div>
            </header>
            <div class="m-msgs" id="msgs"></div>
            <div class="m-blocked" id="blockedBar" hidden></div>
            <footer class="m-composer" id="composer">
                <button type="button" class="m-tool" id="btnPhoto" title="Envoyer une photo"><i class="fa-solid fa-image"></i></button>
                <input type="file" id="fileInput" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                <input type="text" id="msgInput" placeholder="Écris ton message..." maxlength="2000" autocomplete="off">
                <button type="button" class="m-tool" id="btnMic" title="Message vocal"><i class="fa-solid fa-microphone"></i></button>
                <button type="button" class="m-send" id="btnSend" title="Envoyer"><i class="fa-solid fa-paper-plane"></i></button>
            </footer>
            <div class="m-rec" id="recBar" hidden>
                <span class="dot"></span><b id="recTime">0:00</b><span class="grow">Enregistrement du message vocal…</span>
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
        <h3>Signaler <span id="reportName"></span></h3>
        <p>Dis-nous ce qui ne va pas. Ton rapport est transmis à l'équipe de modération.</p>
        <select id="reportMotif">
            <option>Spam</option><option>Arnaque</option><option>Harcèlement</option><option>Faux profil</option><option>Contenu inapproprié</option><option>Autre</option>
        </select>
        <textarea id="reportDetails" rows="4" maxlength="1000" placeholder="Détails (facultatif)"></textarea>
        <div class="m-modal-btns"><button type="button" class="m-btn ghost" id="reportCancel">Annuler</button><button type="button" class="m-btn" id="reportSend">Envoyer le signalement</button></div>
    </div>
</div>

<!-- Appel vocal -->
<div class="call-overlay" id="callOverlay" hidden>
    <div class="call-rings"><span></span><span></span><span></span></div>
    <div class="call-avatar m-avatar" id="callAvatar"></div>
    <h2 id="callName"></h2>
    <p id="callStatus">Appel…</p>
    <div class="call-btns" id="callBtns"></div>
</div>
<audio id="remoteAudio" autoplay></audio>

<div class="m-dropdown ctx" id="ctxMenu">
    <button type="button" id="ctxCopy"><i class="fa-regular fa-copy"></i> Copier</button>
    <button type="button" id="ctxEdit"><i class="fa-solid fa-pen"></i> Modifier</button>
    <button type="button" id="ctxDelete" class="danger"><i class="fa-solid fa-trash"></i> Supprimer</button>
</div>
<script>window.CHAT = { me: <?= $me ?>, conv: <?= (int)($_GET['contact'] ?? 0) ?>, answer: <?= (int)($_GET['answer'] ?? 0) ?> };</script>
<?php
$pageJs = ['js/chat.js'];
include __DIR__ . '/includes/foot.php';
