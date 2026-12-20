<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();

$pageTitle = 'Mon panier - Vinty';
$pageCss   = [];
$active    = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';
?>
    <main class="cart-page">
        <a href="accueil.php" class="back-home"><i class="fa-solid fa-arrow-left"></i> Continuer mes achats</a>
        <h1><i class="fa-solid fa-cart-shopping"></i> Mon panier</h1>
        <div id="cartContainer"><!-- rempli par js/panier.js --></div>
    </main>
<?php
$pageJs = ['js/panier.js'];
include __DIR__ . '/includes/foot.php';
