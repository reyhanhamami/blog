# VPS dengan Docker Compose

Service: `app` (PHP-FPM 8.4), `web` (Nginx), `db` (MariaDB 10.11), `queue`, `scheduler`. Port `web` hanya terbuka di `127.0.0.1`; Nginx dan Certbot di host tetap menangani domain dan SSL.

## Instalasi baru

```bash
git clone URL_REPOSITORY website && cd website
cp docs/deployment/env-docker.example .env      # lalu isi
docker compose build
docker compose run --rm --no-deps app php artisan key:generate --show   # salin ke APP_KEY
docker compose up -d
docker compose exec -u www-data app php artisan migrate --force --seed
docker compose exec -u www-data app php artisan admin:create anda@domain.id
docker compose exec -u www-data app php artisan deployment:check --strict
```

`admin:create` tidak diperlukan bila `SEED_ADMIN_EMAIL` dan `SEED_ADMIN_PASSWORD` sudah diisi. Hapus keduanya dari `.env` setelah login pertama.

Selalu pakai `-u www-data` untuk Artisan. Tanpa itu perintah berjalan sebagai root dan membuat file yang tidak bisa ditulis aplikasi.

## Reverse proxy di host

Konfigurasi yang ada tidak perlu diubah selama meneruskan header berikut:

```nginx
proxy_pass http://127.0.0.1:8095;
proxy_set_header Host $host;
proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
proxy_set_header X-Forwarded-Proto $scheme;
client_max_body_size 20m;
```

Isi `TRUSTED_PROXIES=*`. Tanpa itu semua pengunjung terlihat memakai satu alamat IP, sehingga batas percobaan login dan newsletter berlaku bersama untuk semua orang. Nilai `*` aman karena port hanya terbuka di `127.0.0.1`.

## Volume

| Volume | Isi | app, queue, scheduler | web |
| --- | --- | --- | --- |
| `blog_uploads` | Media, logo, favicon (`public/uploads`) | baca-tulis | hanya baca |
| `blog_storage` | Log, session, view, `storage/app` | baca-tulis | hanya baca |
| `blog_database` | Database | – | – |

Isi volume bertahan saat container di-restart, di-rebuild, atau dibuat ulang. `docker compose down -v` **menghapus semuanya**; jangan dijalankan di production.

Volume `blog_uploads` yang baru mendapat pemilik `www-data` dari image. Container `web` memakai `nocopy` agar tidak ikut mengisi volume itu. Volume hanya berisi `.htaccess` pada awalnya; gambar bawaan aplikasi ada di `public/images` dan tidak tertutup.

## Memindahkan upload dari versi lama

Sebelum volume ini ada, upload (bila berhasil) hanya tersimpan di dalam container `app` dan hilang saat container dibuat ulang. Ambil **sebelum** menjalankan `up` dengan Compose baru:

```bash
# 1. Container lama masih berjalan
docker compose exec -T app sh -c 'test -d public/uploads && tar -C public -cf - uploads' > uploads-lama.tar
tar -tf uploads-lama.tar | head

# 2. Perbarui
git pull && docker compose build && docker compose up -d

# 3. Kembalikan tanpa menimpa file yang sudah ada
docker compose exec -T -u www-data app tar -C public --no-same-owner --skip-old-files -xf - < uploads-lama.tar
```

URL media tidak berubah, jadi database tidak perlu disentuh. Bila langkah 1 menghasilkan file kosong, memang belum ada upload yang tersimpan.

## Beberapa website di satu VPS

Beri setiap folder project `COMPOSE_PROJECT_NAME`, `APP_IMAGE`, `WEB_IMAGE`, `WEB_PORT`, dan `DB_HOST_PORT` berbeda di `.env`. Jangan mengubah nama project setelah instalasi, karena Docker akan membuat volume baru yang kosong.
