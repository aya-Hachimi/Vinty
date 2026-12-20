<?php /* Ferme la page. Variable optionnelle : $pageJs (scripts supplémentaires) */ $pageJs = $pageJs ?? []; ?>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="js/vinty.js"></script>
<?php foreach ($pageJs as $js): ?>
<script src="<?= e($js) ?>"></script>
<?php endforeach; ?>
</body>
</html>
