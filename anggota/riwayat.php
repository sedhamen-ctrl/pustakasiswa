<?php
/** anggota/riwayat.php - Informasi peminjaman milik anggota (hanya baca). */
require_once __DIR__ . '/../includes/init.php';
wajib_anggota();

$id     = id_user();
$status = get('status');
$where  = 'WHERE p.id_anggota = ?';
$params = [$id];
if (in_array($status, ['dipinjam', 'terlambat', 'kembali'], true)) {
    $where .= ' AND p.status = ?';
    $params[] = $status;
}

$st = $pdo->prepare("SELECT COUNT(*) FROM peminjaman p $where");
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), PER_PAGE, (int) get('page', '1'));

$st = $pdo->prepare(
    "SELECT p.*, pg.tanggal_kembali, pg.kondisi_buku, dn.jumlah_denda, dn.status_bayar,
            (SELECT GROUP_CONCAT(CONCAT(b.judul, ' (', d.jumlah, 'x)') ORDER BY b.judul SEPARATOR '||')
               FROM detail_peminjaman d JOIN buku b ON b.id_buku = d.id_buku WHERE d.id_peminjaman = p.id_peminjaman) AS daftar_buku
       FROM peminjaman p
       LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
       LEFT JOIN denda dn ON dn.id_peminjaman = p.id_peminjaman
       $where ORDER BY p.id_peminjaman DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$st->execute($params);
$daftar = $st->fetchAll();

page_start('Riwayat Peminjaman', 'riwayat');
page_header('Riwayat Peminjaman Saya', 'Daftar seluruh peminjaman, jatuh tempo, dan denda Anda.');
?>
<div class="card-app">
    <form class="filter-bar" method="get">
        <select name="status" class="form-select w-auto" onchange="this.form.submit()" aria-label="Filter status">
            <option value="">Semua status</option>
            <?php foreach (['dipinjam' => 'Dipinjam', 'terlambat' => 'Terlambat', 'kembali' => 'Kembali'] as $v => $l): ?>
                <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($status !== ''): ?><a href="riwayat.php" class="btn btn-light">Reset</a><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>#</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Kembali</th><th>Status</th><th class="text-end">Denda</th></tr></thead>
            <tbody>
            <?php if (!$daftar): ?><tr><td colspan="7"><div class="empty-state"><i class="bi bi-journal"></i>Belum ada riwayat peminjaman.</div></td></tr><?php endif; ?>
            <?php foreach ($daftar as $r): ?>
                <tr>
                    <td class="fw-semibold">#<?= (int) $r['id_peminjaman'] ?></td>
                    <td style="min-width:220px"><?php foreach (explode('||', (string) $r['daftar_buku']) as $bk): ?><div class="small"><i class="bi bi-book me-1 text-muted"></i><?= e($bk) ?></div><?php endforeach; ?></td>
                    <td><?= tgl($r['tanggal_pinjam']) ?></td>
                    <td><?= tgl($r['tanggal_jatuh_tempo']) ?></td>
                    <td><?= tgl($r['tanggal_kembali']) ?><?php if ($r['kondisi_buku'] && $r['kondisi_buku'] !== 'baik'): ?><div class="small text-danger"><?= e($r['kondisi_buku']) ?></div><?php endif; ?></td>
                    <td><?= badge_status($r['status']) ?></td>
                    <td class="text-end"><?php if ($r['jumlah_denda'] !== null): ?><div class="fw-semibold"><?= rupiah($r['jumlah_denda']) ?></div><?= badge_bayar($r['status_bayar']) ?><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= $pg['total'] ?> transaksi</span><?= pagination_html($pg) ?></div>
</div>
<?php page_end(); ?>
