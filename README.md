# CatatKeu

Aplikasi pencatatan keuangan keluarga berbasis PHP Native. Semua data (transaksi, budget, laporan) bersifat shared antar anggota keluarga.

## Fitur

- Transaksi pemasukan & pengeluaran dengan kategori
- Budget per periode (rentang tanggal bebas)
- Laporan dengan grafik per periode budget
- Manajemen user & hak akses (admin & member)
- Tampilan responsif (desktop & mobile)

## Persyaratan

- PHP >= 8.0
- MySQL >= 5.7 / MariaDB >= 10.3
- Apache dengan `mod_rewrite` aktif (Laragon sudah include)

## Instalasi

### 1. Clone / salin project

```bash
git clone <repo-url> C:/laragon/www/catatankeuangan
```

### 2. Buat database

```sql
CREATE DATABASE keuangan_keluarga CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lalu import skema:

```bash
mysql -u root keuangan_keluarga < database.sql
```

### 3. Konfigurasi environment

```bash
cp .env.example .env
```

Edit `.env` sesuai kebutuhan:

```env
APP_ENV=local        # local | production
APP_BASE=            # kosong jika pakai virtual host, isi /catatankeuangan jika via localhost/subfolder

DB_HOST=localhost
DB_NAME=keuangan_keluarga
DB_USER=root
DB_PASS=
DB_CHARSET=utf8mb4
```

### 4. Akses aplikasi

**Via virtual host (direkomendasikan):**

Laragon otomatis membuat virtual host untuk setiap folder di `www`. Buka:

```
http://catatankeuangan.test
```

**Via subfolder:**

Ubah `.env`:

```env
APP_BASE=/catatankeuangan
```

Dan sesuaikan `.htaccess`:

```apache
RewriteBase /catatankeuangan/
```

Lalu buka `http://localhost/catatankeuangan`.

## Environment

| Variable     | Default              | Keterangan                              |
|--------------|----------------------|-----------------------------------------|
| `APP_ENV`    | `production`         | `local` aktifkan error reporting        |
| `APP_BASE`   | *(kosong)*           | Prefix URL, kosong jika pakai vhost     |
| `DB_HOST`    | `localhost`          | Host database                           |
| `DB_NAME`    | `keuangan_keluarga`  | Nama database                           |
| `DB_USER`    | `root`               | Username database                       |
| `DB_PASS`    | *(kosong)*           | Password database                       |
| `DB_CHARSET` | `utf8mb4`            | Charset koneksi                         |

## Struktur Folder

```
catatankeuangan/
├── config/
│   └── db.php              # Konfigurasi database & helper functions
├── partials/
│   ├── header.php
│   ├── sidebar.php
│   └── footer.php
├── src/
│   ├── auth/               # Login, register, logout
│   ├── admin/              # Kelola user & hak akses
│   ├── budgets/            # CRUD budget
│   ├── categories/         # CRUD kategori
│   ├── dashboard/
│   ├── reports/
│   └── transactions/       # CRUD transaksi
├── .env                    # Konfigurasi lokal (tidak di-commit)
├── .env.example            # Template konfigurasi
├── .htaccess
├── database.sql            # Skema & data awal
└── index.php               # Router utama
```

## Akun Default

Setelah import `database.sql`, login dengan:

| Role  | Email               | Password |
|-------|---------------------|----------|
| Admin | admin@catatankeu.id | admin123 |
