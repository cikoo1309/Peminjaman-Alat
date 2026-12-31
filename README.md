# DwiGear - Sistem Peminjaman Alat SMK TI Dwiguna

Sistem manajemen peminjaman alat/peralatan laboratorium untuk SMK TI Dwiguna. Dibangun dengan Laravel 13, Tailwind CSS 4, dan Pest.

---

## Fitur Utama

### 3 Panel Berbasis Role

| Role | Username | Password | Fitur |
|------|----------|----------|-------|
| **Admin** | `admin` | `password` | Kelola user, kategori, alat, peminjaman, pengembalian, log aktivitas |
| **Petugas** | `petugas` | `password` | Persetujuan peminjaman, terbitkan kode, verifikasi pengembalian, laporan |
| **Peminjam** | `budi` / `siti` | `password` | Browse alat, keranjang, ajukan pinjam, redeem kode, ajukan kembali |

### Alur Peminjaman (6 Kode Unik)

1. **Pengajuan** → Peminjam pilih alat → ajukan
2. **Persetujuan** → Petugas setujui/tolak → terbitkan **Kode Pinjam (6 char)**
3. **Ambil Alat** → Peminjam redeem **Kode Pinjam** → status `Dipinjam`
4. **Ajukan Kembali** → Peminjam ajukan pengembalian
5. **Verifikasi** → Petugas cek kondisi → terbitkan **Kode Kembali (6 char)**
6. **Selesai** → Peminjam redeem **Kode Kembali** → status `Dikembalikan`

---

## Persyaratan Sistem

- **PHP** >= 8.3
- **Composer** 2.x
- **Node.js** >= 20 + npm
- **MySQL** >= 8.0 / MariaDB >= 10.6
- **Git**

---

## Instalasi Cepat (One-Command)

```bash
# Clone & masuk direktori
git clone <repository-url> peminjaman-alat
cd peminjaman-alat

# Jalankan setup otomatis (install deps, env, key, migrate, seed, build assets)
composer run setup
```

> Script `composer run setup` akan:
> 1. `composer install`
> 2. Copy `.env.example` → `.env`
> 3. Generate `APP_KEY`
> 4. `php artisan migrate --force`
> 5. `npm install --ignore-scripts`
> 6. `npm run build`

---

## Instalasi Manual (Step-by-Step)

### 1. Install Dependensi PHP

```bash
composer install
```

### 2. Konfigurasi Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` sesuaikan database:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dwigear
DB_USERNAME=root
DB_PASSWORD=your_password

# Opsional: nominal denda per hari (default 2000)
DWIGEAR_DENDA_PER_HARI=2000
```

### 3. Buat Database & Migrasi

```bash
# Buat database MySQL terlebih dahulu
mysql -u root -p -e "CREATE DATABASE dwigear CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Jalankan migrasi + seeder
php artisan migrate --seed
```

### 4. Install & Build Frontend Assets

```bash
npm install --ignore-scripts
npm run build
```

---

## Menjalankan Aplikasi

### Development (Hot Reload)

```bash
composer run dev
```

Menjalankan secara bersamaan:
- **PHP Server** → `http://localhost:8000`
- **Queue Worker** → memproses job background
- **Vite Dev Server** → hot reload CSS/JS

### Production

```bash
# Optimasi
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Jalankan server
php artisan serve --host=0.0.0.0 --port=8000

# Jalankan queue worker (terminal terpisah)
php artisan queue:work --daemon
```

---

## Testing

```bash
# Jalankan semua test (Pest)
composer run test

# Atau langsung
php artisan test

# Test spesifik
php artisan test --filter=DwiGearWorkflowTest
```

---

## Struktur Project Penting

```
app/
├── Enums/              # UserRole, StatusPeminjaman, KondisiAlat
├── Http/
│   ├── Controllers/    # Admin, Petugas, Peminjam, Auth
│   └── Middleware/     # RoleMiddleware, PreventBackHistory
├── Models/             # User, Alat, Kategori, Peminjaman, DetailPeminjaman, Pengembalian, LogAktivitas
└── Services/           # PeminjamanService, UniqueCodeGenerator, ActivityLogger

database/
├── migrations/         # Schema tabel + MySQL routines (trigger, function)
├── seeders/            # DatabaseSeeder (data demo lengkap)
└── factories/          # Model factories untuk testing

resources/views/
├── admin/              # Panel admin
├── petugas/            # Panel petugas
├── peminjam/           # Panel peminjam
├── components/         # Blade components (badge, card, OTP input)
└── layouts/            # app.blade.php, guest.blade.php

routes/web.php          # Semua route web (3 panel + auth)
```

---

## Konfigurasi Tambahan

### Denda Keterlambatan

Default `2000` per hari. Ubah di `.env`:

```env
DWIGEAR_DENDA_PER_HARI=5000
```

### Session & Queue

Menggunakan database driver (sudah dikonfigurasi di `.env.example`):

```env
SESSION_DRIVER=database
QUEUE_CONNECTION=database
CACHE_STORE=database
```

---

## Akun Demo (Setelah `migrate --seed`)

| Role | Username | Password | Nama |
|------|----------|----------|------|
| Admin | `admin` | `password` | Administrator IT |
| Petugas | `petugas` | `password` | Raka Pratama |
| Peminjam | `budi` | `password` | Budi Santoso (XII RPL 1) |
| Peminjam | `siti` | `password` | Siti Rahma (XI TKJ 2) |

---

## Troubleshooting

### "Unable to locate file in Vite manifest"
```bash
npm run build
# atau untuk development
npm run dev
```

### Permission Error Storage
```bash
chmod -R 775 storage bootstrap/cache
```

### Key Already Set / APP_KEY Error
```bash
php artisan key:generate --force
```

### Database Connection Refused
- Pastikan MySQL service running
- Cek kredensial di `.env`
- Pastikan database `dwigear` sudah dibuat

---

## Lisensi

Proyek ini untuk keperluan UKK / pembelajaran SMK TI Dwiguna.