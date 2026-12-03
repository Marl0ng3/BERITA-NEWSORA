# NEWSORA

Portal berita responsif berbasis PHP Native, MySQL/MariaDB, HTML, CSS, dan JavaScript. Kompatibel dengan PHP yang disertakan XAMPP.

## Menjalankan di XAMPP

1. Salin folder proyek ini ke `C:\xampp\htdocs\NEWSORA`.
2. Jalankan modul **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin/`, pilih **Import**, lalu impor `database.sql`. Berkas ini membuat database `newsora`, tabel, kategori, dan 21 ringkasan awal yang bersumber dari RSS berita ANTARA pada 3 Desember 2026.
4. Periksa `config/config.php`. Konfigurasi awal memakai `127.0.0.1`, database `newsora`, user `root`, dan kata sandi kosong sesuai instalasi XAMPP standar. Sesuaikan jika MySQL lokal memakai konfigurasi berbeda.
5. Buka `http://localhost/NEWSORA/`.
6. Buat akun administrator melalui `http://localhost/NEWSORA/setup-admin.php`. Halaman penyiapan terkunci otomatis setelah akun admin pertama berhasil dibuat.
7. Masuk ke `http://localhost/NEWSORA/admin/login.php` untuk mengelola berita, kategori, headline, dan impor RSS.

Jika project diletakkan di subfolder lain dalam document root, alamat dasar ditentukan otomatis.

## Akun pembaca dan login Google

- Pembaca boleh terus mengakses berita sebagai tamu. Akun tidak diwajibkan.
- Daftar akun email: `http://localhost/NEWSORA/daftar.php`; masuk: `http://localhost/NEWSORA/masuk.php`.
- Untuk Google Sign-In, buat OAuth Client ID bertipe **Web application** di Google Cloud Console. Tambahkan `http://localhost/NEWSORA/auth/google-callback.php` ke **Authorized redirect URIs**.
- Di Google Cloud Console, aktifkan Google Identity/OAuth dan lengkapi **OAuth consent screen**. Pada `httpd.conf` milik XAMPP yang sedang menjalankan Apache (contoh: `C:\xampp\apache\conf\httpd.conf`), tambahkan `SetEnv NEWSORA_GOOGLE_CLIENT_ID "Client ID"` dan `SetEnv NEWSORA_GOOGLE_CLIENT_SECRET "Client Secret"`, lalu restart instance Apache tersebut. Jangan commit kredensial ini. Opsional: atur `NEWSORA_GOOGLE_REDIRECT_URI` dengan `SetEnv` jika alamat callback berbeda.
- Database baru membuat tabel `users` dari `database.sql`. Untuk database NEWSORA yang sudah ada, jalankan `database/migrations/001_users.sql` satu kali melalui phpMyAdmin.
- Google Sign-In menggunakan OAuth Authorization Code, `state`, PKCE, dan konfirmasi profil/email terverifikasi melalui endpoint Google. Client Secret hanya digunakan di sisi server dan tidak dimasukkan ke repository.

## Fitur

- Beranda dengan breaking news, headline, berita terbaru/populer, dan kelompok kategori.
- Pencarian judul/kata kunci, filter kategori, urutan terbaru/populer, serta pagination.
- Halaman artikel, jumlah pembaca, berita terkait, sumber asli, dan tombol berbagi.
- Login/register pembaca bersifat opsional, dilengkapi autentikasi email dan jalur OAuth Google yang dapat diaktifkan dengan kredensial OAuth situs.
- Dashboard admin: statistik, autentikasi sesi, CRUD berita/kategori, status draft/publikasi, headline/populer, dan unggah gambar.
- Analitik berita terpopuler berdasarkan kunjungan 7 hari, 30 hari, dan 12 bulan terakhir; kunjungan baru tercatat setelah halaman berita berada di tab terlihat setidaknya 7 detik.
- Impor RSS manual dari ANTARA, BBC News Indonesia, dan CNN Indonesia. Impor hanya mengambil judul, cuplikan, tanggal, dan tautan sumber; konten artikel penuh maupun gambar RSS tidak disalin.
- Form admin dilindungi CSRF; kueri memakai PDO prepared statements; output di-escape; kata sandi di-hash; unggahan dibatasi ke JPG/PNG/WEBP maksimal 5 MB.

## Catatan editorial dan keamanan

- Ringkasan awal merupakan parafrasa singkat dari judul/keterangan RSS dengan tautan ke laporan asli. Periksa tautan sumber dan konteks sebelum mengangkat berita sebagai headline.
- Setiap berita yang sudah ada memakai foto Unsplash berbeda yang dipilih berdasarkan judul dan kategori. Foto dimuat dari Unsplash sehingga memerlukan koneksi internet; redaksi dapat menggantinya melalui dashboard dengan foto berlisensi.
- Gunakan HTTPS dan kata sandi MySQL yang kuat untuk deployment publik. Kredensial konfigurasi default ditujukan untuk XAMPP lokal.
- Pengunjung dihitung unik per hari menggunakan hash, bukan alamat IP mentah, dan hanya tercatat setelah membaca berita setidaknya 7 detik.
- Kunjungan baru ke berita dicatat setelah minimal 7 detik waktu tab terlihat; perpindahan ke tab lain menghentikan timer. Angka historis sebelum fitur ini tidak diubah.
- Impor ulang `database.sql` akan menghapus dan membuat ulang tabel beserta kontennya. Cadangkan database sebelum mengimpor ulang.
- Untuk database lama, jalankan `database/migrations/002_news_view_analytics.sql` satu kali. Riwayat kunjungan per periode mulai terkumpul setelah migrasi; statistik total pembaca yang sudah ada tidak dihapus.

## Struktur

```text
admin/              Dashboard dan pengelolaan konten
assets/css/         Gaya frontend dan admin
assets/images/      Placeholder berita
assets/js/          Navigasi responsif
config/             Konfigurasi dan koneksi PDO
includes/           Helper, header, footer
uploads/            Gambar berita yang diunggah
database.sql        Skema dan seed berita
index.php           Beranda
berita.php          Pencarian, filter, dan daftar berita
artikel.php         Detail berita
```
