# Deprojekt

Website e-commerce sepatu roda berbasis PHP native, PDO, MySQL, HTML, CSS, dan JavaScript vanilla.

## Instalasi lokal

1. Pastikan PHP 8.1+ dengan ekstensi PDO MySQL dan MySQL 8+ tersedia.
2. Buat database dengan mengimpor `database.sql` melalui phpMyAdmin atau MySQL CLI.
3. Atur kredensial database melalui environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASSWORD`. Nilai lokal bawaan: `127.0.0.1:3306`, database `deprojekt`, user `root`, tanpa password.
4. Jalankan `php create_admin.php "Nama Admin" admin@example.com` dari terminal. Masukkan password saat diminta.
5. Untuk pengujian lokal, jalankan `php -S 127.0.0.1:8000 router.php`, lalu buka `http://127.0.0.1:8000`.
6. Untuk Apache, aktifkan `mod_rewrite` dan izinkan `.htaccess`. Tempatkan project di document root atau atur `APP_URL` jika berada di subdirektori.

## Fitur yang tersedia

- Halaman beranda, katalog, kategori, detail produk, pencarian, tas belanja, dan pencatatan pesanan.
- Registrasi/login dengan password hashing, sesi aman, CSRF, dan akses admin berbasis role.
- Dashboard member, paket membership yang dapat dikelola admin, dan aktivasi paket gratis.
- Blog publik dengan artikel draft/publikasi dan metadata SEO dasar yang dikelola dari admin.
- Dashboard admin untuk CRUD produk, artikel, dan paket membership.
- `sitemap.php` menghasilkan XML sitemap artikel dan halaman publik; `robots.txt` tersedia.

## Catatan operasional

Pesanan dicatat sebagai `pending`; gateway pembayaran, pengiriman, email transaksional, unggah media, reset password, workflow moderasi, dan pengaturan website lengkap belum terhubung. Produk menggunakan URL gambar yang disediakan admin dan bukan upload file langsung. Konfigurasikan HTTPS sebelum deployment produksi. Buat backup database dan gunakan akun MySQL dengan hak minimum.
# deprojekt
