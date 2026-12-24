# Memperbarui instalasi yang sudah berjalan

1. [Backup](backup-restore.md) database, `public/uploads`, `storage/app`, dan `.env`.
2. Baca catatan versi di bawah.
3. Perbarui sesuai cara deploy.
4. Jalankan `php artisan deployment:check --strict`, lalu periksa homepage, satu artikel, gambar, dan login CMS.

Jangan pernah menjalankan `key:generate`, `migrate:fresh`, `db:wipe`, `DemoSeeder`, atau `docker compose down -v` di production.

**Docker**

```bash
git pull
docker compose build
docker compose up -d
docker compose exec -u www-data app php artisan migrate --force
docker compose exec -u www-data app php artisan optimize:clear
docker compose restart queue scheduler
```

`optimize:clear` diperlukan karena view hasil kompilasi tersimpan di volume `blog_storage`.

**cPanel Git:** Update from Remote, `composer install --no-dev --optimize-autoloader` bila `composer.lock` berubah, lalu Deploy HEAD Commit.

**ZIP:** unggah paket baru dan ekstrak menimpa folder aplikasi. Paket tidak berisi `.env`, `public/uploads`, atau isi `storage`, jadi data tidak tertimpa. Jalankan `migrate --force` dan `optimize:clear` lewat cron sekali jalan.

## Catatan versi ini

- **Periksa password Superadmin.** Versi lama membuat akun `admin@gmail.com` dengan password yang tertulis di repository. Bila akun itu dihapus atau emailnya diganti, setiap deploy cPanel membuatnya kembali. Seeder baru tidak melakukannya, tetapi akun yang terlanjur ada tidak diubah otomatis. Lihat [mengamankan akun lama](#mengamankan-akun-lama).
- **Periksa kebocoran `.env`.** Bila aplikasi berada di dalam `public_html`, buka `https://DOMAIN_UTAMA/FOLDER/.env`. Bila pernah bisa dibuka, ganti password database dan email. Mengganti `APP_KEY` membuat semua pengguna keluar; lakukan hanya bila `.env` memang bocor.
- **Docker:** pindahkan upload lama sebelum `up` pertama. Lihat [docker-vps.md](docker-vps.md#memindahkan-upload-dari-versi-lama). Isi `TRUSTED_PROXIES` dengan alamat gateway, bukan `*` ([caranya](docker-vps.md#alamat-proxy)).
- **Gambar kecil WebP** versi lama dibuat dengan izin 0600 dan bisa ditolak web server (403). Jalankan `php artisan media:optimize-public` satu kali untuk memperbaikinya.
- **Engine:** tabel baru dibuat sebagai InnoDB. Tabel lama tidak diubah. Bila seluruh database masih MyISAM, baca [troubleshooting.md](troubleshooting.md#database-myisam) sebelum menjalankan migration baru.
- Tidak ada migration di versi ini.

## Mengamankan akun lama

Aplikasi tidak pernah menghapus atau mengubah akun yang ada. Lakukan sendiri, segera setelah memperbarui:

1. Jalankan `php artisan deployment:check`. Baris **Akun Superadmin** menyebut berapa akun CMS yang memakai password bawaan.
2. Pastikan Anda punya akun Superadmin sendiri. Bila belum: `php artisan admin:create anda@domain.id`. Password diketik tersembunyi, tidak tampil, dan tidak masuk log.
3. Login dengan akun itu, buka **Users**, lalu hapus `admin@gmail.com` atau ganti email dan password-nya. Lakukan juga untuk `editor@besofton.id` dan `author@besofton.id` bila ada; itu akun demo.
4. Periksa daftar Superadmin untuk akun yang tidak Anda kenal. Password bawaan pernah terbuka, jadi anggap pernah dicoba orang lain.
5. Keluarkan semua sesi: kosongkan tabel `sessions` (driver `database`) atau folder `storage/framework/sessions` (driver `file`).
6. Hapus `SEED_ADMIN_EMAIL`, `SEED_ADMIN_PASSWORD`, dan `SEED_DEFAULT_PASSWORD` dari `.env`, lalu jalankan `optimize:clear`. Versi lama ikut menyimpan email dan password itu di cache konfigurasi.
7. Jalankan `deployment:check` lagi sampai baris itu `PASS`.

Tanpa Terminal, langkah 1 dan 7 dijalankan lewat cron sekali jalan. Langkah 2 diganti dengan membuat akun baru di halaman **Users**.
