# Panduan Deploy ke InfinityFree

Paket ini udah siap upload: `vendor/` udah ada, asset CSS/JS udah di-build (`public/build`), dan database dalam bentuk file SQL. Jadi lu nggak butuh terminal, composer, atau npm di hosting.

## 1. Bikin akun & website
1. Daftar di infinityfree.com, klik **Create Account**, pilih subdomain gratis (misal `lumasalon.infinityfreeapp.com`) atau pakai domain lu sendiri.
2. Tunggu sampai status akun **Active** (biasanya beberapa menit).

## 2. Bikin database
1. Buka **Control Panel** > **MySQL Databases** > bikin database baru (misal `salon`).
2. Catat 4 hal ini dari halaman itu: **MySQL Hostname** (contoh `sql123.infinityfree.com`, BUKAN localhost), **Database Name** (contoh `if0_12345678_salon`), **Username** (`if0_12345678`), dan **Password** (password akun hosting, ada di menu Account Details).
3. Klik **phpMyAdmin** di sebelah database itu > tab **Import** > pilih file `database/sql/luma_salon.sql` > **Go**. Tunggu sampai muncul pesan sukses (isinya 20+ tabel dan data demo).

## 3. Isi file .env
Buka file `.env` di folder ini pakai Notepad, ubah bagian ini:

```
APP_URL=https://lumasalon.infinityfreeapp.com   <- alamat website lu
DB_HOST=sql123.infinityfree.com                  <- MySQL Hostname
DB_DATABASE=if0_12345678_salon                   <- Database Name
DB_USERNAME=if0_12345678                         <- Username
DB_PASSWORD=passwordlu                           <- Password
```

`APP_KEY` dan `SALON_CRON_KEY` udah diisi otomatis, jangan dihapus.

## 4. Upload file
1. Di Control Panel klik **Online File Manager** (atau pakai FileZilla dengan data FTP dari menu FTP Details, lebih cepat dan stabil buat ribuan file).
2. Masuk ke folder `htdocs`, hapus file bawaan (`index2.html` dsb).
3. Upload **semua isi** folder `luma-salon` ke dalam `htdocs` (bukan foldernya, tapi isinya). Pastikan file tersembunyi `.env` dan `.htaccess` ikut ke-upload (di FileZilla: menu Server > Force showing hidden files).
4. Struktur akhirnya: `htdocs/.htaccess`, `htdocs/.env`, `htdocs/app/`, `htdocs/public/`, `htdocs/vendor/`, dst.

Tips: kalau upload lewat File Manager kelamaan, upload `luma-salon.zip` lalu pakai fitur **Extract** di File Manager (kalau tersedia di akun lu). FileZilla tetap paling aman.

## 5. Cek
- Buka `https://alamat-lu/` harusnya muncul landing page salon.
- Buka `/login`, masuk pakai `owner@lumasalon.test` / `password`.
- Kalau muncul error 500: cek lagi isi `.env` (terutama DB_HOST), lalu pastikan folder `storage/` dan `bootstrap/cache/` ke-upload.
- Kalau mau lihat error detailnya sementara, ubah `APP_DEBUG=true`, refresh, lalu balikin ke `false` lagi.

## 6. Reminder H-1 + data demo tetap "fresh"
InfinityFree nggak punya cron, jadi pakai layanan cron gratis:
1. Daftar di cron-job.org.
2. Bikin cron job baru, URL: `https://alamat-lu/cron/reminders?key=ISI_SALON_CRON_KEY_DARI_ENV`, jadwal tiap 1 jam.

URL itu ngirim email reminder H-1, dan karena `SALON_DEMO_MODE=true`, otomatis ngegeser tanggal data demo per minggu supaya kalender & laporan selalu keliatan aktif (nggak basi walau dibuka bulan depan).

## 7. Email (opsional)
Defaultnya `MAIL_MAILER=log` (email nggak beneran dikirim, cuma dicatat). Kalau mau email beneran keluar, daftar SMTP gratis (misal Brevo), lalu isi:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=login-smtp-brevo
MAIL_PASSWORD=smtp-key-brevo
MAIL_FROM_ADDRESS="email-yang-udah-diverifikasi@domain.com"
```

## Catatan
- Batasan InfinityFree: nggak ada SSH/artisan. Kalau nanti ada perubahan database, edit di lokal, export SQL baru, import lagi lewat phpMyAdmin.
- Situs gratis kadang lambat di request pertama. Buat client serius, nanti pindah ke hosting berbayar (cukup upload ulang folder yang sama).
