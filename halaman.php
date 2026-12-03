<?php
require_once __DIR__ . '/includes/functions.php';
$slug = isset($_GET['slug']) ? $_GET['slug'] : '';
$pages = array(
    'tentang-kami' => array(
        'Tentang NEWSORA',
        'Menyajikan kabar Indonesia dan dunia dengan jernih, relevan, dan mudah diikuti.',
        'RUANG REDAKSI DIGITAL'
    ),
    'kontak' => array(
        'Mari terhubung dengan kami',
        'Punya pertanyaan, koreksi, atau ide cerita? Kami senang mendengar langsung dari pembaca.',
        'KAMI SIAP MENDENGAR'
    ),
    'kebijakan-privasi' => array(
        'Privasi Anda, perhatian kami',
        'Informasi tentang data yang digunakan NEWSORA dan cara kami menjaga pengalaman membaca Anda.',
        'PRIVASI & PERLINDUNGAN DATA'
    )
);
if (!isset($pages[$slug])) {
    http_response_code(404);
    $slug = 'tentang-kami';
}
$pageTitle = $pages[$slug][0];
require __DIR__ . '/includes/header.php';
?>
<section class="info-page">
    <div class="info-shell wrap">
        <article class="info-card">
            <header class="info-hero">
                <span class="info-monogram" aria-hidden="true"><span>N</span> NEWSORA</span>
                <p class="eyebrow"><?php echo e($pages[$slug][2]); ?></p>
                <h1><?php echo e($pages[$slug][0]); ?></h1>
                <p class="info-lead"><?php echo e($pages[$slug][1]); ?></p>
                <div class="info-promise"><span>●</span> Berita Terkini, Informasi Tanpa Batas.</div>
            </header>

            <?php if ($slug === 'tentang-kami'): ?>
            <div class="info-content">
                <div class="info-card-grid">
                    <section class="info-value">
                        <span class="info-number">01</span>
                        <h2>Jelas sumbernya</h2>
                        <p>Setiap ringkasan berita dilengkapi nama sumber dan tautan ke laporan asli agar pembaca dapat menelusuri konteksnya.</p>
                    </section>
                    <section class="info-value">
                        <span class="info-number">02</span>
                        <h2>Nyaman dibaca</h2>
                        <p>Informasi disusun ringkas dengan navigasi sederhana, supaya kabar penting mudah ditemukan di perangkat apa pun.</p>
                    </section>
                    <section class="info-value">
                        <span class="info-number">03</span>
                        <h2>Terbuka pada koreksi</h2>
                        <p>Masukan pembaca membantu kami menjaga ketelitian dan terus mengembangkan ruang informasi yang lebih baik.</p>
                    </section>
                </div>
                <div class="info-callout">
                    <div><span class="eyebrow">CERITA TERUS BERGERAK</span><h2>Temukan kabar yang penting untuk Anda.</h2></div>
                    <a class="button" href="<?php echo e(app_url('berita.php')); ?>">Jelajahi berita <span aria-hidden="true">&rarr;</span></a>
                </div>
            </div>

            <?php elseif ($slug === 'kontak'): ?>
            <div class="info-content">
                <div class="contact-grid">
                    <a class="contact-card contact-whatsapp" href="https://wa.me/6281287868594" target="_blank" rel="noopener noreferrer">
                        <span class="contact-icon" aria-hidden="true">wa</span>
                        <span class="contact-copy"><span>WHATSAPP</span><strong>0812-8786-8594</strong><small>Pertanyaan, koreksi, dan kerja sama</small></span>
                        <span class="contact-arrow" aria-hidden="true">&nearr;</span>
                    </a>
                    <a class="contact-card contact-instagram" href="https://www.instagram.com/aryanto.dhamar_/" target="_blank" rel="noopener noreferrer">
                        <span class="contact-icon" aria-hidden="true">ig</span>
                        <span class="contact-copy"><span>INSTAGRAM</span><strong>@aryanto.dhamar_</strong><small>Ikuti kabar dan cerita terbaru NEWSORA</small></span>
                        <span class="contact-arrow" aria-hidden="true">&nearr;</span>
                    </a>
                </div>
                <section class="contact-guidance">
                    <h2>Ada informasi untuk redaksi?</h2>
                    <p>Sertakan tautan atau detail pendukung agar tim kami dapat memahami pesan Anda dengan lebih cepat.</p>
                    <a class="button" href="https://wa.me/6281287868594" target="_blank" rel="noopener noreferrer">Kirim pesan <span aria-hidden="true">&rarr;</span></a>
                </section>
            </div>

            <?php else: ?>
            <div class="info-content privacy-content">
                <section class="privacy-item"><span>01</span><div><h2>Informasi yang tercatat</h2><p>Untuk statistik, NEWSORA menyimpan identitas pengunjung harian dalam bentuk hash, bukan alamat IP asli. Jika Anda membuat akun, nama dan email disimpan; akun Google juga menyimpan identitas akun Google. Situs menggunakan cookie sesi untuk menjaga sesi dan keamanan permintaan.</p></div></section>
                <section class="privacy-item"><span>02</span><div><h2>Penggunaan data</h2><p>Data statistik dipakai untuk memahami jumlah kunjungan secara umum. Pencarian berita tidak disimpan ke tabel database NEWSORA. Server web dapat mencatat permintaan sesuai konfigurasi log server.</p></div></section>
                <section class="privacy-item"><span>03</span><div><h2>Layanan pihak ketiga</h2><p>Jika Anda memilih masuk dengan Google, proses autentikasi dilakukan oleh Google dan kami menerima identitas profil yang diizinkan, seperti nama serta email. Font dan sebagian gambar juga dapat dimuat dari Google Fonts dan Unsplash. Tautan WhatsApp dan Instagram dibuka pada layanan masing-masing.</p></div></section>
                <section class="privacy-item"><span>04</span><div><h2>Penyimpanan dan keamanan</h2><p>Data statistik berada di basis data situs dan dapat dihapus melalui pemeliharaan database. Kata sandi admin disimpan dalam bentuk hash. Kami menerapkan pembatasan akses dashboard, validasi input, dan perlindungan sesi.</p></div></section>
                <section class="privacy-item"><span>05</span><div><h2>Pertanyaan atau permintaan</h2><p>Untuk menanyakan kebijakan privasi atau menyampaikan permintaan terkait informasi Anda, hubungi NEWSORA melalui WhatsApp.</p><a class="text-link" href="https://wa.me/6281287868594" target="_blank" rel="noopener noreferrer">Hubungi NEWSORA &rarr;</a></div></section>
            </div>
            <?php endif; ?>
        </article>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
