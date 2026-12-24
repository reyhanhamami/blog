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

- **Periksa password Superadmin.** Versi lama membuat akun `admin@gmail.com` dengan password yang tertulis di repository. Bila akun itu dihapus atau emailnya diganti, setiap deploy cPanel membuatnya kembali. Seeder baru tidak melakukannya, tetapi akun yang terlanjur ada harus Anda ganti password-nya atau hapus. `deployment:check` menandainya.
- **Periksa kebocoran `.env`.** Bila aplikasi berada di dalam `public_html`, buka `https://DOMAIN_UTAMA/FOLDER/.env`. Bila pernah bisa dibuka, ganti password database dan email. Mengganti `APP_KEY` membuat semua pengguna keluar; lakukan hanya bila `.env` memang bocor.
- **Docker:** pindahkan upload lama sebelum `up` pertama. Lihat [docker-vps.md](docker-vps.md#memindahkan-upload-dari-versi-lama). Tambahkan `TRUSTED_PROXIES=*`.
- **Gambar kecil WebP** versi lama dibuat dengan izin 0600 dan bisa ditolak web server (403). Jalankan `php artisan media:optimize-public` satu kali untuk memperbaikinya.
- **Engine:** tabel baru dibuat sebagai InnoDB. Tabel lama tidak diubah. Bila seluruh database masih MyISAM, baca [troubleshooting.md](troubleshooting.md#database-myisam) sebelum menjalankan migration baru.
- Tidak ada migration di versi ini.
