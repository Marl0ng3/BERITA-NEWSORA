<?php
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();
$stats = array(
    'Semua berita' => (int) db()->query('SELECT COUNT(*) FROM news')->fetchColumn(),
    'Dipublikasikan' => (int) db()->query("SELECT COUNT(*) FROM news WHERE status = 'published'")->fetchColumn(),
    'Kategori' => (int) db()->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'Pembaca' => (int) db()->query('SELECT COALESCE(SUM(views), 0) FROM news')->fetchColumn()
);
$recent = db()->query('SELECT n.id, n.title, n.status, n.published_at, c.name AS category_name FROM news n JOIN categories c ON c.id = n.category_id ORDER BY n.updated_at DESC LIMIT 8')->fetchAll();
$visitorCount = (int) db()->query('SELECT COUNT(*) FROM visitors')->fetchColumn();
$categoryStats = db()->query('SELECT c.name, COUNT(n.id) AS story_count FROM categories c
    LEFT JOIN news n ON n.category_id = c.id GROUP BY c.id ORDER BY c.sort_order, c.name')->fetchAll();
$periods = array(
    'mingguan' => array('label' => 'Mingguan', 'days' => 7, 'range' => '7 hari terakhir'),
    'bulanan' => array('label' => 'Bulanan', 'days' => 30, 'range' => '30 hari terakhir'),
    'tahunan' => array('label' => 'Tahunan', 'days' => 365, 'range' => '12 bulan terakhir')
);
$selectedPeriod = isset($_GET['periode']) && is_string($_GET['periode']) &&
    isset($periods[$_GET['periode']]) ? $_GET['periode'] : 'mingguan';
$periodStart = date('Y-m-d', strtotime('-' . ($periods[$selectedPeriod]['days'] - 1) . ' days'));
$periodEnd = date('Y-m-d');
$analyticsQuery = db()->prepare('SELECT n.id, n.title, c.name AS category_name,
        SUM(v.views) AS period_views
    FROM news_view_stats v
    JOIN news n ON n.id = v.news_id
    JOIN categories c ON c.id = n.category_id
    WHERE n.status = ? AND v.viewed_on BETWEEN ? AND ?
    GROUP BY n.id, n.title, c.name, n.views, n.published_at
    ORDER BY period_views DESC, n.views DESC, n.published_at DESC
    LIMIT 10');
$analyticsQuery->execute(array('published', $periodStart, $periodEnd));
$topStories = $analyticsQuery->fetchAll();
$topViews = $topStories ? (int) $topStories[0]['period_views'] : 0;
$adminPage = 'Ringkasan dashboard';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-title"><div><h1>Ikhtisar</h1><p>Pantau kinerja dan kabar terbaru NEWSORA.</p></div><a class="admin-button" href="<?php echo e(app_url('admin/news-form.php')); ?>">+ Tulis berita</a></div>
<div class="stats-grid"><?php foreach ($stats as $label => $value): ?><div class="stat-card"><span><?php echo e($label); ?></span><strong><?php echo number_format($value); ?></strong></div><?php endforeach; ?></div>
<div class="admin-panel"><h2>Ringkasan pembaca</h2><p style="margin:0;color:#758293">Pengunjung unik yang tercatat: <strong><?php echo number_format($visitorCount); ?></strong>. Pencatatan baru dilakukan setelah membaca berita setidaknya 7 detik; data historis tetap dipertahankan.</p></div>
<section class="admin-panel analytics-panel">
    <div class="analytics-heading">
        <div><h2>Berita paling banyak dikunjungi</h2><p>Periode: <?php echo e($periods[$selectedPeriod]['range']); ?> hingga hari ini</p></div>
        <nav class="analytics-filters" aria-label="Periode analitik">
            <?php foreach ($periods as $periodKey => $period): ?>
                <a class="analytics-filter<?php echo $selectedPeriod === $periodKey ? ' is-active' : ''; ?>"
                    href="<?php echo e(app_url('admin/index.php?periode=' . $periodKey)); ?>"
                    <?php echo $selectedPeriod === $periodKey ? 'aria-current="page"' : ''; ?>>
                    <?php echo e($period['label']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <p class="analytics-note">Kunjungan baru dihitung setelah berita terbuka setidaknya 7 detik dalam tab yang terlihat. Data total pembaca sebelumnya tetap tersimpan.</p>
    <?php if ($topStories): ?>
        <div class="table-wrap"><table class="analytics-table"><thead><tr><th>Rank</th><th>Berita</th><th>Kategori</th><th>Kunjungan pada periode ini</th></tr></thead><tbody>
            <?php foreach ($topStories as $index => $story): ?>
                <?php $periodViews = (int) $story['period_views']; $barWidth = $topViews > 0 ? max(4, (int) round($periodViews / $topViews * 100)) : 0; ?>
                <tr>
                    <td><span class="analytics-rank"><?php echo $index + 1; ?></span></td>
                    <td><strong><?php echo e($story['title']); ?></strong></td>
                    <td><?php echo e($story['category_name']); ?></td>
                    <td><div class="analytics-count"><strong><?php echo number_format($periodViews); ?></strong><span>kunjungan</span></div><div class="analytics-bar" aria-hidden="true"><span style="width:<?php echo $barWidth; ?>%"></span></div></td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div>
    <?php else: ?>
        <div class="analytics-empty"><strong>Belum ada data kunjungan untuk periode ini.</strong><span>Data akan muncul setelah pembaca berada di halaman berita setidaknya 7 detik.</span></div>
    <?php endif; ?>
</section>
<section class="admin-panel"><h2>Berita per kategori</h2><div class="table-wrap"><table><thead><tr><th>Kategori</th><th>Jumlah berita</th></tr></thead><tbody><?php foreach ($categoryStats as $category): ?><tr><td><?php echo e($category['name']); ?></td><td><?php echo (int) $category['story_count']; ?></td></tr><?php endforeach; ?></tbody></table></div></section>
<section class="admin-panel"><h2>Berita terakhir diperbarui</h2><div class="table-wrap"><table><thead><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Terbit</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($recent as $story): ?><tr><td><strong><?php echo e($story['title']); ?></strong></td><td><?php echo e($story['category_name']); ?></td><td><span class="status <?php echo $story['status'] === 'draft' ? 'draft' : ''; ?>"><?php echo e($story['status'] === 'published' ? 'Terbit' : 'Draft'); ?></span></td><td><?php echo e(format_date($story['published_at'])); ?></td><td><a class="link-button" href="<?php echo e(app_url('admin/news-form.php?id=' . $story['id'])); ?>">Edit</a></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
