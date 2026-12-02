# PustakaSiswa — Sistem Manajemen Perpustakaan & E-Catalog Buku Digital
SMKN 1 Depok · XI PPLG 1 · Teknologi: HTML5, CSS3 (Bootstrap 5), JavaScript, **PHP Native (PDO)**, MySQL/MariaDB.

## Cara menjalankan (XAMPP / Laragon)
1. Salin folder `pustakasiswa` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Jalankan **Apache** dan **MySQL**.
3. Buka phpMyAdmin → tab **Import** → pilih `database/pustakasiswa.sql` → **Go**
   (otomatis membuat database `pustakasiswa`, 8 tabel, dan data contoh).
4. Cek `config/config.php` bila user/password MySQL Anda berbeda (default `root` tanpa password).
5. Buka `http://localhost/pustakasiswa/`.

> Tanpa Apache: `cd pustakasiswa && php -S localhost:8000` lalu buka http://localhost:8000.
> Semua library (Bootstrap, Bootstrap Icons, Chart.js, font) sudah disertakan di `assets/vendor/`, jadi berjalan offline.

## Akun demo
| Role    | Username   | Password     |
|---------|------------|--------------|
| Petugas | `petugas1`, `petugas2` | `petugas123` |
| Anggota | `siswa1`…`siswa4` | `siswa123` |

## Pemetaan ke laporan
| Kebutuhan (SRS) | File |
|---|---|
| FR-01 Login 2 role (petugas & anggota), NFR-01/02 hash & session guard | `login.php`, `logout.php`, `register.php`, `includes/auth.php` (`wajib_login()`, `wajib_role()`) |
| FR-02 Data Buku | `petugas/buku.php` |
| FR-03 Kategori / rak | `petugas/kategori.php` |
| FR-04 Data Anggota (+ akun petugas dikelola petugas) | `petugas/anggota.php`, `petugas/petugas.php` |
| FR-05 E-Catalog, pencarian & filter | `includes/katalog_view.php` ← `petugas/katalog.php`, `anggota/katalog.php` |
| FR-06 Peminjaman (stok berkurang) | `petugas/peminjaman.php` |
| FR-07 Pengembalian (stok kembali) | `petugas/pengembalian.php` |
| FR-08 Denda | `petugas/pengembalian.php` (hitung otomatis), `petugas/denda.php` (pelunasan) |
| FR-09 Laporan | `petugas/laporan.php` (filter, cetak, ekspor CSV) |
| NFR-03 Responsif | Bootstrap grid + sidebar offcanvas |
| NFR-04 Validasi client & server | atribut HTML5 + `needs-validation` (`assets/js/app.js`) + validasi PHP di tiap form |
| NFR-05 Relasi tabel | `database/pustakasiswa.sql` (PK, FK, UNIQUE, CHECK) |

## Aturan denda (bisa diubah di `config/config.php`)
Kendala di laporan minggu 1 — "aturan denda belum ditentukan" — dibuat konfigurable. Nilai bawaan:
- Terlambat: **Rp 1.000 / buku / hari**
- Buku rusak: **+ Rp 20.000 / buku**; buku hilang: **+ Rp 50.000 / buku**
- Stok bertambah kembali **hanya** jika kondisi buku `baik`
- Anggota yang masih punya denda **belum lunas** tidak dapat meminjam lagi
- Maks. 3 eksemplar per transaksi, durasi pinjam 7 hari

## Struktur
```
pustakasiswa/
├── index.php (landing page)  login.php  register.php  logout.php
├── config/      config.php  koneksi.php
├── includes/    init.php  auth.php  helpers.php  layout.php  katalog_view.php
├── petugas/     dashboard buku kategori anggota petugas peminjaman pengembalian denda laporan katalog
├── anggota/     dashboard katalog riwayat
├── assets/      css/style.css  js/app.js
└── database/    pustakasiswa.sql
```

## Role
Hanya ada **2 role**: `petugas` dan `anggota`. Role ditentukan dari tabel akun (tabel `petugas` atau `anggota`), jadi tidak ada kolom `role` pada ERD. Tidak ada role admin; halaman **Data Petugas** berada di menu petugas dan bisa diakses semua petugas.

## Tampilan
Tema **Clean Editorial**: kertas hangat, tinta hitam, satu aksen vermilion, judul serif, dan garis tipis sebagai pemisah. Halaman depan (`index.php`) adalah landing page; login ada di `login.php`.

## Keamanan
`password_hash`/`password_verify`, PDO prepared statements, token CSRF di semua form POST, `session_regenerate_id` saat login,
pembatasan percobaan login, auto-logout 30 menit, escape output (`e()`), dan `.htaccess` yang memblokir `config/`, `includes/`, `database/`.
