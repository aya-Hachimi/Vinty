<?php
session_start();
require_once __DIR__ . '/db.php';
/* ---------- Gestion de la langue ---------- */
if (!isset($_SESSION['lang'])) $_SESSION['lang'] = 'fr';
if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr','en','ar'])) {
    $_SESSION['lang'] = $_GET['lang'];
    if (!isset($_SESSION['step']) || $_SESSION['step'] === 0) $_SESSION['step'] = 1;
    header('Location: login.php'); exit;
}
$lang = $_SESSION['lang'];
$dir  = ($lang === 'ar') ? 'rtl' : 'ltr';

/* ---------- Étape courante ---------- */
if (!isset($_SESSION['step'])) $_SESSION['step'] = 0;

/* ---------- Retour arrière ---------- */
if (isset($_GET['back']) && $_GET['back'] == '1') {
    $_SESSION['step'] = 1;
    header('Location: login.php'); exit;
}

/* ---------- Traductions ---------- */
$T = [
  'fr' => [
    'welcome'=>'Bienvenue sur Vintly','choose_lang'=>'Choisissez votre langue',
    'step1_title'=>'Étape 1 — Vos informations','step2_title'=>"Étape 2 — Votre pièce d'identité",
    'firstname'=>'Prénom','lastname'=>'Nom','address'=>'Adresse','email'=>'Email','phone'=>'Téléphone',
    'id_front'=>'Recto de la carte nationale','id_back'=>'Verso de la carte nationale',
    'next'=>'Suivant','back'=>'Retour','finish'=>"Terminer l'inscription",
    'step'=>'Étape','of'=>'sur','click_upload'=>'Cliquez pour ajouter une photo',
  ],
  'en' => [
    'welcome'=>'Welcome to Vintly','choose_lang'=>'Choose your language',
    'step1_title'=>'Step 1 — Your information','step2_title'=>'Step 2 — Your ID card',
    'firstname'=>'First name','lastname'=>'Last name','address'=>'Address','email'=>'Email','phone'=>'Phone',
    'id_front'=>'National ID - Front','id_back'=>'National ID - Back',
    'next'=>'Next','back'=>'Back','finish'=>'Complete registration',
    'step'=>'Step','of'=>'of','click_upload'=>'Click to add a photo',
  ],
  'ar' => [
    'welcome'=>'مرحباً بك في Vintly','choose_lang'=>'اختر لغتك',
    'step1_title'=>'الخطوة 1 — معلوماتك','step2_title'=>'الخطوة 2 — بطاقة هويتك',
    'firstname'=>'الاسم الأول','lastname'=>'اسم العائلة','address'=>'العنوان','email'=>'البريد الإلكتروني','phone'=>'الهاتف',
    'id_front'=>'البطاقة الوطنية - الوجه الأمامي','id_back'=>'البطاقة الوطنية - الوجه الخلفي',
    'next'=>'التالي','back'=>'رجوع','finish'=>'إتمام التسجيل',
    'step'=>'الخطوة','of'=>'من','click_upload'=>'انقر لإضافة صورة',
  ],
];
$t = $T[$lang];

/* ---------- Traitement des formulaires ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* --- ÉTAPE 1 : infos personnelles --- */
    if (($_POST['step'] ?? '') === '1') {
        $_SESSION['form'] = [
            'firstname'=>htmlspecialchars($_POST['firstname'] ?? ''),
            'lastname' =>htmlspecialchars($_POST['lastname']  ?? ''),
            'address'  =>htmlspecialchars($_POST['address']   ?? ''),
            'email'    =>filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL),
            'phone'    =>htmlspecialchars($_POST['phone']     ?? ''),
        ];
        $_SESSION['step'] = 2;
        header('Location: login.php'); exit;
    }

    /* --- ÉTAPE 2 : photos carte d'identité --- */
    if (($_POST['step'] ?? '') === '2') {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0777, true);

        $user = $_SESSION['form'] ?? [];
        $user['id_front'] = '';
        $user['id_back']  = '';
        $user['lang']       = $lang;
        $user['created_at'] = date('Y-m-d H:i:s');
        $user['id']         = uniqid('usr_');

        foreach (['id_front','id_back'] as $field) {
            if (!empty($_FILES[$field]['name']) && $_FILES[$field]['error'] === 0) {
                $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg','jpeg','png','webp','pdf'])) {
                    $filename = uniqid($field.'_').'.'.$ext;
                    if (move_uploaded_file($_FILES[$field]['tmp_name'], $uploadDir.$filename)) {
                        $user[$field] = 'uploads/'.$filename;
                    }
                }
            }
        }

        $usersFile = __DIR__.'/users.json';
        $users = file_exists($usersFile) ? json_decode(file_get_contents($usersFile), true) : [];
        if (!is_array($users)) $users = [];
        $users[] = $user;
        file_put_contents($usersFile, json_encode($users, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));

        $_SESSION['user'] = $user;
        $_SESSION['step'] = 0;
        unset($_SESSION['form']);
        header('Location: account.php'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $dir ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion - Vintly</title>
<link rel="stylesheet" href="css/login.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* --- styles ajoutés pour les nouvelles parties --- */
.lang-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin:22px 0; }
.lang-btn { padding:16px 8px; border-radius:14px; background:rgba(99,102,241,.08); border:2px solid transparent;
            cursor:pointer; font-weight:700; font-size:14px; text-align:center; text-decoration:none;
            color:inherit; transition:.2s; }
.lang-btn:hover { border-color:#6366f1; transform:translateY(-2px); }

.step-header { display:flex; align-items:center; gap:8px; margin-bottom:16px; font-size:12px;
               opacity:.7; font-weight:600; }
.step-dot { width:10px; height:10px; border-radius:50%; background:#d1d5db; }
.step-dot.active { background:#6366f1; }
.step-title { font-size:17px; font-weight:700; margin-bottom:16px; }

.upload-box { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:6px;
              border:2px dashed rgba(99,102,241,.45); border-radius:14px; padding:22px 12px;
              cursor:pointer; text-align:center; font-size:13px; transition:.2s; }
.upload-box:hover { border-color:#6366f1; background:rgba(99,102,241,.05); }
.upload-box input { display:none; }
.upload-box i { font-size:26px; color:#6366f1; }
.upload-preview { width:100%; max-height:150px; object-fit:cover; border-radius:10px;
                  margin-top:8px; display:none; }

.btn-row { display:flex; gap:10px; margin-top:18px; }
.btn-row .login-btn { flex:1; }
.btn-secondary { flex:1; padding:14px; border-radius:12px; border:2px solid #6366f1;
                 background:transparent; color:#6366f1; font-weight:700; cursor:pointer;
                 display:inline-flex; align-items:center; justify-content:center; gap:8px;
                 font-size:14px; text-decoration:none; }
.btn-secondary:hover { background:rgba(99,102,241,.08); }
</style>
</head>
<body>

<button class="theme-toggle" id="themeToggle"><i class="fa-solid fa-moon"></i></button>

<div class="bg-shape shape1"></div>
<div class="bg-shape shape2"></div>
<div class="bg-shape shape3"></div>

<div class="login-card">
    <div class="logo-container">
        <img src="logo.jpeg" alt="Logo" style="width:70px;height:70px;object-fit:contain">
    </div>
    <h1><?= $t['welcome'] ?></h1>
    <p class="subtitle">PLAY • COMPETE • GROW TOGETHER</p>

    <?php if ($_SESSION['step'] === 0): ?>
        <!-- ÉCRAN 0 : choix de langue -->
        <p style="text-align:center;font-size:13px;opacity:.7;margin-bottom:6px;"><?= $t['choose_lang'] ?></p>
        <div class="lang-grid">
            <a href="?lang=fr" class="lang-btn">🇫🇷<br>Français</a>
            <a href="?lang=en" class="lang-btn">🇬🇧<br>English</a>
            <a href="?lang=ar" class="lang-btn">🇲🇦<br>العربية</a>
        </div>

    <?php elseif ($_SESSION['step'] === 1): ?>
        <!-- ÉCRAN 1 : infos personnelles -->
        <div class="step-header">
            <span class="step-dot active"></span><span class="step-dot"></span>
            <span><?= $t['step'] ?> 1 <?= $t['of'] ?> 2</span>
        </div>
        <h2 class="step-title"><?= $t['step1_title'] ?></h2>
        <form method="POST" action="login.php">
            <input type="hidden" name="step" value="1">
            <div class="input-group">
                <i class="fa-regular fa-user"></i>
                <input type="text" name="firstname" placeholder="<?= $t['firstname'] ?>"
                       value="<?= $_SESSION['form']['firstname'] ?? '' ?>" required>
            </div>
            <div class="input-group">
                <i class="fa-regular fa-user"></i>
                <input type="text" name="lastname" placeholder="<?= $t['lastname'] ?>"
                       value="<?= $_SESSION['form']['lastname'] ?? '' ?>" required>
            </div>
            <div class="input-group">
                <i class="fa-solid fa-location-dot"></i>
                <input type="text" name="address" placeholder="<?= $t['address'] ?>"
                       value="<?= $_SESSION['form']['address'] ?? '' ?>" required>
            </div>
            <div class="input-group">
                <i class="fa-regular fa-envelope"></i>
                <input type="email" name="email" placeholder="<?= $t['email'] ?>"
                       value="<?= $_SESSION['form']['email'] ?? '' ?>" required>
            </div>
            <div class="input-group">
                <i class="fa-solid fa-phone"></i>
                <input type="tel" name="phone" placeholder="<?= $t['phone'] ?>"
                       value="<?= $_SESSION['form']['phone'] ?? '' ?>" required>
            </div>
            <button type="submit" class="login-btn">
                <?= $t['next'] ?> <i class="fa-solid fa-arrow-right"></i>
            </button>
        </form>

    <?php elseif ($_SESSION['step'] === 2): ?>
        <!-- ÉCRAN 2 : carte nationale -->
        <div class="step-header">
            <span class="step-dot active"></span><span class="step-dot active"></span>
            <span><?= $t['step'] ?> 2 <?= $t['of'] ?> 2</span>
        </div>
        <h2 class="step-title"><?= $t['step2_title'] ?></h2>
        <form method="POST" action="login.php" enctype="multipart/form-data">
            <input type="hidden" name="step" value="2">

            <label class="upload-box">
                <input type="file" name="id_front" accept="image/*" required data-preview="prevFront">
                <i class="fa-solid fa-id-card"></i>
                <span><?= $t['id_front'] ?></span>
                <span style="opacity:.6;font-size:11px;"><?= $t['click_upload'] ?></span>
                <img id="prevFront" class="upload-preview" alt="">
            </label>

            <label class="upload-box" style="margin-top:12px;">
                <input type="file" name="id_back" accept="image/*" required data-preview="prevBack">
                <i class="fa-solid fa-id-card"></i>
                <span><?= $t['id_back'] ?></span>
                <span style="opacity:.6;font-size:11px;"><?= $t['click_upload'] ?></span>
                <img id="prevBack" class="upload-preview" alt="">
            </label>

            <div class="btn-row">
                <a href="?back=1" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> <?= $t['back'] ?></a>
                <button type="submit" class="login-btn"><?= $t['finish'] ?> <i class="fa-solid fa-check"></i></button>
            </div>
        </form>
    <?php endif; ?>

    <div class="footer-text" style="margin-top:20px;">
        <p>PLAY • COMPETE • GROW TOGETHER</p>
    </div>
</div>

<script src="js/login.js"></script>
</body>
</html>