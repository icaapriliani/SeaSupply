# Panduan Deploy Online 24 Jam — SeaSupply (Laravel 12 + MySQL)

Dokumen ini berisi langkah praktis agar aplikasi **SeaSupply** dapat diakses secara online dari laptop atau HP lain tanpa mengekstrak kode.

---

## Pilihan 1: Cloud PaaS (Railway — Langsung Terhubung ke GitHub)

Cocok jika ingin *deploy* langsung dari repositori GitHub `icaapriliani/SeaSupply`.

1. **Merge Pull Request** di GitHub (`feature/align-system-and-docs` ke `main`).
2. Buat proyek baru di **Railway** (`Deploy from GitHub repo`) dan pilih repo `SeaSupply`.
3. Tambahkan layanan database **MySQL** di proyek Railway yang sama.
4. Atur **Environment Variables** di layanan web Laravel Railway:
   - `APP_NAME=SeaSupply`
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_KEY=` *(isi dengan hasil `php artisan key:generate --show`)*
   - `APP_URL=https://<domain-railway-kamu>.up.railway.app`
   - `DB_CONNECTION=mysql`
   - `DB_HOST=${{MySQL.MYSQLHOST}}`
   - `DB_PORT=${{MySQL.MYSQLPORT}}`
   - `DB_DATABASE=${{MySQL.MYSQLDATABASE}}`
   - `DB_USERNAME=${{MySQL.MYSQLUSER}}`
   - `DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}`
   - `SESSION_DRIVER=database`
   - `FILESYSTEM_DISK=public`
5. Setelah *deploy* pertama berhasil, jalankan perintah *seeding* awal satu kali dari Railway CLI / Shell:
   ```bash
   php artisan db:seed --class=SimulationSeeder --force
   ```
6. Buka link `https://<domain-railway-kamu>.up.railway.app` di browser.

> **Catatan Upload Gambar di Cloud PaaS:** Pada Railway, penyimpanan lokal container dapat terhapus saat *redeploy*; gunakan **Railway Volume** pada `/app/storage/app/public` jika ingin foto bukti transfer bertahan permanen di antara *redeploy*.

---

## Pilihan 2: Shared / Cloud Hosting Indonesia (cPanel — Hostinger, Rumahweb, Domainesia, Niagahoster)

Cocok jika sudah punya paket *shared hosting* atau domain `.my.id` / `.com`:

1. Pastikan versi PHP di cPanel minimal **PHP 8.2 / 8.3** dan aktifkan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`.
2. Di komputer lokal, jalankan `npm run build` agar folder `public/build` tersedia, lalu unggah proyek ke server (via Git Version Control cPanel atau ZIP).
3. Arahkan *Document Root* domain/subdomain ke folder `public/` milik Laravel.
4. Buat database MySQL dan user di menu **MySQL Databases** cPanel, lalu salin detailnya ke file `.env` server (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domainkamu.com`, `DB_*`).
5. Melalui menu **Terminal** di cPanel (di folder proyek):
   ```bash
   composer install --no-dev --optimize-autoloader
   php artisan key:generate --force
   php artisan migrate --force
   php artisan db:seed --class=SimulationSeeder --force
   php artisan storage:link
   php artisan optimize
   ```

---

## Akun Bawaan Setelah Seeding (`SimulationSeeder`)
- **Owner:** `hasan@seasupply.local` / `password123`
- **Pegawai:** `rian@seasupply.local` / `password123`
- **Pembeli:** `ahmad.pamekasan@seasupply.local` atau `siti.sumenep@seasupply.local` / `password123` (atau daftar akun baru lewat `/register`)
