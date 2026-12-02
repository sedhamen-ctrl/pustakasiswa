<?php
/**
 * login.php - Login 2 role (petugas & anggota).
 * Alur: input username+password -> cek akun -> masuk sesuai role -> dashboard.
 */
require_once __DIR__ . '/includes/init.php';

if (sudah_login()) {
    redirect(url_dashboard());
}

const MAKS_GAGAL = 5;
const KUNCI_DETIK = 30;

$errors   = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $username = post('username');
    $password = (string) ($_POST['password'] ?? '');

    if (($_SESSION['login_kunci'] ?? 0) > time()) {
        $errors[] = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . ($_SESSION['login_kunci'] - time()) . ' detik.';
    } elseif ($username === '' || $password === '') {
        $errors[] = 'Username dan password wajib diisi.';
    } else {
        $akun = cek_akun($pdo, $username, $password);
        if ($akun) {
            mulai_sesi($akun);
            set_flash('success', 'Selamat datang, ' . $akun['nama'] . '!');
            redirect(url_dashboard($akun['role']));      // redirect berbeda sesuai role
        }
        $_SESSION['login_gagal'] = ($_SESSION['login_gagal'] ?? 0) + 1;
        if ($_SESSION['login_gagal'] >= MAKS_GAGAL) {
            $_SESSION['login_kunci'] = time() + KUNCI_DETIK;
            $_SESSION['login_gagal'] = 0;
            $errors[] = 'Terlalu banyak percobaan gagal. Login dikunci ' . KUNCI_DETIK . ' detik.';
        } else {
            $errors[] = 'Username atau password salah.';
        }
    }
}
$flashes = ambil_flash();
?>
<!doctype html>
<html lang="id" class="tema-petugas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · <?= APP_NAME ?></title>
    <link href="<?= url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="auth-page">
    <section class="auth-art">
        <div class="d-flex align-items-center gap-3">
            <span class="brand-mark"><i class="bi bi-book-half"></i></span>
            <div class="fw-bold fs-5 lh-1"><?= APP_NAME ?><small class="d-block fw-normal opacity-75 fs-6 mt-1"><?= APP_SCHOOL ?></small></div>
        </div>
        <div>
            <div class="eyebrow mb-3">Sistem Perpustakaan Sekolah</div>
            <h2>Perpustakaan sekolah yang lebih rapi, cepat, dan terpusat.</h2>
            <p class="mt-3">Kelola buku, anggota, peminjaman, pengembalian, dan denda dalam satu sistem berbasis web.</p>
            <ul class="auth-points">
                <li><i class="bi bi-search-heart"></i> E-Catalog dengan pencarian &amp; filter kategori</li>
                <li><i class="bi bi-arrow-left-right"></i> Stok otomatis berubah saat pinjam &amp; kembali</li>
                <li><i class="bi bi-cash-coin"></i> Denda keterlambatan dihitung otomatis</li>
            </ul>
        </div>
        <div class="small opacity-75">&copy; <?= date('Y') ?> <?= APP_SCHOOL ?> · XI PPLG 1</div>
        <i class="bi bi-bookshelf shelf"></i>
    </section>

    <section class="auth-form-wrap">
        <div class="auth-card">
            <a href="<?= url('index.php') ?>" class="auth-back mb-3"><i class="bi bi-arrow-left"></i> Beranda</a>
            <div class="text-center mb-4">
                <h1 class="mb-1">Perpustakaan</h1>
                <div class="text-muted">Silakan login</div>
            </div>

            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?> py-2 small"><?= e($f['msg']) ?></div>
            <?php endforeach; ?>
            <?php foreach ($errors as $er): ?>
                <div class="alert alert-danger py-2 small d-flex gap-2 align-items-start"><i class="bi bi-exclamation-circle mt-1"></i><?= e($er) ?></div>
            <?php endforeach; ?>

            <form method="post" class="needs-validation" novalidate autocomplete="on">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-icon">
                        <i class="bi bi-person"></i>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" maxlength="50" required autofocus autocomplete="username" placeholder="Masukkan username">
                        <div class="invalid-feedback">Username wajib diisi.</div>
                    </div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-icon">
                        <i class="bi bi-lock"></i>
                        <input type="password" class="form-control pe-5" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
                        <button type="button" class="toggle-pass" data-target="#password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                        <div class="invalid-feedback">Password wajib diisi.</div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i> Login</button>
            </form>

            <p class="text-center mt-4 mb-3 small">Belum punya akun? <a href="<?= url('register.php') ?>" class="fw-semibold">Daftar sebagai anggota</a></p>

            <div class="demo-box">
                <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Akun demo</div>
                Petugas: <code>petugas1</code> / <code>petugas123</code><br>
                Anggota: <code>siswa1</code> / <code>siswa123</code>
            </div>
        </div>
    </section>
</div>
<script src="<?= url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
