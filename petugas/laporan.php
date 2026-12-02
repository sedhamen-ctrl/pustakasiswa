<?php
/**
 * petugas/laporan.php - FR-09 Rekap transaksi & denda (filter tanggal, cetak, ekspor CSV).
 * Sesuai wireframe "Report Page": filter, 3 kartu ringkasan, tabel laporan transaksi.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

$dari   = get('dari', date('Y-m-01'));
$sampai = get('sampai', date('Y-m-t'));
if (!valid_date($dari))   { $dari = date('Y-m-01'); }
if (!valid_date($sampai)) { $sampai = date('Y-m-t'); }
if ($sampai < $dari)      { [$dari, $sampai] = [$sampai, $dari]; }

// ---- Ringkasan
$st = $pdo->prepare('SELECT COUNT(*) FROM peminjaman WHERE tanggal_pinjam BETWEEN ? AND ?');
$st->execute([$dari, $sampai]);
$totalPinjam = (int) $st->fetchColumn();

$st = $pdo->prepare('SELECT COUNT(*) FROM pengembalian WHERE tanggal_kembali BETWEEN ? AND ?');
$st->execute([$dari, $sampai]);
$totalKembali = (int) $st->fetchColumn();

$st = $pdo->prepare(
    "SELECT COALESCE(SUM(d.jumlah_denda),0) AS total, COALESCE(SUM(CASE WHEN d.status_bayar='lunas' THEN d.jumlah_denda END),0) AS lunas
       FROM denda d JOIN pengembalian pg ON pg.id_peminjaman = d.id_peminjaman
      WHERE pg.tanggal_kembali BETWEEN ? AND ?"
);
$st->execute([$dari, $sampai]);
$denda = $st->fetch();

// ---- Detail transaksi (dipinjam ATAU dikembalikan pada rentang tanggal)
$st = $pdo->prepare(
    "SELECT p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo, p.status,
            a.nama AS anggota, a.kelas,
            (SELECT GROUP_CONCAT(CONCAT(b.judul, ' (', d.jumlah, 'x)') ORDER BY b.judul SEPARATOR '; ')
               FROM detail_peminjaman d JOIN buku b ON b.id_buku = d.id_buku WHERE d.id_peminjaman = p.id_peminjaman) AS buku,
            pg.tanggal_kembali, pg.kondisi_buku, dn.jumlah_denda, dn.status_bayar
       FROM peminjaman p
       JOIN anggota a ON a.id_anggota = p.id_anggota
       LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
       LEFT JOIN denda dn ON dn.id_peminjaman = p.id_peminjaman
      WHERE p.tanggal_pinjam BETWEEN ? AND ? OR pg.tanggal_kembali BETWEEN ? AND ?
      ORDER BY p.tanggal_pinjam DESC, p.id_peminjaman DESC"
);
$st->execute([$dari, $sampai, $dari, $sampai]);
$rows = $st->fetchAll();

// ---- Ekspor CSV
if (get('export') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-perpustakaan_' . $dari . '_' . $sampai . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");                                  // BOM agar Excel membaca UTF-8
    fputcsv($out, ['No. Transaksi', 'Anggota', 'Kelas', 'Buku', 'Tgl Pinjam', 'Jatuh Tempo', 'Tgl Kembali', 'Kondisi', 'Status', 'Denda (Rp)', 'Status Denda']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['id_peminjaman'], $r['anggota'], $r['kelas'], $r['buku'], $r['tanggal_pinjam'], $r['tanggal_jatuh_tempo'],
            $r['tanggal_kembali'], $r['kondisi_buku'], $r['status'], $r['jumlah_denda'] !== null ? (int) $r['jumlah_denda'] : 0, $r['status_bayar']]);
    }
    fclose($out);
    exit;
}

$bulanIni = ['dari' => date('Y-m-01'), 'sampai' => date('Y-m-t')];
$bulanLalu = ['dari' => date('Y-m-01', strtotime('first day of last month')), 'sampai' => date('Y-m-t', strtotime('last day of last month'))];

page_start('Laporan', 'laporan');
page_header('Laporan Perpustakaan', 'Rekap transaksi peminjaman, pengembalian, dan denda.',
    '<a class="btn btn-outline-success" href="?' . e(http_build_query(['dari' => $dari, 'sampai' => $sampai, 'export' => 'csv'])) . '"><i class="bi bi-filetype-csv me-1"></i>Ekspor CSV</a>'
  . '<button class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>');
?>
<div class="print-only mb-3">
    <h3 class="mb-0"><?= APP_NAME ?> — <?= APP_SCHOOL ?></h3>
    <div>Laporan Perpustakaan: <?= tgl($dari) ?> s/d <?= tgl($sampai) ?></div>
</div>

<div class="card-app mb-4">
    <form class="filter-bar align-items-end" method="get">
        <div><label class="form-label small mb-1" for="dari">Dari tanggal</label><input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari) ?>" required></div>
        <div><label class="form-label small mb-1" for="sampai">Sampai tanggal</label><input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai) ?>" required></div>
        <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
        <a class="btn btn-light" href="?dari=<?= $bulanIni['dari'] ?>&sampai=<?= $bulanIni['sampai'] ?>">Bulan ini</a>
        <a class="btn btn-light" href="?dari=<?= $bulanLalu['dari'] ?>&sampai=<?= $bulanLalu['sampai'] ?>">Bulan lalu</a>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat tone-blue"><div class="stat-icon"><i class="bi bi-box-arrow-up-right"></i></div><div class="stat-label">Total Peminjaman</div><div class="stat-value"><?= $totalPinjam ?></div><div class="stat-sub">transaksi pada periode</div></div></div>
    <div class="col-md-4"><div class="stat tone-green"><div class="stat-icon"><i class="bi bi-box-arrow-in-down-left"></i></div><div class="stat-label">Total Pengembalian</div><div class="stat-value"><?= $totalKembali ?></div><div class="stat-sub">buku dikembalikan</div></div></div>
    <div class="col-md-4"><div class="stat tone-amber"><div class="stat-icon"><i class="bi bi-cash-coin"></i></div><div class="stat-label">Total Denda</div><div class="stat-value"><?= rupiah($denda['total']) ?></div><div class="stat-sub">lunas <?= rupiah($denda['lunas']) ?> · belum <?= rupiah($denda['total'] - $denda['lunas']) ?></div></div></div>
</div>

<div class="card-app">
    <div class="card-head"><h2>Laporan Transaksi <span class="text-muted fw-normal">· <?= tgl($dari) ?> – <?= tgl($sampai) ?></span></h2></div>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>#</th><th>Anggota</th><th>Buku</th><th>Pinjam</th><th>Jatuh Tempo</th><th>Kembali</th><th>Status</th><th class="text-end">Denda</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="8"><div class="empty-state"><i class="bi bi-file-earmark-x"></i>Tidak ada transaksi pada periode ini.</div></td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold">#<?= (int) $r['id_peminjaman'] ?></td>
                    <td><div class="fw-semibold"><?= e($r['anggota']) ?></div><div class="text-muted small"><?= e($r['kelas']) ?></div></td>
                    <td style="min-width:220px" class="small"><?= e($r['buku']) ?></td>
                    <td><?= tgl($r['tanggal_pinjam']) ?></td>
                    <td><?= tgl($r['tanggal_jatuh_tempo']) ?></td>
                    <td><?= tgl($r['tanggal_kembali']) ?></td>
                    <td><?= badge_status($r['status']) ?></td>
                    <td class="text-end"><?php if ($r['jumlah_denda'] !== null): ?><div class="fw-semibold"><?= rupiah($r['jumlah_denda']) ?></div><?= badge_bayar($r['status_bayar']) ?><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= count($rows) ?> transaksi</span><span class="print-only">Dicetak <?= tgl(date('Y-m-d')) ?> oleh <?= e($_SESSION['nama']) ?></span></div>
</div>
<?php page_end(); ?>
