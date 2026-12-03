<?php
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();
$stories = db()->query('SELECT n.id, n.title, n.status, n.views, n.is_headline, n.is_popular, n.published_at, c.name AS category_name
    FROM news n JOIN categories c ON c.id = n.category_id ORDER BY n.updated_at DESC LIMIT 150')->fetchAll();
$adminPage = 'Kelola berita';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-title"><div><h1>Kelola berita</h1><p>Atur publikasi, headline, dan berita populer.</p></div><a class="admin-button" href="<?php echo e(app_url('admin/news-form.php')); ?>">+ Berita baru</a></div>
<section class="admin-panel"><div class="table-wrap"><table><thead><tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Pembaca</th><th>Penanda</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($stories as $story): ?><tr><td><strong><?php echo e($story['title']); ?></strong><span style="color:#758293"><?php echo e(format_date($story['published_at'])); ?></span></td><td><?php echo e($story['category_name']); ?></td><td><span class="status <?php echo $story['status'] === 'draft' ? 'draft' : ''; ?>"><?php echo e($story['status'] === 'published' ? 'Terbit' : 'Draft'); ?></span></td><td><?php echo number_format((int) $story['views']); ?></td><td><?php echo $story['is_headline'] ? 'Headline ' : ''; ?><?php echo $story['is_popular'] ? 'Populer' : ''; ?></td><td><div class="inline-actions"><a class="link-button" href="<?php echo e(app_url('admin/news-form.php?id=' . $story['id'])); ?>">Edit</a><form method="post" action="<?php echo e(app_url('admin/news-delete.php')); ?>" onsubmit="return confirm('Hapus berita ini?')"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $story['id']; ?>"><button class="link-button delete" type="submit">Hapus</button></form></div></td></tr><?php endforeach; ?>
<?php if (!$stories): ?><tr><td colspan="6">Belum ada berita. Mulai dengan menambahkan berita baru.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
