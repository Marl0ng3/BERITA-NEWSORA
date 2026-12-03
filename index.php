<?php
require_once __DIR__ . '/includes/functions.php';

$headlineStories = db()->query("SELECT n.*, c.name AS category_name, c.slug AS category_slug
    FROM news n JOIN categories c ON c.id = n.category_id
    WHERE n.status = 'published'
    ORDER BY n.is_headline DESC, n.published_at DESC LIMIT 5")->fetchAll();
$headline = isset($headlineStories[0]) ? $headlineStories[0] : null;
$headlineIds = array();
foreach ($headlineStories as $headlineStory) {
    $headlineIds[] = (int) $headlineStory['id'];
}
$headlineExclusion = $headlineIds ? ' AND n.id NOT IN (' . implode(',', $headlineIds) . ')' : '';
$latest = db()->query("SELECT n.*, c.name AS category_name, c.slug AS category_slug
    FROM news n JOIN categories c ON c.id = n.category_id
    WHERE n.status = 'published'" . $headlineExclusion . "
    ORDER BY n.published_at DESC LIMIT 6")->fetchAll();
$sideStories = array_slice($latest, 0, 3);
$popular = db()->query("SELECT n.*, c.name AS category_name FROM news n
    JOIN categories c ON c.id = n.category_id WHERE n.status = 'published'
    ORDER BY n.is_popular DESC, n.views DESC, n.published_at DESC LIMIT 5")->fetchAll();
$categoryHighlights = array();
foreach (categories() as $category) {
    $statement = db()->prepare("SELECT id, title, slug, summary, image_path, image_url, published_at, views
        FROM news WHERE category_id = ? AND status = 'published' ORDER BY published_at DESC LIMIT 3");
    $statement->execute(array($category['id']));
    $stories = $statement->fetchAll();
    if ($stories) {
        $categoryHighlights[] = array('category' => $category, 'stories' => $stories);
    }
}
$pageTitle = 'Berita Terkini, Informasi Tanpa Batas';
require __DIR__ . '/includes/header.php';
?>
<div class="wrap">
    <?php if ($latest): ?>
    <div class="ticker" aria-label="Breaking news">
        <span class="ticker-label"><span class="ticker-dot"></span>&nbsp; BREAKING NEWS</span>
        <a href="<?php echo e(app_url('artikel.php?id=' . $latest[0]['id'])); ?>"><?php echo e($latest[0]['title']); ?></a>
        <a class="text-link" href="<?php echo e(app_url('berita.php')); ?>">Semua berita &rarr;</a>
    </div>
    <?php endif; ?>
    <?php if ($headline): ?>
    <section class="hero" aria-label="Berita utama">
        <section class="hero-main headline-carousel" data-carousel data-interval="3000" role="region" aria-roledescription="carousel" aria-label="Headline pilihan">
            <div class="carousel-track">
                <?php foreach ($headlineStories as $slideIndex => $story): ?>
                <a class="carousel-slide<?php echo $slideIndex === 0 ? ' is-active' : ''; ?>" href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>" role="group" aria-roledescription="slide" aria-label="<?php echo (int) ($slideIndex + 1); ?> dari <?php echo count($headlineStories); ?>" aria-hidden="<?php echo $slideIndex === 0 ? 'false' : 'true'; ?>" tabindex="<?php echo $slideIndex === 0 ? '0' : '-1'; ?>">
                    <img src="<?php echo e(image_url($story)); ?>" alt="" <?php echo $slideIndex === 0 ? 'fetchpriority="high"' : 'loading="lazy"'; ?>>
                    <div class="hero-copy">
                        <span class="category-tag category-tag-light"><?php echo e($story['category_name']); ?></span>
                        <h1><?php echo e($story['title']); ?></h1>
                        <p><?php echo e(excerpt($story['summary'], 155)); ?></p>
                        <div class="meta"><?php echo e($story['source_name']); ?><span>·</span><?php echo e(format_date($story['published_at'])); ?></div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php if (count($headlineStories) > 1): ?>
            <div class="carousel-controls" role="group" aria-label="Navigasi headline">
                <button class="carousel-arrow" type="button" data-carousel-previous aria-label="Headline sebelumnya">&lsaquo;</button>
                <div class="carousel-dots">
                    <?php foreach ($headlineStories as $slideIndex => $story): ?>
                    <button class="carousel-dot<?php echo $slideIndex === 0 ? ' is-active' : ''; ?>" type="button" data-carousel-go="<?php echo (int) $slideIndex; ?>" aria-label="Tampilkan headline <?php echo (int) ($slideIndex + 1); ?>" aria-pressed="<?php echo $slideIndex === 0 ? 'true' : 'false'; ?>"></button>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-arrow" type="button" data-carousel-next aria-label="Headline berikutnya">&rsaquo;</button>
            </div>
            <?php endif; ?>
        </section>
        <div class="hero-side">
            <?php foreach ($sideStories as $story): ?>
            <article class="side-story">
                <a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><img src="<?php echo e(image_url($story)); ?>" alt="" loading="lazy"></a>
                <div><span class="eyebrow"><?php echo e($story['category_name']); ?></span><h3><a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><?php echo e($story['title']); ?></a></h3><div class="meta"><?php echo e(format_date($story['published_at'])); ?></div></div>
            </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
<section class="section">
    <div class="wrap">
        <div class="section-heading"><div><p class="eyebrow">Jangan lewatkan</p><h2>Berita Terbaru</h2></div><a class="text-link" href="<?php echo e(app_url('berita.php')); ?>">Lihat semua &rarr;</a></div>
        <div class="news-grid">
            <?php foreach ($latest as $story): ?>
            <article class="news-card">
                <a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><img src="<?php echo e(image_url($story)); ?>" alt="" loading="lazy"></a>
                <div class="card-body">
                    <div class="category-row"><span class="category-tag"><?php echo e($story['category_name']); ?></span><span class="meta"><?php echo e(format_date($story['published_at'])); ?></span></div>
                    <h3><a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><?php echo e($story['title']); ?></a></h3>
                    <p><?php echo e(excerpt($story['summary'], 115)); ?></p>
                    <a class="text-link" href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>">Baca selengkapnya &rarr;</a>
                </div>
            </article>
            <?php endforeach; ?>
            <?php if (!$latest): ?><div class="empty-state">Belum ada berita untuk ditampilkan.</div><?php endif; ?>
        </div>
    </div>
</section>
<section class="section section-muted">
    <div class="wrap popular-layout">
        <div>
            <div class="section-heading"><div><p class="eyebrow">Pilihan pembaca</p><h2>Berita Populer</h2></div><a class="text-link" href="<?php echo e(app_url('berita.php?urut=populer')); ?>">Selengkapnya &rarr;</a></div>
            <ol class="popular-list">
                <?php foreach ($popular as $index => $story): ?>
                <li><span class="rank"><?php echo e(str_pad($index + 1, 2, '0', STR_PAD_LEFT)); ?></span><div><h3><a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><?php echo e($story['title']); ?></a></h3><p><?php echo e($story['category_name']); ?> &nbsp;·&nbsp; <?php echo number_format((int) $story['views']); ?> pembaca</p></div></li>
                <?php endforeach; ?>
            </ol>
        </div>
        <aside class="newsletter"><p class="eyebrow">Tetap terhubung</p><h3>Berita pilihan, setiap hari.</h3><p>Ikuti kanal sosial NEWSORA untuk kabar terbaru dari berbagai kategori.</p><a href="https://www.instagram.com/aryanto.dhamar_/" target="_blank" rel="noopener noreferrer">Ikuti NEWSORA &rarr;</a></aside>
    </div>
</section>
<?php foreach ($categoryHighlights as $group): ?>
<section class="section category-section">
    <div class="wrap">
        <div class="section-heading"><div><p class="eyebrow">Dari berbagai sudut</p><h2><?php echo e($group['category']['name']); ?></h2></div><a class="text-link" href="<?php echo e(app_url('berita.php?kategori=' . urlencode($group['category']['slug']))); ?>">Lihat semua &rarr;</a></div>
        <div class="news-grid">
            <?php foreach ($group['stories'] as $story): ?>
            <article class="news-card"><a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><img src="<?php echo e(image_url($story)); ?>" alt="" loading="lazy"></a><div class="card-body"><div class="meta"><?php echo e(format_date($story['published_at'])); ?></div><h3><a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><?php echo e($story['title']); ?></a></h3><p><?php echo e(excerpt($story['summary'], 110)); ?></p></div></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endforeach; ?>
<div class="wrap category-strip" aria-label="Jelajahi kategori">
    <?php foreach (categories() as $category): ?><a class="category-pill" href="<?php echo e(app_url('berita.php?kategori=' . urlencode($category['slug']))); ?>"><?php echo e($category['name']); ?> &rarr;</a><?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
