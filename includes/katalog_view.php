<?php
/**
 * katalog_view.php - tampilan E-Catalog yang dipakai bersama oleh petugas & anggota (FR-05).
 * Dipanggil dari petugas/katalog.php dan anggota/katalog.php setelah page_start().
 * Fitur: pencarian (judul/penulis/penerbit), filter kategori, filter ketersediaan, paginasi.
 */
global $pdo;

$q       = get('q');
$kat     = (int) get('kategori');
$tersedia = get('tersedia') === '1';

$kategoriList = $pdo->query('SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori')->fetchAll();

$where  = [];
$params = [];
if ($q !== '') {
    $where[] = '(b.judul LIKE ? OR b.penulis LIKE ? OR b.penerbit LIKE ?)';
    $params  = ["%$q%", "%$q%", "%$q%"];
}
if ($kat) {
    $where[]  = 'b.id_kategori = ?';
    $params[] = $kat;
}
if ($tersedia) {
    $where[] = 'b.stok > 0';
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM buku b $sqlWhere");
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), PER_PAGE_KATALOG, (int) get('page', '1'));

$st = $pdo->prepare(
    "SELECT b.*, k.nama_kategori FROM buku b JOIN kategori k ON k.id_kategori = b.id_kategori
     $sqlWhere ORDER BY b.judul LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$st->execute($params);
$bukuList = $st->fetchAll();
?>
<div class="card-app mb-4">
    <form class="filter-bar align-items-center" method="get">
        <div class="search"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Search books… (judul, penulis, penerbit)" value="<?= e($q) ?>"></div>
        <select name="kategori" class="form-select w-auto" onchange="this.form.submit()" aria-label="Filter kategori">
            <option value="">Semua kategori</option>
            <?php foreach ($kategoriList as $k): ?>
                <option value="<?= (int) $k['id_kategori'] ?>" <?= $kat === (int) $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select>
        <div class="form-check form-switch mb-0 ms-1">
            <input class="form-check-input" type="checkbox" role="switch" id="tersedia" name="tersedia" value="1" <?= $tersedia ? 'checked' : '' ?> onchange="this.form.submit()">
            <label class="form-check-label small fw-semibold" for="tersedia">Tersedia saja</label>
        </div>
        <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Cari</button>
        <?php if ($q !== '' || $kat || $tersedia): ?><a href="katalog.php" class="btn btn-light">Reset</a><?php endif; ?>
    </form>
</div>

<?php if (!$bukuList): ?>
    <div class="card-app"><div class="empty-state"><i class="bi bi-journal-x"></i>Tidak ada buku yang cocok dengan pencarian Anda.</div></div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($bukuList as $b): $ada = (int) $b['stok'] > 0; ?>
        <div class="col-6 col-md-4 col-xl-3">
            <article class="book-card">
                <div class="book-cover" style="background:<?= warna_sampul((int) $b['id_kategori']) ?>">
                    <i class="bi bi-book cover-icon"></i>
                    <span class="cover-cat"><?= e($b['nama_kategori']) ?></span>
                </div>
                <div class="book-body">
                    <h3 class="book-title" title="<?= e($b['judul']) ?>"><?= e($b['judul']) ?></h3>
                    <div class="book-meta"><i class="bi bi-person me-1"></i><?= e($b['penulis']) ?></div>
                    <div class="book-meta"><i class="bi bi-building me-1"></i><?= e($b['penerbit']) ?> · <?= e($b['tahun_terbit']) ?></div>
                    <div class="book-meta"><i class="bi bi-geo-alt me-1"></i><?= e($b['lokasi_rak']) ?></div>
                    <div class="book-foot">
                        <span class="badge badge-soft <?= $ada ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' ?>">
                            <i class="bi <?= $ada ? 'bi-check-circle' : 'bi-x-circle' ?> me-1"></i><?= $ada ? 'Tersedia' : 'Habis' ?>
                        </span>
                        <span class="text-muted fw-semibold">Stok: <?= (int) $b['stok'] ?></span>
                    </div>
                </div>
            </article>
        </div>
    <?php endforeach; ?>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4">
    <span class="text-muted small"><?= $pg['total'] ?> buku ditemukan</span>
    <?= pagination_html($pg) ?>
</div>
<?php endif; ?>
