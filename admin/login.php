<?php
require_once dirname(__DIR__) . '/includes/functions.php';
if (is_admin()) {
    redirect_to('admin/index.php');
}
$error = '';
if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = array();
}
$_SESSION['login_attempts'] = array_values(array_filter($_SESSION['login_attempts'], function ($time) {
    return $time > time() - 900;
}));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (count($_SESSION['login_attempts']) >= 5) {
        $error = 'Terlalu banyak percobaan. Coba kembali dalam 15 menit.';
    } else {
        $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $password = isset($_POST['password']) ? $_POST['password'] : '';
        $statement = db()->prepare('SELECT id, name, password_hash FROM admins WHERE email = ? LIMIT 1');
        $statement->execute(array($email));
        $admin = $statement->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            unset($_SESSION['login_attempts']);
            redirect_to('admin/index.php');
        }
        $_SESSION['login_attempts'][] = time();
        $error = 'Email atau kata sandi tidak sesuai.';
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Masuk — NEWSORA Admin</title><link rel="stylesheet" href="<?php echo e(app_url('assets/css/admin.css')); ?>"></head>
<body class="login-page"><main class="login-card"><a class="login-brand" href="<?php echo e(app_url('index.php')); ?>">NEWS<span>ORA</span></a><h1>Selamat datang</h1><p>Masuk untuk mengelola portal berita NEWSORA.</p>
<?php if (isset($_GET['keluar'])): ?><div class="admin-alert">Anda telah keluar dari dashboard.</div><?php endif; ?>
<?php if ($error !== ''): ?><div class="admin-alert error"><?php echo e($error); ?></div><?php endif; ?>
<form method="post" action="<?php echo e(app_url('admin/login.php')); ?>"><?php echo csrf_field(); ?>
<div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required autocomplete="username"></div>
<div class="field"><label for="password">Kata sandi</label><div class="password-field"><input id="password" type="password" name="password" required autocomplete="current-password"><button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-open><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-closed><path d="m3 3 18 18"/><path d="M10.6 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4.1-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button></div></div>
<button class="admin-button" type="submit">Masuk dashboard</button></form>
<p style="margin:18px 0 0;text-align:center"><a href="<?php echo e(app_url('index.php')); ?>">← Kembali ke NEWSORA</a></p></main><script src="<?php echo e(app_url('assets/js/app.js')); ?>" defer></script></body></html>
