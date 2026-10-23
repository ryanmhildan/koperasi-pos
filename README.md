<div align="center">

# Koperasi POS

**Aplikasi point of sale dan manajemen koperasi untuk mengelola transaksi, inventori, simpanan, pinjaman, dan layanan anggota dalam satu sistem.**

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](composer.json)
[![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white)](composer.json)
[![Livewire](https://img.shields.io/badge/Livewire-3-FB70A9?logo=livewire&logoColor=white)](composer.json)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white)](package.json)
[![Database](https://img.shields.io/badge/database-SQLite%20(default)-003B57?logo=sqlite&logoColor=white)](.env.example)

[Fitur](#fitur) · [Tangkapan layar](#tangkapan-layar) · [Alur kerja](#alur-kerja) · [Mulai cepat](#mulai-cepat) · [Akun demo](#akun-demo) · [Pengujian](#pengujian)

</div>

---

## Tentang

Koperasi POS menyatukan operasional toko dan layanan keuangan koperasi. Aplikasi ini menyediakan
kasir dan pengelolaan stok untuk operasional harian, serta fitur simpanan, pinjaman, dan angsuran
untuk anggota.

## Fitur

| Modul | Yang bisa dilakukan |
|---|---|
| **Point of sale** | Memproses transaksi kasir, mengelola cash drawer, dan melihat riwayat transaksi. |
| **Inventori** | Mengelola produk, kategori, satuan, lokasi, harga, stok, pergerakan stok, dan penerimaan barang (GRN). |
| **Keuangan koperasi** | Mengelola simpanan, pinjaman, angsuran, pembayaran angsuran, dan pencairan tunai. |
| **Portal anggota** | Melihat ringkasan, simpanan, pinjaman, angsuran, pencairan, dan riwayat wallet milik sendiri. |
| **Laporan** | Meninjau riwayat transaksi dan shift kasir. |
| **Pengguna dan akses** | Mengelola pengguna serta peran dan izin Admin, Kasir, dan Anggota. |
| **Antarmuka** | Menggunakan komponen reaktif Livewire dengan styling Tailwind CSS. |

## Tangkapan layar

![Pratinjau halaman dashboard](public/dashboard.png)

<sub>Gambar di atas merupakan pratinjau yang tersedia di repository, bukan tangkapan layar data produksi.</sub>

## Alur kerja

```mermaid
flowchart LR
    K["Kasir"] --> POS["Transaksi POS"]
    POS --> S["Stok dan pergerakan stok"]
    POS --> L["Riwayat transaksi"]
    G["Penerimaan barang (GRN)"] --> S
    A["Anggota"] --> SIM["Simpanan"]
    A --> PIN["Pinjaman"]
    PIN --> ANG["Angsuran"]
    A --> PORTAL["Ringkasan dan riwayat pribadi"]
    SIM --> PORTAL
    ANG --> PORTAL
    POS --> R["Laporan transaksi dan shift"]
```

## Arsitektur

```mermaid
flowchart LR
    U([Browser]) --> L["Laravel 11<br/>Routes, controllers, Livewire"]
    L --> DB[("Database<br/>SQLite default")]
    L --> UI["Vite + Tailwind CSS"]
```

Laravel menangani autentikasi, routing, logika aplikasi, dan akses data. Sebagian besar halaman
operasional dibangun sebagai komponen Livewire.

| Lapisan | Teknologi |
|---|---|
| Backend | PHP 8.2+, Laravel 11 |
| UI | Livewire 3, Laravel Breeze, Tailwind CSS 3, Vite |
| Database | SQLite secara default; konfigurasi koneksi mengikuti Laravel |
| Akses berbasis peran | Spatie Laravel Permission |
| Wallet | Bavix Laravel Wallet |
| Pengujian | PHPUnit |

## Mulai cepat

**Prasyarat:** PHP 8.2+, Composer, Node.js dan npm, serta Git. Dependensi Composer proyek juga
mensyaratkan ekstensi PHP `pgsql`; konfigurasi database bawaan menggunakan SQLite sehingga ekstensi
`pdo_sqlite` juga perlu aktif.

Contoh berikut menggunakan PowerShell di Windows:

```powershell
# Clone repository
git clone https://github.com/ryanmhildan/koperasi-pos.git
Set-Location koperasi-pos

# Pasang dependensi
composer install
npm ci

# Buat konfigurasi lokal dan database SQLite jika belum ada
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File database\database.sqlite | Out-Null
}

# Siapkan aplikasi dan data awal
php artisan key:generate
php artisan migrate --seed

# Jalankan server, worker, log viewer, dan Vite untuk pengembangan
composer run dev
```

Buka <http://localhost:8000>. Jika Anda sudah memiliki `.env`, periksa konfigurasi database dan
`APP_KEY` tanpa menimpa file tersebut. Untuk database selain SQLite, sesuaikan variabel `DB_*`
sebelum menjalankan migrasi.

## Akun demo

Seeder membuat akun berikut dengan kata sandi awal yang sama:

| Peran | Email | Kata sandi |
|---|---|---|
| Admin | `admin@koperasi.com` | `password` |
| Kasir | `kasir1@koperasi.com` | `password` |
| Anggota | `anggota1@koperasi.com` sampai `anggota5@koperasi.com` | `password` |

Akun ini hanya untuk pengembangan lokal. Ganti kata sandi sebelum penggunaan nyata dan jangan
gunakan kredensial demo di lingkungan produksi.

## Pengujian

Jalankan test suite Laravel:

```powershell
php artisan test
```

Buat build aset frontend:

```powershell
npm run build
```

## Struktur repository

```text
app/
  Http/Controllers/    Controller HTTP
  Livewire/            Halaman dan komponen interaktif
  Models/              Model Eloquent
database/
  migrations/          Skema database
  seeders/             Peran, izin, pengguna, dan data awal
resources/
  css/                 Sumber stylesheet
  js/                  Sumber JavaScript
  views/               Template Blade
routes/                Definisi route aplikasi
tests/
  Feature/             Pengujian fitur dan alur aplikasi
  Unit/                Pengujian unit
```

## Konfigurasi dan keamanan

- Konfigurasi lokal disimpan di `.env`; file tersebut tidak boleh dimasukkan ke repository.
- `.env.example` menggunakan SQLite sebagai konfigurasi database awal.
- Akses fitur aplikasi dibatasi menggunakan autentikasi, peran, dan izin.
- Ganti kredensial bawaan seeder sebelum aplikasi digunakan di luar pengembangan lokal.
