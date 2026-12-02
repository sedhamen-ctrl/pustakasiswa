<?php
/**
 * petugas/pengembalian.php - FR-07 Pengembalian + FR-08 perhitungan denda otomatis.
 *
 * Aturan (lihat config/config.php):
 *  - Denda telat  = hari terlambat x jumlah buku x DENDA_PER_HARI
 *  - Denda kondisi = jumlah buku x (DENDA_BUKU_RUSAK | DENDA_BUKU_HILANG)
 *  - Stok bertambah kembali hanya bila kondisi buku "baik".
 */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $idPinjam  = (int) post('id_peminjaman');
    $tglKembali = post('tanggal_kembali');
    $kondisi   = post('kondisi_buku');
    $gagal     = null;

    if (!valid_date($tglKembali))                                  { $gagal = 'Tanggal kembali tidak valid.'; }
    elseif ($tglKembali > date('Y-m-d'))                           { $gagal = 'Tanggal kembali tidak boleh melebihi hari ini.'; }
    elseif (!in_array($kondisi, ['baik', 'rusak', 'hilang'], true)) { $gagal = 'Kondisi buku tidak valid.'; }

    if (!$gagal) {
        try {
            $pdo->beginTransaction();

            $st = $pdo->prepare('SELECT * FROM peminjaman WHERE id_peminjaman = ? FOR UPDATE');
            $st->execute([$idPinjam]);
            $pinjam = $st->fetch();
            if (!$pinjam)                            { throw new RuntimeException('Transaksi tidak ditemukan.'); }
            if ($pinjam['status'] === 'kembali')     { throw new RuntimeException('Transaksi ini sudah dikembalikan sebelumnya.'); }
            if ($tglKembali < $pinjam['tanggal_pinjam']) { throw new RuntimeException('Tanggal kembali tidak boleh sebelum tanggal pinjam.'); }

            $st = $pdo->prepare('SELECT id_buku, jumlah FROM detail_peminjaman WHERE id_peminjaman = ?');
            $st->execute([$idPinjam]);
            $detail = $st->fetchAll();
            $jumlahBuku = (int) array_sum(array_column($detail, 'jumlah'));

            $hariTelat = selisih_hari($pinjam['tanggal_jatuh_tempo'], $tglKembali);
            $denda     = hitung_denda($hariTelat, $jumlahBuku, $kondisi);

            $pdo->prepare('INSERT INTO pengembalian (id_peminjaman, tanggal_kembali, kondisi_buku) VALUES (?,?,?)')
                ->execute([$idPinjam, $tglKembali, $kondisi]);
            $pdo->prepare("UPDATE peminjaman SET status = 'kembali' WHERE id_peminjaman = ?")->execute([$idPinjam]);

            if ($kondisi === 'baik') {
                $upd = $pdo->prepare('UPDATE buku SET stok = stok + ? WHERE id_buku = ?');
                foreach ($detail as $d) {
                    $upd->execute([$d['jumlah'], $d['id_buku']]);
                }
            }
            if ($denda['total'] > 0) {
                $pdo->prepare("INSERT INTO denda (id_peminjaman, jumlah_denda, status_bayar) VALUES (?,?, 'belum')")
                    ->execute([$idPinjam, $denda['total']]);
            }
            $pdo->commit();

            $msg = "Pengembalian #$idPinjam berhasil dicatat.";
            $msg .= $denda['total'] > 0 ? ' Denda ' . rupiah($denda['total']) . ' dikenakan.' : ' Tidak ada denda.';
            set_flash($denda['total'] > 0 ? 'warning' : 'success', $msg);
            redirect('petugas/pengembalian.php');
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $gagal = $ex->getMessage();
        }
    }
    set_flash('danger', $gagal);
    redirect('petugas/pengembalian.php');
}

// ---- Peminjaman yang masih aktif
$q = get('q');
$params = [];
$where  = "WHERE p.status <> 'kembali'";
if ($q !== '') {
    $where .= ' AND (a.nama LIKE ? OR a.kelas LIKE ? OR p.id_peminjaman = ?)';
    $params = ["%$q%", "%$q%", (int) ltrim($q, '#')];
}
$st = $pdo->prepare(
    "SELECT p.*, a.nama AS nama_anggota, a.kelas,
            (SELECT GROUP_CONCAT(CONCAT(b.judul, ' (', d.jumlah, 'x)') ORDER BY b.judul SEPARATOR '||')
               FROM detail_peminjaman d JOIN buku b ON b.id_buku = d.id_buku WHERE d.id_peminjaman = p.id_peminjaman) AS daftar_buku,
            (SELECT SUM(d.jumlah) FROM detail_peminjaman d WHERE d.id_peminjaman = p.id_peminjaman) AS total_buku
       FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota
       $where ORDER BY p.tanggal_jatuh_tempo ASC"
);
$st->execute($params);
$aktif = $st->fetchAll();

// ---- Riwayat pengembalian terbaru
$riwayat = $pdo->query(
    "SELECT pg.*, p.tanggal_jatuh_tempo, a.nama AS nama_anggota, a.kelas, dn.jumlah_denda, dn.status_bayar
       FROM pengembalian pg
       JOIN peminjaman p ON p.id_peminjaman = pg.id_peminjaman
       JOIN anggota a ON a.id_anggota = p.id_anggota
       LEFT JOIN denda dn ON dn.id_peminjaman = p.id_peminjaman
      ORDER BY pg.id_pengembalian DESC LIMIT 10"
)->fetchAll();

$hariIni = date('Y-m-d');
page_start('Pengembalian', 'pengembalian');
page_header('Pengembalian & Denda', 'Proses pengembalian buku; denda keterlambatan dihitung otomatis.');
?>
<div class="card-app mb-4">
    <div class="card-head"><h2><i class="bi bi-hourglass-split text-brand me-2"></i>Peminjaman Aktif <span class="badge text-bg-light ms-1"><?= count($aktif) ?></span></h2>
        <form method="get" class="d-flex gap-2"><input type="search" name="q" class="form-control form-control-sm" placeholder="Cari anggota / #…" value="<?= e($q) ?>"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button></form>
    </div>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>#</th><th>Anggota</th><th>Buku</th><th>Jatuh Tempo</th><th>Status</th><th class="text-end">Estimasi Denda</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$aktif): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-check2-all"></i>Tidak ada peminjaman aktif.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($aktif as $r):
                $telat = max(0, selisih_hari($r['tanggal_jatuh_tempo'], $hariIni));
                $est   = hitung_denda($telat, (int) $r['total_buku'])['total'];
                ?>
                <tr>
                    <td class="fw-semibold">#<?= (int) $r['id_peminjaman'] ?></td>
                    <td><div class="fw-semibold"><?= e($r['nama_anggota']) ?></div><div class="text-muted small"><?= e($r['kelas']) ?></div></td>
                    <td style="min-width:220px"><?php foreach (explode('||', (string) $r['daftar_buku']) as $bk): ?><div class="small"><i class="bi bi-book me-1 text-muted"></i><?= e($bk) ?></div><?php endforeach; ?></td>
                    <td><?= tgl($r['tanggal_jatuh_tempo']) ?><?php if ($telat > 0): ?><div class="small text-danger fw-semibold">telat <?= $telat ?> hari</div><?php endif; ?></td>
                    <td><?= badge_status($r['status']) ?></td>
                    <td class="text-end"><?= $est > 0 ? '<span class="fw-semibold text-danger">' . rupiah($est) . '</span>' : '<span class="text-muted">-</span>' ?></td>
                    <td class="text-end">
                        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalKembali"
                                data-id="<?= (int) $r['id_peminjaman'] ?>"
                                data-anggota="<?= e($r['nama_anggota']) ?>"
                                data-tempo="<?= e($r['tanggal_jatuh_tempo']) ?>"
                                data-pinjam="<?= e($r['tanggal_pinjam']) ?>"
                                data-jumlah="<?= (int) $r['total_buku'] ?>">
                            <i class="bi bi-box-arrow-in-down-left me-1"></i>Proses
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card-app">
    <div class="card-head"><h2>Pengembalian Terbaru</h2></div>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>#</th><th>Anggota</th><th>Jatuh Tempo</th><th>Dikembalikan</th><th>Kondisi</th><th class="text-end">Denda</th></tr></thead>
            <tbody>
            <?php if (!$riwayat): ?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada pengembalian.</div></td></tr><?php endif; ?>
            <?php foreach ($riwayat as $r): ?>
                <tr>
                    <td class="fw-semibold">#<?= (int) $r['id_peminjaman'] ?></td>
                    <td><div class="fw-semibold"><?= e($r['nama_anggota']) ?></div><div class="text-muted small"><?= e($r['kelas']) ?></div></td>
                    <td><?= tgl($r['tanggal_jatuh_tempo']) ?></td>
                    <td><?= tgl($r['tanggal_kembali']) ?></td>
                    <td><span class="badge badge-soft <?= ['baik' => 'bg-success-subtle text-success-emphasis', 'rusak' => 'bg-warning-subtle text-warning-emphasis', 'hilang' => 'bg-danger-subtle text-danger-emphasis'][$r['kondisi_buku']] ?>"><?= e($r['kondisi_buku']) ?></span></td>
                    <td class="text-end"><?php if ($r['jumlah_denda'] !== null): ?><div class="fw-semibold"><?= rupiah($r['jumlah_denda']) ?></div><?= badge_bayar($r['status_bayar']) ?><?php else: ?><span class="text-muted">-</span><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal proses pengembalian -->
<div class="modal fade" id="modalKembali" tabindex="-1" aria-hidden="true"
     data-tarif="<?= DENDA_PER_HARI ?>" data-rusak="<?= DENDA_BUKU_RUSAK ?>" data-hilang="<?= DENDA_BUKU_HILANG ?>">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id_peminjaman" id="k_id">
            <div class="modal-header">
                <h5 class="modal-title">Proses Pengembalian <span id="k_judul" class="text-brand"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <p class="mb-3 text-muted">Anggota: <strong class="text-body" id="k_anggota"></strong> · Jatuh tempo: <strong class="text-body" id="k_tempo"></strong></p>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="k_tgl">Tanggal kembali</label>
                        <input type="date" class="form-control" name="tanggal_kembali" id="k_tgl" required max="<?= e($hariIni) ?>" value="<?= e($hariIni) ?>">
                        <div class="invalid-feedback">Tanggal tidak valid.</div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="k_kondisi">Kondisi buku</label>
                        <select class="form-select" name="kondisi_buku" id="k_kondisi" required>
                            <option value="baik">Baik</option>
                            <option value="rusak">Rusak</option>
                            <option value="hilang">Hilang</option>
                        </select>
                    </div>
                </div>
                <div class="denda-preview nol mt-3" id="k_preview">
                    <div class="d-flex justify-content-between small"><span>Keterlambatan (<span id="k_hari">0</span> hari)</span><span id="k_telat">Rp 0</span></div>
                    <div class="d-flex justify-content-between small"><span>Kondisi buku</span><span id="k_kond">Rp 0</span></div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fw-bold"><span>Total denda</span><span id="k_total">Rp 0</span></div>
                </div>
                <div class="form-text mt-2">Stok buku bertambah kembali hanya jika kondisi buku <b>baik</b>.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Simpan Pengembalian</button>
            </div>
        </form>
    </div>
</div>

<?php
$js = <<<'JS'
<script>
(function () {
    var modal = document.getElementById('modalKembali');
    var tarif = +modal.dataset.tarif, rusak = +modal.dataset.rusak, hilang = +modal.dataset.hilang;
    var state = { tempo: '', pinjam: '', jumlah: 1 };
    var rp = function (n) { return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
    var tgl = document.getElementById('k_tgl'), kondisi = document.getElementById('k_kondisi');

    function hitung() {
        var ms = new Date(tgl.value) - new Date(state.tempo);
        var hari = Math.max(0, Math.round(ms / 86400000)) || 0;
        var telat = hari * state.jumlah * tarif;
        var kond = (kondisi.value === 'rusak' ? rusak : kondisi.value === 'hilang' ? hilang : 0) * state.jumlah;
        var total = telat + kond;
        document.getElementById('k_hari').textContent = hari;
        document.getElementById('k_telat').textContent = rp(telat);
        document.getElementById('k_kond').textContent = rp(kond);
        document.getElementById('k_total').textContent = rp(total);
        document.getElementById('k_preview').classList.toggle('nol', total === 0);
    }
    modal.addEventListener('show.bs.modal', function (ev) {
        var d = ev.relatedTarget.dataset;
        state = { tempo: d.tempo, pinjam: d.pinjam, jumlah: +d.jumlah || 1 };
        document.getElementById('k_id').value = d.id;
        document.getElementById('k_judul').textContent = '#' + d.id;
        document.getElementById('k_anggota').textContent = d.anggota;
        document.getElementById('k_tempo').textContent = d.tempo;
        tgl.min = d.pinjam;
        kondisi.value = 'baik';
        modal.querySelector('form').classList.remove('was-validated');
        hitung();
    });
    tgl.addEventListener('input', hitung); kondisi.addEventListener('change', hitung);
})();
</script>
JS;
page_end($js);
