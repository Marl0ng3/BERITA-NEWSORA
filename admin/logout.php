<?php
require_once dirname(__DIR__) . '/includes/functions.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    redirect_to('admin/login.php?keluar=1');
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Keluar — NEWSORA</title><link rel="stylesheet" href="<?php echo e(app_url('assets/css/admin.css')); ?>"></head><body class="login-page"><main class="login-card"><h1>Keluar dari dashboard?</h1><p>Sesi admin akan diakhiri di perangkat ini.</p><form method="post"><?php echo csrf_field(); ?><button class="admin-button" type="submit">Ya, keluar</button></form><p style="margin-top:15px"><a href="<?php echo e(app_url('admin/index.php')); ?>">Batal</a></p></main></body></html>
