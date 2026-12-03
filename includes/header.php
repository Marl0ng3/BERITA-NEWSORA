<?php
$pageTitle = isset($pageTitle) ? $pageTitle : 'Berita Terkini, Informasi Tanpa Batas';
$navCategories = categories();
$currentUser = current_user();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#10233f">
    <meta name="description" content="NEWSORA menyajikan berita terkini Indonesia dan dunia, terkurasi dengan ringkas dan terpercaya.">
    <title><?php echo e($pageTitle); ?> | NEWSORA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(app_url('assets/css/style.css')); ?>">
</head>
<body>
<header class="site-header">
    <div class="header-top wrap">
        <a class="brand" href="<?php echo e(app_url('index.php')); ?>" aria-label="NEWSORA beranda">
            <span class="brand-mark">N</span><span>NEWS<span class="brand-accent">ORA</span><small>BERITA TERKINI, INFORMASI TANPA BATAS</small></span>
        </a>
        <form class="search-form header-search" action="<?php echo e(app_url('berita.php')); ?>" method="get">
            <label class="sr-only" for="header-q">Cari berita</label>
            <input id="header-q" type="search" name="q" placeholder="Cari berita..." value="<?php echo e(isset($_GET['q']) ? $_GET['q'] : ''); ?>">
            <button type="submit" aria-label="Cari"><span class="search-icon"></span></button>
        </form>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav"><span></span><span></span><span></span><b class="sr-only">Buka menu</b></button>
    </div>
    <nav class="main-nav" id="primary-nav" aria-label="Navigasi utama">
        <div class="wrap nav-inner">
            <a href="<?php echo e(app_url('index.php')); ?>">Beranda</a>
            <?php foreach ($navCategories as $navCategory): ?>
                <a href="<?php echo e(app_url('berita.php?kategori=' . urlencode($navCategory['slug']))); ?>"><?php echo e($navCategory['name']); ?></a>
            <?php endforeach; ?>
            <?php if ($currentUser): ?>
                <a class="nav-account" href="<?php echo e(app_url('akun.php')); ?>">Akun saya</a>
            <?php else: ?>
                <a class="nav-account" href="<?php echo e(app_url('masuk.php')); ?>">Masuk</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main>
