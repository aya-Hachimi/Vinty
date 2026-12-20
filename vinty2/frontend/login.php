<?php
require_once __DIR__ . '/includes/bootstrap.php';

/* Déjà connecté → accueil */
if (!empty($_SESSION['user_id']) && current_user()) { header('Location: accueil.php'); exit; }

/* ---------- Langue ---------- */
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr','en','ar'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    if (empty($_SESSION['step'])) $_SESSION['step'] = 1;
    header('Location: login.php'); exit;
}
$lang = $_SESSION['lang'];
if (!isset($_SESSION['step'])) $_SESSION['step'] = 0;
if (isset($_GET['back']) && $_GET['back'] == '1') { $_SESSION['step'] = 1; header('Location: login.php'); exit; }

/* ---------- Traductions ---------- */
$T = [
  'fr' => ['welcome'=>'Bienvenue sur Vinty','choose_lang'=>'Choisissez votre langue',
    'step1_title'=>'Étape 1 — Vos informations','step2_title'=>"Étape 2 — Votre pièce d'identité",
    'firstname'=>'Prénom','lastname'=>'Nom','address'=>'Adresse','email'=>'Email','phone'=>'Téléphone',
    'id_front'=>'Recto de la carte nationale','id_back'=>'Verso de la carte nationale',
    'next'=>'Suivant','back'=>'Retour','finish'=>"Terminer l'inscription",'step'=>'Étape','of'=>'sur',
    'click_upload'=>'Cliquez pour ajouter une photo',
    'err_email'=>'Adresse email invalide.','err_phone'=>'Numéro de téléphone invalide.',
    'err_exists'=>'Cet email est déjà utilisé avec un autre numéro de téléphone.',
    'err_files'=>"Ajoutez les deux photos (JPG, PNG ou WEBP, 5 Mo maximum).",'err_db'=>'Erreur technique, réessayez.',
    'welcome_msg'=>'Bienvenue sur Vinty ! Vos informations ont été enregistrées.'],
  'en' => ['welcome'=>'Welcome to Vinty','choose_lang'=>'Choose your language',
    'step1_title'=>'Step 1 — Your information','step2_title'=>'Step 2 — Your ID card',
    'firstname'=>'First name','lastname'=>'Last name','address'=>'Address','email'=>'Email','phone'=>'Phone',
    'id_front'=>'National ID - Front','id_back'=>'National ID - Back',
    'next'=>'Next','back'=>'Back','finish'=>'Complete registration','step'=>'Step','of'=>'of',
    'click_upload'=>'Click to add a photo',
    'err_email'=>'Invalid email address.','err_phone'=>'Invalid phone number.',
    'err_exists'=>'This email is already used with a different phone number.',
    'err_files'=>'Add both photos (JPG, PNG or WEBP, 5 MB max).','err_db'=>'Technical error, please try again.',
    'welcome_msg'=>'Welcome to Vinty! Your information has been saved.'],
  'ar' => ['welcome'=>'مرحباً بك في Vinty','choose_lang'=>'اختر لغتك',
    'step1_title'=>'الخطوة 1 — معلوماتك','step2_title'=>'الخطوة 2 — بطاقة هويتك',
    'firstname'=>'الاسم الأول','lastname'=>'اسم العائلة','address'=>'العنوان','email'=>'البريد الإلكتروني','phone'=>'الهاتف',
    'id_front'=>'البطاقة الوطنية - الوجه الأمامي','id_back'=>'البطاقة الوطنية - الوجه الخلفي',
    'next'=>'التالي','back'=>'رجوع','finish'=>'إتمام التسجيل','step'=>'الخطوة','of'=>'من',
    'click_upload'=>'انقر لإضافة صورة',
    'err_email'=>'البريد الإلكتروني غير صالح.','err_phone'=>'رقم الهاتف غير صالح.',
    'err_exists'=>'هذا البريد مستخدم مع رقم هاتف مختلف.',
    'err_files'=>'أضف الصورتين (JPG أو PNG أو WEBP، 5 ميغابايت كحد أقصى).','err_db'=>'خطأ تقني، حاول مرة أخرى.',
    'welcome_msg'=>'مرحباً بك في Vinty! تم حفظ معلوماتك.'],
];
$t = $T[$lang];
$error = '';

function digits($s) { return preg_replace('/\D+/', '', (string)$s); }

/* ---------- Traitement des formulaires ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ÉTAPE 1 : informations personnelles */
    if (($_POST['step'] ?? '') === '1') {
        $f = [
            'firstname' => trim($_POST['firstname'] ?? ''),
            'lastname'  => trim($_POST['lastname'] ?? ''),
            'address'   => trim($_POST['address'] ?? ''),
            'email'     => strtolower(trim($_POST['email'] ?? '')),
            'phone'     => trim($_POST['phone'] ?? ''),
        ];
        $_SESSION['form'] = $f;

        if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL))      $error = $t['err_email'];
        elseif (strlen(digits($f['phone'])) < 8)                   $error = $t['err_phone'];
        else {
            /* Email déjà connu : même téléphone = on reconnecte le compte, sinon refus */
            $st = $pdo->prepare('SELECT id, phone FROM users WHERE email = ?');
            $st->execute([$f['email']]);
            if ($row = $st->fetch()) {
                if (digits($row['phone']) === digits($f['phone'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$row['id'];
                    $_SESSION['step'] = 0; unset($_SESSION['form']);
                    header('Location: accueil.php'); exit;
                }
                $error = $t['err_exists'];
            } else {
                $_SESSION['step'] = 2;
                header('Location: login.php'); exit;
            }
        }
    }

    /* ÉTAPE 2 : photos de la carte d'identité → enregistrement en base */
    elseif (($_POST['step'] ?? '') === '2' && !empty($_SESSION['form'])) {
        $dir = __DIR__ . '/uploads/ids/';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (!file_exists($dir . '.htaccess')) @file_put_contents($dir . '.htaccess', "Require all denied\n");

        $saved = [];
        foreach (['id_front', 'id_back'] as $field) {
            $file = $_FILES[$field] ?? null;
            if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) { $saved = []; break; }
            $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : '';
            $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
            if (!$ext) { $saved = []; break; }
            $name = $field . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $dir . $name)) { $saved = []; break; }
            $saved[$field] = $name;
        }

        if (count($saved) < 2) {
            $error = $t['err_files'];
        } else {
            $f = $_SESSION['form'];
            try {
                $ins = $pdo->prepare('INSERT INTO users (firstname, lastname, address, email, phone, id_front, id_back, lang)
                                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $ins->execute([$f['firstname'], $f['lastname'], $f['address'], $f['email'], $f['phone'],
                               $saved['id_front'], $saved['id_back'], $lang]);
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$pdo->lastInsertId();
                $_SESSION['step'] = 0; unset($_SESSION['form']);
                flash('success', $t['welcome_msg']);
                header('Location: compte.php'); exit;     // les infos saisies ici s'affichent dans la page Compte
            } catch (PDOException $ex) {
                $error = $t['err_db'];
            }
        }
    }
}

$step = (int)$_SESSION['step'];
$pageTitle = 'Connexion - Vinty';
$pageCss   = ['css/login.css'];
$bodyClass = 'login-page';
include __DIR__ . '/includes/head.php';
?>
<script>
/* L'animation d'ouverture ne se joue qu'une fois par session de navigation */
try { if (sessionStorage.getItem('vintySplash')) document.documentElement.classList.add('no-splash'); } catch (e) {}
</script>

<!-- ANIMATION D'OUVERTURE : le logo apparaît seul, puis disparaît, puis le formulaire s'affiche -->
<div class="splash" id="splash" aria-hidden="true">
    <img src="img/logo_login.jpeg" alt="" class="splash-logo">
</div>

<button class="theme-toggle" type="button" data-theme-toggle aria-label="Thème"><i class="fa-solid fa-moon"></i></button>

<div class="bg-shape shape1"></div>
<div class="bg-shape shape2"></div>
<div class="bg-shape shape3"></div>

<div class="login-card">
    <div class="logo-container"><img src="img/logo_login.jpeg" alt="Vinty"></div>
    <h1><?= e($t['welcome']) ?></h1>
    <p class="subtitle">PLAY • COMPETE • GROW TOGETHER</p>

    <?php if ($error): ?><div class="form-error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div><?php endif; ?>

    <?php if ($step === 0): ?>
        <p style="font-size:13px;color:var(--text-sub)"><?= e($t['choose_lang']) ?></p>
        <div class="lang-grid">
            <a href="?lang=fr" class="lang-btn">🇫🇷<br>Français</a>
            <a href="?lang=en" class="lang-btn">🇬🇧<br>English</a>
            <a href="?lang=ar" class="lang-btn">🇲🇦<br>العربية</a>
        </div>

    <?php elseif ($step === 1): $F = $_SESSION['form'] ?? []; ?>
        <div class="step-header"><span class="step-dot active"></span><span class="step-dot"></span>
            <span><?= e($t['step']) ?> 1 <?= e($t['of']) ?> 2</span></div>
        <h2 class="step-title"><?= e($t['step1_title']) ?></h2>
        <form method="POST" action="login.php">
            <input type="hidden" name="step" value="1">
            <div class="input-group"><i class="fa-regular fa-user"></i>
                <input type="text" name="firstname" placeholder="<?= e($t['firstname']) ?>" value="<?= e($F['firstname'] ?? '') ?>" required></div>
            <div class="input-group"><i class="fa-regular fa-user"></i>
                <input type="text" name="lastname" placeholder="<?= e($t['lastname']) ?>" value="<?= e($F['lastname'] ?? '') ?>" required></div>
            <div class="input-group"><i class="fa-solid fa-location-dot"></i>
                <input type="text" name="address" placeholder="<?= e($t['address']) ?>" value="<?= e($F['address'] ?? '') ?>" required></div>
            <div class="input-group"><i class="fa-regular fa-envelope"></i>
                <input type="email" name="email" placeholder="<?= e($t['email']) ?>" value="<?= e($F['email'] ?? '') ?>" required></div>
            <div class="input-group"><i class="fa-solid fa-phone"></i>
                <input type="tel" name="phone" placeholder="<?= e($t['phone']) ?>" value="<?= e($F['phone'] ?? '') ?>" required></div>
            <button type="submit" class="login-btn"><?= e($t['next']) ?> <i class="fa-solid fa-arrow-right"></i></button>
        </form>

    <?php elseif ($step === 2): ?>
        <div class="step-header"><span class="step-dot active"></span><span class="step-dot active"></span>
            <span><?= e($t['step']) ?> 2 <?= e($t['of']) ?> 2</span></div>
        <h2 class="step-title"><?= e($t['step2_title']) ?></h2>
        <form method="POST" action="login.php" enctype="multipart/form-data">
            <input type="hidden" name="step" value="2">
            <label class="upload-box">
                <input type="file" name="id_front" accept="image/jpeg,image/png,image/webp" required data-preview="prevFront">
                <i class="fa-solid fa-id-card"></i><span><?= e($t['id_front']) ?></span><small><?= e($t['click_upload']) ?></small>
                <img id="prevFront" class="upload-preview" alt="">
            </label>
            <label class="upload-box" style="margin-top:12px">
                <input type="file" name="id_back" accept="image/jpeg,image/png,image/webp" required data-preview="prevBack">
                <i class="fa-solid fa-id-card"></i><span><?= e($t['id_back']) ?></span><small><?= e($t['click_upload']) ?></small>
                <img id="prevBack" class="upload-preview" alt="">
            </label>
            <div class="btn-row">
                <a href="?back=1" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> <?= e($t['back']) ?></a>
                <button type="submit" class="login-btn"><?= e($t['finish']) ?> <i class="fa-solid fa-check"></i></button>
            </div>
        </form>
    <?php endif; ?>

    <div class="footer-text"><p>PLAY • COMPETE • GROW TOGETHER</p></div>
</div>
<?php
$pageJs = [];
include __DIR__ . '/includes/foot.php';
