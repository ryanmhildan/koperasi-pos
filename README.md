# Koperasi POS

Aplikasi point of sale dan manajemen koperasi berbasis Laravel. Sistem ini menggabungkan transaksi kasir dan inventori dengan pengelolaan simpanan, pinjaman, angsuran, serta akses anggota.

## Fitur

- **Point of sale** untuk transaksi kasir dan riwayat transaksi.
- **Inventori** untuk produk, kategori, satuan, lokasi, stok, pergerakan stok, dan penerimaan barang (GRN).
- **Keuangan koperasi** untuk simpanan, pinjaman, angsuran, dan pencairan tunai.
- **Portal anggota** untuk melihat ringkasan dan riwayat keuangan pribadi.
- **Laporan** transaksi dan riwayat shift.
- **Akses berbasis peran dan izin** menggunakan Spatie Laravel Permission.
- **Antarmuka reaktif** menggunakan Livewire dan Tailwind CSS.

## Teknologi

| Komponen | Teknologi |
| --- | --- |
| Backend | PHP 8.2+, Laravel 11 |
| UI | Livewire 3, Tailwind CSS, Vite |
| Database | SQLite secara default; dapat disesuaikan melalui konfigurasi Laravel |
| Akses | Laravel Breeze, Spatie Laravel Permission |
| Wallet | Bavix Laravel Wallet |

## Persyaratan

- PHP 8.2 atau lebih baru, dengan ekstensi yang dibutuhkan Laravel dan `pgsql` (diwajibkan oleh dependensi Composer proyek).
- Composer.
- Node.js dan npm.
- Git.
- Database sesuai konfigurasi pada berkas `.env`.

> `.env.example` menggunakan SQLite. Pastikan ekstensi SQLite PHP aktif. Bila menggunakan PostgreSQL, siapkan server/database lalu sesuaikan variabel `DB_*`.

## Instalasi Lokal

Clone repository dan masuk ke folder proyek:

```bash
git clone https://github.com/ryanmhildan/koperasi-pos.git
cd koperasi-pos
```

> Contoh perintah berikut ditulis untuk PowerShell di Windows.

Pasang dependensi PHP dan JavaScript:

```powershell
composer install
npm install
```

Siapkan konfigurasi lokal dan database SQLite:

```powershell
Copy-Item .env.example .env
if (-not (Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
php artisan key:generate
```

Jalankan migrasi dan data contoh:

```powershell
php artisan migrate --seed
```

> Jika Anda sudah memiliki `.env`, jangan menimpanya dengan `.env.example`. Cukup pastikan nilai database dan `APP_KEY` sudah benar.

Jalankan aplikasi dalam mode pengembangan:

```powershell
composer run dev
```

Buka [http://localhost:8000](http://localhost:8000). Perintah tersebut menjalankan server Laravel, queue worker, log viewer, dan Vite.

## Akun Demo

Seeder membuat akun admin berikut:

| Email | Kata sandi |
| --- | --- |
| `admin@koperasi.com` | `password` |

> Akun ini hanya untuk pengembangan lokal. Ganti kata sandinya dan jangan gunakan kredensial demo di lingkungan produksi.

## Pengembangan dan Pengujian

Jalankan test suite Laravel:

```powershell
php artisan test
```

Buat aset frontend untuk build:

```powershell
npm run build
```

## Konfigurasi Database

Konfigurasi koneksi berada di `.env`. Untuk menggunakan database selain SQLite, ubah nilai `DB_CONNECTION` dan variabel koneksi terkait, lalu jalankan migrasi:

```powershell
php artisan migrate --seed
```

> Jangan pernah mengunggah `.env`, kredensial database, token, atau kunci aplikasi ke repository.

## Lisensi

Periksa berkas lisensi atau kebijakan distribusi repository sebelum menggunakan proyek ini di luar lingkungan internal.
