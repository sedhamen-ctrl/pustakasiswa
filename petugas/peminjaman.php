<?php
/**
 * petugas/peminjaman.php - FR-06 Transaksi peminjaman (stok otomatis berkurang).
 * Sesuai wireframe "Loan and Return Page": form transaksi di atas, tabel transaksi di bawah.
 */
require_once __DIR__ . '/../includes/init.php';
wajib_petugas();

$errors = [];
$old    = [];

$anggotaList = $pdo->query('SELECT id_anggota, nama, kelas FROM anggota ORDER BY nama')->fetchAll();
$bukuList    = $pdo->query('SELECT id_buku, judul, penulis, stok FROM buku ORDER BY judul')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();

    $idAnggota = (int) post('id_anggota');
    $tglPinjam = post('tanggal_pinjam');
    $tglTempo  = post('tanggal_jatuh_tempo');
    $items     = [];                                     // id_buku => jumlah (digabung bila duplikat)
    foreach ((array) ($_POST['buku'] ?? []) as $i => $idBuku) {
        $idBuku = (int) $idBuku;
        $jml    = (int) ($_POST['jumlah'][$i] ?? 0);
        if ($idBuku > 0 && $jml > 0) {
            $items[$idBuku] = ($items[$idBuku] ?? 0) + $jml;
        }
    }
    $old = ['id_anggota' => $idAnggota, 'tanggal_pinjam' => $tglPinjam, 'tanggal_jatuh_tempo' => $tglTempo, 'items' => $items];
    $totalEks = array_sum($items);

    // ---- Validasi server-side
    $st = $pdo->prepare('SELECT COUNT(*) FROM anggota WHERE id_anggota = ?');
    $st->execute([$idAnggota]);
    if (!$st->fetchColumn())                                  { $errors[] = 'Anggota wajib dipilih.'; }
    if (!valid_date($tglPinjam) || !valid_date($tglTempo))    { $errors[] = 'Tanggal pinjam dan jatuh tempo wajib diisi dengan benar.'; }
    elseif ($tglTempo < $tglPinjam)                           { $errors[] = 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.'; }
    if (!$items)                                              { $errors[] = 'Pilih minimal satu buku.'; }
    if ($totalEks > MAKS_BUKU_PINJAM)                         { $errors[] = 'Maksimal ' . MAKS_BUKU_PINJAM . ' eksemplar buku per transaksi.'; }

    if (!$errors) {
        // Anggota dengan denda belum lunas tidak dapat meminjam
        $st = $pdo->prepare("SELECT COALESCE(SUM(d.jumlah_denda),0) FROM denda d JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman WHERE p.id_anggota = ? AND d.status_bayar = 'belum'");
        $st->execute([$idAnggota]);
        if ((float) $st->fetchColumn() > 0) {
            $errors[] = 'Anggota masih memiliki denda yang belum dibayar. Selesaikan di menu Denda terlebih dahulu.';
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            foreach ($items as $idBuku => $jml) {      // kunci baris buku -> cegah stok minus pada akses bersamaan
                $st = $pdo->prepare('SELECT judul, stok FROM buku WHERE id_buku = ? FOR UPDATE');
                $st->execute([$idBuku]);
                $b = $st->fetch();
                if (!$b) {
                    throw new RuntimeException('Buku tidak ditemukan.');
                }
                if ($b['stok'] < $jml) {
                    throw new RuntimeException("Stok \"{$b['judul']}\" tidak mencukupi (tersisa {$b['stok']}).");
                }
            }

            $pdo->prepare("INSERT INTO peminjaman (id_anggota, id_petugas, tanggal_pinjam, tanggal_jatuh_tempo, status) VALUES (?,?,?,?, 'dipinjam')")
                ->execute([$idAnggota, id_user(), $tglPinjam, $tglTempo]);
            $idPinjam = (int) $pdo->lastInsertId();

            $insDetail = $pdo->prepare('INSERT INTO detail_peminjaman (id_peminjaman, id_buku, jumlah) VALUES (?,?,?)');
            $updStok   = $pdo->prepare('UPDATE buku SET stok = stok - ? WHERE id_buku = ?');
            foreach ($items as $idBuku => $jml) {
                $insDetail->execute([$idPinjam, $idBuku, $jml]);
                $updStok->execute([$jml, $idBuku]);
            }
            $pdo->commit();

            set_flash('success', "Peminjaman #$idPinjam berhasil dicatat. Stok buku diperbarui.");
            redirect('petugas/peminjaman.php');
        } catch (RuntimeException $ex) {
            $pdo->rollBack();
            $errors[] = $ex->getMessage();
        }
    }
}

// ---- Daftar transaksi
$status = get('status');
$q      = get('q');
$where  = [];
$params = [];
if (in_array($status, ['dipinjam', 'terlambat', 'kembali'], true)) {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $where[]  = '(a.nama LIKE ? OR a.kelas LIKE ? OR p.id_peminjaman = ?)';
    $params   = array_merge($params, ["%$q%", "%$q%", (int) ltrim($q, '#')]);
}
$sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM peminjaman p JOIN anggota a ON a.id_anggota = p.id_anggota $sqlWhere");
$st->execute($params);
$pg = paginate((int) $st->fetchColumn(), PER_PAGE, (int) get('page', '1'));

$st = $pdo->prepare(
    "SELECT p.*, a.nama AS nama_anggota, a.kelas, pt.nama AS nama_petugas,
            (SELECT GROUP_CONCAT(CONCAT(b.judul, ' (', d.jumlah, 'x)') ORDER BY b.judul SEPARATOR '||')
               FROM detail_peminjaman d JOIN buku b ON b.id_buku = d.id_buku WHERE d.id_peminjaman = p.id_peminjaman) AS daftar_buku,
            (SELECT SUM(d.jumlah) FROM detail_peminjaman d WHERE d.id_peminjaman = p.id_peminjaman) AS total_buku,
            pg.tanggal_kembali, dn.jumlah_denda, dn.status_bayar
       FROM peminjaman p
       JOIN anggota a  ON a.id_anggota = p.id_anggota
       JOIN petugas pt ON pt.id_petugas = p.id_petugas
       LEFT JOIN pengembalian pg ON pg.id_peminjaman = p.id_peminjaman
       LEFT JOIN denda dn        ON dn.id_peminjaman = p.id_peminjaman
       $sqlWhere ORDER BY p.id_peminjaman DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$st->execute($params);
$daftar = $st->fetchAll();

$tglPinjamDefault = $old['tanggal_pinjam'] ?? date('Y-m-d');
$tglTempoDefault  = $old['tanggal_jatuh_tempo'] ?? date('Y-m-d', strtotime('+' . LAMA_PINJAM_HARI . ' days'));
$barisForm = $old['items'] ?? [0 => 1];                 // baris awal form buku
if (!$barisForm) { $barisForm = [0 => 1]; }

page_start('Peminjaman', 'peminjaman');
page_header('Transaksi Peminjaman', 'Catat peminjaman buku; stok akan otomatis diperbarui.');
?>
<div class="card-app mb-4">
    <div class="card-head"><h2><i class="bi bi-plus-circle text-brand me-2"></i>Peminjaman Baru</h2>
        <span class="text-muted small">Maks. <?= MAKS_BUKU_PINJAM ?> eksemplar · durasi <?= LAMA_PINJAM_HARI ?> hari</span></div>
    <div class="card-body-pad">
        <?php tampil_errors($errors); ?>
        <form method="post" class="needs-validation" novalidate id="formPinjam">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-lg-6">
                    <label class="form-label" for="id_anggota">Anggota</label>
                    <select class="form-select" id="id_anggota" name="id_anggota" required>
                        <option value="">— Pilih anggota —</option>
                        <?php foreach ($anggotaList as $a): ?>
                            <option value="<?= (int) $a['id_anggota'] ?>" <?= (int) ($old['id_anggota'] ?? 0) === (int) $a['id_anggota'] ? 'selected' : '' ?>><?= e($a['nama']) ?> — <?= e($a['kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Pilih anggota.</div>
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="tanggal_pinjam">Tanggal pinjam</label>
                    <input type="date" class="form-control" id="tanggal_pinjam" name="tanggal_pinjam" required value="<?= e($tglPinjamDefault) ?>">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="tanggal_jatuh_tempo">Jatuh tempo</label>
                    <input type="date" class="form-control" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" required value="<?= e($tglTempoDefault) ?>">
                    <div class="invalid-feedback">Tidak boleh sebelum tanggal pinjam.</div>
                </div>
                <div class="col-12">
                    <label class="form-label">Buku yang dipinjam</label>
                    <div id="barisBuku" class="d-grid gap-2">
                        <?php foreach ($barisForm as $idB => $jml): ?>
                            <div class="row g-2 baris-buku">
                                <div class="col-8 col-md-9">
                                    <select class="form-select" name="buku[]" required>
                                        <option value="">— Pilih buku —</option>
                                        <?php foreach ($bukuList as $b): ?>
                                            <option value="<?= (int) $b['id_buku'] ?>" <?= (int) $idB === (int) $b['id_buku'] ? 'selected' : '' ?> <?= $b['stok'] < 1 ? 'disabled' : '' ?>>
                                                <?= e($b['judul']) ?> — <?= e($b['penulis']) ?> (stok: <?= (int) $b['stok'] ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-2 col-md-2"><input type="number" class="form-control" name="jumlah[]" min="1" max="<?= MAKS_BUKU_PINJAM ?>" value="<?= (int) $jml ?>" required aria-label="Jumlah"></div>
                                <div class="col-2 col-md-1"><button type="button" class="btn btn-outline-danger w-100 hapus-baris" aria-label="Hapus baris"><i class="bi bi-x-lg"></i></button></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-light mt-2" id="tambahBaris"><i class="bi bi-plus-lg me-1"></i>Tambah buku</button>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Simpan Peminjaman</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card-app">
    <div class="card-head"><h2>Riwayat Transaksi</h2></div>
    <form class="filter-bar" method="get">
        <div class="search"><i class="bi bi-search"></i><input type="search" name="q" class="form-control" placeholder="Cari nama, kelas, atau no. transaksi…" value="<?= e($q) ?>"></div>
        <select name="status" class="form-select w-auto" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <?php foreach (['dipinjam' => 'Dipinjam', 'terlambat' => 'Terlambat', 'kembali' => 'Kembali'] as $v => $l): ?>
                <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Cari</button>
        <?php if ($q !== '' || $status !== ''): ?><a href="peminjaman.php" class="btn btn-light">Reset</a><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table table-app align-middle">
            <thead><tr><th>#</th><th>Anggota</th><th>Buku</th><th>Tgl Pinjam</th><th>Jatuh Tempo</th><th>Status</th><th class="text-end">Denda</th></tr></thead>
            <tbody>
            <?php if (!$daftar): ?>
                <tr><td colspan="7"><div class="empty-state"><i class="bi bi-inbox"></i>Belum ada transaksi.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($daftar as $r): ?>
                <tr>
                    <td class="fw-semibold">#<?= (int) $r['id_peminjaman'] ?></td>
                    <td><div class="fw-semibold"><?= e($r['nama_anggota']) ?></div><div class="text-muted small"><?= e($r['kelas']) ?> · oleh <?= e($r['nama_petugas']) ?></div></td>
                    <td style="min-width:220px"><?php foreach (explode('||', (string) $r['daftar_buku']) as $bk): ?><div class="small"><i class="bi bi-book me-1 text-muted"></i><?= e($bk) ?></div><?php endforeach; ?></td>
                    <td><?= tgl($r['tanggal_pinjam']) ?></td>
                    <td><?= tgl($r['tanggal_jatuh_tempo']) ?></td>
                    <td><?= badge_status($r['status']) ?><?php if ($r['tanggal_kembali']): ?><div class="small text-muted mt-1">kembali <?= tgl($r['tanggal_kembali']) ?></div><?php endif; ?></td>
                    <td class="text-end">
                        <?php if ($r['jumlah_denda'] !== null): ?>
                            <div class="fw-semibold"><?= rupiah($r['jumlah_denda']) ?></div><?= badge_bayar($r['status_bayar']) ?>
                        <?php elseif ($r['status'] !== 'kembali'): ?>
                            <a href="pengembalian.php" class="btn btn-sm btn-outline-primary">Kembalikan</a>
                        <?php else: ?><span class="text-muted">-</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-foot"><span><?= $pg['total'] ?> transaksi</span><?= pagination_html($pg) ?></div>
</div>

<?php
$js = <<<'JS'
<script>
(function () {
    var wrap = document.getElementById('barisBuku');
    var maks = document.querySelector('[name="jumlah[]"]').max;

    document.getElementById('tambahBaris').addEventListener('click', function () {
        var clone = wrap.querySelector('.baris-buku').cloneNode(true);
        clone.querySelector('select').value = '';
        clone.querySelector('input').value = 1;
        wrap.appendChild(clone);
    });
    wrap.addEventListener('click', function (e) {
        var btn = e.target.closest('.hapus-baris');
        if (!btn) { return; }
        if (wrap.querySelectorAll('.baris-buku').length > 1) { btn.closest('.baris-buku').remove(); }
    });

    var pinjam = document.getElementById('tanggal_pinjam'), tempo = document.getElementById('tanggal_jatuh_tempo');
    function cekTanggal() {
        tempo.min = pinjam.value;
        tempo.setCustomValidity(tempo.value && tempo.value < pinjam.value ? 'Jatuh tempo lebih awal dari tanggal pinjam' : '');
    }
    pinjam.addEventListener('change', cekTanggal); tempo.addEventListener('change', cekTanggal); cekTanggal();

    document.getElementById('formPinjam').addEventListener('submit', function (e) {
        var total = 0;
        wrap.querySelectorAll('input[name="jumlah[]"]').forEach(function (i) { total += parseInt(i.value || 0, 10); });
        if (total > parseInt(maks, 10)) {
            e.preventDefault(); e.stopPropagation();
            alert('Maksimal ' + maks + ' eksemplar buku per transaksi.');
        }
    });
})();
</script>
JS;
page_end($js);
