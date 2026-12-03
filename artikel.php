<?php
require_once __DIR__ . '/includes/functions.php';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$story = news_by_id($id, true);
if (!$story) {
    http_response_code(404);
    $pageTitle = 'Berita tidak ditemukan';
    require __DIR__ . '/includes/header.php';
    echo '<div class="wrap empty-state">Berita tidak ditemukan atau belum dipublikasikan. <a class="text-link" href="' . e(app_url('berita.php')) . '">Kembali ke berita</a></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$viewToken = start_news_view_tracking($id);
$relatedQuery = db()->prepare("SELECT id, title, slug, published_at FROM news
    WHERE category_id = ? AND status = 'published' AND id <> ? ORDER BY published_at DESC LIMIT 4");
$relatedQuery->execute(array($story['category_id'], $id));
$related = $relatedQuery->fetchAll();
$pageTitle = $story['title'];
$shareUrl = 'https://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost') . app_url('artikel.php?id=' . $id);
require __DIR__ . '/includes/header.php';
?>
<div class="wrap article-layout">
    <article data-news-view-tracker
        data-view-token="<?php echo e($viewToken); ?>"
        data-csrf-token="<?php echo e(csrf_token()); ?>"
        data-endpoint="<?php echo e(app_url('track-view.php')); ?>">
        <header class="article-head">
            <a class="category-tag" href="<?php echo e(app_url('berita.php?kategori=' . urlencode($story['category_slug']))); ?>"><?php echo e($story['category_name']); ?></a>
            <h1><?php echo e($story['title']); ?></h1>
            <p class="article-summary"><?php echo e($story['summary']); ?></p>
            <div class="meta">Oleh <strong><?php echo e($story['source_name']); ?></strong><span>·</span><?php echo e(format_date($story['published_at'])); ?><span>·</span><span data-news-view-count><?php echo number_format((int) $story['views']); ?></span> pembaca</div>
        </header>
        <img class="article-image" src="<?php echo e(image_url($story)); ?>" alt="">
        <div class="article-body"><?php echo nl2br(e($story['body'])); ?></div>
        <?php if ($story['source_url'] && valid_http_url($story['source_url'])): ?><div class="article-source">Sumber berita: <strong><?php echo e($story['source_name']); ?></strong>. Baca informasi selengkapnya di <a class="text-link" href="<?php echo e($story['source_url']); ?>" target="_blank" rel="noopener noreferrer">artikel asli &nearr;</a>.</div><?php endif; ?>
        <div class="share-row"><a href="https://wa.me/?text=<?php echo rawurlencode($story['title'] . ' ' . $shareUrl); ?>" target="_blank" rel="noopener noreferrer">Bagikan WhatsApp</a><a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo rawurlencode($shareUrl); ?>" target="_blank" rel="noopener noreferrer">Bagikan Facebook</a><a href="https://twitter.com/intent/tweet?url=<?php echo rawurlencode($shareUrl); ?>&text=<?php echo rawurlencode($story['title']); ?>" target="_blank" rel="noopener noreferrer">Bagikan X</a></div>
    </article>
    <aside class="article-aside"><p class="eyebrow">Jelajahi topik</p><h2>Berita Terkait</h2>
        <?php foreach ($related as $item): ?><a class="article-related" href="<?php echo e(app_url('artikel.php?id=' . $item['id'])); ?>"><?php echo e($item['title']); ?><span class="meta"><?php echo e(format_date($item['published_at'])); ?></span></a><?php endforeach; ?>
        <?php if (!$related): ?><p class="meta">Belum ada berita terkait.</p><?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
