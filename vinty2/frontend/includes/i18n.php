<?php
/* Traductions de la barre de navigation et des filtres (fr / en / ar) */
function t($key) {
    static $D = [
        'fr' => [
            'nav_home'=>'Accueil','nav_new'=>'Neuf','nav_used'=>'Occasion','nav_post'=>'Déposer une annonce',
            'nav_messages'=>'Messagerie','nav_cart'=>'Mon panier','nav_account'=>'Mon compte','theme'=>'Mode sombre / clair',
            'search_ph'=>'Que recherchez-vous ?','all_categories'=>'Toutes les catégories','city_ph'=>'Ville ou région',
            'search_btn'=>'Rechercher','categories'=>'Catégories','back_cats'=>'Retour aux catégories','all_in'=>'Tout dans',
            'badge_new'=>'NEUF','badge_used'=>'OCCASION','favorite'=>'Ajouter aux favoris','add_cart'=>'Ajouter au panier',
            'loading'=>'Chargement des villes...','no_city'=>'Aucune ville trouvée',
        ],
        'en' => [
            'nav_home'=>'Home','nav_new'=>'New','nav_used'=>'Used','nav_post'=>'Post an ad',
            'nav_messages'=>'Messages','nav_cart'=>'My cart','nav_account'=>'My account','theme'=>'Dark / light mode',
            'search_ph'=>'What are you looking for?','all_categories'=>'All categories','city_ph'=>'City or region',
            'search_btn'=>'Search','categories'=>'Categories','back_cats'=>'Back to categories','all_in'=>'Everything in',
            'badge_new'=>'NEW','badge_used'=>'USED','favorite'=>'Add to favorites','add_cart'=>'Add to cart',
            'loading'=>'Loading cities...','no_city'=>'No city found',
        ],
        'ar' => [
            'nav_home'=>'الرئيسية','nav_new'=>'جديد','nav_used'=>'مستعمل','nav_post'=>'أضف إعلانًا',
            'nav_messages'=>'الرسائل','nav_cart'=>'سلتي','nav_account'=>'حسابي','theme'=>'الوضع الداكن / الفاتح',
            'search_ph'=>'عمّ تبحث؟','all_categories'=>'كل الفئات','city_ph'=>'المدينة أو الجهة',
            'search_btn'=>'بحث','categories'=>'الفئات','back_cats'=>'العودة إلى الفئات','all_in'=>'كل ما في',
            'badge_new'=>'جديد','badge_used'=>'مستعمل','favorite'=>'أضف إلى المفضلة','add_cart'=>'أضف إلى السلة',
            'loading'=>'جارٍ تحميل المدن...','no_city'=>'لم يتم العثور على مدينة',
        ],
    ];
    $l = $_SESSION['lang'] ?? 'fr';
    return $D[$l][$key] ?? $D['fr'][$key] ?? $key;
}
function lang_dir() { return (($_SESSION['lang'] ?? 'fr') === 'ar') ? 'rtl' : 'ltr'; }
