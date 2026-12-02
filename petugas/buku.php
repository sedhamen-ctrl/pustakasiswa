<?php
/** petugas/buku.php - FR-02 Tambah, lihat, ubah, hapus data buku (dengan pencarian & filter). */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

$errors = [];
$old    = [];
$bukaModal = false;
$kategori = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $aksi = post('aksi');

    if ($aksi === 'simpan') {
        $id  = (int) post('id_buku');
        $old = [
            'id_buku' => $id ?: '', 'id_kategori' => post('id_kategori'), 'judul' => post('judul'),
            'penulis' => post('penulis'), 'penerbit' => post('penerbit'), 'tahun_terbit' => post('tahun_terbit'),
            'stok' => post('stok'), 'lokasi_rak' => post('lokasi_rak'),
        ];
        $tahunMax = (int) date('Y') + 1;

        if (!in_array((int) $old['id_kategori'], array_column($kategori, 'id_kategori'), true)) {
            $errors[] = 'Kategori wajib dipilih.';
        }
        if ($old['judul'] === '' || mb_strlen($old['judul']) > 150)       { $errors[] = 'Judul wajib diisi (maksimal 150 karakter).'; }
        if ($old['penulis'] === '' || mb_strlen($old['penulis']) > 100)   { $errors[] = 'Penulis wajib diisi (maksimal 100 karakter).'; }
        if ($old['penerbit'] === '' || mb_strlen($old['penerbit']) > 100) { $errors[] = 'Penerbit wajib diisi (maksimal 100 karakter).'; }
        if (!ctype_digit($old['tahun_terbit']) || (int) $old['tahun_terbit'] < 1901 || (int) $old['tahun_terbit'] > $tahunMax) {
            $errors[] = "Tahun terbit harus antara 1901 dan $tahunMax.";
        }
        if (!ctype_digit($old['stok']) || (int) $old['stok'] > 9999)      { $errors[] = 'Stok harus berupa angka 0 - 9999.'; }
        if ($old['lokasi_rak'] === '' || mb_strlen($old['lokasi_rak']) > 50) { $errors[] = 'Lokasi rak wajib diisi (maksimal 50 karakter).'; }

        if (!$errors) {
            $v = [(int) $old['id_kategori'], $old['judul'], $old['penulis'], $old['penerbit'], (int) $old['tahun_terbit'], (int) $old['stok'], $old['lokasi_rak']];
            if ($id) {
                $pdo->prepare('UPDATE buku SET id_kategori=?, judul=?, penulis=?, penerbit=?, tahun_terbit=?, stok=?, lokasi_rak=? WHERE id_buku=?')
                    ->execute([...$v, $id]);
                set_flash('success', 'Data buku berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO buku (id_kategori, judul, penulis, penerbit, tahun_terbit, stok, lokasi_rak) VALUES (?,?,?,?,?,?,?)')
                    ->execute($v);
                set_flash('success', 'Buku baru berhasil ditambahkan.');
            }
            redirect('petugas/buku.php');
        }
        $bukaModal = true;
    } elseif ($aksi === 'hapus') {
        $id = (int) post('id_buku');
        try {
            $pdo->prepare('DELETE FROM buku WHERE id_buku = ?')->execute([$id]);
            set_flash('success', 'Buku berhasil dihapus.');
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                set_flash('danger', 'Buku tidak dapat dihapus karena sudah tercatat pada riwayat peminjaman. Ubah stok menjadi 0 sebagai gantinya.');
            } else {
                throw $ex;
            }
        }
        redirect('petugas/buku.php');
    }
}

// ---- Daftar + filter + paginasi
$q   = get('q');
$kat = (int) get('kategori');
$where  = [];
$params = [];
if ($q !== '') {
    $where[]  = '(b.judul LIKE ? OR b.penulis LIKE ? OR b.penerbit LIKE ?)';
    $params   = array_merge($params, ["%$q%", "%$q%", "%$q%"]);
}
if ($kat) {
    $where[]  = 'b.id_kategori = ?';
    $params[] = $kat;
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM buku b $sqlWhere");
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), PER_PAGE, (int) get('page', '1'));

$st = $pdo->prepare(
    "SELECT b.*, k.nama_kategori FROM buku b JOIN kategori k ON k.id_kategori = b.id_kategori
     $sqlWhere ORDER BY b.judul LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$st->execute($params);
$daftar = $st->fetchAll();

page_start('Data Buku', 'buku');
page_header('Data Buku', 'Kelola koleksi buku perpustakaan.',
    '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm"><i class="bi bi-plus-lg me-1"></i>Tambah Buku</button>');
?>
<div class="card-app">
    <form class="filter-bar" method="get">
        <div class="search"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Cari judul, penulis, atau penerbit…" value="<?= e($q) ?>"></div>
        <select name="kategori" class="form-select w-auto" onchange="this.form.submit()">
            <option value="">Semua kategori</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int) $k['id_kategori'] ?>" <?= $kat === (int) $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Cari</button>
        <?php if ($q !== '' || $kat): ?><a href="buku.php" class="btn btn-light">Reset</a><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>Judul</th><th>Kategori</th><th>Penerbit</th><th>Tahun</th><th>Rak</th><th class="text-center">Stok</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$daftar): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-book"></i>Tidak ada buku yang cocok.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($daftar as $b): ?>
                <tr>
                    <td><div class="fw-semibold"><?= e($b['judul']) ?></div><div class="text-muted small"><?= e($b['penulis']) ?></div></td>
                    <td><span class="badge badge-soft bg-primary-subtle text-primary-emphasis"><?= e($b['nama_kategori']) ?></span></td>
                    <td><?= e($b['penerbit']) ?></td>
                    <td><?= e($b['tahun_terbit']) ?></td>
                    <td class="text-nowrap"><i class="bi bi-geo-alt text-muted me-1"></i><?= e($b['lokasi_rak']) ?></td>
                    <td class="text-center">
                        <span class="badge badge-soft <?= $b['stok'] > 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' ?>"><?= (int) $b['stok'] ?></span>
                    </td>
                    <td class="text-end text-nowrap">
                        <button class="btn btn-outline-primary btn-icon" title="Ubah" data-bs-toggle="modal" data-bs-target="#modalForm"
                                data-item="<?= e(json_encode($b)) ?>"><i class="bi bi-pencil-square"></i></button>
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id_buku" value="<?= (int) $b['id_buku'] ?>">
                            <button class="btn btn-outline-danger btn-icon" title="Hapus" data-confirm="Hapus buku '<?= e($b['judul']) ?>'?"><i class="bi bi-trash3"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= $pg['total'] ?> buku ditemukan</span><?= pagination_html($pg) ?></div>
</div>

<!-- Modal tambah / ubah -->
<div class="modal fade" id="modalForm" tabindex="-1" aria-hidden="true" data-crud <?= $bukaModal ? 'data-auto-open' : '' ?>>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <form method="post" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan">
            <input type="hidden" name="id_buku" value="<?= old('id_buku') ?>">
            <div class="modal-header">
                <h5 class="modal-title" data-add="Tambah Buku" data-edit="Ubah Data Buku"><?= !empty($old['id_buku']) ? 'Ubah Data Buku' : 'Tambah Buku' ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <?php tampil_errors($errors); ?>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label" for="judul">Judul buku</label>
                        <input type="text" class="form-control" id="judul" name="judul" maxlength="150" required value="<?= old('judul') ?>">
                        <div class="invalid-feedback">Judul wajib diisi.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="penulis">Penulis</label>
                        <input type="text" class="form-control" id="penulis" name="penulis" maxlength="100" required value="<?= old('penulis') ?>">
                        <div class="invalid-feedback">Penulis wajib diisi.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="penerbit">Penerbit</label>
                        <input type="text" class="form-control" id="penerbit" name="penerbit" maxlength="100" required value="<?= old('penerbit') ?>">
                        <div class="invalid-feedback">Penerbit wajib diisi.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="id_kategori">Kategori</label>
                        <select class="form-select" id="id_kategori" name="id_kategori" required>
                            <option value="">— Pilih kategori —</option>
                            <?php foreach ($kategori as $k): ?>
                                <option value="<?= (int) $k['id_kategori'] ?>" <?= (string) ($old['id_kategori'] ?? '') === (string) $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback">Pilih kategori.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="lokasi_rak">Lokasi rak</label>
                        <input type="text" class="form-control" id="lokasi_rak" name="lokasi_rak" maxlength="50" placeholder="contoh: Rak A-01" required value="<?= old('lokasi_rak') ?>">
                        <div class="invalid-feedback">Lokasi rak wajib diisi.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="tahun_terbit">Tahun terbit</label>
                        <input type="number" class="form-control" id="tahun_terbit" name="tahun_terbit" min="1901" max="<?= (int) date('Y') + 1 ?>" required value="<?= old('tahun_terbit') ?>">
                        <div class="invalid-feedback">Tahun tidak valid.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="stok">Stok tersedia</label>
                        <input type="number" class="form-control" id="stok" name="stok" min="0" max="9999" data-default="1" required value="<?= old('stok', '1') ?>">
                        <div class="invalid-feedback">Stok harus angka ≥ 0.</div>
                    </div>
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
