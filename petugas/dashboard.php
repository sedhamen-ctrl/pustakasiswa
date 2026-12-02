<?php
/**
 * petugas/dashboard.php - Dashboard petugas.
 * Sesuai wireframe "Staff Dashboard": Total Buku, Total Anggota, Buku Dipinjam, Total Denda.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

$totalBuku    = (int) $pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn();
$totalEks     = (int) $pdo->query('SELECT COALESCE(SUM(stok),0) FROM buku')->fetchColumn();
$totalAnggota = (int) $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
$dipinjam     = (int) $pdo->query("SELECT COALESCE(SUM(d.jumlah),0) FROM detail_peminjaman d JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman WHERE p.status <> 'kembali'")->fetchColumn();
$terlambat    = (int) $pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'terlambat'")->fetchColumn();
$denda        = $pdo->query("SELECT COALESCE(SUM(jumlah_denda),0) AS total, COALESCE(SUM(CASE WHEN status_bayar='belum' THEN jumlah_denda END),0) AS belum FROM denda")->fetch();

// Grafik 6 bulan terakhir
$bulan = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i month"));
    $bulan[$key] = ['label' => NAMA_BULAN[(int) substr($key, 5, 2)] . ' ' . substr($key, 2, 2), 'pinjam' => 0, 'kembali' => 0];
}
$awal = array_key_first($bulan) . '-01';
foreach ($pdo->query("SELECT DATE_FORMAT(tanggal_pinjam,'%Y-%m') ym, COUNT(*) n FROM peminjaman WHERE tanggal_pinjam >= '$awal' GROUP BY ym")->fetchAll() as $r) {
    if (isset($bulan[$r['ym']])) { $bulan[$r['ym']]['pinjam'] = (int) $r['n']; }
}
foreach ($pdo->query("SELECT DATE_FORMAT(tanggal_kembali,'%Y-%m') ym, COUNT(*) n FROM pengembalian WHERE tanggal_kembali >= '$awal' GROUP BY ym")->fetchAll() as $r) {
    if (isset($bulan[$r['ym']])) { $bulan[$r['ym']]['kembali'] = (int) $r['n']; }
}

$telatList = $pdo->query(
    "SELECT p.id_peminjaman, p.tanggal_jatuh_tempo, a.nama, a.kelas,
            (SELECT SUM(jumlah) FROM detail_peminjaman d WHERE d.id_peminjaman = p.id_peminjaman) AS jml
       FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota
      WHERE p.status = 'terlambat' ORDER BY p.tanggal_jatuh_tempo LIMIT 5"
)->fetchAll();

$terbaru = $pdo->query(
    "SELECT p.id_peminjaman, p.tanggal_pinjam, p.status, a.nama,
            (SELECT GROUP_CONCAT(b.judul SEPARATOR ', ') FROM detail_peminjaman d JOIN buku b ON b.id_buku = d.id_buku WHERE d.id_peminjaman = p.id_peminjaman) AS buku
       FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota
      ORDER BY p.id_peminjaman DESC LIMIT 6"
)->fetchAll();

page_start('Dashboard', 'dashboard');
page_header('Selamat datang, ' . $_SESSION['nama'] . '!', 'Anda login sebagai petugas. Berikut ringkasan perpustakaan hari ini.',
    '<a href="peminjaman.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Peminjaman Baru</a><a href="pengembalian.php" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-down-left me-1"></i>Proses Pengembalian</a>');
?>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="stat tone-blue"><div class="stat-icon"><i class="bi bi-book-half"></i></div><div class="stat-label">Total Buku</div><div class="stat-value"><?= $totalBuku ?></div><div class="stat-sub"><?= $totalEks ?> eksemplar tersedia</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat tone-green"><div class="stat-icon"><i class="bi bi-people-fill"></i></div><div class="stat-label">Total Anggota</div><div class="stat-value"><?= $totalAnggota ?></div><div class="stat-sub">siswa terdaftar</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat tone-violet"><div class="stat-icon"><i class="bi bi-box-arrow-up-right"></i></div><div class="stat-label">Buku Dipinjam</div><div class="stat-value"><?= $dipinjam ?></div><div class="stat-sub"><?= $terlambat ?> transaksi terlambat</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat tone-amber"><div class="stat-icon"><i class="bi bi-cash-coin"></i></div><div class="stat-label">Total Denda</div><div class="stat-value"><?= rupiah($denda['total']) ?></div><div class="stat-sub">belum dibayar <?= rupiah($denda['belum']) ?></div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card-app h-100">
            <div class="card-head"><h2>Aktivitas 6 Bulan Terakhir</h2></div>
            <div class="card-body-pad"><div style="position:relative;height:280px"><canvas id="grafik" aria-label="Grafik peminjaman dan pengembalian" role="img"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-app h-100">
            <div class="card-head"><h2><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Perlu Perhatian</h2><a href="pengembalian.php" class="small">Lihat semua</a></div>
            <div class="list-group list-group-flush">
                <?php if (!$telatList): ?>
                    <div class="empty-state"><i class="bi bi-emoji-sunglasses"></i>Tidak ada keterlambatan.</div>
                <?php endif; ?>
                <?php foreach ($telatList as $t): $h = selisih_hari($t['tanggal_jatuh_tempo'], date('Y-m-d')); ?>
                    <div class="list-group-item px-3 py-3 d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0"><div class="fw-semibold text-truncate"><?= e($t['nama']) ?></div><div class="small text-muted"><?= e($t['kelas']) ?> · <?= (int) $t['jml'] ?> buku · #<?= (int) $t['id_peminjaman'] ?></div></div>
                        <span class="badge badge-soft bg-danger-subtle text-danger-emphasis text-nowrap">telat <?= $h ?> hr</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="card-app">
    <div class="card-head"><h2>Transaksi Terbaru</h2><a href="peminjaman.php" class="small">Semua transaksi</a></div>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>#</th><th>Anggota</th><th>Buku</th><th>Tanggal</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (!$terbaru): ?><tr><td colspan="5"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada transaksi.</div></td></tr><?php endif; ?>
            <?php foreach ($terbaru as $r): ?>
                <tr><td class="fw-semibold">#<?= (int) $r['id_peminjaman'] ?></td><td><?= e($r['nama']) ?></td><td class="small"><?= e($r['buku']) ?></td><td><?= tgl($r['tanggal_pinjam']) ?></td><td><?= badge_status($r['status']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$chartSrc = url('assets/vendor/chartjs/chart.umd.min.js');
$labels  = json_encode(array_column($bulan, 'label'));
$pinjam  = json_encode(array_column($bulan, 'pinjam'));
$kembali = json_encode(array_column($bulan, 'kembali'));
$js = <<<JS
<script src="{$chartSrc}"></script>
<script>
new Chart(document.getElementById('grafik'), {
    type: 'bar',
    data: {
        labels: $labels,
        datasets: [
            { label: 'Peminjaman',  data: $pinjam,  backgroundColor: '#16130f', borderRadius: 6, maxBarThickness: 28 },
            { label: 'Pengembalian', data: $kembali, backgroundColor: '#b3402a', borderRadius: 6, maxBarThickness: 28 }
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#ebe6d9' } }, x: { grid: { display: false } } }
    }
});
</script>
JS;
page_end($js);
