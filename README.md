# Arus — Aplikasi Pencatatan Keuangan

Aplikasi PHP native dengan MySQL/MariaDB, PDO, Bootstrap 5, PhpSpreadsheet, dan Dompdf.

## Instalasi XAMPP

1. Salin folder proyek ke `C:\xampp\htdocs\finance-app`.
2. Jalankan Apache dan MySQL dari XAMPP.
3. Buka phpMyAdmin (`http://localhost/phpmyadmin`) dan impor `database/arus_finance.sql`. File SQL membuat database baru bernama `arus_finance` dan tidak mengubah database lama `finance_app`.
4. Sesuaikan host, nama database, user, dan password di `config/database.php` bila berbeda dari pengaturan bawaan XAMPP.
5. Pastikan PHP extension `pdo_mysql`, `fileinfo`, `mbstring`, `xml`, `zip`, `gd` aktif. Aktifkan `extension=gd`, `extension=zip`, `extension=mbstring`, dan `extension=pdo_mysql` di `php.ini` jika belum.
6. Pasang pustaka ekspor/impor di folder proyek dengan Composer:

   ```bash
   composer install
   ```

7. Buka `http://localhost/finance-app/setup.php` untuk membuat akun pertama. Setup otomatis ditutup setelah akun pertama tercatat.
8. Masuk dari `http://localhost/finance-app/auth/login.php` atau daftar akun baru di `http://localhost/finance-app/auth/register.php`.

## Konfigurasi

`config/database.php` memakai database `arus_finance`, user `root`, dan password kosong secara default. Pengaturan juga dapat diberikan lewat variabel lingkungan `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS`.

Composer diperlukan untuk fitur Excel dan PDF. Jika vendor belum tersedia, fitur tersebut memberi pesan instalasi yang jelas; fitur lain tetap dapat digunakan.
