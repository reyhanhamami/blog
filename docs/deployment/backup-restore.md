# Backup, restore, dan rollback

Yang harus dibackup: **database**, **`public/uploads`**, **`storage/app`**, dan **`.env`** (terutama `APP_KEY`). Simpan di luar server dan di luar document root.

## Docker

```bash
docker compose exec -T db sh -c 'exec mariadb-dump --single-transaction -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' > database.sql
docker compose exec -T app tar -C public -czf - uploads > uploads.tgz
docker compose exec -T app tar -C storage -czf - app > storage-app.tgz
cp .env env.backup
```

Restore:

```bash
docker compose exec -T db sh -c 'exec mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' < database.sql
docker compose exec -T -u www-data app tar -C public --no-same-owner -xzf - < uploads.tgz
docker compose exec -T -u www-data app tar -C storage --no-same-owner -xzf - < storage-app.tgz
docker compose exec -u www-data app php artisan optimize:clear
```

## cPanel

Database: **Backup Wizard** atau phpMyAdmin > Export. File: kompres `public/uploads`, `storage/app`, dan `.env` lewat File Manager, unduh, lalu hapus arsip dari server.

`--single-transaction` dan ekspor yang konsisten membutuhkan InnoDB. Pada tabel MyISAM, aktifkan mode pemeliharaan (`php artisan down`) selama backup.

## Rollback

1. Kembalikan source ke commit atau paket sebelumnya. Docker: `git checkout COMMIT && docker compose build && docker compose up -d`.
2. Jalankan `php artisan optimize:clear`.
3. Kembalikan database **hanya** bila rilis itu menjalankan migration atau merusak data; perubahan setelah backup akan hilang.
4. Jangan mengganti `APP_KEY` dan jangan menghapus `public/uploads`.

Rollback ke versi sebelum volume `blog_uploads` membuat upload tidak terlihat, tetapi isinya tetap aman di volume.

Uji restore secara berkala di database dan folder terpisah.
