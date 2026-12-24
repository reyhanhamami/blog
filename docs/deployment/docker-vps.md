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

Setelah itu isi `TRUSTED_PROXIES` ([caranya](#alamat-proxy)).

`admin:create` tidak diperlukan bila `SEED_ADMIN_EMAIL` dan `SEED_ADMIN_PASSWORD` sudah diisi. Hapus keduanya dari `.env` setelah login pertama, lalu `docker compose up -d` agar hilang dari environment container.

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

`$proxy_add_x_forwarded_for` wajib: Nginx menambahkan alamat asli di akhir daftar, dan aplikasi hanya memakai alamat terakhir itu. Bila `X-Forwarded-For` tidak diatur, Nginx meneruskan header buatan pengunjung apa adanya.

### Alamat proxy

Container melihat Nginx host sebagai gateway jaringan Docker. Daftarkan alamat itu saja:

```bash
docker network inspect "$(docker inspect -f '{{range $k, $v := .NetworkSettings.Networks}}{{$k}}{{end}}' "$(docker compose ps -q web)")" -f '{{(index .IPAM.Config 0).Gateway}}'
# contoh hasil: 172.18.0.1  ->  TRUSTED_PROXIES=172.18.0.1 di .env, lalu:
docker compose up -d
```

Selama kosong, semua pengunjung terlihat memakai satu alamat, sehingga batas percobaan login dan newsletter berlaku bersama. Itu aman tetapi mengganggu.

Jangan memakai `TRUSTED_PROXIES=*`. Nilai itu mempercayai siapa pun yang terhubung langsung, dan pada Docker lama port `127.0.0.1` masih dapat dijangkau dari jaringan lokal VPS.

Alamat gateway dapat berubah setelah `docker compose down`. Periksa ulang, atau kunci subnet pada instalasi baru lewat `docker-compose.override.yml`:

```yaml
networks:
  blog_network:
    ipam:
      config:
        - subnet: 172.30.10.0/24
          gateway: 172.30.10.1
```

### Menguji

Dari komputer lain, kirim enam login salah dengan header palsu yang berbeda-beda:

```bash
for i in 1 2 3 4 5 6; do
  curl -s -c jar -o page.html https://DOMAIN/admin/login
  TOKEN=$(grep -oP 'name="_token" value="\K[^"]+' page.html | head -1)
  curl -s -b jar -o /dev/null -w '%{http_code}\n' -H "X-Forwarded-For: 10.0.0.$i" \
    --data-urlencode "_token=$TOKEN" -d 'email=uji@example.test&password=salah' https://DOMAIN/admin/login
done
```

Hasil yang benar: lima kali `302`, lalu `429`. Bila tidak pernah `429`, header palsu dipercaya. Setelah itu login dari jaringan lain harus tetap bisa.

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
