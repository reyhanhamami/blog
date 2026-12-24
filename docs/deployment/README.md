# Deployment

Satu repository, tiga cara deploy. Aplikasi tidak membutuhkan Redis, Node.js di server, akses root, atau worker yang selalu aktif.

| Situasi | Panduan |
| --- | --- |
| VPS dengan Docker Compose | [docker-vps.md](docker-vps.md) |
| cPanel dengan Git Version Control | [cpanel-git.md](cpanel-git.md) |
| Hosting tanpa Git atau Terminal | [cpanel-manual.md](cpanel-manual.md) |
| Memperbarui instalasi lama | [upgrade-guide.md](upgrade-guide.md) |
| Backup, restore, rollback | [backup-restore.md](backup-restore.md) |
| Masalah umum | [troubleshooting.md](troubleshooting.md) |

Contoh `.env`: [env-docker.example](env-docker.example) dan [env-cpanel.example](env-cpanel.example).

## Kebutuhan server

| Komponen | Kebutuhan |
| --- | --- |
| PHP | Minimum 8.3 (`laravel/framework` 13 di `composer.lock`), disarankan 8.4 |
| Ekstensi wajib | ctype, curl, dom, fileinfo, filter, hash, iconv, json, libxml, mbstring, openssl, pcre, pdo, pdo_mysql, session, simplexml, tokenizer, xml, xmlwriter |
| Ekstensi disarankan | gd dengan WebP (gambar kecil), exif, opcache |
| Database | MySQL 8+ atau MariaDB 10.6+, tabel InnoDB |
| `upload_max_filesize` | Minimal 6M (batas aplikasi 5 MB per gambar) |
| `post_max_size` | Minimal 16M (logo, favicon, dan logo footer bisa dikirim bersamaan) |
| `memory_limit` | Minimal 128M, disarankan 256M |
| `max_execution_time` | 60 detik atau lebih |
| Folder yang dapat ditulis | `storage`, `bootstrap/cache`, `public/uploads` |

Folder memakai izin 755 dan file 644 bila PHP berjalan sebagai pemilik akun (umum di cPanel). Jangan memakai 777.

## Preflight

```bash
composer check-platform-reqs --no-dev     # kebutuhan dari composer.lock
php artisan deployment:check              # laporan, hanya membaca
php artisan deployment:check --strict     # kode keluar 1 bila ada FAIL
```

`NOT VERIFIED` berarti harus diperiksa sendiri, misalnya apakah cron benar-benar berjalan.

## Queue dan scheduler

Versi ini tidak memiliki job queue. Satu-satunya email aplikasi (konfirmasi berhenti berlangganan) dan email reset password dikirim langsung saat permintaan. `QUEUE_CONNECTION=sync` aman; `database` juga didukung untuk pengembangan berikutnya.

Dua tugas terjadwal membutuhkan `schedule:run` setiap menit:

| Tugas | Waktu | Tanpa cron |
| --- | --- | --- |
| Menerbitkan artikel terjadwal | Tiap menit | Artikel tetap berstatus terjadwal dan **tidak tampil** |
| `analytics:prune` | 02.20 WIB | Statistik tetap tercatat, tetapi data lama tidak dihapus sesuai janji retensi 90 hari |

Pakai satu mekanisme saja: container `scheduler` **atau** cron, jangan keduanya.
