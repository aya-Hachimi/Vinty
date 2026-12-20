<?php
/* Ouvre la page : <html>, <head>, <body>.
   Variables attendues : $pageTitle (string), $pageCss (tableau de chemins CSS), $bodyClass (optionnel) */
$pageCss   = $pageCss   ?? [];
$bodyClass = $bodyClass ?? '';
?><!DOCTYPE html>
<html lang="<?= e($_SESSION['lang'] ?? 'fr') ?>" dir="<?= lang_dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <title><?= e($pageTitle ?? 'Vinty') ?></title>
    <link rel="icon" type="image/jpeg" href="img/logo_login.jpeg">
    <script>
    /* Thème appliqué AVANT l'affichage pour éviter le flash blanc */
    (function () {
        var t = null;
        try { t = localStorage.getItem('vinty_theme'); } catch (e) {}
        if (!t) t = (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', t);
    })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
<?php foreach ($pageCss as $css): ?>
    <link rel="stylesheet" href="<?= e($css) ?>">
<?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
