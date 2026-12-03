<?php
require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

function rss_category_id($title, $feedCategory)
{
    $title = strtolower($title);
    $rules = array(
        'otomotif' => '/motor|mobil|kendaraan|otomotif|spklu/',
        'olahraga' => '/olahraga|sepak bola|barcelona|arsenal|atletico|lakers|nba|pochettino/',
        'teknologi' => '/teknologi|digital|internet|drone|ai |kecerdasan buatan|gawai|aplikasi/',
        'ekonomi' => '/ekonomi|bisnis|rupiah|bank|ojk|bsi|pasar modal|bi-rate|garuda|pelni/',
        'pendidikan' => '/pendidikan|sekolah|mahasiswa|beasiswa|cpns|universitas/',
        'hiburan' => '/hiburan|film|musik|album|penyanyi|aktor|artis|produser/',
        'pariwisata' => '/wisata|pariwisata|bali|destinasi|hotel/',
        'politik' => '/presiden|prabowo|dpr|kpk|polri|menteri|uu |pemerintah|politik|reforma/',
        'internasional' => '/jepang|israel|palestina|inggris|amerika|dunia|luar negeri/'
    );
    foreach ($rules as $slug => $pattern) {
        if (preg_match($pattern, $title)) {
            $feedCategory = $slug;
            break;
        }
    }
    $statement = db()->prepare('SELECT id FROM categories WHERE slug = ?');
    $statement->execute(array($feedCategory));
    $id = $statement->fetchColumn();
    if (!$id) {
        $statement = db()->prepare('SELECT id FROM categories WHERE slug = ?');
        $statement->execute(array('nasional'));
        $id = $statement->fetchColumn();
    }
    return (int) $id;
}

$feeds = array(
    'ANTARA News' => array('url' => 'https://www.antaranews.com/rss/terkini.xml', 'category' => 'nasional'),
    'BBC News Indonesia' => array('url' => 'https://feeds.bbci.co.uk/indonesia/rss.xml', 'category' => 'internasional'),
    'CNN Indonesia' => array('url' => 'https://www.cnnindonesia.com/nasional/rss', 'category' => 'nasional')
);
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $added = 0;
    $skipped = 0;
    foreach ($feeds as $source => $feed) {
        $curl = curl_init($feed['url']);
        curl_setopt_array($curl, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_USERAGENT => 'NEWSORA-RSS/1.0 (+local news portal)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_MAXREDIRS => 0
        ));
        $xmlText = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpCode = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if ($xmlText === false || $httpCode < 200 || $httpCode >= 300) {
            $error .= $source . ': umpan tidak dapat diambil (' . ($curlError ? $curlError : 'HTTP ' . $httpCode) . '). ';
            continue;
        }
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlText, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        if (!$xml || !isset($xml->channel->item)) {
            $error .= $source . ': format RSS tidak valid. ';
            libxml_clear_errors();
            continue;
        }
        foreach ($xml->channel->item as $item) {
            $title = trim((string) $item->title);
            $url = trim((string) $item->link);
            $published = strtotime((string) $item->pubDate);
            $summary = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) $item->description, ENT_QUOTES, 'UTF-8'))));
            if ($title === '' || strlen($title) > 250 || !valid_http_url($url) || !$published || $summary === '') {
                $skipped++;
                continue;
            }
            $exists = db()->prepare('SELECT id FROM news WHERE source_url = ? LIMIT 1');
            $exists->execute(array($url));
            if ($exists->fetch()) {
                $skipped++;
                continue;
            }
            $slug = slugify($title);
            if ($slug === '') {
                $skipped++;
                continue;
            }
            $slugCheck = db()->prepare('SELECT id FROM news WHERE slug = ?');
            $slugCheck->execute(array($slug));
            if ($slugCheck->fetch()) {
                $slug .= '-' . substr(sha1($url), 0, 8);
            }
            $safeSummary = excerpt($summary, 450);
            $body = $safeSummary . "\n\nRingkasan ini berasal dari keterangan singkat RSS " . $source . ". Baca laporan lengkap melalui tautan sumber asli.";
            $insert = db()->prepare("INSERT INTO news
                (title, slug, summary, body, category_id, source_name, source_url, status, published_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'published', ?)");
            $insert->execute(array(
                $title, $slug, $safeSummary, $body,
                rss_category_id($title, $feed['category']), $source, $url, date('Y-m-d H:i:s', $published)
            ));
            $added++;
        }
        libxml_clear_errors();
    }
    if ($added > 0) {
        $_SESSION['admin_notice'] = $added . ' berita RSS berhasil ditambahkan. ' . $skipped . ' berita dilewati karena duplikat atau tidak valid.';
        redirect_to('admin/news.php');
    }
    if ($error === '') {
        $message = 'Tidak ada berita baru. Semua item yang tersedia sudah diimpor sebelumnya.';
    }
}
$adminPage = 'Impor berita RSS';
require dirname(__DIR__) . '/includes/admin-header.php';
?>
<div class="admin-title"><div><h1>Impor dari RSS</h1><p>Tambahkan ringkasan dan tautan berita dari umpan resmi sumber.</p></div></div>
<?php if ($error !== ''): ?><div class="admin-alert error"><?php echo e($error); ?></div><?php endif; ?>
<?php if ($message !== ''): ?><div class="admin-alert"><?php echo e($message); ?></div><?php endif; ?>
<section class="admin-panel"><h2>Sumber yang diizinkan</h2><p>Impor hanya mengambil judul, cuplikan RSS, tanggal terbit, dan tautan asli. Artikel penuh tidak disalin, dan gambar RSS tidak diambil.</p><ul><?php foreach ($feeds as $source => $feed): ?><li><strong><?php echo e($source); ?></strong> — <a class="link-button" href="<?php echo e($feed['url']); ?>" target="_blank" rel="noopener noreferrer">Lihat RSS</a></li><?php endforeach; ?></ul><p>Periksa ringkasan serta kategori hasil impor sebelum menjadikannya headline atau populer.</p><form method="post"><?php echo csrf_field(); ?><button class="admin-button" type="submit">Periksa dan impor berita baru</button></form></section>
<?php require dirname(__DIR__) . '/includes/admin-footer.php'; ?>
