<?php
require_once __DIR__ . '/includes/functions.php';
require_user();
$user = current_user();
$pageTitle = 'Akun Pembaca';
require __DIR__ . '/includes/header.php';
?>
<section class="auth-area account-area">
    <div class="account-card">
        <div class="account-avatar" aria-hidden="true"><?php echo e(function_exists('mb_substr') ? mb_strtoupper(mb_substr($user['name'], 0, 1, 'UTF-8'), 'UTF-8') : strtoupper(substr($user['name'], 0, 1))); ?></div>
        <p class="eyebrow">AKUN PEMBACA</p>
        <h1>Halo, <?php echo e($user['name']); ?></h1>
        <p class="account-email"><?php echo e($user['email']); ?></p>
        <p class="account-description">Akun Anda aktif. Anda bisa terus menjelajahi NEWSORA atau keluar dari akun kapan saja.</p>
        <a class="button" href="<?php echo e(app_url('berita.php')); ?>">Jelajahi berita <span aria-hidden="true">&rarr;</span></a>
        <form method="post" action="<?php echo e(app_url('keluar.php')); ?>" class="account-logout">
            <?php echo csrf_field(); ?>
            <button class="button-secondary" type="submit">Keluar dari akun</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
