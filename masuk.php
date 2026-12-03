<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) {
    redirect_to('akun.php');
}
$errors = array();
$notice = '';
if (isset($_SESSION['auth_error'])) {
    $notice = $_SESSION['auth_error'];
    $noticeClass = 'auth-notice auth-error';
    unset($_SESSION['auth_error'], $_SESSION['auth_notice']);
} elseif (isset($_SESSION['auth_notice'])) {
    $notice = $_SESSION['auth_notice'];
    $noticeClass = 'auth-notice';
    unset($_SESSION['auth_notice']);
}
if (!isset($_SESSION['user_login_attempts'])) {
    $_SESSION['user_login_attempts'] = array();
}
$_SESSION['user_login_attempts'] = array_values(array_filter($_SESSION['user_login_attempts'], function ($time) {
    return $time > time() - 900;
}));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (count($_SESSION['user_login_attempts']) >= 5) {
        $errors[] = 'Terlalu banyak percobaan masuk. Coba kembali dalam 15 menit.';
    } else {
        $emailInput = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';
        $email = strtolower(trim($emailInput));
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $statement = db()->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ? LIMIT 1');
        $statement->execute(array($email));
        $user = $statement->fetch();
        if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
            login_user($user);
            redirect_to('akun.php');
        }
        $_SESSION['user_login_attempts'][] = time();
        $errors[] = 'Email atau kata sandi tidak sesuai.';
    }
}
$googleEnabled = GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
$pageTitle = 'Masuk ke NEWSORA';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-area">
    <div class="auth-card">
        <div class="auth-mark" aria-hidden="true">N</div>
        <p class="eyebrow">AKUN PEMBACA NEWSORA</p>
        <h1>Senang melihat Anda kembali</h1>
        <p class="auth-subtitle">Masuk untuk mengakses akun Anda. Membaca berita tetap bebas tanpa akun.</p>
        <?php if ($notice !== ''): ?><div class="<?php echo e($noticeClass); ?>"><?php echo e($notice); ?></div><?php endif; ?>
        <?php foreach ($errors as $error): ?><div class="auth-notice auth-error"><?php echo e($error); ?></div><?php endforeach; ?>
        <form class="auth-form" method="post" action="<?php echo e(app_url('masuk.php')); ?>">
            <?php echo csrf_field(); ?>
            <label for="email">Email</label>
            <input id="email" type="email" name="email" required maxlength="190" autocomplete="email" value="<?php echo e(isset($_POST['email']) ? $_POST['email'] : ''); ?>">
            <label for="password">Kata sandi</label>
            <div class="password-field">
                <input id="password" type="password" name="password" required autocomplete="current-password">
                <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-open><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-closed><path d="m3 3 18 18"/><path d="M10.6 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4.1-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            <button class="button auth-submit" type="submit">Masuk</button>
        </form>
        <div class="auth-divider"><span>atau lanjutkan dengan</span></div>
        <?php if ($googleEnabled): ?>
            <a class="google-button" href="<?php echo e(app_url('auth/google.php')); ?>"><span class="google-g" aria-hidden="true">G</span> Lanjutkan dengan Google</a>
        <?php else: ?>
            <button class="google-button google-disabled" type="button" disabled><span class="google-g" aria-hidden="true">G</span> Google belum dikonfigurasi</button>
            <p class="auth-help">Login Google dapat diaktifkan dengan OAuth Client ID dan Secret pada konfigurasi server.</p>
        <?php endif; ?>
        <p class="auth-switch">Belum punya akun? <a href="<?php echo e(app_url('daftar.php')); ?>">Daftar di sini</a></p>
        <a class="auth-guest" href="<?php echo e(app_url('index.php')); ?>">Lanjutkan membaca sebagai tamu</a>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
