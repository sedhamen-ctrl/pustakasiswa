<?php
/**
 * anggota/dashboard.php - Dashboard anggota.
 * Menu sesuai screenshot: "Cari buku" dan "Riwayat peminjaman saya".
 */
require_once __DIR__ . '/../includes/init.php';
wajib_anggota();

$id = id_user();

$st = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND status <> 'kembali'");
$st->execute([$id]);
$aktif = (int) $st->fetchColumn();

$st = $pdo->prepare("SELECT COUNT(*) FROM peminjaman WHERE id_anggota = ? AND status = 'terlambat'");
$st->execute([$id]);
$telat = (int) $st->fetchColumn();

$st = $pdo->prepare("SELECT COALESCE(SUM(d.jumlah_denda),0) FROM denda d JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman WHERE p.id_anggota = ? AND d.status_bayar = 'belum'");
$st->execute([$id]);
$dendaBelum = (float) $st->fetchColumn();

$st = $pdo->prepare(
    "SELECT p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo, p.status,
            (SELECT GROUP_CONCAT(CONCAT(b.judul, ' (', d.jumlah, 'x)') ORDER BY b.judul SEPARATOR '||')
               FROM detail_peminjaman d JOIN buku b ON b.id_buku = d.id_buku WHERE d.id_peminjaman = p.id_peminjaman) AS daftar_buku
       FROM peminjaman p WHERE p.id_anggota = ? AND p.status <> 'kembali' ORDER BY p.tanggal_jatuh_tempo"
);
$st->execute([$id]);
$pinjamanAktif = $st->fetchAll();

page_start('Dashboard Anggota', 'dashboard');
?>
<div class="hero-member mb-4">
    <h1 class="mb-1">Selamat datang, <?= e($_SESSION['username']) ?>!</h1>
    <p class="mb-0 opacity-90">Anda login sebagai <strong>anggota</strong> · <?= e($_SESSION['nama']) ?></p>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="stat tone-blue"><div class="stat-icon"><i class="bi bi-book"></i></div><div class="stat-label">Sedang Dipinjam</div><div class="stat-value"><?= $aktif ?></div><div class="stat-sub">transaksi aktif</div></div></div>
    <div class="col-md-4"><div class="stat tone-rose"><div class="stat-icon"><i class="bi bi-alarm"></i></div><div class="stat-label">Terlambat</div><div class="stat-value"><?= $telat ?></div><div class="stat-sub">segera kembalikan</div></div></div>
    <div class="col-md-4"><div class="stat tone-amber"><div class="stat-icon"><i class="bi bi-cash-coin"></i></div><div class="stat-label">Denda Belum Dibayar</div><div class="stat-value"><?= rupiah($dendaBelum) ?></div><div class="stat-sub">bayar di meja petugas</div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6"><a class="menu-tile" href="katalog.php"><span class="ico"><i class="bi bi-search-heart"></i></span><span><b class="d-block">Cari buku</b><span class="text-muted small">Telusuri E-Catalog &amp; cek ketersediaan stok</span></span><i class="bi bi-chevron-right ms-auto text-muted"></i></a></div>
    <div class="col-md-6"><a class="menu-tile" href="riwayat.php"><span class="ico"><i class="bi bi-clock-history"></i></span><span><b class="d-block">Riwayat peminjaman saya</b><span class="text-muted small">Lihat status, jatuh tempo, dan denda</span></span><i class="bi bi-chevron-right ms-auto text-muted"></i></a></div>
</div>

<div class="card-app">
    <div class="card-head"><h2>Buku yang Sedang Saya Pinjam</h2></div>
    <?php if (!$pinjamanAktif): ?>
        <div class="empty-state"><i class="bi bi-journal-check"></i>Anda tidak sedang meminjam buku.</div>
    <?php else: ?>
        <div class="list-group list-group-flush">
            <?php foreach ($pinjamanAktif as $p): $sisa = selisih_hari(date('Y-m-d'), $p['tanggal_jatuh_tempo']); ?>
                <div class="list-group-item px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <?php foreach (explode('||', (string) $p['daftar_buku']) as $bk): ?><div class="fw-semibold"><i class="bi bi-book me-1 text-brand"></i><?= e($bk) ?></div><?php endforeach; ?>
                        <div class="small text-muted">Dipinjam <?= tgl($p['tanggal_pinjam']) ?> · jatuh tempo <?= tgl($p['tanggal_jatuh_tempo']) ?></div>
                    </div>
                    <div class="text-end">
                        <?= badge_status($p['status']) ?>
                        <div class="small mt-1 <?= $sisa < 0 ? 'text-danger fw-semibold' : 'text-muted' ?>">
                            <?= $sisa < 0 ? 'Terlambat ' . abs($sisa) . ' hari' : ($sisa === 0 ? 'Jatuh tempo hari ini' : $sisa . ' hari lagi') ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php page_end(); ?>
