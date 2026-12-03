CREATE DATABASE IF NOT EXISTS newsora
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE newsora;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS visitors;
DROP TABLE IF EXISTS news_view_stats;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS news;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS admins;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE admins (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) DEFAULT NULL,
    google_sub VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_google_sub (google_sub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    sort_order SMALLINT NOT NULL DEFAULT 50,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    UNIQUE KEY uq_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(250) NOT NULL,
    slug VARCHAR(280) NOT NULL,
    summary VARCHAR(700) NOT NULL,
    body LONGTEXT NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    image_url TEXT DEFAULT NULL,
    source_name VARCHAR(150) NOT NULL,
    source_url VARCHAR(700) DEFAULT NULL,
    status ENUM('draft','published') NOT NULL DEFAULT 'draft',
    is_headline TINYINT(1) NOT NULL DEFAULT 0,
    is_popular TINYINT(1) NOT NULL DEFAULT 0,
    views INT UNSIGNED NOT NULL DEFAULT 0,
    published_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_news_slug (slug),
    UNIQUE KEY uq_news_source_url (source_url),
    KEY idx_news_status_date (status, published_at),
    KEY idx_news_category_date (category_id, published_at),
    KEY idx_news_popular (is_popular, views),
    CONSTRAINT fk_news_category FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news_view_stats (
    news_id INT UNSIGNED NOT NULL,
    viewed_on DATE NOT NULL,
    views INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (news_id, viewed_on),
    KEY idx_news_view_stats_date (viewed_on, news_id),
    CONSTRAINT fk_news_view_stats_news FOREIGN KEY (news_id) REFERENCES news (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE visitors (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    visitor_hash CHAR(64) NOT NULL,
    visited_on DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_visitor_per_day (visitor_hash, visited_on),
    KEY idx_visitors_date (visited_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (id, name, slug, sort_order) VALUES
(1, 'Nasional', 'nasional', 1),
(2, 'Politik', 'politik', 2),
(3, 'Ekonomi', 'ekonomi', 3),
(4, 'Olahraga', 'olahraga', 4),
(5, 'Teknologi', 'teknologi', 5),
(6, 'Otomotif', 'otomotif', 6),
(7, 'Pendidikan', 'pendidikan', 7),
(8, 'Hiburan', 'hiburan', 8),
(9, 'Internasional', 'internasional', 9),
(10, 'Pariwisata', 'pariwisata', 10);

-- Headlines and short summaries below were checked against ANTARA's live RSS feed on 3 December 2026.
-- They link to the original reports; article text is not copied. Stock photos use the Unsplash image service.
INSERT INTO news
(category_id, title, slug, summary, body, image_url, source_name, source_url, status, is_headline, is_popular, views, published_at)
VALUES
(2, 'KPK panggil satu ASN dan 9 swasta pada pengembangan kasus Ponorogo',
 'kpk-panggil-asn-swasta-kasus-ponorogo',
 'ANTARA melaporkan pemanggilan satu aparatur sipil negara dan sembilan pihak swasta dalam pengembangan perkara di Ponorogo.',
 'KPK memanggil satu aparatur sipil negara dan sembilan pihak swasta dalam pengembangan kasus di Ponorogo. Informasi ini diringkas dari laporan ANTARA; perkembangan dan konteks lengkap tersedia pada tautan sumber.',
 'https://images.unsplash.com/photo-1529107386315-e1a2ed48a620?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895791/kpk-panggil-satu-asn-dan-9-swasta-pada-pengembangan-kasus-ponorogo', 'published', 0, 0, 0, '2026-12-03 13:08:59'),
(1, 'Komnas: Penganiayaan berujung tewas di Malang bukan kenakalan remaja',
 'komnas-penganiayaan-malang-bukan-kenakalan-remaja',
 'Komnas Perempuan menyoroti kasus penganiayaan terhadap seorang siswi di Malang dan mengingatkan agar kekerasan tidak dipandang sebagai kenakalan biasa.',
 'ANTARA mengutip penegasan Komnas Perempuan bahwa penganiayaan yang berujung kematian di Malang tidak semestinya disebut kenakalan remaja. Baca laporan lengkap dan konteks kasus dari sumber asli.',
 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895787/komnas-penganiayaan-berujung-tewas-di-malang-bukan-kenakalan-remaja', 'published', 1, 0, 0, '2026-12-03 13:06:39'),
(1, 'Tim gabungan evakuasi warga terdampak banjir di Kampar Riau',
 'evakuasi-warga-terdampak-banjir-kampar-riau',
 'Tim gabungan dari kepolisian dan BPBD mengevakuasi warga yang terdampak banjir di Kabupaten Kampar, Riau.',
 'Tim gabungan melakukan evakuasi warga terdampak banjir di Kampar, Riau. Ringkasan ini mengikuti keterangan ANTARA; perkembangan penanganan dan informasi wilayah terdampak dapat dibaca pada laporan sumber.',
 'https://images.unsplash.com/photo-1547683905-f686c993aae5?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895783/tim-gabungan-evakuasi-warga-terdampak-banjir-di-kampar-riau', 'published', 0, 0, 0, '2026-12-03 13:04:28'),
(9, 'Perkuat pertahanan, Jepang kerahkan rudal jarak jauh ke Hokkaido',
 'jepang-kerahkan-rudal-jarak-jauh-hokkaido',
 'ANTARA melaporkan rencana Jepang mengerahkan rudal jarak jauh ke pangkalan Pasukan Bela Diri Darat di Hokkaido.',
 'Jepang berencana mengerahkan rudal jarak jauh ke pangkalan Pasukan Bela Diri Darat di Hokkaido. Laporan ANTARA memuat perkembangan kebijakan pertahanan tersebut; rujuk sumber asli untuk rincian lebih lanjut.',
 'https://images.unsplash.com/photo-1517976487492-5750f3195933?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895779/perkuat-pertahanan-jepang-kerahkan-rudal-jarak-jauh-ke-hokkaido', 'published', 0, 0, 0, '2026-12-03 13:03:44'),
(6, 'Mau beli motor listrik bekas? Periksa 8 hal ini sebelum deal',
 'tips-membeli-motor-listrik-bekas',
 'ANTARA membagikan panduan pemeriksaan dasar bagi calon pembeli motor listrik bekas sebelum menyepakati transaksi.',
 'Membeli motor listrik bekas dapat menjadi pilihan bagi konsumen yang mempertimbangkan kendaraan ramah lingkungan. ANTARA merangkum delapan hal yang perlu diperiksa sebelum transaksi; simak daftar lengkapnya di sumber asli.',
 'https://images.unsplash.com/photo-1558981806-ec527fa84c39?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://otomotif.antaranews.com/berita/5895775/mau-beli-motor-listrik-bekas-periksa-8-hal-ini-sebelum-deal', 'published', 0, 0, 0, '2026-12-03 13:02:06'),
(3, 'Prabowo targetkan armada Garuda Indonesia 123 pesawat pada Juni 2027',
 'target-armada-garuda-indonesia-123-pesawat-2027',
 'Presiden menyampaikan target penambahan armada Garuda Indonesia hingga 123 pesawat pada Juni 2027.',
 'Presiden Prabowo menyampaikan target armada Garuda Indonesia mencapai 123 pesawat pada Juni 2027. ANTARA melaporkan pernyataan itu dalam forum di Bali; tautan sumber memuat konteks selengkapnya.',
 'https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895771/prabowo-targetkan-armada-garuda-indonesia-123-pesawat-pada-juni-2027', 'published', 0, 0, 0, '2026-12-03 13:01:57'),
(3, 'BSI-Sunyi Cafe tingkatkan kemandirian ekonomi penyandang disabilitas',
 'bsi-sunyi-cafe-kemandirian-ekonomi-disabilitas',
 'Kolaborasi BSI dan Sunyi Cafe diarahkan untuk mendukung pemberdayaan serta kemandirian ekonomi penyandang disabilitas.',
 'ANTARA melaporkan kolaborasi BSI dan Sunyi Cafe dalam mendorong kemandirian ekonomi penyandang disabilitas. Uraian program dan pihak yang terlibat tersedia pada laporan asli.',
 'https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895767/bsi-sunyi-cafe-tingkatkan-kemandirian-ekonomi-penyandang-disabilitas', 'published', 0, 0, 0, '2026-12-03 13:01:10'),
(8, 'Rio Clappy rangkum fase kehidupan lewat Tutur Hayat',
 'rio-clappy-tutur-hayat',
 'Penyanyi dan penulis lagu Rio Clappy merilis album Tutur Hayat yang berisi sepuluh lagu.',
 'Album Tutur Hayat menjadi rilisan terbaru Rio Clappy. ANTARA menyebut album tersebut berisi sepuluh lagu yang menelusuri berbagai fase kehidupan; informasi lebih lanjut ada di sumber.',
 'https://images.unsplash.com/photo-1516280440614-37939bbacd81?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895763/rio-clappy-rangkum-fase-kehidupan-lewat-tutur-hayat', 'published', 0, 0, 0, '2026-12-03 12:59:58'),
(2, 'Prabowo: Jadi Presiden dua tahun rasanya seperti 20 tahun',
 'prabowo-jadi-presiden-dua-tahun',
 'Presiden Prabowo menyampaikan kelakar mengenai pengalamannya memimpin Indonesia selama dua tahun.',
 'Dalam sambutan di New Asia Forum, Presiden Prabowo berkelakar bahwa dua tahun memimpin terasa seperti 20 tahun. Pernyataan tersebut diberitakan ANTARA dari acara di Nusa Dua, Bali.',
 'https://images.unsplash.com/photo-1541876788-2221e585da7f?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895759/prabowo-jadi-presiden-dua-tahun-rasanya-seperti-20-tahun', 'published', 0, 0, 0, '2026-12-03 12:59:06'),
(4, 'Tekuk Atletico 2-1, Flick puji penampilan luar biasa Barcelona',
 'barcelona-tekuk-atletico-2-1',
 'Barcelona mengalahkan Atletico Madrid dengan skor 2-1 dan mendapat pujian dari pelatih Hansi Flick.',
 'Barcelona meraih kemenangan 2-1 atas Atletico Madrid. ANTARA melaporkan Hansi Flick memuji penampilan timnya setelah pertandingan; laporan sumber memuat jalannya laga.',
 'https://images.unsplash.com/photo-1522778119026-d647f0596c20?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895755/tekuk-atletico-2-1-flick-puji-penampilan-luar-biasa-barcelona', 'published', 0, 0, 0, '2026-12-03 12:57:05'),
(10, 'Presiden Prabowo Subianto hadiri New Asia Forum di Nusa Dua Bali',
 'prabowo-hadiri-new-asia-forum-bali',
 'New Asia Forum 2026 berlangsung di Nusa Dua, Bali, dan dihadiri Presiden Prabowo Subianto.',
 'ANTARA melaporkan kehadiran Presiden Prabowo di New Asia Forum 2026 di Nusa Dua, Kabupaten Badung. Informasi agenda dan kegiatan forum tersedia pada tautan berita asli.',
 'https://images.unsplash.com/photo-1537996194471-e657df975ab4?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/foto/5895751/presiden-prabowo-subianto-hadiri-new-asia-forum-di-nusa-dua-bali', 'published', 0, 0, 0, '2026-12-03 12:56:47'),
(1, 'Waktu terbaik meminum kopi untuk tambah energi tubuh',
 'waktu-terbaik-minum-kopi',
 'ANTARA mengulas waktu minum kopi yang kerap dipertimbangkan untuk membantu menjaga energi sepanjang hari.',
 'Waktu meminum kopi dapat menjadi pertimbangan bagi orang yang ingin menjaga energi. ANTARA merangkum penjelasan dan panduan terkait topik ini; perhatikan informasi lengkap dari sumber.',
 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895747/waktu-terbaik-meminum-kopi-untuk-tambah-energi-tubuh', 'published', 0, 0, 0, '2026-12-03 12:56:16'),
(3, 'Pelni: 79 ribu penumpang manfaatkan diskon tiket 30 persen di Nataru',
 'pelni-79-ribu-penumpang-diskon-nataru',
 'Pelni mencatat 79 ribu penumpang memanfaatkan diskon tiket 30 persen untuk periode Natal dan Tahun Baru.',
 'Sebanyak 79 ribu penumpang tercatat memanfaatkan diskon tiket Pelni sebesar 30 persen pada periode Natal dan Tahun Baru. Rincian program dan data perjalanan diberitakan ANTARA.',
 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895743/pelni-79-ribu-penumpang-manfaatkan-diskon-tiket-30-persen-di-nataru', 'published', 0, 0, 0, '2026-12-03 12:53:31'),
(7, 'Mau lolos SKD CPNS? Terapkan 8 tips belajar ini',
 'tips-belajar-skd-cpns',
 'ANTARA menyajikan delapan saran belajar untuk peserta yang mempersiapkan diri menghadapi Seleksi Kompetensi Dasar CPNS.',
 'Peserta Seleksi Kompetensi Dasar CPNS dapat mempertimbangkan sejumlah strategi belajar. ANTARA membagikan delapan tips persiapan; rincian tiap saran dapat dibaca melalui tautan artikel asli.',
 'https://images.unsplash.com/photo-1434030216411-0b793f4b4173?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895739/mau-lolos-skd-cpns-terapkan-8-tips-belajar-ini', 'published', 0, 0, 0, '2026-12-03 12:51:14'),
(3, 'Mirae Asset proyeksikan BI-Rate jadi 6,50 persen pada 2027',
 'mirae-asset-proyeksi-bi-rate-2027',
 'Mirae Asset menyampaikan proyeksi BI-Rate sebesar 6,50 persen untuk 2027.',
 'Mirae Asset menyampaikan proyeksi BI-Rate 6,50 persen pada 2027. Angka ini merupakan proyeksi lembaga yang dikutip ANTARA, bukan keputusan suku bunga; sumber asli memuat penjelasan lengkap.',
 'https://images.unsplash.com/photo-1611974789855-9c2a0a7236a3?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895731/mirae-asset-proyeksikan-bi-rate-jadi-650-persen-pada-2027', 'published', 0, 0, 0, '2026-12-03 12:48:23'),
(4, 'Ditahan Brentford, Arteta soroti tumpulnya lini serang Arsenal',
 'arsenal-ditahan-brentford-arteta',
 'Arsenal ditahan Brentford dan Mikel Arteta menyoroti efektivitas lini serang timnya.',
 'Hasil imbang melawan Brentford menjadi perhatian pelatih Arsenal, Mikel Arteta, yang menilai penyelesaian serangan tim belum maksimal. ANTARA mengulas komentarnya setelah pertandingan.',
 'https://images.unsplash.com/photo-1517466787929-bc90951d0974?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895727/ditahan-brentford-arteta-soroti-tumpulnya-lini-serang-arsenal', 'published', 0, 0, 0, '2026-12-03 12:47:22'),
(2, 'Prabowo: Orang Indonesia tetap bisa tersenyum meski hidup susah',
 'prabowo-orang-indonesia-tetap-tersenyum',
 'Presiden Prabowo menyampaikan pandangannya mengenai daya lenting masyarakat Indonesia dalam forum di Bali.',
 'Dalam kegiatan New Asia Forum, Presiden Prabowo menyampaikan bahwa masyarakat Indonesia tetap dapat tersenyum meski menghadapi kesulitan hidup. ANTARA melaporkan pernyataan tersebut dari acara di Bali.',
 'https://images.unsplash.com/photo-1544229243-4b15a300766e?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895723/prabowo-orang-indonesia-tetap-bisa-tersenyum-meski-hidup-susah', 'published', 0, 0, 0, '2026-12-03 12:45:59'),
(8, 'Produser Agak Laen ungkap riset dukung film diterima penonton',
 'produser-agak-laen-riset-film',
 'Produser film Agak Laen membahas riset yang dilakukan untuk memahami penonton.',
 'Produser Agak Laen mengungkap peran riset dalam mendukung penerimaan film oleh penonton. ANTARA merangkum pandangan di balik proses produksi; simak wawancara dan konteks lengkap pada tautan sumber.',
 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895719/produser-agak-laen-ungkap-riset-dukung-film-diterima-penonton', 'published', 0, 0, 0, '2026-12-03 12:44:28'),
(7, 'Pram dukung usulan beasiswa pendidikan spesialis perinatologi',
 'pram-dukung-beasiswa-spesialis-perinatologi',
 'Gubernur DKI Jakarta Pramono Anung mendukung usulan beasiswa pendidikan spesialis perinatologi.',
 'ANTARA melaporkan dukungan Pramono Anung terhadap usulan beasiswa pendidikan spesialis perinatologi. Tautan sumber memuat rincian usulan dan keterangan terkait program beasiswa.',
 'https://images.unsplash.com/photo-1576091160399-112ba8d25d1d?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895715/pram-dukung-usulan-beasiswa-pendidikan-spesialis-perinatologi', 'published', 0, 0, 0, '2026-12-03 12:43:07'),
(5, 'Kemenhub catat permohonan pengoperasian drone meningkat 1.603 persen',
 'kemenhub-permohonan-pengoperasian-drone-meningkat',
 'Kementerian Perhubungan mencatat peningkatan permohonan pengoperasian drone sebesar 1.603 persen.',
 'Permohonan pengoperasian drone yang tercatat di Kementerian Perhubungan meningkat 1.603 persen. ANTARA melaporkan data tersebut; rincian periode, jumlah permohonan, dan kebijakan dapat dibaca di sumber asli.',
 'https://images.unsplash.com/photo-1473968512647-3e447244af8f?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895707/kemenhub-catat-permohonan-pengoperasian-drone-meningkat-1603-persen', 'published', 0, 0, 0, '2026-12-03 12:39:51'),
(9, 'Permohonan perlindungan polisi Harry-Meghan di Inggris ditolak',
 'perlindungan-polisi-harry-meghan-inggris-ditolak',
 'Permohonan terkait perlindungan kepolisian bagi Harry dan Meghan di Inggris diberitakan ditolak.',
 'ANTARA melaporkan penolakan permohonan perlindungan polisi bagi Harry dan Meghan di Inggris. Baca laporan sumber untuk mengetahui latar permohonan dan penjelasan otoritas terkait.',
 'https://images.unsplash.com/photo-1513635269975-59663e0ac1ad?auto=format&fit=crop&w=1200&q=80',
 'ANTARA News', 'https://www.antaranews.com/berita/5895691/permohonan-perlindungan-polisi-harry-meghan-di-inggris-ditolak', 'published', 0, 0, 0, '2026-12-03 12:34:21');
