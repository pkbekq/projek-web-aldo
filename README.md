# Galeri Sekolah — Dokumentasi Kegiatan Sekolah

Website galeri foto sekolah yang modern, responsif, dan mudah dipakai.
Pengunjung bisa melihat foto, memfilter album, mencari judul, memberi **like**,
dan menulis **komentar tanpa login**. Admin mengelola foto, kategori, dan
komentar lewat panel khusus.

Dibangun dengan **Laravel 13 + Inertia.js + Vue 3 + Tailwind CSS 4**.
Bisa memakai **SQLite** (bawaan, paling mudah) atau **MySQL** (cocok untuk
hosting cPanel).

---

## 1. Fitur

### Pengunjung (tanpa login)

- Grid galeri masonry responsif (1–4 kolom mengikuti lebar layar).
- Klik foto → lightbox berisi judul, deskripsi, tanggal, kategori, like, dan komentar.
- Filter per kategori/album dan pencarian judul (langsung tanpa reload).
- Like sekali klik (like/unlike). Status disimpan di `localStorage` per browser
  dan divalidasi unik di database (`photo_id + visitor_id`).
- Komentar dengan nama + isi, tampil terbaru lebih dulu, disanitasi dari HTML/XSS.
- Rate limit: maksimal 5 komentar/menit dan 30 like/menit per IP.
- Lazy loading gambar, skeleton loading, animasi halus, dan mode gelap.

### Admin (login)

- Login aman berbasis Laravel Fortify; password di-hash (bcrypt).
- Dashboard statistik: total foto, kategori, like, komentar, foto terpopuler,
  dan komentar terbaru.
- Upload banyak foto sekaligus dengan drag & drop, preview, dan progress bar.
- Isi judul per foto, deskripsi, kategori, dan tanggal kegiatan.
- Edit/hapus foto; ganti gambar kapan saja.
- Kelola kategori (tambah, ubah, hapus).
- Moderasi komentar (lihat semua, hapus yang tidak pantas).
- Kompresi & resize otomatis ke WebP (maks. 1920 px) + thumbnail 720 px.

---

## 2. Struktur Folder Penting

```
app/
├── Http/
│   ├── Controllers/
│   │   ├── GalleryController.php          # halaman galeri publik
│   │   ├── PhotoLikeController.php        # toggle like
│   │   ├── PhotoCommentController.php     # list & kirim komentar
│   │   └── Admin/
│   │       ├── DashboardController.php    # statistik
│   │       ├── PhotoController.php        # CRUD foto + upload
│   │       ├── CategoryController.php     # CRUD kategori
│   │       └── CommentController.php      # moderasi
│   ├── Middleware/EnsureUserIsAdmin.php   # proteksi route admin
│   └── Requests/                          # validasi upload/edit foto
├── Models/{Photo,Category,Like,Comment}.php
└── Support/ImageOptimizer.php             # resize + kompres WebP

database/
├── migrations/                            # skema tabel (lihat bagian 4)
└── seeders/
    ├── DatabaseSeeder.php                 # admin, kategori, 6 foto contoh
    └── assets/                            # gambar contoh untuk seed

resources/js/
├── pages/Gallery.vue                      # halaman publik
├── pages/admin/{Dashboard,Photos,Categories,Comments}.vue
├── components/gallery/{GalleryCard,PhotoLightbox}.vue
├── layouts/GalleryLayout.vue              # header, footer, dark mode
├── lib/{api,visitor,school,format}.ts     # helper API/localStorage/identitas
└── types/gallery.ts

routes/web.php                             # semua route publik & admin
```

---

## 3. Instalasi di Komputer Lokal

### Yang dibutuhkan

- PHP **8.3+** dengan ekstensi `gd`, `fileinfo`, `pdo_sqlite`/`pdo_mysql`
- Composer 2
- Node.js 20+ dan npm

### Langkah

```bash
# 1. Install dependency PHP & JavaScript
composer install
npm install

# 2. Siapkan file environment
cp .env.example .env
php artisan key:generate

# 3. Buat database SQLite (paling cepat untuk pemula)
touch database/database.sqlite

# 4. Jalankan migrasi + data contoh
php artisan migrate --seed

# 5. Buat symlink agar gambar bisa diakses browser
php artisan storage:link

# 6. Jalankan server
npm run dev        # terminal 1
php artisan serve  # terminal 2
```

Buka **http://localhost:8000**.

> Di Windows, perintah `touch` bisa diganti dengan membuat file kosong
> `database/database.sqlite` manual. Jika memakai Laravel Herd, buka
> `http://galeri-sekolah.test` sesuai nama folder proyek.

### Akun admin hasil seed

| Email                | Password   |
| -------------------- | ---------- |
| `admin@sekolah.test` | `password` |

**Segera ganti password** setelah login pertama (menu profil di kanan bawah
sidebar). Jangan pakai akun ini di server produksi.

Registrasi publik (`/register`) sengaja dimatikan, jadi tidak ada orang yang
bisa membuat akun sendiri. Akun admin baru hanya bisa dibuat lewat seeder atau
perintah `php artisan tinker`.

---

## 4. Skema Database

Semua tabel dibuat oleh file migrasi di `database/migrations/`.

### `users`

| Kolom             | Tipe        | Keterangan                       |
| ----------------- | ----------- | -------------------------------- |
| id                | bigint PK   |                                  |
| name              | string      |                                  |
| email             | string unik |                                  |
| email_verified_at | timestamp   |                                  |
| password          | string      | hash bcrypt                      |
| is_admin          | boolean     | `true` = boleh masuk panel admin |
| timestamps        |             |                                  |

### `categories`

| Kolom      | Tipe        | Keterangan      |
| ---------- | ----------- | --------------- |
| id         | bigint PK   |                 |
| name       | string      | contoh: Upacara |
| slug       | string unik | dibuat otomatis |
| timestamps |             |                 |

### `photos`

| Kolom       | Tipe          | Keterangan                 |
| ----------- | ------------- | -------------------------- |
| id          | bigint PK     |                            |
| title       | string        |                            |
| description | text nullable |                            |
| image_path  | string        | path WebP di disk `public` |
| category_id | FK nullable   | `nullOnDelete`             |
| event_date  | date nullable |                            |
| timestamps  |               |                            |

### `likes`

| Kolom      | Tipe       | Keterangan            |
| ---------- | ---------- | --------------------- |
| id         | bigint PK  |                       |
| photo_id   | FK         | cascade delete        |
| visitor_id | string(64) | UUID acak per browser |
| timestamps |            |                       |

**Unik:** (`photo_id`, `visitor_id`) — satu browser hanya bisa like sekali.

### `comments`

| Kolom      | Tipe       | Keterangan                    |
| ---------- | ---------- | ----------------------------- |
| id         | bigint PK  |                               |
| photo_id   | FK         | cascade delete                |
| name       | string(50) |                               |
| content    | text       | teks polos (tag HTML dibuang) |
| timestamps |            |                               |

### Memakai MySQL

Buat database di cPanel/phpMyAdmin, lalu ubah `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=user_database
DB_PASSWORD=password_database
```

Jalankan ulang:

```bash
php artisan config:clear
php artisan migrate --seed
```

Migrasi kompatibel untuk SQLite maupun MySQL, jadi skema tidak perlu diubah.

---

## 5. Environment Variables Penting

| Variabel          | Contoh                             | Keterangan                                 |
| ----------------- | ---------------------------------- | ------------------------------------------ |
| `APP_NAME`        | `"Galeri Sekolah"`                 | tampil di judul browser                    |
| `APP_ENV`         | `local` / `production`             |                                            |
| `APP_DEBUG`       | `true` lokal, **`false` produksi** |                                            |
| `APP_URL`         | `https://galeri.sekolah.sch.id`    | **wajib benar** agar URL gambar valid      |
| `DB_CONNECTION`   | `sqlite` / `mysql`                 |                                            |
| `FILESYSTEM_DISK` | `local`                            | gambar galeri selalu memakai disk `public` |
| `SESSION_DRIVER`  | `database` / `file`                |                                            |
| `CACHE_STORE`     | `database` / `file`                | dipakai rate limiter                       |

Catatan: `APP_URL` dipakai untuk membentuk URL gambar. Jika salah, gambar
bisa 404 walau file ada.

---

## 6. Panduan Deploy

### Opsi A — Hosting cPanel / shared hosting (direkomendasikan)

1. **Siapkan PHP 8.3+** di cPanel (menu _Select PHP Version_) dan aktifkan
   ekstensi `gd`, `fileinfo`, `pdo_mysql`, `mbstring`, `openssl`.
2. **Upload proyek** ke folder di luar `public_html`, misalnya
   `/home/user/galeri-sekolah`. Lalu arahkan domain/subdomain ke folder
   `galeri-sekolah/public` (menu _Domains_ → document root).
   Jika tidak bisa mengubah document root, isi `public_html` dengan isi folder
   `public`, lalu sesuaikan `index.php` agar menunjuk ke `../galeri-sekolah`.
3. **Install dependency** (lewat Terminal cPanel):
    ```bash
    composer install --no-dev --optimize-autoloader
    npm ci && npm run build
    ```
    Jika Node tidak tersedia, jalankan `npm run build` di komputer lalu upload
    folder `public/build`.
4. **Buat database MySQL** di cPanel dan isi `.env` produksi:
    ```dotenv
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=https://domain-sekolah.sch.id
    DB_CONNECTION=mysql
    DB_DATABASE=...
    DB_USERNAME=...
    DB_PASSWORD=...
    ```
5. **Migrasi, seed, dan link storage:**
    ```bash
    php artisan migrate --seed --force
    php artisan storage:link
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
    ```
6. **Permission:** pastikan folder `storage/` dan `bootstrap/cache/` dapat
   ditulis (biasanya `755` untuk folder; `775` bila perlu).
7. Login admin, ganti password seed, lalu hapus/ubah data contoh bila tidak
   diperlukan.

### Opsi B — VPS / Laravel Forge / Laravel Cloud

Sama seperti cPanel, tetapi document root diarahkan ke `public/`. Gunakan
Nginx/Apache standar Laravel, lalu jalankan langkah migrasi dan cache di atas.

### Apakah bisa Vercel + Supabase?

**Tidak disarankan untuk stack ini.** Vercel adalah platform serverless untuk
JavaScript, sedangkan proyek ini adalah aplikasi Laravel (PHP) dengan upload
file ke disk lokal. Supabase juga bukan pengganti penyimpanan file Laravel
secara langsung. Untuk hasil paling sederhana dan murah, gunakan **hosting
cPanel** atau VPS. Jika ingin serverless, perlu refactor besar (API terpisah,
object storage S3, dsb.) di luar cakupan proyek ini.

---

## 7. Keamanan yang Sudah Diterapkan

- Route admin dilindungi middleware `auth` + `admin` (`is_admin`).
- Upload divalidasi: hanya JPG/PNG/WebP, maksimal 5 MB, maksimal 20 file.
- Semua input pengguna divalidasi di server; komentar dibersihkan dengan
  `strip_tags()` sehingga `<script>` tidak dieksekusi.
- Vue melakukan escaping otomatis saat menampilkan teks.
- Query memakai Eloquent/parameter binding → aman dari SQL injection.
- CSRF aktif untuk semua request (termasuk fetch dari halaman galeri).
- Like unik per `photo_id + visitor_id`; komentar dibatasi 5/menit per IP.
- Password admin di-hash, tidak pernah disimpan sebagai teks biasa.

---

## 8. Kustomisasi Cepat

| Ingin mengubah                                  | File                                                                                        |
| ----------------------------------------------- | ------------------------------------------------------------------------------------------- |
| Nama sekolah, alamat, telepon, email, jam, logo | `resources/js/lib/school.ts`                                                                |
| File gambar logo sekolah                        | `public/images/logo-sekolah.png`                                                            |
| Ikon tab browser (favicon)                      | `public/favicon.ico` dan `public/favicon.svg`                                               |
| Nama di panel admin / judul aplikasi            | `APP_NAME` di `.env` (opsional `VITE_APP_NAME`)                                             |
| Warna utama (biru/hijau)                        | kelas Tailwind `sky-*` / `emerald-*` di `GalleryLayout.vue`, `Gallery.vue`, dan panel admin |
| Teks hero & deskripsi                           | `resources/js/pages/Gallery.vue`                                                            |
| Jumlah like/komentar rate limit                 | `routes/web.php` (`throttle:5,1`, `throttle:30,1`)                                          |
| Ukuran/kompresi gambar                          | `app/Support/ImageOptimizer.php`                                                            |
| Data awal                                       | `database/seeders/DatabaseSeeder.php`                                                       |

Setelah mengubah frontend, jalankan `npm run build` (produksi) atau biarkan
`npm run dev` berjalan saat pengembangan.

### 8.1 Ganti nama dan alamat sekolah

1. Buka `resources/js/lib/school.ts`.
2. Ubah `name` (nama lengkap), `shortName` (nama pendek), dan `tagline`.
3. Ubah `address` menjadi alamat sekolah yang benar, lalu sesuaikan `phone`,
   `whatsapp`, `email`, `instagram`, dan `hours`.
4. Simpan. Perubahan langsung muncul di header, footer, judul tab, dan meta
   deskripsi karena semuanya membaca `SCHOOL`.
5. Jalankan `npm run build` untuk produksi (atau cukup andalkan `npm run dev`).

Opsional: ganti `APP_NAME` di `.env` menjadi `Galeri Sekolah` agar logo teks di
panel admin ikut berubah.

### 8.2 Ganti logo sekolah

1. Siapkan file logo (PNG transparan atau SVG, sebaiknya persegi, mis. 512×512).
2. Simpan sebagai `public/images/logo-sekolah.png`.
    - Nama lain juga boleh, mis. `public/images/logo.png`; cukup sesuaikan
      nilainya di langkah 3.
3. Buka `resources/js/lib/school.ts` dan isi:

    ```ts
    logo: '/images/logo-sekolah.png',
    ```

4. Simpan lalu jalankan `npm run build`.
5. Jika `logo` dikosongkan (`logo: ''`), header dan footer kembali memakai ikon
   topi wisuda bawaan.

Logo dipakai otomatis di header dan footer lewat komponen
`resources/js/components/gallery/SchoolLogo.vue`. Untuk ikon tab browser, ganti
`public/favicon.ico` (dan `public/favicon.svg` bila ada).

---

## 9. Perintah Berguna

```bash
php artisan migrate:fresh --seed   # reset database + isi data contoh
php artisan storage:link           # buat link gambar
php artisan test                   # jalankan seluruh test
vendor/bin/pint                    # rapikan gaya kode PHP
composer types:check               # analisis statis PHP
npm run types:check                # cek TypeScript
npm run build                      # build aset produksi
```

---

## 10. Catatan Teknis

- Gambar disimpan di `storage/app/public/photos` dan thumbnail di
  `storage/app/public/photos/thumbs`. Publikasikan dengan `php artisan storage:link`.
- Foto contoh di `database/seeders/assets` hanya dipakai saat seeding dan
  dikompres ulang oleh `ImageOptimizer`.
- Like memakai UUID di `localStorage` (`galeri:visitor-id`), sedangkan daftar
  foto yang sudah di-like disimpan di `galeri:liked-photos`.
- Untuk jumlah foto sangat besar (ribuan), filter dan pencarian sebaiknya
  dipindah ke server-side dengan pagination. Versi ini memuat semua foto
  sekaligus agar pencarian terasa instan.
