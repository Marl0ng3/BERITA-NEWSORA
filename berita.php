<?php
require_once __DIR__ . '/includes/functions.php';
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$categorySlug = isset($_GET['kategori']) ? trim($_GET['kategori']) : '';
$sort = isset($_GET['urut']) && $_GET['urut'] === 'populer' ? 'populer' : 'terbaru';
$page = isset($_GET['halaman']) ? max(1, (int) $_GET['halaman']) : 1;
$perPage = 9;
$category = null;
if ($categorySlug !== '') {
    $categoryQuery = db()->prepare('SELECT id, name, slug FROM categories WHERE slug = ?');
    $categoryQuery->execute(array($categorySlug));
    $category = $categoryQuery->fetch();
    if (!$category) {
        http_response_code(404);
    }
}
$where = array("n.status = 'published'");
$params = array();
if ($query !== '') {
    $where[] = '(n.title LIKE ? OR n.summary LIKE ? OR n.body LIKE ?)';
    $term = '%' . $query . '%';
    $params = array($term, $term, $term);
}
if ($category) {
    $where[] = 'n.category_id = ?';
    $params[] = $category['id'];
}
$whereSql = implode(' AND ', $where);
$count = db()->prepare('SELECT COUNT(*) FROM news n WHERE ' . $whereSql);
$count->execute($params);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page = min($page, $pages);
$order = $sort === 'populer' ? 'n.views DESC, n.published_at DESC' : 'n.published_at DESC';
$statement = db()->prepare('SELECT n.*, c.name AS category_name, c.slug AS category_slug
    FROM news n JOIN categories c ON c.id = n.category_id WHERE ' . $whereSql . '
    ORDER BY ' . $order . ' LIMIT ? OFFSET ?');
$index = 1;
foreach ($params as $param) {
    $statement->bindValue($index++, $param, PDO::PARAM_STR);
}
$statement->bindValue($index++, $perPage, PDO::PARAM_INT);
$statement->bindValue($index, ($page - 1) * $perPage, PDO::PARAM_INT);
$statement->execute();
$stories = $statement->fetchAll();
$pageTitle = $category ? $category['name'] : ($query !== '' ? 'Hasil pencarian' : 'Semua Berita');
require __DIR__ . '/includes/header.php';
?>
<section class="wrap page-intro">
    <p class="eyebrow">NEWSORA • INFORMASI TERKINI</p>
    <h1><?php echo e($pageTitle); ?></h1>
    <p><?php echo $query !== '' ? 'Hasil pencarian untuk “' . e($query) . '”' : 'Temukan kabar pilihan dari berbagai kategori.'; ?> <span class="meta"><?php echo number_format($total); ?> berita</span></p>
</section>
<section class="wrap">
    <form class="filter-bar" action="<?php echo e(app_url('berita.php')); ?>" method="get">
        <input type="search" name="q" value="<?php echo e($query); ?>" placeholder="Cari judul atau kata kunci..." aria-label="Kata kunci">
        <select name="kategori" aria-label="Filter kategori"><option value="">Semua kategori</option><?php foreach (categories() as $item): ?><option value="<?php echo e($item['slug']); ?>" <?php echo $categorySlug === $item['slug'] ? 'selected' : ''; ?>><?php echo e($item['name']); ?></option><?php endforeach; ?></select>
        <select name="urut" aria-label="Urutkan berita"><option value="terbaru" <?php echo $sort === 'terbaru' ? 'selected' : ''; ?>>Terbaru</option><option value="populer" <?php echo $sort === 'populer' ? 'selected' : ''; ?>>Terpopuler</option></select>
        <button class="button" type="submit">Terapkan</button>
    </form>
    <div class="news-grid">
        <?php foreach ($stories as $story): ?>
        <article class="news-card"><a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><img src="<?php echo e(image_url($story)); ?>" alt="" loading="lazy"></a><div class="card-body"><div class="category-row"><span class="category-tag"><?php echo e($story['category_name']); ?></span><span class="meta"><?php echo e(format_date($story['published_at'])); ?></span></div><h3><a href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>"><?php echo e($story['title']); ?></a></h3><p><?php echo e(excerpt($story['summary'], 125)); ?></p><a class="text-link" href="<?php echo e(app_url('artikel.php?id=' . $story['id'])); ?>">Baca selengkapnya &rarr;</a></div></article>
        <?php endforeach; ?>
        <?php if (!$stories): ?><div class="empty-state">Tidak ada berita yang cocok. Coba kata kunci atau kategori lain.</div><?php endif; ?>
    </div>
    <?php if ($pages > 1): ?><nav class="pagination" aria-label="Navigasi halaman">
        <?php for ($number = 1; $number <= $pages; $number++): $params = $_GET; $params['halaman'] = $number; ?>
            <?php if ($number === $page): ?><span class="active"><?php echo $number; ?></span><?php else: ?><a href="<?php echo e(app_url('berita.php?' . http_build_query($params))); ?>"><?php echo $number; ?></a><?php endif; ?>
        <?php endfor; ?>
    </nav><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
