<?php
require_once __DIR__ . '/includes/bootstrap.php';

/* Compte Admin : nom modifiable ici; définir le mot de passe système VINTY_ADMIN_PASSWORD. */
$ADMIN_USERNAME = 'admin';
$ADMIN_PASSWORD = getenv('VINTY_ADMIN_PASSWORD') ?: '';

$user = current_user();
if (!empty($_SESSION['is_admin']) || $user && profile_complete($user)) {
    header('Location: accueil.php'); exit;
}

$lang = $_SESSION['lang'];
$T = [
    'fr' => [
        'welcome' => 'Bienvenue sur Vinty', 'login' => 'Connexion', 'register' => 'Créer un compte',
        'username' => "Nom d'utilisateur", 'password' => 'Mot de passe', 'email' => 'Email',
        'login_button' => 'Se connecter', 'register_button' => 'Créer mon compte',
        'switch_register' => "Pas encore de compte ? Créez-en un.", 'switch_login' => 'Déjà un compte ? Connectez-vous.',
        'complete_title' => 'Complétez votre inscription', 'step1_title' => 'Étape 1 — Vos informations',
        'step2_title' => "Étape 2 — Votre pièce d'identité", 'firstname' => 'Prénom', 'lastname' => 'Nom',
        'address' => 'Adresse', 'phone' => 'Téléphone', 'id_front' => 'Recto de la carte nationale',
        'id_back' => 'Verso de la carte nationale', 'next' => 'Suivant', 'back' => 'Retour',
        'finish' => "Terminer l'inscription", 'click_upload' => 'Cliquez pour ajouter une photo',
        'err_credentials' => 'Identifiant ou mot de passe incorrect.',
        'err_admin_setup' => "Le mot de passe Admin n'est pas configuré. Définissez VINTY_ADMIN_PASSWORD.",
        'err_email' => 'Adresse email invalide.', 'err_username' => "Nom d'utilisateur invalide (3 à 32 caractères).",
        'err_password' => 'Le mot de passe doit contenir au moins 8 caractères.',
        'err_exists' => 'Cet email ou ce nom d’utilisateur est déjà utilisé.',
        'err_phone' => 'Numéro de téléphone invalide.', 'err_files' => "Ajoutez les deux photos (JPG, PNG ou WEBP, 5 Mo maximum).",
        'err_fields' => 'Tous les champs du profil sont obligatoires.',
        'err_db' => 'Erreur technique, réessayez.', 'err_profile_email' => 'Cet email est déjà utilisé par un autre compte.',
        'err_csrf' => 'Session expirée. Rechargez la page et réessayez.',
        'complete_notice' => "Votre compte est actif. Complétez votre profil pour pouvoir acheter ou publier une annonce.",
        'complete_link' => 'Compléter mon profil', 'choose_lang' => 'Langue',
    ],
    'en' => [
        'welcome' => 'Welcome to Vinty', 'login' => 'Log in', 'register' => 'Create an account',
        'username' => 'Username', 'password' => 'Password', 'email' => 'Email',
        'login_button' => 'Log in', 'register_button' => 'Create my account',
        'switch_register' => "Don't have an account? Create one.", 'switch_login' => 'Already have an account? Log in.',
        'complete_title' => 'Complete your registration', 'step1_title' => 'Step 1 — Your information',
        'step2_title' => 'Step 2 — Your ID card', 'firstname' => 'First name', 'lastname' => 'Last name',
        'address' => 'Address', 'phone' => 'Phone', 'id_front' => 'National ID - Front',
        'id_back' => 'National ID - Back', 'next' => 'Next', 'back' => 'Back',
        'finish' => 'Complete registration', 'click_upload' => 'Click to add a photo',
        'err_credentials' => 'Incorrect username/email or password.',
        'err_admin_setup' => 'Admin password is not configured. Set VINTY_ADMIN_PASSWORD.',
        'err_email' => 'Invalid email address.', 'err_username' => 'Username must be 3 to 32 characters.',
        'err_password' => 'Password must be at least 8 characters.',
        'err_exists' => 'That email or username is already in use.',
        'err_phone' => 'Invalid phone number.', 'err_files' => 'Add both photos (JPG, PNG or WEBP, 5 MB max).',
        'err_fields' => 'All profile fields are required.',
        'err_db' => 'Technical error, please try again.', 'err_profile_email' => 'This email is already used by another account.',
        'err_csrf' => 'Your session expired. Reload the page and try again.',
        'complete_notice' => 'Your account is active. Complete your profile before buying or publishing an ad.',
        'complete_link' => 'Complete my profile', 'choose_lang' => 'Language',
    ],
    'ar' => [
        'welcome' => 'مرحباً بك في Vinty', 'login' => 'تسجيل الدخول', 'register' => 'إنشاء حساب',
        'username' => 'اسم المستخدم', 'password' => 'كلمة المرور', 'email' => 'البريد الإلكتروني',
        'login_button' => 'تسجيل الدخول', 'register_button' => 'إنشاء حسابي',
        'switch_register' => 'ليس لديك حساب؟ أنشئ حساباً.', 'switch_login' => 'لديك حساب؟ سجل الدخول.',
        'complete_title' => 'أكمل تسجيلك', 'step1_title' => 'الخطوة 1 — معلوماتك',
        'step2_title' => 'الخطوة 2 — بطاقة هويتك', 'firstname' => 'الاسم الأول', 'lastname' => 'اسم العائلة',
        'address' => 'العنوان', 'phone' => 'الهاتف', 'id_front' => 'البطاقة الوطنية - الوجه الأمامي',
        'id_back' => 'البطاقة الوطنية - الوجه الخلفي', 'next' => 'التالي', 'back' => 'رجوع',
        'finish' => 'إتمام التسجيل', 'click_upload' => 'انقر لإضافة صورة',
        'err_credentials' => 'اسم المستخدم أو البريد أو كلمة المرور غير صحيحة.',
        'err_admin_setup' => 'كلمة مرور المسؤول غير مضبوطة. عيّن VINTY_ADMIN_PASSWORD.',
        'err_email' => 'البريد الإلكتروني غير صالح.', 'err_username' => 'يجب أن يتكون اسم المستخدم من 3 إلى 32 حرفاً.',
        'err_password' => 'يجب ألا تقل كلمة المرور عن 8 أحرف.',
        'err_exists' => 'البريد الإلكتروني أو اسم المستخدم مستخدم بالفعل.',
        'err_phone' => 'رقم الهاتف غير صالح.', 'err_files' => 'أضف الصورتين (JPG أو PNG أو WEBP، 5 ميغابايت كحد أقصى).',
        'err_fields' => 'جميع معلومات الملف الشخصي مطلوبة.',
        'err_db' => 'خطأ تقني، حاول مرة أخرى.', 'err_profile_email' => 'هذا البريد مستخدم لحساب آخر.',
        'err_csrf' => 'انتهت الجلسة. أعد تحميل الصفحة وحاول مرة أخرى.',
        'complete_notice' => 'حسابك نشط. أكمل ملفك الشخصي قبل الشراء أو نشر إعلان.',
        'complete_link' => 'أكمل ملفي الشخصي', 'choose_lang' => 'اللغة',
    ],
];
$t = $T[$lang];
$error = '';
$isCompleteMode = isset($_GET['complete']) || !empty($_SESSION['complete_registration']);

if ($isCompleteMode) {
    if (!$user) { header('Location: login.php?mode=login'); exit; }
    if (profile_complete($user)) { header('Location: accueil.php'); exit; }
    if (isset($_GET['complete']) && empty($_SESSION['complete_registration'])) $_SESSION['registration_step'] = 1;
    $_SESSION['complete_registration'] = true;
    if (isset($_GET['back']) && $_GET['back'] === '1') $_SESSION['registration_step'] = 1;
    elseif (!isset($_SESSION['registration_step'])) $_SESSION['registration_step'] = 1;
    if (empty($_SESSION['form'])) {
        $_SESSION['form'] = [
            'firstname' => $user['firstname'] ?? '', 'lastname' => $user['lastname'] ?? '',
            'address' => $user['address'] ?? '', 'email' => $user['email'] ?? '',
            'phone' => $user['phone'] ?? '',
        ];
    }
}

if (isset($_GET['lang']) && in_array($_GET['lang'], ['fr', 'en', 'ar'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    $targetMode = ($_GET['mode'] ?? '') === 'register' ? 'register' : 'login';
    $target = $isCompleteMode ? 'login.php?complete=1' : 'login.php?mode=' . $targetMode;
    header('Location: ' . $target); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $error = $t['err_csrf'];
    } else {
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $username = trim($_POST['username'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        if (!preg_match('/^[\pL\pN_.-]{3,32}$/u', $username)) $error = $t['err_username'];
        elseif (strcasecmp($username, $ADMIN_USERNAME) === 0) $error = $t['err_exists'];
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = $t['err_email'];
        elseif (strlen($password) < 8) $error = $t['err_password'];
        else {
            try {
                $byName = $pdo->prepare('SELECT id FROM users WHERE username = ?');
                $byName->execute([$username]);
                $byEmail = $pdo->prepare('SELECT id, username, password FROM users WHERE email = ?');
                $byEmail->execute([$email]);
                $existing = $byEmail->fetch();
                if ($byName->fetch() || $existing && !empty($existing['password'])) {
                    $error = $t['err_exists'];
                } elseif ($existing) {
                    $pdo->prepare('UPDATE users SET username = ?, password = ? WHERE id = ?')
                        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), (int)$existing['id']]);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$existing['id'];
                    unset($_SESSION['is_admin'], $_SESSION['form'], $_SESSION['registration_step'], $_SESSION['complete_registration']);
                    header('Location: accueil.php'); exit;
                } else {
                    $pdo->prepare('INSERT INTO users (username, password, firstname, lastname, address, email, phone, id_front, id_back, lang)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NULL, ?)')
                        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), '', '', '', $email, '', $lang]);
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int)$pdo->lastInsertId();
                    unset($_SESSION['is_admin'], $_SESSION['form'], $_SESSION['registration_step'], $_SESSION['complete_registration']);
                    header('Location: accueil.php'); exit;
                }
            } catch (PDOException $ex) {
                $error = $ex->getCode() === '23000' ? $t['err_exists'] : $t['err_db'];
            }
        }
    } elseif ($action === 'login') {
        $identity = trim($_POST['identity'] ?? '');
        $password = $_POST['password'] ?? '';
        if (strcasecmp($identity, $ADMIN_USERNAME) === 0) {
            if ($ADMIN_PASSWORD === '') $error = $t['err_admin_setup'];
            elseif (hash_equals($ADMIN_PASSWORD, $password)) {
                session_regenerate_id(true);
                unset($_SESSION['user_id']);
                $_SESSION['is_admin'] = true;
                $_SESSION['admin_username'] = $ADMIN_USERNAME;
                unset($_SESSION['form'], $_SESSION['registration_step'], $_SESSION['complete_registration']);
                header('Location: accueil.php'); exit;
            } else $error = $t['err_credentials'];
        } else {
            $st = $pdo->prepare('SELECT id, password FROM users WHERE username = ? OR email = ? LIMIT 1');
            $st->execute([$identity, strtolower($identity)]);
            $row = $st->fetch();
            if ($row && !empty($row['password']) && password_verify($password, $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$row['id'];
                unset($_SESSION['is_admin'], $_SESSION['form'], $_SESSION['registration_step'], $_SESSION['complete_registration']);
                header('Location: accueil.php'); exit;
            } else {
                $error = $t['err_credentials'];
            }
        }
    } elseif ($action === 'complete_step1' && $user) {
        $f = [
            'firstname' => trim($_POST['firstname'] ?? ''),
            'lastname' => trim($_POST['lastname'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'email' => strtolower(trim($_POST['email'] ?? '')),
            'phone' => trim($_POST['phone'] ?? ''),
        ];
        $_SESSION['form'] = $f;
        if ($f['firstname'] === '' || $f['lastname'] === '' || $f['address'] === '') $error = $t['err_fields'];
        elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $error = $t['err_email'];
        elseif (strlen(preg_replace('/\D+/', '', $f['phone'])) < 8) $error = $t['err_phone'];
        else {
            $st = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
            $st->execute([$f['email'], (int)$user['id']]);
            if ($st->fetch()) $error = $t['err_profile_email'];
            else {
                $_SESSION['registration_step'] = 2;
                header('Location: login.php?complete=1'); exit;
            }
        }
    } elseif ($action === 'complete_step2' && $user && !empty($_SESSION['form'])) {
        $dir = __DIR__ . '/uploads/ids/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $error = $t['err_db'];
        } else {
            $htaccessReady = file_exists($dir . '.htaccess') || file_put_contents($dir . '.htaccess', "Require all denied\n") !== false;
            $saved = [];
            if ($htaccessReady) foreach (['id_front', 'id_back'] as $field) {
                $file = $_FILES[$field] ?? null;
                if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) { $saved = []; break; }
                $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : '';
                $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
                if (!$ext) { $saved = []; break; }
                $name = $field . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                if (!move_uploaded_file($file['tmp_name'], $dir . $name)) { $saved = []; break; }
                $saved[$field] = $name;
            }
            if (!$htaccessReady) {
                $error = $t['err_db'];
            } elseif (count($saved) !== 2) {
                $error = $t['err_files'];
            } else {
                $f = $_SESSION['form'];
                try {
                    $pdo->prepare('UPDATE users SET firstname = ?, lastname = ?, address = ?, email = ?, phone = ?, id_front = ?, id_back = ?, lang = ? WHERE id = ?')
                        ->execute([$f['firstname'], $f['lastname'], $f['address'], $f['email'], $f['phone'],
                                   $saved['id_front'], $saved['id_back'], $lang, (int)$user['id']]);
                    session_regenerate_id(true);
                    unset($_SESSION['form'], $_SESSION['registration_step'], $_SESSION['complete_registration']);
                    header('Location: accueil.php'); exit;
                } catch (PDOException $ex) {
                    $error = $ex->getCode() === '23000' ? $t['err_profile_email'] : $t['err_db'];
                }
                }
            }
        }
    }
}

$mode = ($_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$step = $isCompleteMode ? (int)($_SESSION['registration_step'] ?? 1) : 0;
$F = $_SESSION['form'] ?? [];
$pageTitle = 'Connexion - Vinty';
$pageCss = ['css/login.css'];
$bodyClass = 'login-page';
include __DIR__ . '/includes/head.php';
?>
<script>
try { if (sessionStorage.getItem('vintySplash')) document.documentElement.classList.add('no-splash'); } catch (e) {}
</script>
<div class="splash" id="splash" aria-hidden="true"><img src="img/logo_login.jpeg" alt="" class="splash-logo"></div>
<button class="theme-toggle" type="button" data-theme-toggle aria-label="Thème"><i class="fa-solid fa-moon"></i></button>
<div class="bg-shape shape1"></div><div class="bg-shape shape2"></div><div class="bg-shape shape3"></div>

<div class="login-card">
    <div class="logo-container"><img src="img/logo_login.jpeg" alt="Vinty"></div>
    <h1><?= e($t['welcome']) ?></h1>
    <?php if ($error): ?><div class="form-error"><i class="fa-solid fa-circle-exclamation"></i> <?= e($error) ?></div><?php endif; ?>

    <?php if ($isCompleteMode && $step === 1): ?>
        <p class="auth-notice"><?= e($t['complete_notice']) ?></p>
        <div class="step-header"><span class="step-dot active"></span><span class="step-dot"></span><span>1 / 2</span></div>
        <h2 class="step-title"><?= e($t['step1_title']) ?></h2>
        <form method="POST" action="login.php?complete=1">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="complete_step1">
            <?php foreach (['firstname', 'lastname', 'address', 'email', 'phone'] as $field): ?>
                <div class="input-group"><i class="fa-solid <?= $field === 'email' ? 'fa-envelope' : ($field === 'phone' ? 'fa-phone' : 'fa-user') ?>"></i>
                    <input type="<?= $field === 'email' ? 'email' : ($field === 'phone' ? 'tel' : 'text') ?>" name="<?= e($field) ?>"
                        placeholder="<?= e($t[$field]) ?>" value="<?= e($F[$field] ?? '') ?>" required></div>
            <?php endforeach; ?>
            <button type="submit" class="login-btn"><?= e($t['next']) ?> <i class="fa-solid fa-arrow-right"></i></button>
        </form>
    <?php elseif ($isCompleteMode && $step === 2): ?>
        <div class="step-header"><span class="step-dot active"></span><span class="step-dot active"></span><span>2 / 2</span></div>
        <h2 class="step-title"><?= e($t['step2_title']) ?></h2>
        <form method="POST" action="login.php?complete=1" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="complete_step2">
            <label class="upload-box"><input type="file" name="id_front" accept="image/jpeg,image/png,image/webp" required data-preview="prevFront">
                <i class="fa-solid fa-id-card"></i><span><?= e($t['id_front']) ?></span><small><?= e($t['click_upload']) ?></small><img id="prevFront" class="upload-preview" alt=""></label>
            <label class="upload-box" style="margin-top:12px"><input type="file" name="id_back" accept="image/jpeg,image/png,image/webp" required data-preview="prevBack">
                <i class="fa-solid fa-id-card"></i><span><?= e($t['id_back']) ?></span><small><?= e($t['click_upload']) ?></small><img id="prevBack" class="upload-preview" alt=""></label>
            <div class="btn-row"><a href="login.php?complete=1&amp;back=1" class="btn-secondary"><i class="fa-solid fa-arrow-left"></i> <?= e($t['back']) ?></a>
                <button type="submit" class="login-btn"><?= e($t['finish']) ?> <i class="fa-solid fa-check"></i></button></div>
        </form>
    <?php else: ?>
        <?php if ($user && !profile_complete($user)): ?>
            <p class="auth-notice"><?= e($t['complete_notice']) ?></p>
            <a class="login-btn auth-link" href="login.php?complete=1"><?= e($t['complete_link']) ?></a>
        <?php else: ?>
            <h2 class="step-title"><?= e($t[$mode]) ?></h2>
            <form method="POST" action="login.php?mode=<?= e($mode) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $mode === 'register' ? 'register' : 'login' ?>">
                <?php if ($mode === 'register'): ?>
                    <div class="input-group"><i class="fa-solid fa-user"></i><input type="text" name="username" maxlength="32" placeholder="<?= e($t['username']) ?>" required></div>
                    <div class="input-group"><i class="fa-solid fa-envelope"></i><input type="email" name="email" placeholder="<?= e($t['email']) ?>" required></div>
                <?php else: ?>
                    <div class="input-group"><i class="fa-solid fa-user"></i><input type="text" name="identity" placeholder="<?= e($t['username']) ?> / <?= e($t['email']) ?>" required></div>
                <?php endif; ?>
                <div class="input-group"><i class="fa-solid fa-lock"></i><input type="password" name="password" minlength="<?= $mode === 'register' ? '8' : '1' ?>" placeholder="<?= e($t['password']) ?>" required></div>
                <button type="submit" class="login-btn"><?= e($t[$mode . '_button']) ?> <i class="fa-solid fa-arrow-right"></i></button>
            </form>
            <p class="auth-switch"><a href="login.php?mode=<?= $mode === 'register' ? 'login' : 'register' ?>"><?= e($t[$mode === 'register' ? 'switch_login' : 'switch_register']) ?></a></p>
        <?php endif; ?>
    <?php endif; ?>
    <div class="auth-languages">
        <span><?= e($t['choose_lang']) ?>:</span>
        <a href="?lang=fr<?= $isCompleteMode ? '&amp;complete=1' : '&amp;mode=' . e($mode) ?>">FR</a>
        <a href="?lang=en<?= $isCompleteMode ? '&amp;complete=1' : '&amp;mode=' . e($mode) ?>">EN</a>
        <a href="?lang=ar<?= $isCompleteMode ? '&amp;complete=1' : '&amp;mode=' . e($mode) ?>">AR</a>
    </div>
</div>
<?php
$pageJs = [];
include __DIR__ . '/includes/foot.php';
