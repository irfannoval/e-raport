# Panduan Deploy E-Rapor Pesantren ke Railway

Semua file konfigurasi Docker (`Dockerfile`, `.dockerignore`, `docker/start.sh`, `railway.toml`) sudah disiapkan. Ikuti langkah berikut untuk menaikkan aplikasi ke Railway.

---

## 1. Push Proyek ke GitHub

Pastikan file `.env` dan `database/database.sqlite` **tidak** ikut ter-push (`.env` sudah ada di `.gitignore`).

```bash
git init
git add .
git commit -m "Siap deploy E-Rapor Pesantren ke Railway"
git branch -M main
git remote add origin https://github.com/USERNAME_KAMU/e-raport.git
git push -u origin main
```

---

## 2. Buat Project & Database MySQL di Railway

1. Daftar / login di [https://railway.com](https://railway.com) (bisa login pakai GitHub, tanpa kartu kredit).
2. Klik **New Project** → **Deploy from GitHub repo** → pilih repo `e-raport`.
3. Setelah service web muncul, klik tombol **+ Create** (di dalam canvas project yang sama) → **Database** → **Add MySQL**.
4. Tunggu beberapa detik sampai MySQL berstatus **Active**.

---

## 3. Atur Environment Variables (Variables)

Klik **service Laravel (`e-raport`)** → tab **Variables** → tambahkan variabel berikut:

### Wajib (Aplikasi)
```env
APP_NAME="E-Rapor Pesantren"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:ISI_DENGAN_HASIL_php_artisan_key_generate_--show
APP_URL=https://NAMA-DOMAIN.up.railway.app
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=id_ID

LOG_CHANNEL=stderr
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

> Untuk mendapatkan `APP_KEY` baru, jalankan di terminal lokal:
> ```bash
> php artisan key:generate --show
> ```

### Wajib (Koneksi MySQL ke Service Railway)
Gunakan **Reference Variables** bawaan Railway (paste persis seperti ini):
```env
DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
```

### Opsional (Buat Akun Admin Pertama Otomatis)
Karena `DemoUserSeeder` otomatis dimatikan di `production`, isi 3 variabel ini agar akun admin langsung dibuat saat container pertama kali menyala:
```env
ADMIN_NAME="Administrator Pondok"
ADMIN_USERNAME=admin_pondok
ADMIN_PASSWORD=GantiPasswordKuatMinimal8Karakter
```

*(Setelah berhasil login pertama kali, kamu boleh menghapus `ADMIN_PASSWORD` dari tab Variables demi keamanan.)*

---

## 4. Aktifkan Domain Publik (HTTPS)

1. Klik service Laravel → tab **Settings** → bagian **Networking** → klik **Generate Domain**.
2. Salin domain `https://xxxx.up.railway.app` yang muncul.
3. Update variabel **`APP_URL`** di tab **Variables** agar sama persis dengan domain tersebut, lalu klik **Redeploy**.

---

## 5. Selesai!

Buka `https://xxxx.up.railway.app` di browser:
- Otomatis mengarah ke `/admin/login` (Bahasa Indonesia).
- Login dengan **`ADMIN_USERNAME`** & **`ADMIN_PASSWORD`** yang tadi diset.
- Fitur yang sudah otomatis aktif:
  - PHP 8.4 + ekstensi `intl`, `gd`, `zip`, `pdo_mysql`, `mbstring`, `xml`, `bcmath`, `opcache`.
  - Migrasi tabel & seeder awal (`profil_lembaga`, `komponen`, `kelas`).
  - Render PDF Arab RTL (mPDF) & Backup/Restore Excel (OpenSpout).
  - HTTPS otomatis sehingga **PWA** langsung bisa di-install dari Chrome/HP.

---

### Catatan untuk Demo
- Pada **Free Plan**, jika aplikasi tidak diakses selama 5–10 menit akan masuk mode *sleep* dan bangun kembali otomatis saat ada pengunjung.
- Disk container bersifat sementara (ephemeral). Untuk demo, file logo yang diunggah bisa hilang jika container di-redeploy/restart. Untuk pemakaian resmi pondok, tambahkan **Railway Volume** pada `/var/www/html/storage/app/public`.
