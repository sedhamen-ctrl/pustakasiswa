<?php
/** petugas/petugas.php - Kelola akun petugas perpustakaan. */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

$errors = [];
$old    = [];
$bukaModal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post('aksi');

    if ($aksi === 'simpan') {
        $id  = (int) post('id_petugas');
        $old = ['id_petugas' => $id ?: '', 'nama' => post('nama'), 'username' => post('username')];
        $password = (string) ($_POST['password'] ?? '');

        if ($old['nama'] === '' || mb_strlen($old['nama']) > 100) { $errors[] = 'Nama wajib diisi (maksimal 100 karakter).'; }
        if (!preg_match('/^[A-Za-z0-9_.]{4,50}$/', $old['username'])) {
            $errors[] = 'Username 4-50 karakter, hanya huruf, angka, titik, dan garis bawah.';
        } elseif (username_dipakai($pdo, $old['username'], 'petugas', $id ?: null)) {
            $errors[] = 'Username sudah dipakai akun lain.';
        }
        if (!$id && strlen($password) < 6)                        { $errors[] = 'Password wajib diisi (minimal 6 karakter).'; }
        if ($id && $password !== '' && strlen($password) < 6)     { $errors[] = 'Password baru minimal 6 karakter.'; }

        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE petugas SET nama=?, username=? WHERE id_petugas=?')
                    ->execute([$old['nama'], $old['username'], $id]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE petugas SET password_hash=? WHERE id_petugas=?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                if ($id === id_user()) {
                    $_SESSION['nama'] = $old['nama'];
                    $_SESSION['username'] = $old['username'];
                }
                set_flash('success', 'Data petugas berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO petugas (nama, username, password_hash) VALUES (?,?,?)')
                    ->execute([$old['nama'], $old['username'], password_hash($password, PASSWORD_DEFAULT)]);
                set_flash('success', 'Petugas baru berhasil ditambahkan.');
            }
            redirect('petugas/petugas.php');
        }
        $bukaModal = true;
    } elseif ($aksi === 'hapus') {
        $id = (int) post('id_petugas');
        if ($id === id_user()) {
            set_flash('danger', 'Anda tidak dapat menghapus akun Anda sendiri.');
        } else {
            try {
                $pdo->prepare('DELETE FROM petugas WHERE id_petugas = ?')->execute([$id]);
                set_flash('success', 'Petugas berhasil dihapus.');
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') {
                    set_flash('danger', 'Petugas tidak dapat dihapus karena tercatat pada transaksi peminjaman.');
                } else {
                    throw $ex;
                }
            }
        }
        redirect('petugas/petugas.php');
    }
}

$daftar = $pdo->query(
    'SELECT p.id_petugas, p.nama, p.username, (SELECT COUNT(*) FROM peminjaman m WHERE m.id_petugas = p.id_petugas) AS transaksi
       FROM petugas p ORDER BY p.nama'
)->fetchAll();

page_start('Data Petugas', 'petugas');
page_header('Data Petugas', 'Kelola akun petugas perpustakaan.',
    '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-person-plus-fill me-1"></i>Tambah Petugas</button>');
?>
<div class="card-app">
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>Petugas</th><th>Username</th><th class="text-center">Transaksi Dilayani</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($daftar as $p): ?>
                <tr>
                    <td><div class="d-flex align-items-center gap-2"><span class="avatar bg-primary-subtle text-primary-emphasis"><?= e(inisial($p['nama'])) ?></span>
                        <span class="fw-semibold"><?= e($p['nama']) ?><?= (int) $p['id_petugas'] === id_user() ? ' <span class="badge text-bg-light">Anda</span>' : '' ?></span></div></td>
                    <td><code><?= e($p['username']) ?></code></td>
                    <td class="text-center"><?= (int) $p['transaksi'] ?></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-outline-primary btn-icon" title="Ubah" data-bs-toggle="modal" data-bs-target="#modalForm"
                                data-item="<?= e(json_encode(['id_petugas' => $p['id_petugas'], 'nama' => $p['nama'], 'username' => $p['username']])) ?>"><i class="bi bi-pencil-square"></i></button>
                        <?php if ((int) $p['id_petugas'] !== id_user()): ?>
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_petugas" value="<?= (int) $p['id_petugas'] ?>">
                            <button class="btn btn-outline-danger btn-icon" title="Hapus" data-confirm="Hapus petugas '<?= e($p['nama']) ?>'?"><i class="bi bi-trash3"></i></button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true" data-crud <?= $bukaModal ? 'data-auto-open' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content needs-validation" novalidate autocomplete="off">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_petugas" value="<?= old('id_petugas') ?>">
            <div class="modal-header">
                <h5 class="modal-title" data-add="Tambah Petugas" data-edit="Ubah Petugas"><?= !empty($old['id_petugas']) ? 'Ubah Petugas' : 'Tambah Petugas' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <?php tampil_errors($errors); ?>
                <div class="mb-3">
                    <label class="form-label" for="nama">Nama lengkap</label>
                    <input type="text" class="form-control" id="nama" name="nama" maxlength="100" required value="<?= old('nama') ?>">
                    <div class="invalid-feedback">Nama wajib diisi.</div>
                </div>
                <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" maxlength="50" pattern="[A-Za-z0-9_.]{4,50}" required value="<?= old('username') ?>">
                        <div class="invalid-feedback">4-50 karakter: huruf, angka, titik, garis bawah.</div>
                    </div>
                <div>
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="6" autocomplete="new-password" <?= empty($old['id_petugas']) ? 'required' : '' ?> data-pass-required>
                    <div class="form-text d-none" data-only-edit>Kosongkan jika tidak ingin mengubah password.</div>
                    <div class="invalid-feedback">Password minimal 6 karakter.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php page_end(); ?>
