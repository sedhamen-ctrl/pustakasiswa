<?php
/** petugas/anggota.php - FR-04 Kelola data anggota / siswa. */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

$errors = [];
$old    = [];
$bukaModal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post('aksi');

    if ($aksi === 'simpan') {
        $id  = (int) post('id_anggota');
        $old = ['id_anggota' => $id ?: '', 'nama' => post('nama'), 'kelas' => post('kelas'), 'username' => post('username')];
        $password = (string) ($_POST['password'] ?? '');

        if ($old['nama'] === '' || mb_strlen($old['nama']) > 100)  { $errors[] = 'Nama wajib diisi (maksimal 100 karakter).'; }
        if ($old['kelas'] === '' || mb_strlen($old['kelas']) > 20) { $errors[] = 'Kelas wajib diisi (maksimal 20 karakter).'; }
        if (!preg_match('/^[A-Za-z0-9_.]{4,50}$/', $old['username'])) {
            $errors[] = 'Username 4-50 karakter, hanya huruf, angka, titik, dan garis bawah.';
        } elseif (username_dipakai($pdo, $old['username'], 'anggota', $id ?: null)) {
            $errors[] = 'Username sudah dipakai akun lain.';
        }
        if (!$id && strlen($password) < 6)               { $errors[] = 'Password wajib diisi (minimal 6 karakter).'; }
        if ($id && $password !== '' && strlen($password) < 6) { $errors[] = 'Password baru minimal 6 karakter.'; }

        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE anggota SET nama=?, kelas=?, username=? WHERE id_anggota=?')
                    ->execute([$old['nama'], $old['kelas'], $old['username'], $id]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE anggota SET password_hash=? WHERE id_anggota=?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                set_flash('success', 'Data anggota berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO anggota (nama, kelas, username, password_hash) VALUES (?,?,?,?)')
                    ->execute([$old['nama'], $old['kelas'], $old['username'], password_hash($password, PASSWORD_DEFAULT)]);
                set_flash('success', 'Anggota baru berhasil ditambahkan.');
            }
            redirect('petugas/anggota.php');
        }
        $bukaModal = true;
    } elseif ($aksi === 'hapus') {
        $id = (int) post('id_anggota');
        try {
            $pdo->prepare('DELETE FROM anggota WHERE id_anggota = ?')->execute([$id]);
            set_flash('success', 'Anggota berhasil dihapus.');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                set_flash('danger', 'Anggota tidak dapat dihapus karena sudah memiliki riwayat peminjaman.');
            } else {
                throw $ex;
            }
        }
        redirect('petugas/anggota.php');
    }
}

$q = get('q');
$params = [];
$where  = '';
if ($q !== '') {
    $where  = 'WHERE a.nama LIKE ? OR a.kelas LIKE ? OR a.username LIKE ?';
    $params = ["%$q%", "%$q%", "%$q%"];
}
$st = $pdo->prepare("SELECT COUNT(*) FROM anggota a $where");
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), PER_PAGE, (int) get('page', '1'));

$st = $pdo->prepare(
    "SELECT a.id_anggota, a.nama, a.kelas, a.username,
            (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota AND p.status <> 'kembali') AS aktif,
            (SELECT COUNT(*) FROM peminjaman p WHERE p.id_anggota = a.id_anggota) AS total
       FROM anggota a $where ORDER BY a.nama LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$st->execute($params);
$daftar = $st->fetchAll();

page_start('Data Anggota', 'anggota');
page_header('Data Anggota', 'Kelola akun siswa / anggota perpustakaan.',
    '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-person-plus-fill me-1"></i>Tambah Anggota</button>');
?>
<div class="card-app">
    <form class="filter-bar" method="get">
        <div class="search"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Cari nama, kelas, atau username…" value="<?= e($q) ?>"></div>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Cari</button>
        <?php if ($q !== ''): ?><a href="anggota.php" class="btn btn-light">Reset</a><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>Anggota</th><th>Kelas</th><th>Username</th><th class="text-center">Pinjaman Aktif</th><th class="text-center">Total Pinjam</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$daftar): ?>
                <tr><td colspan="6"><div class="empty-state"><i class="bi bi-people"></i>Belum ada anggota.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($daftar as $a): ?>
                <tr>
                    <td><div class="d-flex align-items-center gap-2"><span class="avatar bg-primary-subtle text-primary-emphasis"><?= e(inisial($a['nama'])) ?></span><span class="fw-semibold"><?= e($a['nama']) ?></span></div></td>
                    <td><?= e($a['kelas']) ?></td>
                    <td><code><?= e($a['username']) ?></code></td>
                    <td class="text-center"><?= (int) $a['aktif'] > 0 ? '<span class="badge badge-soft bg-warning-subtle text-warning-emphasis">' . (int) $a['aktif'] . '</span>' : '0' ?></td>
                    <td class="text-center"><?= (int) $a['total'] ?></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-outline-primary btn-icon" title="Ubah" data-bs-toggle="modal" data-bs-target="#modalForm"
                                data-item="<?= e(json_encode(['id_anggota' => $a['id_anggota'], 'nama' => $a['nama'], 'kelas' => $a['kelas'], 'username' => $a['username']])) ?>"><i class="bi bi-pencil-square"></i></button>
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_anggota" value="<?= (int) $a['id_anggota'] ?>">
                            <button class="btn btn-outline-danger btn-icon" title="Hapus" data-confirm="Hapus anggota '<?= e($a['nama']) ?>'?"><i class="bi bi-trash3"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= $pg['total'] ?> anggota</span><?= pagination_html($pg) ?></div>
</div>

<div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true" data-crud <?= $bukaModal ? 'data-auto-open' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content needs-validation" novalidate autocomplete="off">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_anggota" value="<?= old('id_anggota') ?>">
            <div class="modal-header">
                <h5 class="modal-title" data-add="Tambah Anggota" data-edit="Ubah Anggota"><?= !empty($old['id_anggota']) ? 'Ubah Anggota' : 'Tambah Anggota' ?></h5>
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
                    <label class="form-label" for="kelas">Kelas</label>
                    <input type="text" class="form-control" id="kelas" name="kelas" maxlength="20" placeholder="contoh: XI PPLG 1" required value="<?= old('kelas') ?>">
                    <div class="invalid-feedback">Kelas wajib diisi.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="username">Username</label>
                    <input type="text" class="form-control" id="username" name="username" maxlength="50" pattern="[A-Za-z0-9_.]{4,50}" required value="<?= old('username') ?>">
                    <div class="invalid-feedback">4-50 karakter: huruf, angka, titik, garis bawah.</div>
                </div>
                <div>
                    <label class="form-label" for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="6" autocomplete="new-password" <?= empty($old['id_anggota']) ? 'required' : '' ?> data-pass-required>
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
