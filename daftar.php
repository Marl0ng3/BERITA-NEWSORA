<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) {
    redirect_to('akun.php');
}
$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nameInput = isset($_POST['name']) && is_string($_POST['name']) ? $_POST['name'] : '';
    $emailInput = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';
    $name = trim($nameInput);
    $email = strtolower(trim($emailInput));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirmation = isset($_POST['password_confirmation']) && is_string($_POST['password_confirmation']) ?
        $_POST['password_confirmation'] : '';
    $nameLength = function_exists('mb_strlen') ? mb_strlen($name, 'UTF-8') : strlen($name);
    if ($nameLength < 2 || $nameLength > 100) {
        $errors[] = 'Nama harus terdiri dari 2 sampai 100 karakter.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Kata sandi harus memiliki minimal 10 karakter.';
    }
    if ($password !== $confirmation) {
        $errors[] = 'Konfirmasi kata sandi belum sama.';
    }
    if (!$errors) {
        try {
            $statement = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $statement->execute(array($name, $email, password_hash($password, PASSWORD_DEFAULT)));
            login_user(array('id' => db()->lastInsertId(), 'name' => $name, 'email' => $email));
            redirect_to('akun.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'Email tersebut sudah terdaftar. Silakan masuk atau gunakan email lain.';
            } else {
                error_log('NEWSORA user registration failed: ' . $exception->getMessage());
                $errors[] = 'Pendaftaran belum dapat diproses. Silakan coba kembali.';
            }
        }
    }
}
$googleEnabled = GOOGLE_CLIENT_ID !== '' && GOOGLE_CLIENT_SECRET !== '';
$pageTitle = 'Daftar Akun NEWSORA';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-area">
    <div class="auth-card">
        <div class="auth-mark" aria-hidden="true">N</div>
        <p class="eyebrow">GABUNG BERSAMA NEWSORA</p>
        <h1>Buat akun pembaca</h1>
        <p class="auth-subtitle">Daftar dengan email atau pilih akun Google. Akun bersifat opsional untuk membaca berita.</p>
        <?php foreach ($errors as $error): ?><div class="auth-notice auth-error"><?php echo e($error); ?></div><?php endforeach; ?>
        <form class="auth-form" method="post" action="<?php echo e(app_url('daftar.php')); ?>">
            <?php echo csrf_field(); ?>
            <label for="name">Nama</label>
            <input id="name" type="text" name="name" required minlength="2" maxlength="100" autocomplete="name" value="<?php echo e(isset($_POST['name']) ? $_POST['name'] : ''); ?>">
            <label for="email">Email</label>
            <input id="email" type="email" name="email" required maxlength="190" autocomplete="email" value="<?php echo e(isset($_POST['email']) ? $_POST['email'] : ''); ?>">
            <label for="password">Kata sandi <span>minimal 10 karakter</span></label>
            <div class="password-field">
                <input id="password" type="password" name="password" required minlength="10" autocomplete="new-password">
                <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-open><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-closed><path d="m3 3 18 18"/><path d="M10.6 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4.1-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            <label for="password_confirmation">Ulangi kata sandi</label>
            <div class="password-field">
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="10" autocomplete="new-password">
                <button class="password-toggle" type="button" data-password-toggle aria-controls="password_confirmation" aria-label="Tampilkan kata sandi" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-open><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-closed><path d="m3 3 18 18"/><path d="M10.6 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4.1-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                </button>
            </div>
            <button class="button auth-submit" type="submit">Buat akun</button>
        </form>
        <div class="auth-divider"><span>atau daftar dengan</span></div>
        <?php if ($googleEnabled): ?>
            <a class="google-button" href="<?php echo e(app_url('auth/google.php')); ?>"><span class="google-g" aria-hidden="true">G</span> Daftar dengan Google</a>
        <?php else: ?>
            <button class="google-button google-disabled" type="button" disabled><span class="google-g" aria-hidden="true">G</span> Google belum dikonfigurasi</button>
            <p class="auth-help">Login Google dapat diaktifkan dengan OAuth Client ID dan Secret pada konfigurasi server.</p>
        <?php endif; ?>
        <p class="auth-switch">Sudah punya akun? <a href="<?php echo e(app_url('masuk.php')); ?>">Masuk</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
