# Public Template Manager

Superadmin dapat memilih susunan website publik di `/admin/settings`, bagian **Template Website**. Template dan warna adalah dua pengaturan terpisah. Tidak ada migration: semua pengaturan memakai tabel `settings` yang sudah ada.

| Key | Nama | Keterangan |
| --- | --- | --- |
| `classic` | Besofton Classic | Default. Dipakai selama `active_public_template` belum pernah disimpan. |
| `corporate-modern` | Corporate Modern | Hero dua kolom, berita, agenda, profil organisasi, CTA, footer multi-kolom. |

## Arsitektur

Controller, query, route, dan nama view tidak bergantung pada template. Yang berbeda per template hanya header, footer, isi homepage, stylesheet, dan font.

```text
config/public_templates.php                 registry (allowlist)
app/Support/PublicTemplate.php              resolver, aktivasi, preview
app/Support/PublicTheme.php                 warna per template
app/Support/HomeSections.php                section homepage: konten bersama + layout per template
app/Http/Middleware/ApplyTemplatePreview    preview per sesi
app/Livewire/PublicThemeEditor.php          kartu template dan editor warna
app/Http/Controllers/Admin/TemplateController.php   halaman preview dan section
resources/views/public/layout.blade.php     <head>, SEO, schema, aset; sama untuk semua template
resources/views/public/home.blade.php       SEO homepage; memanggil pages/home milik template
resources/views/public/shared/              menu akun, menu mobile, ikon, banner preview
resources/views/public/templates/{key}/     pages/home, partials/site-header, partials/site-footer, sections/
resources/css/templates/{key}.css           hanya dimuat saat template itu tampil
```

Halaman artikel, kategori, tag, topik, author, pencarian, belajar, kelas, video, kuis, halaman statis, akun, login, dan error memakai satu view bersama. Corporate Modern mengubah tampilannya lewat CSS yang seluruhnya dibatasi `.template-corporate-modern`.

`PublicTemplate::view('partials.site-header')` mengambil view dari template aktif. Bila berkasnya tidak ada, view Classic dipakai, sehingga template yang belum lengkap tidak menghasilkan error 500.

## Registry

Setiap entri di `config/public_templates.php` berisi `name`, `description`, `version`, `enabled`, `thumbnail`, `views`, `body_class`, `font`, `assets`, `shades`, `palette`, `sections`, dan `pages`. Field yang tidak diisi mengikuti Classic.

- `views` harus persis `public.templates.{key}`. Entri lain diabaikan, jadi path Blade tidak bisa datang dari request atau database.
- `pages` adalah informasi cakupan; tidak memengaruhi render.
- Definisi Classic juga tersimpan di `PublicTemplate::CLASSIC`, sehingga website tetap tampil bila cache config lama belum memuat registry.
- Template aktif yang hilang atau dinonaktifkan jatuh ke Classic dan mencatat satu warning per jam.

## Warna

Token warna tetap 26 token dari `docs/public-theme.md`.

| Template | Penyimpanan | Default |
| --- | --- | --- |
| Classic | `theme_{token}_color` (tidak berubah) | `config/public_theme.php` |
| Lainnya | `template_colors_{key}` (JSON) | `palette` di registry |

Pemetaan palet Corporate Modern:

| Rekomendasi | Token | Nilai |
| --- | --- | --- |
| Primary, Link | `primary`, `button-bg`, `accent`, `eyebrow`, `focus`, `link` | `#00795b` |
| Primary Hover | `primary-hover`, `link-hover` | `#00664d` |
| Secondary, bar copyright | `secondary` | `#005c45` |
| Secondary Text | `on-secondary`, `button-text` | `#ffffff` |
| Background, Header, Surface, Footer | `background`, `header-bg`, `surface`, `footer-bg` | `#ffffff` |
| Footer Text | `footer-text` | `#374151` |
| Soft Background | `surface-alt` | `#ecfdf5` |
| Heading | `heading`, `header-text` | `#111827` |
| Body / Muted Text | `text` / `text-muted` | `#374151` / `#64748b` |
| Border | `border` | `#e2e8f0` |

Sejak versi 1.1.0 kartu dan footer berwarna putih mengikuti desain referensi; hijau tua dipakai untuk bar copyright. Warna Corporate Modern yang sudah pernah disimpan tidak ditimpa: gunakan **Default template** di editor untuk memuat palet baru.

Newsletter memakai `footer-cta-bg` `#00664d` dan `footer-cta-accent` `#a7f3d0`. `input-border` `#7c8b9d` dipilih agar batas input memenuhi kontras 3:1. Semua pasangan kontras default Corporate Modern memenuhi target yang ditampilkan editor; ini dijaga oleh test.

`shades` menentukan warna turunan. `audited` (Classic) mempertahankan variasi asli. `parent` memakai warna induk apa adanya, sehingga preset apa pun tetap serasi.

Tombol **Isi warna dari** menyediakan warna terakhir template, default template, atau salinan dari template aktif. Tombol ini hanya mengisi form. Reset dan preset juga hanya berlaku untuk template yang sedang dipilih.

## Section homepage

Buka **Section homepage** pada kartu template.

- **Per template** (`template_sections_{key}`): tampil, urutan, latar, judul, deskripsi, dan label tautan section daftar.
- **Bersama** (`public_home_content`): CTA hero, benefit, agenda, tentang, statistik, dan call to action.
- Teks dan gambar hero tetap di Pengaturan > Homepage. **Tampilan gambar hero** Corporate Modern: `cover` (default) memenuhi area dan mengikuti **Fokus gambar hero**; `contain` menampilkan seluruh gambar dengan rasio asli.
- Benefit dan statistik dapat memiliki ikon dan keterangan opsional.

Section tanpa isi tidak ditampilkan; tidak ada data contoh bawaan. Agenda yang sudah lewat (zona Asia/Jakarta) disembunyikan otomatis. Statistik menyatu dengan section Tentang bila section itu tampil. Classic mendukung kategori, unggulan, dan terbaru; section lain disimpan tetapi tidak dirender.

URL CTA hanya menerima path internal (`/kelas`) atau `http/https`. Gambar hanya menerima `http/https`.

## Informasi kontak

`/admin/settings` bagian **Informasi Kontak** (izin `settings.manage`) menyimpan `contact_company`, `contact_address`, `contact_phone`, `contact_whatsapp`, `contact_email`, `contact_hours`, dan `contact_maps_url` di tabel `settings`. Semua opsional dan hanya yang terisi yang tampil di footer kedua template. `App\Support\ContactSettings` memvalidasi dan membentuk tautan `tel:`, `mailto:`, `wa.me`, serta Google Maps. Nomor WhatsApp yang diawali `0` dianggap nomor Indonesia (`62`). URL peta hanya menerima domain Google Maps dengan https.

`contact_url` (Alamat halaman kontak) menjadi tujuan tautan Hubungi Kami. Bila kosong, halaman `contact` yang terbit dipakai.

## Header & CTA

Dua tombol opsional per template, disimpan sebagai JSON di `template_header_cta_{key}` dan dibaca oleh `App\Support\HeaderCta`. Field: tampil, label (maks. 30 karakter), URL, ikon, buka di tab baru, dan gaya (solid, outline, warna lembut). Tombol tanpa URL memakai alamat halaman kontak; tanpa keduanya tombol tidak tampil.

Default berasal dari `header_cta` di registry: Classic tanpa tombol, Corporate Modern satu tombol outline Hubungi Kami. Saat layar sempit tombol pindah ke menu mobile. Bila Classic memakai tombol, menu ringkas aktif mulai lebar 1280px. Tombol Masuk dan menu akun tidak dapat diubah di sini.

## Media sosial

`App\Support\SocialLinks` mendukung Facebook, Instagram, LinkedIn, YouTube, TikTok, X, WhatsApp, Telegram, dan GitHub (sudah ada sebelumnya). URL disimpan di key `{platform}_url`; tampil dan urutan di `social_links_layout`. URL baru harus https dan memakai domain platformnya. Nilai lama yang tidak diubah tetap diterima agar tidak menghalangi penyimpanan pengaturan lain.

## Footer dan identitas

`App\Support\FooterSettings` menyimpan data yang dipakai bersama oleh kedua template: `footer_logo_path`, `footer_description`, `footer_copyright` (`{tahun}` diganti tahun berjalan), dan `footer_show_{contact,social,newsletter,navigation,learning,information}`. Nilai kosong memakai teks bawaan template dan semua bagian tampil secara default. Tautan tetap berasal dari halaman Menu. Menyembunyikan newsletter juga menghapus ajakan berlangganan di artikel, karena tautannya menuju footer.

`footer_bottom_text` berbeda dari teks lain: bila dikosongkan, teksnya tersembunyi. Teks bawaannya hanya tampil di Classic. `footer_credit` opsional dan dapat disembunyikan.

## White-label

Satu source code dipakai untuk banyak client. Semua identitas publik dibaca dari `App\Support\Branding`.

| Pengaturan | Dipakai untuk |
| --- | --- |
| `site_name` (Nama website) | Judul halaman, Open Graph, structured data, RSS, email newsletter, judul CMS |
| `brand_name` (opsional) | Teks di samping logo, footer, newsletter. Kosong berarti mengikuti Nama website |
| `brand_tagline` (opsional) | Teks kecil di bawah brand pada Classic |

Mengubah Nama website sudah cukup untuk mengganti seluruh teks brand. Selama nama brand tidak memuat "Besofton", aset milik Besofton (simbol lampu, favicon B, dan slogan) tidak ditampilkan. Tanpa logo, inisial brand yang tampil. Teks bawaan yang pernah disimpan seeder (`home_hero_eyebrow`, `home_hero_black_label`, `default_description`) dianggap belum diisi; teks yang ditulis admin tidak pernah diubah.

Langkah client baru:

1. Atur `APP_NAME`, `APP_URL`, `MAIL_FROM_NAME`, dan `MAIL_FROM_ADDRESS` di `.env`. Email reset password memakai `APP_NAME`.
2. Isi Identitas Website, logo, favicon, SEO Global, dan kontak di `/admin/settings`.
3. Ganti isi halaman Tentang, Kebijakan Privasi, dan Kebijakan Editorial. Seeder instalasi baru mengisinya dengan teks Besofton.

Sengaja tidak diganti: nama class dan namespace, cookie `besofton_visitor`, key draft di browser, class CSS `prose-besofton`, serta nama template Besofton Classic di CMS.

## SEO global

`App\Support\SeoSettings` menyimpan `seo_site_name`, `seo_home_title`, `seo_title_separator`, `seo_title_suffix`, dan memakai `default_description` serta `default_og_image` yang sudah ada. `SeoSettings::title()` menambahkan nama situs satu kali. Judul dan deskripsi SEO yang ditulis di artikel dipakai apa adanya. Preview di SEO analyzer memakai aturan yang sama (`brandedTitle()` di `seo-analyzer.js`); ubah keduanya bersamaan.

## Newsletter

`App\Support\NewsletterSettings` menyimpan teks form dan ajakan di artikel (`newsletter_*`). Visibilitas memakai `footer_show_newsletter`. Alur berlangganan tidak berubah.

## Engine database

Aktivasi template dan penyimpanan pengaturan memakai transaksi, yang hanya bekerja di InnoDB. Pada MyISAM, penyimpanan yang gagal di tengah tidak dibatalkan. Periksa sebelum deploy:

```bash
php artisan database:check-engine            # hanya membaca, menampilkan peringatan
php artisan database:check-engine --strict   # kode keluar 1 bila ada masalah
```

Perintah ini tidak mengubah apa pun dan tidak ada konversi otomatis. Bila tabel production memakai MyISAM, buat backup, uji di salinan database, lalu jadwalkan `ALTER TABLE nama_tabel ENGINE=InnoDB;` saat maintenance. Atur juga `default_storage_engine=InnoDB` di server agar tabel baru ikut aman.

## Logo

Logo khusus (upload atau URL) dipakai oleh kedua template. Tanpa logo khusus, website memakai `public/images/brand/besofton-mark.webp` di samping nama brand. Berkas ini ikut di repository, berbeda dengan `storage/app/public/logo.png` yang tidak ada di server baru.

## Preview

**Preview** menyimpan key template dan warna form ke sesi Superadmin selama 60 menit, lalu membuka `/admin/settings/templates/preview` dengan pilihan Desktop (1440), Tablet (768), dan Mobile (390). Setiap halaman publik yang dibuka dari sesi itu ikut memakai preview dan menampilkan banner **Preview Mode**.

- Pengunjung lain dan pengaturan aktif tidak terpengaruh.
- Role diperiksa pada setiap request. Query string tidak dapat memilih template.
- Respons memakai `noindex, nofollow` dan `private, no-store`, serta tidak membuat tanda kunjungan analytics.
- URL yang tidak cocok dengan route mana pun tidak menjalankan sesi, jadi halaman 404 itu memakai template aktif.

## Aktivasi dan rollback

1. **Pilih Template** memuat warnanya ke editor. Website belum berubah.
2. Periksa preview dan warna.
3. **Simpan dan Aktifkan Template**, lalu konfirmasi. Warna, `active_public_template`, dan `previous_public_template` disimpan dalam satu transaksi, kemudian cache pengaturan dibersihkan.
4. **Kembali ke ...** mengaktifkan template sebelumnya dengan warna terakhirnya.

Rollback darurat tanpa CMS:

```bash
php artisan tinker --execute="App\Models\Setting::putValue('active_public_template', 'classic');"
```

## Otorisasi

| Tindakan | Syarat |
| --- | --- |
| Pilih, preview, aktivasi, rollback, section | Role `superadmin`, diperiksa di route dan setiap aksi Livewire |
| Ubah warna template aktif | Izin `settings.manage` (tidak berubah) |

Route baru, semuanya di bawah `RequireSuperadmin`: `GET admin/settings/templates/preview`, `POST admin/settings/templates/preview/stop`, `GET|PATCH admin/settings/templates/{template}/sections`.

## Menambah template

1. Buat `resources/views/public/templates/{key}/` dengan `pages/home.blade.php`, dan bila perlu `partials/site-header.blade.php` serta `partials/site-footer.blade.php`. Pertahankan kelas `public-site-header` (tinggi header), `id="footer-newsletter-title"` (tautan dari artikel), dan atribut `data-featured-*` bila memakai slider.
2. Buat `resources/css/templates/{key}.css`. Batasi semua selector dengan `.template-{key}` dan gunakan variabel `--public-*`. Vite menemukan berkas di folder ini secara otomatis.
3. Tambahkan entri di `config/public_templates.php` beserta `palette`, `assets`, dan `sections`. Section baru yang belum dikenal perlu didaftarkan di `HomeSections`.
4. Tambahkan thumbnail 960×600 dari render asli ke `public/images/templates/{key}.webp`.
5. Jalankan `npm run build` dan `php artisan test --filter=PublicTemplate`.

Controller, database, dan Template Manager tidak perlu diubah.

## Deployment

Build Vite sudah mencakup semua template; mengganti template tidak memerlukan build, Node, Redis, atau perubahan Nginx/SSL.

- **Docker**: build image seperti biasa, lalu jalankan `php artisan optimize:clear`, `config:cache`, dan `view:cache` di container.
- **cPanel**: commit `public/build`; `.cpanel.yml` yang ada sudah membersihkan dan membangun ulang cache.

Setelah deploy, website tetap memakai Classic sampai Superadmin mengaktifkan template lain.

## Pengujian browser

Gunakan SQLite terpisah bernama `public-theme-qa.sqlite`; seeder menolak database lain.

```bash
php tests/browser/seed-public-template.php
node tests/browser/public-template.mjs matrix:classic
node tests/browser/public-template.mjs flow
node tests/browser/public-template.mjs matrix:corporate-modern

# Media sosial, header CTA, footer, dan mode hero; ulangi seeder lebih dulu
node tests/browser/public-template.mjs settings

# Ganti brand ke KGN Institute dan pindai sisa teks Besofton; ulangi seeder lebih dulu
node tests/browser/public-template.mjs brand
```

Set `PLAYWRIGHT_MODULE`, `THEME_QA_CHROMIUM`, dan `TEMPLATE_QA_URLS` (dipisah koma). `flow` berakhir dengan Corporate Modern aktif, jadi jalankan sesuai urutan di atas.

## Batasan

- **Docker dan upload:** logo, favicon, dan media disimpan di `public/uploads`. Pada `Dockerfile` dan `docker-compose.yml` saat ini folder itu tidak dimiliki `www-data`, tidak memakai volume, dan tidak dibagi ke container `web`. Sebelum production di Docker, siapkan volume bersama untuk `/var/www/html/public/uploads` di `app` (dapat ditulis `www-data`) dan `web` (baca saja). cPanel tidak terpengaruh.
- `public.css` dimuat oleh semua template karena halaman bersama memakainya; Corporate Modern menambah satu stylesheet.
- Agenda adalah daftar maksimal enam item, bukan modul event.
- Istilah umum seperti "Insights" pada menu bawaan dan beberapa judul halaman bukan nama brand; menu dapat diubah di halaman Menu.
- Mode cover memotong tepi foto; gunakan contain untuk menampilkan foto utuh.
- Font memakai Google Fonts, sama seperti sebelumnya, dengan fallback Arial.
