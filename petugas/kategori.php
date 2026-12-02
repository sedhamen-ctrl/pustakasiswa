<?php
/** petugas/kategori.php - FR-03 Kelola kategori / rak buku. */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

$errors = [];
$old    = [];
$bukaModal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post('aksi');

    if ($aksi === 'simpan') {
        $id   = (int) post('id_kategori');
        $nama = post('nama_kategori');
        $old  = ['id_kategori' => $id ?: '', 'nama_kategori' => $nama];

        if ($nama === '' || mb_strlen($nama) > 50) {
            $errors[] = 'Nama kategori wajib diisi (maksimal 50 karakter).';
        } else {
            $st = $pdo->prepare('SELECT COUNT(*) FROM kategori WHERE nama_kategori = ? AND id_kategori <> ?');
            $st->execute([$nama, $id]);
            if ($st->fetchColumn() > 0) {
                $errors[] = 'Kategori "' . $nama . '" sudah ada.';
            }
        }
        if (!$errors) {
            if ($id) {
                $pdo->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?')->execute([$nama, $id]);
                set_flash('success', 'Kategori berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)')->execute([$nama]);
                set_flash('success', 'Kategori berhasil ditambahkan.');
            }
            redirect('petugas/kategori.php');
        }
        $bukaModal = true;
    } elseif ($aksi === 'hapus') {
        $id = (int) post('id_kategori');
        $st = $pdo->prepare('SELECT COUNT(*) FROM buku WHERE id_kategori = ?');
        $st->execute([$id]);
        if ($st->fetchColumn() > 0) {
            set_flash('danger', 'Kategori tidak dapat dihapus karena masih dipakai oleh data buku.');
        } else {
            $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?')->execute([$id]);
            set_flash('success', 'Kategori berhasil dihapus.');
        }
        redirect('petugas/kategori.php');
    }
}

$daftar = $pdo->query(
    'SELECT k.id_kategori, k.nama_kategori, COUNT(b.id_buku) AS jml_judul, COALESCE(SUM(b.stok), 0) AS jml_stok
       FROM kategori k LEFT JOIN buku b ON b.id_kategori = k.id_kategori
      GROUP BY k.id_kategori, k.nama_kategori ORDER BY k.nama_kategori'
)->fetchAll();

page_start('Kategori / Rak', 'kategori');
page_header('Kategori / Rak Buku', 'Kelompokkan koleksi buku agar mudah dicari.',
    '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-plus-lg me-1"></i>Tambah Kategori</button>');
?>
<div class="card-app">
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th style="width:60px">No</th><th>Nama Kategori</th><th class="text-center">Judul Buku</th><th class="text-center">Total Stok</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$daftar): ?>
                <tr><td colspan="5"><div class="empty-state"><i class="bi bi-bookmarks"></i>Belum ada kategori.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($daftar as $i => $k): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td class="fw-semibold"><i class="bi bi-bookmark-fill text-brand me-2"></i><?= e($k['nama_kategori']) ?></td>
                    <td class="text-center"><span class="badge badge-soft bg-primary-subtle text-primary-emphasis"><?= (int) $k['jml_judul'] ?></span></td>
                    <td class="text-center"><?= (int) $k['jml_stok'] ?></td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-outline-primary btn-icon" title="Ubah" data-bs-toggle="modal" data-bs-target="#modalForm"
                                data-item="<?= e(json_encode(['id_kategori' => $k['id_kategori'], 'nama_kategori' => $k['nama_kategori']])) ?>"><i class="bi bi-pencil-square"></i></button>
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_kategori" value="<?= (int) $k['id_kategori'] ?>">
                            <button class="btn btn-outline-danger btn-icon" title="Hapus" data-confirm="Hapus kategori '<?= e($k['nama_kategori']) ?>'?"><i class="bi bi-trash3"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal tambah / ubah -->
<div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true" data-crud <?= $bukaModal ? 'data-auto-open' : '' ?>>
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_kategori" value="<?= old('id_kategori') ?>">
            <div class="modal-header">
                <h5 class="modal-title" data-add="Tambah Kategori" data-edit="Ubah Kategori"><?= !empty($old['id_kategori']) ? 'Ubah Kategori' : 'Tambah Kategori' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <?php tampil_errors($errors); ?>
                <label class="form-label" for="nama_kategori">Nama kategori / rak</label>
                <input type="text" class="form-control" id="nama_kategori" name="nama_kategori" maxlength="50" required value="<?= old('nama_kategori') ?>">
                <div class="invalid-feedback">Nama kategori wajib diisi.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php page_end(); ?>
