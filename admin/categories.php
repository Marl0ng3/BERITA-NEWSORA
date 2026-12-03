<?php
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();
$errors = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    try {
        if ($action === 'add' || $action === 'update') {
            $name = trim(isset($_POST['name']) ? $_POST['name'] : '');
            $slug = slugify(isset($_POST['slug']) && trim($_POST['slug']) !== '' ? $_POST['slug'] : $name);
            if ($name === '' || strlen($name) > 80 || $slug === '') {
                throw new RuntimeException('Nama kategori dan slug yang valid wajib diisi.');
            }
            if ($action === 'add') {
                db()->prepare('INSERT INTO categories (name, slug, sort_order) VALUES (?, ?, 50)')->execute(array($name, $slug));
            } else {
                db()->prepare('UPDATE categories SET name = ?, slug = ? WHERE id = ?')->execute(array($name, $slug, $id));
            }
            $_SESSION['admin_notice'] = 'Kategori berhasil disimpan.';
            redirect_to('admin/categories.php');
        } elseif ($action === 'delete') {
            $usage = db()->prepare('SELECT COUNT(*) FROM news WHERE category_id = ?');
            $usage->execute(array($id));
            if ($usage->fetchColumn()) {
                throw new RuntimeException('Kategori masih dipakai berita dan tidak dapat dihapus.');
            }
            db()->prepare('DELETE FROM categories WHERE id = ?')->execute(array($id));
            $_SESSION['admin_notice'] = 'Kategori berhasil dihapus.';
            redirect_to('admin/categories.php');
        }
    } catch (PDOException $exception) {
        $errors[] = 'Nama atau slug kategori sudah digunakan.';
    } catch (RuntimeException $exception) {
        $errors[] = $exception->getMessage();
    }
}
$allCategories = db()->query('SELECT c.id, c.name, c.slug, c.sort_order, COUNT(n.id) AS news_count
    FROM categories c LEFT JOIN news n ON n.category_id = c.id
    GROUP BY c.id ORDER BY c.sort_order, c.name')->fetchAll();
$adminPage = 'Kelola kategori';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-title"><div><h1>Kategori</h1><p>Kelola topik yang digunakan untuk mengelompokkan berita.</p></div></div>
<?php foreach ($errors as $error): ?><div class="admin-alert error"><?php echo e($error); ?></div><?php endforeach; ?>
<section class="admin-panel"><h2>Tambah kategori</h2><form method="post" class="form-grid"><?php echo csrf_field(); ?><input type="hidden" name="action" value="add"><div class="field"><label>Nama kategori</label><input name="name" required maxlength="80"></div><div class="field"><label>Slug (opsional)</label><input name="slug" maxlength="100" placeholder="dibuat-otomatis"></div><div class="field full"><button class="admin-button" type="submit">Tambah kategori</button></div></form></section>
<section class="admin-panel"><h2>Daftar kategori</h2><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Slug</th><th>Berita</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($allCategories as $category): ?><tr><td colspan="3"><form method="post" class="inline-actions"><?php echo csrf_field(); ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?php echo (int) $category['id']; ?>"><input aria-label="Nama kategori" name="name" value="<?php echo e($category['name']); ?>" required maxlength="80" style="min-width:135px;padding:7px;border:1px solid #dfe5eb;border-radius:5px"><input aria-label="Slug kategori" name="slug" value="<?php echo e($category['slug']); ?>" required maxlength="100" style="min-width:120px;padding:7px;border:1px solid #dfe5eb;border-radius:5px"><span><?php echo (int) $category['news_count']; ?> berita</span><button class="link-button" type="submit">Simpan</button></form></td><td><form method="post" onsubmit="return confirm('Hapus kategori ini?')"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $category['id']; ?>"><button class="link-button delete" type="submit">Hapus</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
