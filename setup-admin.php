<?php
require_once __DIR__ . '/includes/functions.php';
$totalAdmins = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
$errors = array();
if ($totalAdmins > 0) {
    $pageTitle = 'Admin NEWSORA';
    require __DIR__ . '/includes/header.php';
    echo '<div class="wrap empty-state">Akun admin sudah tersedia. <a class="text-link" href="' . e(app_url('admin/login.php')) . '">Masuk ke dashboard &rarr;</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Masukkan alamat email yang valid.';
    }
    if (strlen($password) < 10) {
        $errors[] = 'Kata sandi harus memiliki minimal 10 karakter.';
    }
    if (!$errors && (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
        $insert = db()->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)');
        try {
            $insert->execute(array($name, $email, password_hash($password, PASSWORD_DEFAULT)));
            $_SESSION['admin_id'] = db()->lastInsertId();
            $_SESSION['admin_name'] = $name;
            session_regenerate_id(true);
            redirect_to('admin/index.php');
        } catch (PDOException $exception) {
            $errors[] = 'Email sudah digunakan atau akun gagal dibuat.';
        }
    } elseif (!$errors) {
        $errors[] = 'Akun admin sudah dibuat di sesi lain. Silakan masuk.';
    }
}
$pageTitle = 'Buat Admin NEWSORA';
require __DIR__ . '/includes/header.php';
?>
<section class="wrap page-intro">
    <p class="eyebrow">PENYIAPAN AWAL</p><h1>Buat akun administrator</h1>
    <p>Form ini hanya tersedia sebelum akun admin pertama dibuat. Setelah berhasil, gunakan halaman masuk dashboard.</p>
    <?php foreach ($errors as $error): ?><div class="notice notice-error"><?php echo e($error); ?></div><?php endforeach; ?>
    <form class="admin-panel" method="post" style="max-width:560px;margin-top:24px">
        <?php echo csrf_field(); ?>
        <div class="field"><label for="name">Nama admin</label><input id="name" name="name" required maxlength="100" value="<?php echo e(isset($_POST['name']) ? $_POST['name'] : ''); ?>"></div>
        <div class="field" style="margin-top:14px"><label for="email">Email</label><input id="email" type="email" name="email" required maxlength="190" value="<?php echo e(isset($_POST['email']) ? $_POST['email'] : ''); ?>"></div>
        <div class="field" style="margin-top:14px"><label for="password">Kata sandi (minimal 10 karakter)</label><div class="password-field"><input id="password" type="password" name="password" required minlength="10" autocomplete="new-password"><button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-open><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 19 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" data-eye-closed><path d="m3 3 18 18"/><path d="M10.6 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7a10 10 0 0 0 4.1-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg></button></div></div>
        <button class="button" type="submit" style="margin-top:18px">Buat akun admin</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
