<div align="center">

# Koperasi POS

**Aplikasi kasir (point of sale) dan manajemen koperasi: transaksi, stok, simpanan, pinjaman, dan layanan anggota dalam satu sistem.**

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](composer.json)
[![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?logo=laravel&logoColor=white)](composer.json)
[![Livewire](https://img.shields.io/badge/Livewire-3-FB70A9?logo=livewire&logoColor=white)](composer.json)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white)](package.json)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-required-4169E1?logo=postgresql&logoColor=white)](.env.example)

[Fitur](#fitur) · [Tangkapan layar](#tangkapan-layar) · [Mulai cepat](#mulai-cepat) · [Akun demo](#akun-demo) · [Pengujian](#pengujian) · [Deploy](#deploy)

</div>

---

## Tentang

Koperasi POS menyatukan operasional toko dan layanan keuangan koperasi. Kasir memproses penjualan
dan shift, admin mengelola stok serta simpanan dan pinjaman, dan anggota dapat melihat saldo serta
angsurannya sendiri.

## Fitur

| Modul | Yang bisa dilakukan |
|---|---|
| **Kasir (POS)** | Buka/tutup shift per lokasi, keranjang belanja, diskon, bayar tunai atau via wallet anggota, cetak struk thermal (otomatis atau ulang), pintasan keyboard (F1–F9). |
| **Inventori** | Produk, kategori, satuan, lokasi, harga jual, stok per lokasi, pergerakan stok, penerimaan barang (GRN), dan stock opname (hitung fisik dengan alasan dan nilai setiap selisih). |
| **Keuangan koperasi** | Setoran simpanan pokok, wajib, dan sukarela (anggota mengajukan, admin menyetujui setelah uang diterima), pemantauan simpanan wajib bulanan, pinjaman, jadwal dan pembayaran angsuran, daftar tunggakan dengan pengingat WhatsApp, pencairan tunai, dan kalkulator SHU per anggota. |
| **Portal anggota** | Ringkasan akun, simpanan, pinjaman, angsuran, pencairan, dan riwayat wallet milik sendiri. |
| **Laporan** | Laporan penjualan per periode (omzet, laba kotor, produk terlaris, ekspor CSV untuk Excel), riwayat transaksi (detail, cetak ulang struk, pembatalan), dan riwayat shift kasir. |
| **Pengguna dan akses** | Pengguna, peran, dan izin untuk Admin, Kasir, dan Anggota. Jejak audit: siapa mengubah apa dan kapan. |

## Tangkapan layar

<table>
  <tr>
    <td width="50%"><img src="docs/screenshots/pos-kasir.png" alt="Layar kasir dengan keranjang belanja dan diskon"><br><sub><b>Kasir</b> — keranjang, diskon, total, dan pembayaran</sub></td>
    <td width="50%"><img src="docs/screenshots/dashboard.png" alt="Dashboard admin dengan penjualan hari ini dan pekerjaan yang menunggu"><br><sub><b>Dashboard</b> — penjualan hari ini dan pekerjaan yang menunggu</sub></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/stock.png" alt="Manajemen stok per lokasi"><br><sub><b>Stok</b> — stok per lokasi dan riwayatnya</sub></td>
    <td><img src="docs/screenshots/transactions.png" alt="Riwayat transaksi POS"><br><sub><b>Riwayat transaksi</b> — filter tanggal, detail, dan batal</sub></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/simpanan.png" alt="Pengajuan setoran yang menunggu persetujuan dan riwayat simpanan"><br><sub><b>Simpanan</b> — persetujuan setoran dan riwayatnya</sub></td>
    <td><img src="docs/screenshots/angsuran.png" alt="Daftar pinjaman untuk kelola angsuran"><br><sub><b>Angsuran</b> — pinjaman aktif dan sisa saldonya</sub></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/member-summary.png" alt="Ringkasan akun anggota: saldo, sisa pinjaman, angsuran berikutnya, dan transaksi terakhir"><br><sub><b>Portal anggota</b> — saldo, angsuran berikutnya, dan pengajuan</sub></td>
    <td><img src="docs/screenshots/login.png" alt="Halaman login dengan NRP"><br><sub><b>Login</b> — masuk menggunakan NRP</sub></td>
  </tr>
</table>

<sub>Diambil dari instalasi lokal dengan data demo (nama produk dan anggota fiktif), bukan data produksi.</sub>

## Alur kerja

```mermaid
flowchart LR
    K["Kasir"] --> SH["Buka shift"] --> POS["Transaksi POS"]
    POS --> S["Stok dan pergerakan stok"]
    POS --> L["Riwayat transaksi dan shift"]
    G["Penerimaan barang (GRN)"] --> S
    A["Anggota"] --> SIM["Simpanan"]
    A --> PIN["Pinjaman"] --> ANG["Angsuran"]
    SIM --> PORTAL["Portal anggota"]
    ANG --> PORTAL
```

## Teknologi

| Lapisan | Teknologi |
|---|---|
| Backend | PHP 8.2+, Laravel 11 |
| UI | Livewire 3 (Volt), Laravel Breeze, Tailwind CSS 3, Vite |
| Database | PostgreSQL (beberapa migrasi memakai SQL khusus PostgreSQL) |
| Peran dan izin | Spatie Laravel Permission |
| Wallet simpanan/pinjaman | Bavix Laravel Wallet |
| Pengujian | PHPUnit |

## Mulai cepat

**Prasyarat:** PHP 8.2+ dengan ekstensi `pgsql` dan `pdo_pgsql`, Composer, Node.js + npm, dan
PostgreSQL (lokal atau via Docker).

> SQLite **tidak** didukung: migrasi status transaksi dan pinjaman menjalankan
> `ALTER TABLE ... DROP CONSTRAINT`, yang hanya berjalan di PostgreSQL.

Contoh berikut menggunakan PowerShell di Windows.

```powershell
git clone https://github.com/ryanmhildan/koperasi-pos.git
Set-Location koperasi-pos

composer install
npm ci
Copy-Item .env.example .env
php artisan key:generate
```

Jika belum punya PostgreSQL, jalankan satu lewat Docker:

```powershell
docker run -d --name koperasi-db -e POSTGRES_PASSWORD=secret -e POSTGRES_DB=koperasi -p 5432:5432 postgres:16-alpine
```

Isi `DB_PASSWORD=secret` di `.env` (atau sesuaikan semua variabel `DB_*` dengan server Anda), lalu:

```powershell
php artisan migrate --seed
composer run dev
```

`composer run dev` menjalankan server Laravel, queue worker, log viewer (Pail), dan Vite sekaligus.
Buka <http://localhost:8000>.

## Akun demo

Login memakai **NRP**, bukan email. Seeder membuat akun berikut dengan kata sandi `password`:

| Peran | NRP | Catatan |
|---|---|---|
| Admin | `001` | Akses semua menu |
| Kasir | `002` | Menu kasir dan penerimaan barang (GRN, tanpa ubah/hapus) |
| Anggota | `101` – `105` | Portal anggota |

Akun ini hanya untuk pengembangan lokal dan **tidak dibuat saat `APP_ENV=production`**. Di produksi, buat admin
dengan `php artisan koperasi:admin` (lihat [Checklist deploy](#checklist-sebelum-dan-sesudah-deploy)).

### Demo publik (portofolio)

Untuk situs yang dibuka orang lain, ada data demo yang lebih lengkap dan akun yang bisa dicoba siapa saja:

```powershell
php artisan koperasi:demo
```

Perintah ini **tidak menghapus apa pun**. Ia menambahkan 3 akun demo, 1 kasir dan 10 anggota bernama, 30 produk
kantin dengan stok dan harga di dua lokasi, serta kegiatan tiga bulan terakhir: simpanan pokok/wajib/sukarela,
lima pinjaman dengan angsurannya (ada yang lunas dan ada yang terlambat), sekitar 190 penjualan tunai dan potong
simpanan, satu transaksi dibatalkan, satu stock opname, dan permintaan yang masih menunggu persetujuan. Datanya
sama setiap kali dijalankan. Akun admin milik Anda tetap ada. `--fresh` mengosongkan seluruh database dulu
(termasuk akun Anda), untuk mengulang demo dari awal.

| Peran | NRP | Kata sandi |
|---|---|---|
| Admin | `9001` | `demo12345` |
| Kasir | `9002` | `demo12345` |
| Anggota | `9003` | `demo12345` |

Set `KOPERASI_DEMO=true` agar halaman login menampilkan akun-akun ini dengan tombol **Masuk** sekali klik. Selama
mode demo aktif, akun demo dipakai bersama, jadi akun demo tidak bisa mengganti kata sandi, profil, atau peran,
tidak bisa menghapus pengguna, dan tidak bisa mengedit pengguna lain. Selebihnya (jualan, menyetujui, mencatat
stok) berjalan normal, dan admin demo tetap bisa menambah pengguna baru.

Menjalankan `koperasi:demo` langsung ke database yang jauh sangat lambat: sekitar 6.000 query, masing-masing
menunggu perjalanan bolak-balik ke server. Ke Neon, bahkan dari GitHub Actions, prosesnya melewati batas 20 menit.
Karena itu workflow **Demo data** menyalin database live ke PostgreSQL sementara di runner, mengisi data demo di
sana (kurang dari semenit), lalu menyalin hasilnya kembali ke Neon dalam satu transaksi. Kalau ada langkah yang
gagal, data di Neon tidak berubah.

1. Di GitHub, **Settings › Secrets and variables › Actions › New repository secret**: nama `DEMO_DATABASE_URL`,
   isinya connection string Neon (Neon console › **Connect**, *connection pooling* dimatikan, kata sandi
   ditampilkan sebelum disalin).
2. **Actions › Demo data › Run workflow**. Biarkan opsi "hapus semua data" tidak dicentang agar akun admin Anda
   tetap ada. Centang hanya untuk mengulang demo dari nol; setelah itu buat ulang admin Anda dengan
   `php artisan koperasi:admin`.

Perubahan yang dibuat di situs live selama workflow berjalan (sekitar 2 menit) akan tertimpa salinan.

Sebelum transaksi pertama, kasir harus **membuka shift**: pilih lokasi kasir dan isi saldo awal.
Produk hanya muncul di layar kasir jika punya stok dan harga jual di lokasi tersebut.

## Pengujian

```powershell
php artisan test
```

> **Perhatian:** `phpunit.xml` tidak mengganti koneksi database, dan sebagian test memakai
> `RefreshDatabase`. Test akan **menghapus isi database** yang ada di `.env`, jadi arahkan ke database
> khusus pengujian, jangan ke database yang berisi data.

Status saat ini: 116 test lulus. Test checkout POS (`tests/Feature/PosCheckoutTest.php`)
memastikan transaksi tersimpan utuh atau dibatalkan seluruhnya. Test keuangan (`tests/Feature/FinanceTest.php`)
memastikan uang simpanan, pinjaman, angsuran, dan pencairan hanya berpindah lewat jalur yang benar, tepat satu kali.
Keduanya hanya berjalan di PostgreSQL.

Build aset frontend untuk produksi:

```powershell
npm run build
```

## Deploy

Repository ini menyertakan konfigurasi untuk dua target:

- **Vercel**: [`vercel.json`](vercel.json) menjalankan [`api/index.php`](api/index.php) dengan runtime `vercel-php`, dan menyajikan aset dari `public/build`.
- **Heroku**: [`Procfile`](Procfile) menjalankan Apache dengan root `public/`.

Keduanya memerlukan database PostgreSQL eksternal melalui `DB_URL` atau variabel `DB_*`.
Produksi memakai **Neon** (Vercel Storage), yang otomatis mengisi `DATABASE_URL` dan `DATABASE_URL_UNPOOLED`;
aplikasi memakai `DB_URL` bila ada, lalu `DATABASE_URL_UNPOOLED`, lalu `DATABASE_URL`. PHP di Windows dan di
Vercel memakai libpq lama tanpa SNI, sehingga untuk host Neon aplikasi otomatis menambahkan ID endpoint ke kata
sandi (`app/Support/DatabaseUrl.php`). Prisma Postgres tidak bisa dipakai karena mewajibkan SNI.

Di Vercel, filesystem hanya bisa ditulis di `/tmp`. [`api/index.php`](api/index.php) sudah mengarahkan view
terkompilasi, cache framework, dan log ke sana, serta session dan cache ke database, kecuali variabel itu sudah
diset di pengaturan proyek Vercel.

### Checklist sebelum dan sesudah deploy

1. **Environment variable produksi** (pengaturan proyek Vercel):
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` (dari `php artisan key:generate --show`), `APP_URL`,
   `APP_LOCALE=id`, koneksi database (`DB_URL` atau `DB_*`), dan aturan koperasi `KOPERASI_*`
   (lihat [Konfigurasi dan keamanan](#konfigurasi-dan-keamanan)). Pertimbangkan `KOPERASI_PENDAFTARAN_TERBUKA=false`.
2. **Migrasi** ke database produksi, dijalankan dari komputer Anda dengan koneksi produksi:
   ```powershell
   php artisan migrate --force
   ```
3. **Database baru:** `php artisan db:seed --force` di produksi hanya membuat peran, data master, dan akun sistem
   koperasi, tanpa akun atau produk demo. Buat admin pertama dengan kata sandi Anda sendiri:
   ```powershell
   php artisan koperasi:admin
   ```
4. **Cek keamanan:** menampilkan akun aktif yang masih memakai kata sandi bawaan (`password`) atau mudah ditebak,
   serta `APP_DEBUG` yang menyala di produksi. Perintah ini hanya membaca, tidak mengubah apa pun:
   ```powershell
   php artisan koperasi:cek-keamanan
   ```
   Nonaktifkan akun demo yang terlanjur ada (menu **Pengguna**). Akun nonaktif tidak bisa login, dan pengguna yang
   dinonaktifkan langsung dikeluarkan dari sesinya.

### CI

[`.github/workflows/tests.yml`](.github/workflows/tests.yml) menjalankan seluruh test di PostgreSQL setiap ada push ke
`main` dan setiap pull request. [`.github/workflows/demo-data.yml`](.github/workflows/demo-data.yml) mengisi data
demo ke database produksi, hanya bila dijalankan manual (lihat [Demo publik](#demo-publik-portofolio)). Agar kode yang merusak test tidak bisa masuk ke `main`, aktifkan branch protection di
GitHub (**Settings › Branches**) dengan *Require status checks to pass* untuk job **test**.

## Struktur repository

```text
app/
  Http/Controllers/    Controller HTTP
  Livewire/            Halaman dan komponen interaktif (POS, stok, koperasi, laporan)
  Models/              Model Eloquent
database/
  migrations/          Skema database (PostgreSQL)
  seeders/             Peran, izin, pengguna, lokasi, kategori, satuan, dan produk awal
docs/screenshots/      Tangkapan layar untuk README
resources/views/       Template Blade dan Livewire
routes/                Definisi route aplikasi
tests/                 Pengujian fitur dan unit
api/index.php          Entry point untuk Vercel
```

## Konfigurasi dan keamanan

- Konfigurasi lokal ada di `.env`. File ini diabaikan Git; jangan pernah meng-commit kredensial database.
- Aturan koperasi dari AD/ART diatur di `.env` (lihat `config/koperasi.php`): nominal simpanan wajib per bulan
  (`KOPERASI_SIMPANAN_WAJIB`), simpanan pokok (`KOPERASI_SIMPANAN_POKOK`), serta persen SHU untuk jasa modal dan
  jasa usaha (`KOPERASI_SHU_JASA_MODAL`, `KOPERASI_SHU_JASA_USAHA`).
- Zona waktu aplikasi dan database tetap **WIB (Asia/Jakarta)**, diatur di `config/app.php` dan
  `config/database.php`, bukan lewat `.env`. Data lama dari masa UTC digeser +7 jam oleh migrasi
  `2026_12_09_000000_move_timestamps_from_utc_to_wib`.
- Akses setiap halaman dibatasi dengan autentikasi, peran, dan izin.
- Ganti kredensial bawaan seeder sebelum aplikasi digunakan di luar pengembangan lokal.
- Halaman `/register` terbuka untuk umum dan selalu membuat akun dengan peran **Anggota** beserta wallet
  simpanan, pinjaman, dan operasional. Peran lain diberikan Admin lewat menu Pengguna.
- Lupa kata sandi mengirim tautan reset ke email pengguna. Dengan `MAIL_MAILER=log` email hanya ditulis ke
  `storage/logs`; isi pengaturan SMTP (`MAIL_*`) agar email benar-benar terkirim di produksi.
- Anggota tidak bisa menghapus akunnya sendiri jika sudah punya riwayat simpanan, pinjaman, pencairan, atau
  transaksi wallet, dan Admin tidak bisa menghapus akunnya sendiri.
- **Jejak audit** (menu Admin > Jejak Audit, khusus Admin) mencatat login dan login gagal, perubahan produk,
  harga jual, kategori, satuan, lokasi, dan pengguna (nilai lama dan baru; kata sandi tidak pernah dicatat),
  perubahan role dan izin, persetujuan simpanan, pinjaman, dan pencairan, pembatalan transaksi, setoran dan
  penarikan kas koperasi, serta stock opname. Catatan hanya bisa ditambah, tidak bisa diubah atau dihapus dari
  aplikasi. Perubahan tanpa pengguna login (seeder) tidak dicatat.
