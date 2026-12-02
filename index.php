<?php
/**
 * index.php - Landing page (halaman depan publik).
 * Pengunjung melihat beranda dulu; tombol Masuk/Daftar mengarah ke login & register.
 * Bila sudah login, tombol berubah menjadi "Buka Dashboard".
 */
require_once __DIR__ . '/includes/init.php';

$login = sudah_login();

$totalBuku     = (int) $pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn();
$totalEksemplar = (int) $pdo->query('SELECT COALESCE(SUM(stok),0) FROM buku')->fetchColumn();
$totalAnggota  = (int) $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
$totalKategori = (int) $pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();

$terbaru = $pdo->query(
    'SELECT b.judul, b.penulis, b.tahun_terbit, k.nama_kategori
       FROM buku b JOIN kategori k ON k.id_kategori = b.id_kategori
      ORDER BY b.id_buku DESC LIMIT 5'
)->fetchAll();

$hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$edisi = $hari[(int) date('w')] . ', ' . date('j') . ' ' . $bulan[(int) date('n')] . ' ' . date('Y');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= APP_NAME ?> · <?= e(APP_TAGLINE) ?></title>
    <meta name="description" content="<?= e(APP_NAME) ?> — kelola buku, anggota, peminjaman, pengembalian, dan denda perpustakaan <?= e(APP_SCHOOL) ?> dalam satu sistem.">
    <link href="<?= url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="lp">

<div class="lp-strip">
    <div class="lp-wrap"><span><?= e($edisi) ?></span><span><?= e(APP_SCHOOL) ?> · Perpustakaan Digital</span></div>
</div>

<header class="lp-masthead">
    <div class="lp-wrap">
        <a href="<?= url('index.php') ?>" class="lp-logo">
            <span class="brand-mark"><i class="bi bi-book-half"></i></span>
            <span><?= APP_NAME ?><small><?= e(APP_SCHOOL) ?></small></span>
        </a>
        <nav class="lp-nav" aria-label="Navigasi utama">
            <a class="lp-link" href="#fitur">Fitur</a>
            <a class="lp-link" href="#koleksi">Koleksi</a>
            <a class="lp-link" href="#peran">Pengguna</a>
            <?php if ($login): ?>
                <a class="btn btn-primary btn-sm" href="<?= url(url_dashboard()) ?>"><i class="bi bi-grid-1x2 me-1"></i>Buka Dashboard</a>
            <?php else: ?>
                <a class="btn btn-outline-primary btn-sm" href="<?= url('login.php') ?>">Masuk</a>
                <a class="btn btn-primary btn-sm" href="<?= url('register.php') ?>">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main>
    <!-- ============ HERO ============ -->
    <section class="lp-hero">
        <div class="lp-wrap">
            <div>
                <div class="eyebrow">Sistem Manajemen Perpustakaan &amp; E-Catalog</div>
                <h1>Perpustakaan sekolah, <em>tertata</em> serapi sebuah terbitan.</h1>
                <p class="lp-lead">Telusuri koleksi, pinjam dan kembalikan buku, hingga hitung denda — semuanya dalam satu sistem yang sederhana, cepat, dan mudah dibaca. Untuk siswa dan petugas perpustakaan <?= e(APP_SCHOOL) ?>.</p>
                <div class="lp-cta">
                    <?php if ($login): ?>
                        <a class="btn btn-primary" href="<?= url(url_dashboard()) ?>">Buka Dashboard <i class="bi bi-arrow-right ms-1"></i></a>
                    <?php else: ?>
                        <a class="btn btn-primary" href="<?= url('login.php') ?>">Masuk ke Sistem <i class="bi bi-arrow-right ms-1"></i></a>
                        <a class="btn btn-outline-primary" href="<?= url('register.php') ?>">Daftar sebagai Anggota</a>
                    <?php endif; ?>
                </div>
            </div>
            <aside class="lp-figures" aria-label="Angka perpustakaan">
                <div class="lp-fig"><b><?= $totalBuku ?></b><span>Judul buku</span></div>
                <div class="lp-fig"><b><?= $totalEksemplar ?></b><span>Eksemplar tersedia</span></div>
                <div class="lp-fig"><b><?= $totalKategori ?></b><span>Kategori &amp; rak</span></div>
                <div class="lp-fig"><b><?= $totalAnggota ?></b><span>Anggota terdaftar</span></div>
                <div class="cap">Data diperbarui langsung dari koleksi perpustakaan.</div>
            </aside>
        </div>
    </section>

    <!-- ============ FITUR ============ -->
    <section class="lp-section" id="fitur">
        <div class="lp-wrap">
            <div class="lp-head">
                <div><div class="eyebrow mb-2">Fitur Utama</div><h2>Semua urusan perpustakaan, satu halaman.</h2></div>
                <p>Dirancang agar petugas tidak lagi mencatat manual dan siswa bisa mengecek ketersediaan buku tanpa harus datang ke rak.</p>
            </div>
            <div class="lp-features">
                <article class="lp-feature">
                    <span class="num">No. 01</span>
                    <h3>E-Catalog</h3>
                    <p>Cari buku berdasarkan judul, penulis, atau kategori, lalu lihat lokasi rak dan stok yang tersedia secara langsung.</p>
                </article>
                <article class="lp-feature">
                    <span class="num">No. 02</span>
                    <h3>Sirkulasi Otomatis</h3>
                    <p>Stok berkurang saat dipinjam dan kembali saat dikembalikan dalam kondisi baik. Tanggal jatuh tempo dihitung otomatis.</p>
                </article>
                <article class="lp-feature">
                    <span class="num">No. 03</span>
                    <h3>Denda &amp; Laporan</h3>
                    <p>Denda keterlambatan, buku rusak, dan hilang dihitung sesuai aturan, lengkap dengan laporan yang bisa dicetak atau diekspor.</p>
                </article>
            </div>
        </div>
    </section>

    <!-- ============ KOLEKSI ============ -->
    <?php if ($terbaru): ?>
    <section class="lp-section alt" id="koleksi">
        <div class="lp-wrap">
            <div class="lp-head">
                <div><div class="eyebrow mb-2">Koleksi Terbaru</div><h2>Baru masuk di rak kami.</h2></div>
                <p>Beberapa judul yang baru ditambahkan ke katalog. Masuk untuk menelusuri seluruh koleksi dan memeriksa ketersediaannya.</p>
            </div>
            <ol class="lp-books">
                <?php foreach ($terbaru as $i => $b): ?>
                    <li>
                        <span class="no"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <div>
                            <div class="ttl"><?= e($b['judul']) ?></div>
                            <div class="by"><?= e($b['penulis']) ?> · <?= e($b['tahun_terbit']) ?></div>
                        </div>
                        <span class="cat"><?= e($b['nama_kategori']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============ PERAN ============ -->
    <section class="lp-section" id="peran">
        <div class="lp-wrap">
            <div class="lp-head">
                <div><div class="eyebrow mb-2">Dua Peran</div><h2>Untuk siapa sistem ini?</h2></div>
                <p>Hanya ada dua jenis akun: anggota (siswa) dan petugas perpustakaan. Masing-masing mendapat tampilan sesuai kebutuhannya.</p>
            </div>
            <div class="lp-roles">
                <div class="lp-role">
                    <div class="eyebrow">Anggota</div>
                    <h3>Siswa</h3>
                    <ul>
                        <li><i class="bi bi-check2"></i>Daftar akun sendiri dalam satu menit</li>
                        <li><i class="bi bi-check2"></i>Cari buku &amp; cek ketersediaan stok</li>
                        <li><i class="bi bi-check2"></i>Pantau riwayat pinjam, jatuh tempo, dan denda</li>
                    </ul>
                </div>
                <div class="lp-role">
                    <div class="eyebrow">Petugas</div>
                    <h3>Pengelola Perpustakaan</h3>
                    <ul>
                        <li><i class="bi bi-check2"></i>Kelola buku, kategori, anggota, dan petugas</li>
                        <li><i class="bi bi-check2"></i>Proses peminjaman &amp; pengembalian</li>
                        <li><i class="bi bi-check2"></i>Tangani denda dan cetak laporan</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ PENUTUP ============ -->
    <section class="lp-quote">
        <div class="lp-wrap">
            <blockquote>“Buku yang baik layak ditemukan dengan mudah.”</blockquote>
            <?php if ($login): ?>
                <a class="btn btn-primary" href="<?= url(url_dashboard()) ?>">Buka Dashboard <i class="bi bi-arrow-right ms-1"></i></a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= url('login.php') ?>">Mulai Sekarang <i class="bi bi-arrow-right ms-1"></i></a>
            <?php endif; ?>
        </div>
    </section>
</main>

<footer class="lp-foot">
    <div class="lp-wrap">
        <span>&copy; <?= date('Y') ?> <?= APP_NAME ?> · <?= e(APP_SCHOOL) ?> · XI PPLG 1</span>
        <span><?= e(APP_TAGLINE) ?></span>
    </div>
</footer>

<script src="<?= url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
