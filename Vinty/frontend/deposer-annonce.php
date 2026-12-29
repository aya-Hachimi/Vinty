<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_complete_profile();
$user = current_user();
$uid  = (int)$user['id'];
$tree = categories_tree();
$error = '';
$v = ['titre' => '', 'categorie' => '', 'etat' => t('new_state'), 'prix' => '', 'ville' => '', 'telephone' => $user['phone'], 'description' => '', 'frais_livraison' => '30'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? $v[$k]);
    $etats = [t('new_state'), t('very_good_state'), t('good_state'), t('satisfactory_state')];
    $catOk = $pdo->prepare('SELECT 1 FROM categories WHERE id = ?'); $catOk->execute([(int)$v['categorie']]);

    if (!csrf_ok())                                  $error = 'Session expirée, réessaie.';
    elseif ($v['titre'] === '' || mb_strlen($v['titre']) > 150) $error = 'Titre obligatoire (150 caractères max).';
    elseif (!$catOk->fetch())                        $error = 'Choisis une catégorie.';
    elseif (!in_array($v['etat'], $etats, true))     $error = "Choisis l'état du produit.";
    elseif (!is_numeric($v['prix']) || $v['prix'] < 0) $error = 'Prix invalide.';
    elseif ($v['ville'] === '')                      $error = 'Indique la ville.';
    else {
        /* Photo principale (la première image valide) */
        $image = null;
        $dir = __DIR__ . '/uploads/annonces';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        foreach (($_FILES['photos']['tmp_name'] ?? []) as $i => $tmp) {
            if (($_FILES['photos']['error'][$i] ?? 1) !== UPLOAD_ERR_OK || $_FILES['photos']['size'][$i] > 5 * 1024 * 1024) continue;
            $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][mime_content_type($tmp)] ?? null;
            if (!$ext) continue;
            $name = 'a' . $uid . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file($tmp, $dir . '/' . $name)) { $image = 'uploads/annonces/' . $name; break; }
        }
        $etatMap = [t('new_state') => 'Neuf', t('very_good_state') => 'Très bon état', t('good_state') => 'Bon état', t('satisfactory_state') => 'Satisfaisant'];
        $etatDb = $etatMap[$v['etat']] ?? 'Bon état';
        $type = $etatDb === 'Neuf' ? 'neuf' : 'occasion';
        $livraison = isset($_POST['livraison']) ? 1 : 0;
        $frais = $livraison ? max(0, (float)$v['frais_livraison']) : 0;
        $pdo->prepare("INSERT INTO annonces (user_id, categorie_id, titre, description, prix, ville, image, etat, type_annonce, statut, livraison, frais_livraison)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Publiée', ?, ?)")
            ->execute([$uid, (int)$v['categorie'], $v['titre'], $v['description'], (float)$v['prix'], $v['ville'], $image, $etatDb, $type, $livraison, $frais]);
        $newId = (int)$pdo->lastInsertId();
        /* Le téléphone / la visibilité sont ceux du profil */
        $pdo->prepare('UPDATE users SET phone = ?, hide_phone = ? WHERE id = ?')->execute([$v['telephone'], isset($_POST['masquer_tel']) ? 1 : 0, $uid]);
        flash('success', 'Votre annonce a bien été publiée !');
        header('Location: annonce.php?id=' . $newId); exit;
    }
}

$pageTitle = 'Déposer une annonce - Vinty';
$pageCss   = [];
$active    = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';
?>
<main>
  <div class="deposit-container">
    <div class="deposit-header"><h1><?= e(t('depost_title')) ?></h1><p><?= e(t('post_intro')) ?></p></div>
    <?php if ($error): ?><div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div><?php endif; ?>

    <form action="" method="POST" enctype="multipart/form-data">
      <?= csrf_field() ?>
      <div class="form-grid">
        <div class="form-group full-width">
          <label><?= e(t('photos')) ?></label>
          <div class="upload-zone" id="uploadZone">
            <i class="fa-solid fa-cloud-arrow-up"></i>
            <p><strong><?= e(t('click_upload')) ?></strong> <?= e(t('drag_upload')) ?></p>
            <p style="font-size:12px;margin-top:5px"><?= e(t('photo_hint')) ?></p>
            <input type="file" name="photos[]" id="photosInput" accept="image/jpeg,image/png,image/webp" multiple>
          </div>
          <div class="previews" id="previews"></div>
        </div>

        <div class="form-group full-width"><label><?= e(t('ad_title')) ?></label>
          <input type="text" name="titre" class="form-control" maxlength="150" placeholder="<?= e(t('title_placeholder')) ?>" value="<?= e($v['titre']) ?>" required></div>

        <div class="form-group"><label><?= e(t('category')) ?></label>
          <select name="categorie" class="form-control" required>
            <option value=""><?= e(t('select_category')) ?></option>
            <?php foreach ($tree as $c): ?>
              <optgroup label="<?= e($c['nom']) ?>">
                <option value="<?= (int)$c['id'] ?>" <?= $v['categorie'] == $c['id'] ? 'selected' : '' ?>><?= e(category_name($c['nom'])) ?> (<?= e(t('general')) ?>)</option>
                <?php foreach ($c['children'] as $s): ?><option value="<?= (int)$s['id'] ?>" <?= $v['categorie'] == $s['id'] ? 'selected' : '' ?>><?= e($s['nom']) ?></option><?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select></div>

        <div class="form-group"><label><?= e(t('condition')) ?></label>
          <select name="etat" class="form-control" required>
            <?php foreach ([t('new_state'), t('very_good_state'), t('good_state'), t('satisfactory_state')] as $s): ?><option <?= $v['etat'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
          </select></div>

        <div class="form-group"><label><?= e(t('price')) ?></label>
          <input type="number" name="prix" class="form-control" min="0" step="1" placeholder="<?= e(t('price_placeholder')) ?>" value="<?= e($v['prix']) ?>" required></div>

        <div class="form-group city-container"><label><?= e(t('city')) ?></label>
          <input type="text" name="ville" id="cityInput" class="form-control" autocomplete="off" placeholder="<?= e(t('city_placeholder')) ?>" value="<?= e($v['ville']) ?>" required>
          <div id="cityList" class="city-list"></div></div>

        <div class="form-group full-width">
          <div class="checkbox-group"><input type="checkbox" id="livraison" name="livraison" value="1" <?= isset($_POST['livraison']) || $_SERVER['REQUEST_METHOD'] !== 'POST' ? 'checked' : '' ?>>
            <label for="livraison"><i class="fa-solid fa-truck-fast"></i> <?= e(t('offer_delivery')) ?></label></div>
          <div class="ship-fields" id="shipFields"><div class="row">
            <div><label style="font-size:13px;font-weight:700"><?= e(t('shipping_fees')) ?></label>
              <input type="number" name="frais_livraison" class="form-control" min="0" step="1" value="<?= e($v['frais_livraison']) ?>" style="margin-top:6px"></div>
            <p style="font-size:12.5px;color:var(--text-muted)"><?= e(t('buyer_choice')) ?></p></div></div>
        </div>

        <div class="form-group full-width"><label><?= e(t('phone')) ?></label>
          <input type="tel" name="telephone" class="form-control" placeholder="Ex : 0612345678" value="<?= e($v['telephone']) ?>">
          <div class="checkbox-group">
            <input type="checkbox" id="masquerTel" name="masquer_tel" value="1" <?= $user['hide_phone'] ? 'checked' : '' ?>>
            <label for="masquerTel"><?= e(t('hide_phone_label')) ?></label>
          </div></div>

        <div class="form-group full-width"><label><?= e(t('description')) ?></label>
          <textarea name="description" class="form-control" placeholder="<?= e(t('description_placeholder')) ?>"><?= e($v['description']) ?></textarea></div>

        <div class="full-width"><button type="submit" class="btn-submit-ad"><i class="fa-solid fa-paper-plane"></i> <?= e(t('publish')) ?></button></div>
      </div>
    </form>
  </div>
</main>
<script>
/* Aperçu des photos choisies */
(function () {
    var input = document.getElementById('photosInput'), box = document.getElementById('previews'), zone = document.getElementById('uploadZone');
    input.addEventListener('change', function () {
        box.innerHTML = '';
        Array.from(input.files).slice(0, 5).forEach(function (f) {
            var img = document.createElement('img'); img.src = URL.createObjectURL(f); box.appendChild(img);
        });
    });
    var liv = document.getElementById('livraison'), sf = document.getElementById('shipFields');
    function tog() { liv.checked ? sf.removeAttribute('data-off') : sf.setAttribute('data-off', ''); } liv.addEventListener('change', tog); tog();
    ['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function () { zone.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function () { zone.classList.remove('drag'); }); });
})();
</script>
<?php include __DIR__ . '/includes/foot.php'; ?>
