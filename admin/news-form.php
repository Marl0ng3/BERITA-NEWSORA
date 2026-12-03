<?php
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();
$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$story = $id ? news_by_id($id, false) : false;
if ($id && !$story) {
    http_response_code(404);
    exit('Berita tidak ditemukan.');
}
$errors = array();
$values = $story ? $story : array(
    'title' => '', 'summary' => '', 'body' => '', 'category_id' => '',
    'source_name' => 'NEWSORA', 'source_url' => '', 'status' => 'draft',
    'is_headline' => 0, 'is_popular' => 0, 'image_path' => '', 'image_url' => ''
);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $values['title'] = trim(isset($_POST['title']) ? $_POST['title'] : '');
    $values['summary'] = trim(isset($_POST['summary']) ? $_POST['summary'] : '');
    $values['body'] = trim(isset($_POST['body']) ? $_POST['body'] : '');
    $values['category_id'] = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
    $values['source_name'] = trim(isset($_POST['source_name']) ? $_POST['source_name'] : '');
    $values['source_url'] = trim(isset($_POST['source_url']) ? $_POST['source_url'] : '');
    $values['status'] = isset($_POST['status']) && $_POST['status'] === 'published' ? 'published' : 'draft';
    $values['is_headline'] = isset($_POST['is_headline']) ? 1 : 0;
    $values['is_popular'] = isset($_POST['is_popular']) ? 1 : 0;
    if ($values['title'] === '' || strlen($values['title']) > 250) {
        $errors[] = 'Judul wajib diisi dan maksimal 250 karakter.';
    }
    if ($values['summary'] === '' || strlen($values['summary']) > 700) {
        $errors[] = 'Ringkasan wajib diisi dan maksimal 700 karakter.';
    }
    if ($values['body'] === '') {
        $errors[] = 'Isi artikel wajib diisi.';
    }
    $categoryCheck = db()->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
    $categoryCheck->execute(array($values['category_id']));
    if (!$categoryCheck->fetchColumn()) {
        $errors[] = 'Pilih kategori yang tersedia.';
    }
    if ($values['source_name'] === '' || strlen($values['source_name']) > 150) {
        $errors[] = 'Nama sumber wajib diisi (maksimal 150 karakter).';
    }
    if (!valid_http_url($values['source_url'])) {
        $errors[] = 'Tautan sumber wajib berupa URL HTTP atau HTTPS yang valid.';
    }
    if (!$errors) {
        $newImage = null;
        try {
            $newImage = news_image_upload('image');
            $imagePath = $newImage !== null ? $newImage : $values['image_path'];
            $imageUrl = $newImage !== null ? null : $values['image_url'];
            $slug = slugify($values['title']);
            if ($slug === '') {
                throw new RuntimeException('Judul tidak dapat digunakan sebagai alamat berita.');
            }
            if ($id) {
                $duplicate = db()->prepare('SELECT id FROM news WHERE slug = ? AND id <> ?');
                $duplicate->execute(array($slug, $id));
            } else {
                $duplicate = db()->prepare('SELECT id FROM news WHERE slug = ?');
                $duplicate->execute(array($slug));
            }
            if ($duplicate->fetch()) {
                $slug .= '-' . date('YmdHis');
            }
            db()->beginTransaction();
            if ($values['is_headline']) {
                db()->exec('UPDATE news SET is_headline = 0');
            }
            if ($id) {
                $sql = 'UPDATE news SET title = ?, slug = ?, summary = ?, body = ?, category_id = ?,
                    image_path = ?, image_url = ?, source_name = ?, source_url = ?, status = ?,
                    is_headline = ?, is_popular = ?, updated_at = NOW(),
                    published_at = IF(? = "published" AND published_at IS NULL, NOW(), published_at)
                    WHERE id = ?';
                db()->prepare($sql)->execute(array(
                    $values['title'], $slug, $values['summary'], $values['body'], $values['category_id'],
                    $imagePath, $imageUrl, $values['source_name'], $values['source_url'], $values['status'],
                    $values['is_headline'], $values['is_popular'], $values['status'], $id
                ));
            } else {
                db()->prepare('INSERT INTO news
                    (title, slug, summary, body, category_id, image_path, image_url, source_name, source_url, status, is_headline, is_popular, published_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, IF(? = "published", NOW(), NULL))')->execute(array(
                    $values['title'], $slug, $values['summary'], $values['body'], $values['category_id'],
                    $imagePath, $imageUrl, $values['source_name'], $values['source_url'], $values['status'],
                    $values['is_headline'], $values['is_popular'], $values['status']
                ));
            }
            db()->commit();
            if ($newImage !== null && !empty($values['image_path'])) {
                remove_uploaded_image($values['image_path']);
            }
            $_SESSION['admin_notice'] = 'Berita berhasil disimpan.';
            redirect_to('admin/news.php');
        } catch (Exception $exception) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            if ($newImage !== null) {
                remove_uploaded_image($newImage);
            }
            $errors[] = $exception instanceof RuntimeException ? $exception->getMessage() : 'Berita gagal disimpan. Periksa tautan sumber dan coba kembali.';
        }
    }
}
$allCategories = categories();
$adminPage = $id ? 'Edit berita' : 'Tulis berita';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-title"><div><h1><?php echo $id ? 'Edit berita' : 'Tulis berita'; ?></h1><p>Lengkapi informasi, cantumkan sumber, lalu tentukan status publikasi.</p></div><a class="admin-button secondary" href="<?php echo e(app_url('admin/news.php')); ?>">Kembali</a></div>
<?php foreach ($errors as $error): ?><div class="admin-alert error"><?php echo e($error); ?></div><?php endforeach; ?>
<form class="admin-panel" method="post" enctype="multipart/form-data">
    <?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $id; ?>">
    <div class="form-grid">
        <div class="field full"><label for="title">Judul berita</label><input id="title" name="title" required maxlength="250" value="<?php echo e($values['title']); ?>"></div>
        <div class="field full"><label for="summary">Ringkasan</label><textarea id="summary" name="summary" required maxlength="700" style="min-height:84px"><?php echo e($values['summary']); ?></textarea><small>Gunakan ringkasan singkat yang ditulis ulang, bukan salinan utuh dari sumber.</small></div>
        <div class="field full"><label for="body">Isi artikel</label><textarea id="body" name="body" required style="min-height:220px"><?php echo e($values['body']); ?></textarea><small>Teks akan ditampilkan sebagai teks biasa; HTML tidak dijalankan.</small></div>
        <div class="field"><label for="category">Kategori</label><select id="category" name="category_id" required><option value="">Pilih kategori</option><?php foreach ($allCategories as $category): ?><option value="<?php echo (int) $category['id']; ?>" <?php echo (int) $values['category_id'] === (int) $category['id'] ? 'selected' : ''; ?>><?php echo e($category['name']); ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="source_name">Penulis atau sumber berita</label><input id="source_name" name="source_name" required maxlength="150" value="<?php echo e($values['source_name']); ?>"></div>
        <div class="field full"><label for="source_url">Tautan sumber asli</label><input id="source_url" type="url" name="source_url" required maxlength="700" value="<?php echo e($values['source_url']); ?>" placeholder="https://..."></div>
        <div class="field full"><label for="image">Gambar berita</label><?php if (!empty($values['image_path']) || !empty($values['image_url'])): ?><img src="<?php echo e(image_url($values)); ?>" alt="" style="width:180px;height:110px;object-fit:cover;border-radius:6px"><?php endif; ?><input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"><small>JPG, PNG, atau WEBP; maksimal 5 MB. Gambar opsional.</small></div>
        <div class="field"><label for="status">Status publikasi</label><select id="status" name="status"><option value="draft" <?php echo $values['status'] === 'draft' ? 'selected' : ''; ?>>Draft</option><option value="published" <?php echo $values['status'] === 'published' ? 'selected' : ''; ?>>Publikasikan</option></select></div>
        <div class="field"><label>Penempatan</label><div class="check-row"><label><input type="checkbox" name="is_headline" value="1" <?php echo $values['is_headline'] ? 'checked' : ''; ?>> Jadikan headline</label><label><input type="checkbox" name="is_popular" value="1" <?php echo $values['is_popular'] ? 'checked' : ''; ?>> Tandai populer</label></div></div>
    </div>
    <button class="admin-button" type="submit" style="margin-top:22px">Simpan berita</button>
</form>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
