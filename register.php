<?php
/**
 * register.php - Pendaftaran mandiri akun anggota (tautan "Daftar sebagai anggota" di halaman login).
 */
require_once __DIR__ . '/includes/init.php';

if (sudah_login()) {
    redirect(url_dashboard());
}

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $old = ['nama' => post('nama'), 'kelas' => post('kelas'), 'username' => post('username')];
    $password = (string) ($_POST['password'] ?? '');
    $konfirm  = (string) ($_POST['konfirmasi'] ?? '');

    if ($old['nama'] === '' || mb_strlen($old['nama']) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    }
    if ($old['kelas'] === '' || mb_strlen($old['kelas']) > 20) {
        $errors[] = 'Kelas wajib diisi (maksimal 20 karakter).';
    }
    if (!preg_match('/^[A-Za-z0-9_.]{4,50}$/', $old['username'])) {
        $errors[] = 'Username 4-50 karakter, hanya huruf, angka, titik, dan garis bawah.';
    } elseif (username_dipakai($pdo, $old['username'])) {
        $errors[] = 'Username sudah dipakai, silakan pilih yang lain.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirm) {
        $errors[] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        $pdo->prepare('INSERT INTO anggota (nama, kelas, username, password_hash) VALUES (?, ?, ?, ?)')
            ->execute([$old['nama'], $old['kelas'], $old['username'], password_hash($password, PASSWORD_DEFAULT)]);
        set_flash('success', 'Pendaftaran berhasil! Silakan login dengan akun Anda.');
        redirect('login.php');
    }
}
?>
<!doctype html>
<html lang="id" class="tema-anggota">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Anggota · <?= APP_NAME ?></title>
    <link href="<?= url('assets/vendor/bootstrap/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<div class="auth-page" style="grid-template-columns:1fr">
    <section class="auth-form-wrap" style="min-height:100vh">
        <div class="auth-card" style="max-width:460px">
            <a href="<?= url('index.php') ?>" class="auth-back mb-3"><i class="bi bi-arrow-left"></i> Beranda</a>
            <div class="text-center mb-4">
                <span class="brand-mark mb-3" ><i class="bi bi-person-plus-fill"></i></span>
                <h1 class="mb-1">Daftar Anggota</h1>
                <div class="text-muted">Buat akun untuk mengakses E-Catalog perpustakaan</div>
            </div>

            <?php tampil_errors($errors); ?>

            <form method="post" class="needs-validation" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="nama">Nama lengkap</label>
                    <input type="text" class="form-control" id="nama" name="nama" maxlength="100" required value="<?= old('nama') ?>">
                    <div class="invalid-feedback">Nama wajib diisi.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="kelas">Kelas</label>
                    <input type="text" class="form-control" id="kelas" name="kelas" maxlength="20" placeholder="contoh: XI PPLG 1" required value="<?= old('kelas') ?>">
                    <div class="invalid-feedback">Kelas wajib diisi.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" maxlength="50" pattern="[A-Za-z0-9_.]{4,50}" required autocomplete="username" value="<?= old('username') ?>">
                    <div class="form-text">4-50 karakter: huruf, angka, titik, garis bawah.</div>
                    <div class="invalid-feedback">Username tidak valid.</div>
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" minlength="6" required autocomplete="new-password">
                        <div class="invalid-feedback">Minimal 6 karakter.</div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="konfirmasi">Ulangi password</label>
                        <input type="password" class="form-control" id="konfirmasi" name="konfirmasi" minlength="6" required autocomplete="new-password">
                        <div class="invalid-feedback">Wajib diisi.</div>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2"><i class="bi bi-person-check me-1"></i> Daftar</button>
            </form>
            <p class="text-center mt-4 mb-0 small">Sudah punya akun? <a href="<?= url('login.php') ?>" class="fw-semibold">Login</a></p>
        </div>
    </section>
</div>
<script src="<?= url('assets/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= url('assets/js/app.js') ?>"></script>
<script>
document.querySelector('form').addEventListener('submit', function (e) {
    var p = document.getElementById('password'), k = document.getElementById('konfirmasi');
    k.setCustomValidity(p.value !== k.value ? 'Tidak sama' : '');
    if (p.value !== k.value) { k.nextElementSibling.textContent = 'Konfirmasi password tidak sama.'; }
});
</script>
</body>
</html>
