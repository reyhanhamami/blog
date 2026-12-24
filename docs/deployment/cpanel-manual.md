# Hosting tanpa Terminal (upload ZIP)

## 1. Membuat paket rilis

Di komputer Anda, dengan versi PHP yang sama dengan hosting:

```bash
npm run build                      # 1. bila CSS atau JS berubah
git add -A && git commit           # 2. termasuk public/build
php scripts/build-release.php      # 3. hasil di folder release/
```

Urutan ini penting: paket dibuat dari **commit** terakhir, dan skrip memperingatkan bila ada perubahan yang belum di-commit. Paket berisi `vendor` tanpa dependency development dan `public/build`. Skrip berhenti bila aset Vite tidak lengkap, atau menemukan `.env`, upload, log, database lokal, test, atau kunci rahasia. `.cpanel.yml` dan catatan internal tidak ikut. Bila Composer tidak ditemukan, atur `COMPOSER_BINARY` ke lokasi `composer.phar`.

## 2. Menyiapkan `.env` dan APP_KEY

Buat kunci di komputer Anda dengan `php artisan key:generate --show`, lalu isi `.env` dari [env-cpanel.example](env-cpanel.example). Setiap website harus punya kunci sendiri. Setelah website berjalan, jangan pernah menggantinya: semua sesi dan data terenkripsi menjadi tidak terbaca.

## 3. Mengunggah

Ekstrak ZIP ke `/home/USER/aplikasi` lewat File Manager, unggah `.env` ke folder itu, lalu arahkan document root domain ke `/home/USER/aplikasi/public`.

### Bila document root tidak bisa diubah

Simpan aplikasi di luar `public_html` dan pindahkan hanya isi folder `public`:

```text
/home/USER/aplikasi        <- semua kecuali folder public
/home/USER/public_html     <- isi folder public, termasuk .htaccess dan uploads
```

1. Di `public_html/index.php`, ganti tiga `__DIR__.'/../` menjadi `__DIR__.'/../aplikasi/`.
2. Buat `/home/USER/aplikasi/bootstrap/public-path.php`:

   ```php
   <?php

   return '/home/USER/public_html';
   ```

File kedua membuat upload dan aset ditemukan, baik lewat web maupun Artisan. Setiap upgrade, ulangi langkah 1 bila `index.php` ditimpa.

Jangan menaruh seluruh source code di `public_html`.

## 4. Migration dan akun admin tanpa Terminal

Tidak ada halaman web untuk menjalankan perintah, dan itu disengaja. Gunakan **Cron Jobs** satu kali:

```text
/opt/cpanel/ea-php84/root/usr/bin/php /home/USER/aplikasi/artisan migrate --force --seed >> /home/USER/instalasi.log 2>&1
```

Isi `SEED_ADMIN_EMAIL` dan `SEED_ADMIN_PASSWORD` di `.env` lebih dulu. Setelah log menunjukkan selesai, **hapus cron itu**, hapus dua baris tersebut dari `.env`, dan hapus `instalasi.log`. Lakukan hal yang sama untuk:

```text
.../artisan optimize:clear
.../artisan deployment:check
```

Bila cron juga tidak tersedia, jalankan migration di komputer Anda pada database kosong, ekspor SQL-nya, lalu impor lewat phpMyAdmin. Jangan mengekspor database client lain.

## Batasan tanpa cron

Artikel terjadwal tidak terbit otomatis; terbitkan manual dari CMS. Pembersihan data analitik juga tidak berjalan. Fitur lain tetap berfungsi.

`php artisan config:cache` boleh dilewati. Bila pernah dijalankan, setiap perubahan `.env` harus diikuti `optimize:clear`, atau hapus `bootstrap/cache/config.php` lewat File Manager.
