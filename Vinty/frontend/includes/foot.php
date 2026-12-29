<?php /* Ferme la page. Variable optionnelle : $pageJs (scripts supplémentaires) */ $pageJs = $pageJs ?? []; ?>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script>
window.VINTY_I18N = {
    cartEmpty: <?= json_encode(t('cart_empty'), JSON_UNESCAPED_UNICODE) ?>,
    discoverAds: <?= json_encode(t('discover_ads'), JSON_UNESCAPED_UNICODE) ?>,
    freeDelivery: <?= json_encode(t('free_delivery'), JSON_UNESCAPED_UNICODE) ?>,
    subtotal: <?= json_encode(t('subtotal'), JSON_UNESCAPED_UNICODE) ?>,
    checkout: <?= json_encode(t('checkout'), JSON_UNESCAPED_UNICODE) ?>,
    placeOrder: <?= json_encode(t('placeOrder'), JSON_UNESCAPED_UNICODE) ?>,
    remove: <?= json_encode(t('remove'), JSON_UNESCAPED_UNICODE) ?>,
    contactPlaceholder: <?= json_encode(t('search_ph'), JSON_UNESCAPED_UNICODE) ?>,
    botAssistant: <?= json_encode(t('bot_assistant'), JSON_UNESCAPED_UNICODE) ?>,
    botPlaceholder: <?= json_encode(t('bot_placeholder'), JSON_UNESCAPED_UNICODE) ?>,
    botGreeting: <?= json_encode(t('bot_greeting'), JSON_UNESCAPED_UNICODE) ?>,
    botUnavailable: <?= json_encode(t('bot_unavailable'), JSON_UNESCAPED_UNICODE) ?>,
    botAnalyzing: <?= json_encode(t('bot_analyzing'), JSON_UNESCAPED_UNICODE) ?>,
    quickPhone: <?= json_encode(t('quick_phone'), JSON_UNESCAPED_UNICODE) ?>,
    quickJacket: <?= json_encode(t('quick_jacket'), JSON_UNESCAPED_UNICODE) ?>,
    quickDelivery: <?= json_encode(t('quick_delivery'), JSON_UNESCAPED_UNICODE) ?>,
    quickPublish: <?= json_encode(t('quick_publish'), JSON_UNESCAPED_UNICODE) ?>
};
</script>
<script src="js/vinty.js"></script>
<script src="js/chatbot.js?v=20261225fr"></script>
<?php foreach ($pageJs as $js): ?>
<script src="<?= e($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
