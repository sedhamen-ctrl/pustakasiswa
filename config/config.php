<?php
/**
 * PustakaSiswa - Konfigurasi aplikasi
 * Ubah nilai di bawah ini sesuai lingkungan (XAMPP / Laragon / hosting).
 */

// ---------- Identitas aplikasi ----------
const APP_NAME   = 'PustakaSiswa';
const APP_TAGLINE = 'Sistem Manajemen Perpustakaan & E-Catalog Buku Digital';
const APP_SCHOOL = 'SMKN 1 Depok';

// ---------- Database ----------
const DB_HOST = 'localhost';
const DB_PORT = '3306';
const DB_NAME = 'pustakasiswa';
const DB_USER = 'root';
const DB_PASS = '';

// ---------- Aturan sirkulasi & denda ----------
// (Kendala laporan minggu 1: "aturan denda belum ditentukan" -> dibuat konfigurable di sini.)
const LAMA_PINJAM_HARI   = 7;      // durasi pinjam default (hari)
const MAKS_BUKU_PINJAM   = 3;      // maksimal total eksemplar per transaksi
const DENDA_PER_HARI     = 1000;   // denda keterlambatan per buku per hari (Rp)
const DENDA_BUKU_RUSAK   = 20000;  // denda tambahan per buku rusak (Rp)
const DENDA_BUKU_HILANG  = 50000;  // denda tambahan per buku hilang (Rp)

// ---------- Sesi & tampilan ----------
const SESSION_TIMEOUT    = 1800;   // detik tanpa aktivitas sebelum otomatis logout
const PER_PAGE           = 10;     // baris per halaman (tabel)
const PER_PAGE_KATALOG   = 12;     // kartu per halaman (E-Catalog)

date_default_timezone_set('Asia/Jakarta');
mb_internal_encoding('UTF-8');

/**
 * BASE_URL otomatis dihitung dari lokasi folder proyek terhadap document root,
 * sehingga aplikasi bisa ditaruh di http://localhost/pustakasiswa maupun di root domain.
 * Kalau perlu, isi manual, contoh: define('BASE_URL', '/pustakasiswa');
 */
if (!defined('BASE_URL')) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $appRoot = realpath(__DIR__ . '/..') ?: '';
    $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
    $appRoot = rtrim(str_replace('\\', '/', $appRoot), '/');
    $base    = ($docRoot !== '' && str_starts_with($appRoot, $docRoot)) ? substr($appRoot, strlen($docRoot)) : '';
    define('BASE_URL', $base);
}
