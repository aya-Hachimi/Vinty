<?php
/* Barre de navigation commune. Variable optionnelle : $active = 'home'|'neuf'|'occasion'|'' */
$active = $active ?? '';
$lang   = $_SESSION['lang'] ?? 'fr';
$langs  = ['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'];
$self   = strtok($_SERVER['REQUEST_URI'], '?');
$qs     = $_GET; unset($qs['setlang']);
function lang_link($code, $self, $qs) { return $self . '?' . http_build_query($qs + ['setlang' => $code]); }
?>
<header class="navbar">
    <a href="accueil.php" class="nav-brand" aria-label="Vinty">
        <img src="img/logo_nom.jpeg" alt="Vinty" class="brand-logo">
    </a>

    <div class="nav-actions">
        <a href="accueil.php" class="btn-icon <?= $active === 'home' ? 'is-active' : '' ?>"><i class="fa-solid fa-house"></i> <span class="lbl"><?= e(t('nav_home')) ?></span></a>
        <a href="neuf.php" class="btn-icon <?= $active === 'neuf' ? 'is-active' : '' ?>"><i class="fa-solid fa-tag"></i> <span class="lbl"><?= e(t('nav_new')) ?></span></a>
        <a href="occasion.php" class="btn-icon <?= $active === 'occasion' ? 'is-active' : '' ?>"><i class="fa-solid fa-recycle"></i> <span class="lbl"><?= e(t('nav_used')) ?></span></a>

        <div class="lang-menu">
            <button type="button" class="btn-icon" id="langBtn" aria-haspopup="true" aria-expanded="false">
                <i class="fa-solid fa-globe"></i> <?= strtoupper(e($lang)) ?> <i class="fa-solid fa-chevron-down" style="font-size:10px"></i>
            </button>
            <div class="lang-list" id="langList">
                <?php foreach ($langs as $code => $label): ?>
                    <a href="<?= e(lang_link($code, $self, $qs)) ?>" class="<?= $code === $lang ? 'on' : '' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <button type="button" class="btn-theme" data-theme-toggle title="<?= e(t('theme')) ?>" aria-label="<?= e(t('theme')) ?>">
            <i class="fa-solid fa-moon"></i>
        </button>

        <a href="deposer-annonce.php" class="btn-primary"><i class="fa-solid fa-plus"></i> <span class="lbl"><?= e(t('nav_post')) ?></span></a>
        <?php if (!empty($_SESSION['user_id'])): $unread = unread_total(); ?>
        <a href="messages.php" class="btn-chat-nav" title="<?= e(t('nav_messages')) ?>"><i class="fa-regular fa-comments"></i>
            <span class="nav-badge" id="msgBadge" <?= $unread ? '' : 'hidden' ?>><?= $unread ?></span></a>
        <?php endif; ?>
        <a href="panier.php" class="btn-cart-nav" title="<?= e(t('nav_cart')) ?>">
            <i class="fa-solid fa-cart-shopping"></i>
            <span class="cart-count" id="cartCount" data-empty="true">0</span>
        </a>
        <?php if (!empty($_SESSION['user_id'])): ?>
            <a href="compte.php" class="btn-account" title="<?= e(t('nav_account')) ?>"><i class="fa-regular fa-user"></i></a>
        <?php elseif (!empty($_SESSION['is_admin'])): ?>
            <span class="btn-account" title="Admin"><i class="fa-solid fa-user-shield"></i></span>
        <?php else: ?>
            <a href="login.php?mode=login" class="btn-account" title="<?= e(t('nav_account')) ?>"><i class="fa-regular fa-user"></i></a>
        <?php endif; ?>
    </div>
</header>
