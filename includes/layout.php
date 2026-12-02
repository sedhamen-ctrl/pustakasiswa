<?php
/**
 * layout.php - kerangka halaman: <head>, navbar, sidebar (petugas), flash, footer.
 *
 *   page_start('Judul', 'kunci-menu');   ...isi halaman...   page_end();
 */

function menu_petugas(): array
{
    $m = [
        'Utama' => [
            'dashboard'   => ['Dashboard', 'bi-grid-1x2-fill', 'petugas/dashboard.php'],
        ],
        'Master Data' => [
            'buku'        => ['Data Buku', 'bi-book-half', 'petugas/buku.php'],
            'kategori'    => ['Kategori / Rak', 'bi-bookmarks-fill', 'petugas/kategori.php'],
            'anggota'     => ['Data Anggota', 'bi-people-fill', 'petugas/anggota.php'],
            'petugas'     => ['Data Petugas', 'bi-person-badge-fill', 'petugas/petugas.php'],
        ],
        'Sirkulasi' => [
            'peminjaman'  => ['Peminjaman', 'bi-box-arrow-up-right', 'petugas/peminjaman.php'],
            'pengembalian'=> ['Pengembalian', 'bi-box-arrow-in-down-left', 'petugas/pengembalian.php'],
            'denda'       => ['Denda', 'bi-cash-coin', 'petugas/denda.php'],
        ],
        'Layanan' => [
            'katalog'     => ['E-Catalog', 'bi-search-heart', 'petugas/katalog.php'],
            'laporan'     => ['Laporan', 'bi-bar-chart-line-fill', 'petugas/laporan.php'],
        ],
    ];
    return $m;
}

function menu_anggota(): array
{
    return [
        'dashboard' => ['Dashboard', 'bi-house-heart-fill', 'anggota/dashboard.php'],
        'katalog'   => ['Cari Buku', 'bi-search-heart', 'anggota/katalog.php'],
        'riwayat'   => ['Riwayat Peminjaman', 'bi-clock-history', 'anggota/riwayat.php'],
    ];
}

function page_start(string $title, string $active = ''): void
{
    global $pdo;
    if (sudah_login()) {
        perbarui_status_terlambat($pdo);
    }
    $staff  = is_petugas();
    $tema   = $staff ? 'tema-petugas' : 'tema-anggota';
    $role   = $_SESSION['role'] ?? '';
    $nama   = $_SESSION['nama'] ?? '';
    ?>
<!doctype html>
<html lang="id" class="<?= $tema ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · <?= APP_NAME ?></title>
    <link href="<?= url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="app <?= $staff ? 'app-staff' : 'app-member' ?>">

<?php if ($staff): ?>
    <!-- ============ SIDEBAR PETUGAS ============ -->
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-labelledby="sidebarLabel">
        <div class="sidebar-brand" id="sidebarLabel">
            <span class="brand-mark"><i class="bi bi-book-half"></i></span>
            <span><?= APP_NAME ?><small><?= APP_SCHOOL ?></small></span>
            <button type="button" class="btn-close d-lg-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup"></button>
        </div>
        <nav class="sidebar-nav">
            <?php foreach (menu_petugas() as $grup => $items): ?>
                <div class="nav-group"><?= e($grup) ?></div>
                <?php foreach ($items as $key => [$label, $icon, $href]): ?>
                    <a class="nav-link-app <?= $key === $active ? 'active' : '' ?>" href="<?= url($href) ?>">
                        <i class="bi <?= $icon ?>"></i><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <div class="avatar"><?= e(inisial($nama)) ?></div>
            <div class="min-w-0">
                <div class="fw-semibold text-truncate"><?= e($nama) ?></div>
                <span class="badge rounded-pill role-badge"><?= e($role) ?></span>
            </div>
        </div>
    </aside>

    <div class="main-wrap">
        <header class="topbar">
            <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Menu">
                <i class="bi bi-list fs-5"></i>
            </button>
            <div class="topbar-title">Sistem Manajemen Perpustakaan</div>
            <div class="ms-auto d-flex align-items-center gap-2">
                <span class="d-none d-sm-inline text-muted small"><?= e(tgl(date('Y-m-d'))) ?></span>
                <a href="<?= url('logout.php') ?>" class="btn btn-outline-secondary btn-sm" data-confirm="Keluar dari aplikasi?">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </header>
        <main class="content container-fluid">
<?php else: ?>
    <!-- ============ NAVBAR ANGGOTA ============ -->
    <nav class="navbar navbar-expand-md member-nav sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url('anggota/dashboard.php') ?>">
                <span class="brand-mark"><i class="bi bi-book-half"></i></span><?= APP_NAME ?>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navAnggota" aria-label="Menu">
                <i class="bi bi-list text-white fs-3"></i>
            </button>
            <div class="collapse navbar-collapse" id="navAnggota">
                <ul class="navbar-nav me-auto mt-2 mt-md-0">
                    <?php foreach (menu_anggota() as $key => [$label, $icon, $href]): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= $key === $active ? 'active' : '' ?>" href="<?= url($href) ?>"><i class="bi <?= $icon ?> me-1"></i><?= e($label) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="d-flex align-items-center gap-2 text-white mt-2 mt-md-0">
                    <span class="small"><?= e($_SESSION['username'] ?? '') ?></span>
                    <span class="badge rounded-pill role-badge"><?= e($role) ?></span>
                    <a href="<?= url('logout.php') ?>" class="btn btn-outline-light btn-sm" data-confirm="Keluar dari aplikasi?">Logout</a>
                </div>
            </div>
        </div>
    </nav>
    <main class="content container py-4">
<?php endif; ?>

            <?php foreach (ambil_flash() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
                    <?= e($f['msg']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endforeach; ?>
<?php
}

function page_end(string $extraJs = ''): void
{
    ?>
        </main>
<?php if (is_petugas()): ?>
    </div><!-- /.main-wrap -->
<?php endif; ?>

    <script src="<?= url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= url('assets/js/app.js') ?>"></script>
    <?= $extraJs ?>
</body>
</html>
<?php
}

/** Judul halaman + tombol aksi di sisi kanan. */
function page_header(string $judul, string $sub = '', string $aksi = ''): void
{
    echo '<div class="page-head"><div><h1>' . e($judul) . '</h1>';
    if ($sub !== '') {
        echo '<p>' . e($sub) . '</p>';
    }
    echo '</div>' . ($aksi !== '' ? '<div class="page-actions">' . $aksi . '</div>' : '') . '</div>';
}

/** Tampilkan daftar error validasi. */
function tampil_errors(array $errors): void
{
    if (!$errors) {
        return;
    }
    echo '<div class="alert alert-danger shadow-sm"><div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>Periksa kembali isian Anda:</div><ul class="mb-0 ps-3">';
    foreach ($errors as $err) {
        echo '<li>' . e($err) . '</li>';
    }
    echo '</ul></div>';
}
