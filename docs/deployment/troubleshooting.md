# Masalah umum

Mulai dari `php artisan deployment:check`, lalu `storage/logs`.

| Gejala | Penyebab dan solusi |
| --- | --- |
| 500 di semua halaman | `APP_KEY` kosong, `vendor` belum ada, atau `storage` tidak dapat ditulis. Lihat log. |
| "Vite manifest not found" | `public/build` tidak ikut. Jalankan `npm run build` di komputer Anda, commit, dan deploy. |
| Perubahan `.env` tidak berpengaruh | Konfigurasi ter-cache. Jalankan `optimize:clear` atau hapus `bootstrap/cache/config.php`. |
| Hanya homepage yang terbuka, halaman lain 404 | `public/.htaccess` tidak ikut terunggah (file tersembunyi) atau `mod_rewrite` nonaktif. |
| 419 saat login atau menyimpan | Domain tidak sama dengan `APP_URL`, atau `SESSION_SECURE_COOKIE=true` tanpa HTTPS. |
| Upload gagal tanpa pesan jelas | `upload_max_filesize` atau `post_max_size` terlalu kecil, atau `client_max_body_size` di Nginx host. |
| Upload gagal di Docker | Cek pemilik: `docker compose exec app ls -ld public/uploads` harus `www-data`. Bila `root` (volume dibuat manual), jalankan sekali `docker compose exec -u root app chown www-data:www-data public/uploads`. |
| Gambar 403, file asli ada | Izin file bukan 644. Untuk versi WebP jalankan `media:optimize-public`. |
| Gambar lama 404 setelah pindah ke Docker | Upload belum dipindahkan ke volume. Lihat [docker-vps.md](docker-vps.md#memindahkan-upload-dari-versi-lama). |
| Banyak 429 "Too Many Requests" | `TRUSTED_PROXIES` kosong atau alamat gateway berubah, sehingga semua pengunjung dihitung satu IP. Lihat [docker-vps.md](docker-vps.md#alamat-proxy). |
| Artikel terjadwal tidak terbit | Cron `schedule:run` atau container `scheduler` tidak berjalan. |
| Permission denied di `storage/logs` (Docker) | Artisan dijalankan sebagai root. Gunakan `-u www-data`. |
| CSS lama setelah upgrade | Cache browser atau CDN; pastikan `public/build` lama dan baru sama-sama terunggah lengkap. |

## Database MyISAM

`php artisan database:check-engine` menampilkan tabel yang bukan InnoDB. Tidak ada konversi otomatis. Setelah backup dan uji di salinan database, jalankan per tabel saat maintenance:

```sql
ALTER TABLE nama_tabel ENGINE=InnoDB;
```

Selama tabel lama masih MyISAM, migration baru yang membuat foreign key ke tabel itu akan gagal karena tabel baru memakai InnoDB. Konversi lebih dulu, atau untuk sementara kosongkan `DB_ENGINE=` agar mengikuti default server.

## Keamanan upload

Aplikasi hanya menerima JPG, PNG, WebP, dan GIF yang benar-benar gambar (favicon juga ICO). SVG ditolak. Nama file dibuat acak. Selain itu web server menolak PHP, skrip, dan HTML dari `public/uploads`: lewat `public/.htaccess` dan `public/uploads/.htaccess` (Apache, LiteSpeed), serta `docker/nginx/default.conf`. Bila hosting memakai Nginx langsung, minta penyedia memasang aturan yang sama.
