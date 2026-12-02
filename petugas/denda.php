<?php
/** petugas/denda.php - FR-08 Rekap & pelunasan denda. */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $id   = (int) post('id_denda');
    $aksi = post('aksi');
    if (in_array($aksi, ['lunas', 'belum'], true)) {
        $pdo->prepare('UPDATE denda SET status_bayar = ? WHERE id_denda = ?')->execute([$aksi, $id]);
        set_flash('success', $aksi === 'lunas' ? 'Denda ditandai lunas.' : 'Status denda dikembalikan menjadi belum dibayar.');
    }
    redirect('petugas/denda.php' . (get('status') ? '?status=' . urlencode(get('status')) : ''));
}

$status = get('status');
$q      = get('q');
$where  = [];
$params = [];
if (in_array($status, ['belum', 'lunas'], true)) {
    $where[] = 'd.status_bayar = ?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(a.nama LIKE ? OR a.kelas LIKE ?)';
    $params  = array_merge($params, ["%$q%", "%$q%"]);
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sum = $pdo->query("SELECT COALESCE(SUM(jumlah_denda),0) AS total,
                           COALESCE(SUM(CASE WHEN status_bayar='belum' THEN jumlah_denda END),0) AS belum,
                           COALESCE(SUM(CASE WHEN status_bayar='lunas' THEN jumlah_denda END),0) AS lunas
                      FROM denda")->fetch();

$st = $pdo->prepare("SELECT COUNT(*) FROM denda d JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman JOIN anggota a ON a.id_anggota = p.id_anggota $sqlWhere");
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), PER_PAGE, (int) get('page', '1'));

$st = $pdo->prepare(
    "SELECT d.*, p.tanggal_jatuh_tempo, a.nama AS nama_anggota, a.kelas, pg.tanggal_kembali, pg.kondisi_buku
       FROM denda d
       JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
       JOIN anggota a ON a.id_anggota = p.id_anggota
       LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
       $sqlWhere ORDER BY d.status_bayar ASC, d.id_denda DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$st->execute($params);
$daftar = $st->fetchAll();

page_start('Denda', 'denda');
page_header('Denda', 'Rekap denda keterlambatan dan kerusakan buku.');
?>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat tone-violet"><div class="stat-icon"><i class="bi bi-cash-stack"></i></div><div class="stat-label">Total Denda</div><div class="stat-value"><?= rupiah($sum['total']) ?></div></div></div>
    <div class="col-md-4"><div class="stat tone-amber"><div class="stat-icon"><i class="bi bi-hourglass-split"></i></div><div class="stat-label">Belum Dibayar</div><div class="stat-value"><?= rupiah($sum['belum']) ?></div></div></div>
    <div class="col-md-4"><div class="stat tone-green"><div class="stat-icon"><i class="bi bi-patch-check-fill"></i></div><div class="stat-label">Sudah Lunas</div><div class="stat-value"><?= rupiah($sum['lunas']) ?></div></div></div>
</div>

<div class="card-app">
    <form class="filter-bar" method="get">
        <div class="search"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Cari nama atau kelas…" value="<?= e($q) ?>"></div>
        <select name="status" class="form-select w-auto" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="belum" <?= $status === 'belum' ? 'selected' : '' ?>>Belum dibayar</option>
            <option value="lunas" <?= $status === 'lunas' ? 'selected' : '' ?>>Lunas</option>
        </select>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Cari</button>
        <?php if ($q !== '' || $status !== ''): ?><a href="denda.php" class="btn btn-light">Reset</a><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>Transaksi</th><th>Anggota</th><th>Jatuh Tempo</th><th>Dikembalikan</th><th>Kondisi</th><th class="text-end">Jumlah Denda</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$daftar): ?><tr><td colspan="8"><div class="empty-state"><i class="bi bi-emoji-smile"></i>Tidak ada data denda.</div></td></tr><?php endif; ?>
            <?php foreach ($daftar as $d): ?>
                <tr>
                    <td class="fw-semibold">#<?= (int) $d['id_peminjaman'] ?></td>
                    <td><div class="fw-semibold"><?= e($d['nama_anggota']) ?></div><div class="text-muted small"><?= e($d['kelas']) ?></div></td>
                    <td><?= tgl($d['tanggal_jatuh_tempo']) ?></td>
                    <td><?= tgl($d['tanggal_kembali']) ?></td>
                    <td><?= e($d['kondisi_buku'] ?? '-') ?></td>
                    <td class="text-end fw-semibold"><?= rupiah($d['jumlah_denda']) ?></td>
                    <td><?= badge_bayar($d['status_bayar']) ?></td>
                    <td class="text-end">
                        <form method="post" class="d-inline">
                            <?= csrf_field() ?><input type="hidden" name="id_denda" value="<?= (int) $d['id_denda'] ?>">
                            <?php if ($d['status_bayar'] === 'belum'): ?>
                                <button name="aksi" value="lunas" class="btn btn-success btn-sm" data-confirm="Tandai denda <?= e(rupiah($d['jumlah_denda'])) ?> sebagai lunas?"><i class="bi bi-check2-circle me-1"></i>Lunasi</button>
                            <?php else: ?>
                                <button name="aksi" value="belum" class="btn btn-outline-secondary btn-sm" data-confirm="Batalkan status lunas?">Batalkan</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= $pg['total'] ?> data denda</span><?= pagination_html($pg) ?></div>
</div>
<?php page_end(); ?>
