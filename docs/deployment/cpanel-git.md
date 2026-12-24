# cPanel dengan Git Version Control

`public/build` dan `composer.lock` ada di repository, jadi server tidak perlu Node.js. Folder `vendor` tidak ikut di Git: pasang lewat Terminal, atau unggah dari [paket rilis](cpanel-manual.md).

## Document root

Arahkan domain ke folder `public`, dengan aplikasi di luar `public_html`:

```text
/home/USER/aplikasi            <- repository dan .env
/home/USER/aplikasi/public     <- document root domain
```

Bila aplikasi terpaksa berada di dalam `public_html`, `.htaccess` di akar repository menolak akses ke semua folder selain `public`. Itu pengaman, bukan pengganti document root yang benar. Pastikan `https://DOMAIN/.env` dan, bila ada, `https://DOMAIN_UTAMA/FOLDER/.env` menghasilkan 403 atau 404.

## Lokasi khusus server

Jangan mengubah `.cpanel.yml` untuk setiap client. Buat `.cpanel.env` di folder repository (tidak ikut Git), atau `~/.blog-deploy.env`:

```bash
export APPPATH=/home/USER/aplikasi
export PHPBIN=/opt/cpanel/ea-php84/root/usr/bin/php
```

Tanpa file ini dipakai path instalasi pertama yang tertulis di `.cpanel.yml`.

## Instalasi baru

1. Buat database dan pengguna di cPanel, lalu clone repository lewat Git Version Control.
2. Salin [env-cpanel.example](env-cpanel.example) menjadi `.env` dan isi. Buat `APP_KEY` satu kali dengan `php artisan key:generate --show`.
3. Di Terminal: `composer install --no-dev --optimize-autoloader`.
4. Isi `SEED_ADMIN_EMAIL` dan `SEED_ADMIN_PASSWORD` (minimal 12 karakter).
5. Pilih **Deploy HEAD Commit**.
6. Baca hasil `deployment:check` di log deployment, login ke `/admin/login`, lalu hapus dua baris `SEED_ADMIN_*`.
7. Pasang cron.

## Proxy atau CDN

Biarkan `TRUSTED_PROXIES` kosong pada hosting biasa. Isi hanya bila memakai CDN atau proxy, dengan rentang alamat resmi penyedianya. Jangan memakai `*`: server hosting dapat dihubungi langsung oleh siapa pun, sehingga alamat IP bisa dipalsukan.

## Yang dilakukan setiap deploy

`config:clear` → `migrate --force --seed` → `optimize:clear` → `config:cache` → `view:cache` → `deployment:check`

Seeder hanya mengisi konten awal pada instalasi baru. Pada deploy berikutnya ia hanya menambahkan izin (permission) baru. Halaman, menu, brand, warna, template aktif, dan akun yang sudah ada tidak diubah, dan yang sudah dihapus tidak dibuat lagi. Akun administrator hanya dibuat bila belum ada akun sama sekali. `.env`, `APP_KEY`, `storage`, dan `public/uploads` tidak disentuh.

Bila `composer.lock` berubah, jalankan kembali langkah 3 sebelum deploy.

## Cron

Sesuaikan path PHP dan aplikasi.

```text
* * * * * /opt/cpanel/ea-php84/root/usr/bin/php /home/USER/aplikasi/artisan schedule:run >> /dev/null 2>&1
```

Hanya bila memakai `QUEUE_CONNECTION=database`:

```text
* * * * * flock -n /home/USER/queue.lock /opt/cpanel/ea-php84/root/usr/bin/php /home/USER/aplikasi/artisan queue:work --stop-when-empty --max-time=50 --tries=3 >> /dev/null 2>&1
```

`flock` mencegah dua proses berjalan bersamaan. Bila tidak tersedia, hapus bagian `flock ... queue.lock`; `--max-time=50` tetap membatasi setiap proses di bawah satu menit.

## SSL

Pasang AutoSSL di cPanel sebelum membuka website. Pada `APP_ENV=production` semua URL dibuat dengan `https`.
