<?php
$adminPage = isset($adminPage) ? $adminPage : 'Dashboard';
?>
<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo e($adminPage); ?> — NEWSORA Admin</title><link rel="stylesheet" href="<?php echo e(app_url('assets/css/admin.css')); ?>"></head>
<body>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="<?php echo e(app_url('admin/index.php')); ?>"><b>N</b><span>NEWSORA</span></a>
        <nav>
            <div class="sidebar-label">Menu utama</div>
            <a href="<?php echo e(app_url('admin/index.php')); ?>"><span>Ikhtisar</span></a>
            <a href="<?php echo e(app_url('admin/news.php')); ?>"><span>Kelola berita</span></a>
            <a href="<?php echo e(app_url('admin/news-form.php')); ?>"><span>Tulis berita</span></a>
            <a href="<?php echo e(app_url('admin/categories.php')); ?>"><span>Kategori</span></a>
            <a href="<?php echo e(app_url('admin/import-rss.php')); ?>"><span>Impor RSS</span></a>
            <div class="sidebar-label">Situs</div>
            <a href="<?php echo e(app_url('index.php')); ?>"><span>Lihat website</span></a>
            <a href="<?php echo e(app_url('admin/logout.php')); ?>"><span>Keluar</span></a>
        </nav>
    </aside>
    <div class="admin-main">
        <header class="admin-top"><strong><?php echo e($adminPage); ?></strong><span>Halo, <?php echo e(isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin'); ?></span></header>
        <main class="admin-content">
            <?php if (!empty($_SESSION['admin_notice'])): ?><div class="admin-alert"><?php echo e($_SESSION['admin_notice']); unset($_SESSION['admin_notice']); ?></div><?php endif; ?>
