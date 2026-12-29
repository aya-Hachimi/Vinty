<?php
/* Commande : choix livraison / retrait, adresse, confirmation. Une commande est créée PAR VENDEUR. */
require_once __DIR__ . '/includes/bootstrap.php';
require_complete_profile();
$user = current_user();
$uid  = (int)$user['id'];

/* ---------- Page de succès ---------- */
if (isset($_GET['done'])) {
    $ids = array_filter(array_map('intval', explode(',', $_GET['done'])));
    $orders = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT * FROM commandes WHERE acheteur_id = ? AND id IN ($in) ORDER BY id DESC");
        $st->execute(array_merge([(int)$_SESSION['user_id']], $ids));
        $orders = $st->fetchAll();
    }
    $subTotal = 0.0; $feeTotal = 0.0;
    foreach ($orders as &$order) {
        $subTotal += (float)$order['sous_total']; $feeTotal += (float)$order['frais'];
        $art = $pdo->prepare('SELECT * FROM commande_articles WHERE commande_id = ?');
        $art->execute([(int)$order['id']]); $order['articles'] = $art->fetchAll();
    }
    unset($order);
    $grandTotal = $subTotal + $feeTotal;
    $pageTitle = t('order_confirmed_page') . ' - Vinty'; $pageCss = []; $active = '';
    include __DIR__ . '/includes/head.php'; include __DIR__ . '/includes/navbar.php'; ?>
    <main><div class="success-box">
        <div class="ok"><i class="fa-solid fa-check"></i></div>
        <h1><?= e(t('order_confirmed')) ?></h1>
        <p class="muted" style="margin:10px 0 24px">Commande<?= count($ids) > 1 ? 's' : '' ?> n° <?= e(implode(', ', array_map(fn($i) => '#' . $i, $ids))) ?> — <?= e(t('order_will_confirm')) ?><br><?= e(t('follow_delivery')) ?></p>
        <?php if ($orders): ?>
        <div class="co-recap" style="text-align:start;margin:18px 0">
            <h3><?= e(t('order_items')) ?></h3>
            <?php foreach ($orders as $order): foreach ($order['articles'] as $article): ?>
                <div class="co-item"><img src="<?= e($article['image'] ?: 'img/logo_login.jpeg') ?>" alt=""><span><?= e($article['titre']) ?> × <?= (int)$article['qty'] ?></span><b><?= number_format((float)$article['prix'] * (int)$article['qty'], 0, ',', ' ') ?> DH</b></div>
            <?php endforeach; endforeach; ?>
            <div class="line"><span><?= e(t('subtotal')) ?></span><b><?= number_format($subTotal, 0, ',', ' ') ?> DH</b></div>
            <div class="line"><span><?= e(t('delivery_fee')) ?></span><b><?= number_format($feeTotal, 0, ',', ' ') ?> DH</b></div>
            <div class="line big"><span><?= e(t('grand_total')) ?></span><b><?= number_format($grandTotal, 0, ',', ' ') ?> DH</b></div>
        </div>
        <?php endif; ?>
        <a class="btn-primary" style="display:inline-flex" href="compte.php#commandes"><i class="fa-solid fa-box"></i> <?= e(t('follow_orders')) ?></a>
    </div></main>
    <script>try { localStorage.removeItem('vinty_cart'); } catch (e) {}</script>
    <?php $pageJs = []; include __DIR__ . '/includes/foot.php'; exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: panier.php'); exit; }
if (!csrf_ok()) { flash('error', 'Session expirée, réessaie.'); header('Location: panier.php'); exit; }

/* ---------- Relecture du panier : prix, vendeurs et livraison viennent de la BASE, pas du navigateur ---------- */
$raw = json_decode($_POST['cart'] ?? '[]', true);
$qtys = [];
foreach ((array)$raw as $r) { $i = (int)($r['id'] ?? 0); if ($i > 0) $qtys[$i] = max(1, min(20, (int)($r['qty'] ?? 1))); }
$items = [];
if ($qtys) {
    $in = implode(',', array_fill(0, count($qtys), '?'));
    $st = $pdo->prepare("SELECT a.*, CONCAT_WS(' ', u.firstname, u.lastname) AS vendeur FROM annonces a JOIN users u ON u.id = a.user_id
                         WHERE a.id IN ($in) AND a.statut = 'Publiée' AND a.user_id <> ?");
    $st->execute([...array_keys($qtys), $uid]);
    $items = $st->fetchAll();
}
if (!$items) { flash('error', 'Ton panier est vide (ou contient seulement tes propres annonces).'); header('Location: panier.php'); exit; }
$groups = [];
foreach ($items as $a) { $a['qty'] = $qtys[$a['id']]; $groups[$a['user_id']]['items'][] = $a; $groups[$a['user_id']]['vendeur'] = trim($a['vendeur']); }
foreach ($groups as $sid => &$g) {
    $g['sous_total'] = array_sum(array_map(fn($a) => $a['prix'] * $a['qty'], $g['items']));
    $g['can_ship']   = !in_array(0, array_map(fn($a) => (int)$a['livraison'], $g['items']), true);
    $g['frais']      = $g['can_ship'] ? max(array_map(fn($a) => (float)$a['frais_livraison'], $g['items'])) : 0;
}
unset($g);

/* ---------- Confirmation ---------- */
$error = '';
$nom   = trim($_POST['nom'] ?? ($user['firstname'] . ' ' . $user['lastname']));
$tel   = trim($_POST['telephone'] ?? $user['phone']);
$adr   = trim($_POST['adresse'] ?? $user['address']);
$ville = trim($_POST['ville'] ?? '');
$note  = trim($_POST['note'] ?? '');
if (isset($_POST['confirm'])) {
    $modes = $_POST['mode'] ?? [];
    $needAddr = false;
    foreach ($groups as $sid => $g) { $m = ($modes[$sid] ?? '') === 'retrait' ? 'retrait' : 'livraison'; if ($m === 'livraison' && !$g['can_ship']) $m = 'retrait'; $groups[$sid]['mode'] = $m; if ($m === 'livraison') $needAddr = true; }
    if ($nom === '' || strlen(preg_replace('/\D+/', '', $tel)) < 8) $error = 'Nom et numéro de téléphone valides obligatoires.';
    elseif ($needAddr && ($adr === '' || $ville === '')) $error = "Adresse et ville obligatoires pour la livraison.";
    else {
        $ids = [];
        $pdo->beginTransaction();
        try {
            foreach ($groups as $sid => $g) {
                $frais = $g['mode'] === 'livraison' ? $g['frais'] : 0;
                $pdo->prepare('INSERT INTO commandes (acheteur_id, vendeur_id, mode, nom, telephone, adresse, ville, note, sous_total, frais, total) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$uid, $sid, $g['mode'], $nom, $tel, $g['mode'] === 'livraison' ? $adr : '', $g['mode'] === 'livraison' ? $ville : '', $note, $g['sous_total'], $frais, $g['sous_total'] + $frais]);
                $cid = (int)$pdo->lastInsertId(); $ids[] = $cid;
                foreach ($g['items'] as $a)
                    $pdo->prepare('INSERT INTO commande_articles (commande_id, annonce_id, titre, prix, qty, image) VALUES (?,?,?,?,?,?)')->execute([$cid, $a['id'], ad_title($a), $a['prix'], $a['qty'], $a['image']]);
            }
            $pdo->commit();
        } catch (Throwable $ex) { $pdo->rollBack(); $error = 'Erreur technique, réessaie.'; }
        if (!$error) { header('Location: commande.php?done=' . implode(',', $ids)); exit; }
    }
}

$pageTitle = 'Commande - Vinty'; $pageCss = []; $active = '';
include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/navbar.php';
$cartJson = json_encode(array_map(fn($id) => ['id' => $id, 'qty' => $qtys[$id]], array_keys($qtys)));
?>
<main class="checkout">
    <a href="panier.php" class="back-home"><i class="fa-solid fa-arrow-left"></i> <?= e(t('back_cart')) ?></a>
    <h1><i class="fa-solid fa-truck-fast"></i> <?= e(t('delivery_order')) ?></h1>
    <?php if ($error): ?><div class="alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div><?php endif; ?>

    <form method="POST" action="commande.php" id="coForm">
        <?= csrf_field() ?><input type="hidden" name="cart" value="<?= e($cartJson) ?>"><input type="hidden" name="confirm" value="1">
        <div class="co-grid">
            <div>
                <?php foreach ($groups as $sid => $g): $mode = ($_POST['mode'][$sid] ?? ($g['can_ship'] ? 'livraison' : 'retrait')); ?>
                <section class="co-group" data-fee="<?= (float)$g['frais'] ?>" data-sub="<?= (float)$g['sous_total'] ?>">
                    <h3><i class="fa-solid fa-store"></i> <?= e(t('seller_label')) ?> : <?= e($g['vendeur']) ?></h3>
                    <?php foreach ($g['items'] as $a): ?>
                        <div class="co-item"><img src="<?= e($a['image'] ?: 'img/logo_login.jpeg') ?>" alt=""><span><?= e(ad_title($a)) ?> × <?= (int)$a['qty'] ?></span><b><?= number_format($a['prix'] * $a['qty'], 0, ',', ' ') ?> DH</b></div>
                    <?php endforeach; ?>
                    <div class="co-opts">
                        <label class="co-opt <?= $g['can_ship'] ? '' : 'off' ?>"><input type="radio" name="mode[<?= (int)$sid ?>]" value="livraison" <?= $mode === 'livraison' && $g['can_ship'] ? 'checked' : '' ?> <?= $g['can_ship'] ? '' : 'disabled' ?>>
                            <i class="fa-solid fa-truck-fast" style="color:var(--primary);font-size:20px"></i>
                            <div><b><?= e(t('home_delivery')) ?></b><small><?= e($g['can_ship'] ? t('receive_home') : t('no_delivery_articles')) ?></small></div>
                            <span class="fee"><?= $g['can_ship'] ? ($g['frais'] > 0 ? number_format($g['frais'], 0, ',', ' ') . ' DH' : e(t('free'))) : '—' ?></span></label>
                        <label class="co-opt"><input type="radio" name="mode[<?= (int)$sid ?>]" value="retrait" <?= ($mode === 'retrait' || !$g['can_ship']) ? 'checked' : '' ?>>
                            <i class="fa-solid fa-handshake" style="color:var(--primary);font-size:20px"></i>
                            <div><b><?= e(t('seller_pickup')) ?></b><small><?= e(t('pickup_text')) ?></small></div><span class="fee"><?= e(t('free')) ?></span></label>
                    </div>
                </section>
                <?php endforeach; ?>
            </div>
            <aside>
                <div class="co-form">
                    <h3><i class="fa-solid fa-location-dot" style="color:var(--primary)"></i> <?= e(t('contact_details')) ?></h3>
                    <div class="form-group"><label><?= e(t('full_name')) ?></label><input class="form-control" name="nom" value="<?= e($nom) ?>" required></div>
                    <div class="form-group"><label><?= e(t('phone')) ?></label><input class="form-control" name="telephone" value="<?= e($tel) ?>" required></div>
                    <div class="form-group"><label><?= e(t('delivery_address')) ?></label><input class="form-control" name="adresse" value="<?= e($adr) ?>" placeholder="<?= e(t('street_placeholder')) ?>"></div>
                    <div class="form-group"><label><?= e(t('city')) ?></label><input class="form-control" name="ville" value="<?= e($ville) ?>" placeholder="<?= e(t('city_placeholder')) ?>"></div>
                    <div class="form-group"><label><?= e(t('seller_note')) ?></label><input class="form-control" name="note" value="<?= e($note) ?>" maxlength="255"></div>
                </div>
                <div class="co-recap">
                    <h3><?= e(t('summary')) ?></h3>
                    <div class="line"><span><?= e(t('subtotal')) ?></span><span id="rSub">0 DH</span></div>
                    <div class="line"><span><?= e(t('delivery')) ?></span><span id="rFee">0 DH</span></div>
                    <div class="line big"><span><?= e(t('total')) ?></span><span id="rTot">0 DH</span></div>
                    <div class="co-pay"><i class="fa-solid fa-money-bill-wave"></i> <?= e(t('cash_payment')) ?></div>
                    <button type="submit" class="btn-checkout" style="width:100%;justify-content:center"><i class="fa-solid fa-check"></i> <?= e(t('confirm_order')) ?></button>
                </div>
            </aside>
        </div>
    </form>
</main>
<script>
(function () {
    function calc() {
        let sub = 0, fee = 0;
        document.querySelectorAll('.co-group').forEach(g => {
            sub += +g.dataset.sub;
            const r = g.querySelector('input[value="livraison"]'); if (r && r.checked) fee += +g.dataset.fee;
        });
        const f = n => n.toLocaleString('fr-FR') + ' DH';
        rSub.textContent = f(sub); rFee.textContent = fee ? f(fee) : 'Gratuite / retrait'; rTot.textContent = f(sub + fee);
    }
    document.getElementById('coForm').addEventListener('change', calc); calc();
})();
</script>
<?php $pageJs = []; include __DIR__ . '/includes/foot.php'; ?>
