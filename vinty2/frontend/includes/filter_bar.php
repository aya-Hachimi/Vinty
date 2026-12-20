<?php
/* Barre de filtres UNIQUE (recherche + sidebar de catégories + ville).
   Variables : $filterAction, $q, $cat (id), $ville, $filterPlaceholder (optionnel) */
$filterAction      = $filterAction ?? 'categorie.php';
$q                 = $q ?? '';
$cat               = $cat ?? '';
$ville             = $ville ?? '';
$filterPlaceholder = $filterPlaceholder ?? t('search_ph');
$catLabel          = $cat ? category_label($cat) : '';
?>
<form class="filter-bar" action="<?= e($filterAction) ?>" method="GET">
    <div class="filter-inputs">
        <div class="input-wrapper">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" name="q" placeholder="<?= e($filterPlaceholder) ?>" value="<?= e($q) ?>">
        </div>

        <div class="input-wrapper category-trigger" id="openSidebarBtn" role="button" tabindex="0">
            <i class="fa-solid fa-list"></i>
            <span id="selectedCategoryText" class="<?= $catLabel ? 'is-set' : '' ?>"><?= e($catLabel ?: t('all_categories')) ?></span>
            <input type="hidden" name="cat" id="categoryInput" value="<?= e($cat) ?>">
            <i class="fa-solid fa-chevron-down caret"></i>
        </div>

        <div class="input-wrapper city-container">
            <i class="fa-solid fa-location-dot"></i>
            <input type="text" id="cityInput" name="ville" placeholder="<?= e(t('city_ph')) ?>" autocomplete="off" value="<?= e($ville) ?>">
            <div id="cityList" class="city-list"></div>
        </div>
    </div>
    <button type="submit" class="btn-search"><?= e(t('search_btn')) ?></button>
</form>

<!-- SIDEBAR DES CATÉGORIES -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="categorySidebar" aria-label="<?= e(t('categories')) ?>">
    <div class="sidebar-header">
        <h2 id="sidebarTitle"><?= e(t('categories')) ?></h2>
        <button type="button" class="close-btn" id="closeSidebarBtn" aria-label="Fermer"><i class="fa-solid fa-xmark"></i></button>
    </div>
    <div class="sidebar-content" id="sidebarContent"></div>
</aside>
<script>
window.VINTY = {
    cats: <?= json_encode(categories_tree(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
    i18n: {
        categories: <?= json_encode(t('categories'), JSON_UNESCAPED_UNICODE) ?>,
        all: <?= json_encode(t('all_categories'), JSON_UNESCAPED_UNICODE) ?>,
        back: <?= json_encode(t('back_cats'), JSON_UNESCAPED_UNICODE) ?>,
        allIn: <?= json_encode(t('all_in'), JSON_UNESCAPED_UNICODE) ?>,
        loading: <?= json_encode(t('loading'), JSON_UNESCAPED_UNICODE) ?>,
        noCity: <?= json_encode(t('no_city'), JSON_UNESCAPED_UNICODE) ?>
    }
};
</script>
