<?php
/**
 * helpers.php - fungsi bantu umum: escape, URL, format, flash, CSRF, paginasi, aturan denda.
 */

// ------------------------------------------------------------------ Dasar
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function post(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? $default));
}

function get(string $key, string $default = ''): string
{
    return trim((string) ($_GET[$key] ?? $default));
}

function old(string $key, mixed $default = ''): string
{
    global $old;
    return e($old[$key] ?? $default);
}

// ------------------------------------------------------------------ Format
function rupiah(mixed $n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

const NAMA_BULAN = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function tgl(?string $date): string
{
    if (!$date || $date === '0000-00-00') {
        return '-';
    }
    $t = strtotime($date);
    // spasi non-breaking (U+00A0) agar tanggal tidak terpecah ke dua baris di tabel
    return date('j', $t) . "\u{00A0}" . NAMA_BULAN[(int) date('n', $t)] . "\u{00A0}" . date('Y', $t);
}

function valid_date(string $d): bool
{
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

/** Selisih hari (to - from), bisa negatif. */
function selisih_hari(string $from, string $to): int
{
    return (int) (new DateTime($from))->diff(new DateTime($to))->format('%r%a');
}

function inisial(string $nama): string
{
    $parts = preg_split('/\s+/', trim($nama)) ?: [];
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $s .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $s ?: '?';
}

// ------------------------------------------------------------------ Flash message
function set_flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function ambil_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ------------------------------------------------------------------ CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Hentikan request POST jika token CSRF tidak cocok. */
function csrf_wajib(): void
{
    $ok = isset($_POST['_csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['_csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Silakan muat ulang halaman dan coba lagi.');
    }
}

// ------------------------------------------------------------------ Paginasi
function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = min(max(1, $page), $pages);
    return ['total' => $total, 'per' => $perPage, 'page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage];
}

function pagination_html(array $p): string
{
    if ($p['pages'] <= 1) {
        return '';
    }
    $link = function (int $n, string $label, bool $disabled = false, bool $active = false): string {
        $q = $_GET;
        $q['page'] = $n;
        $cls = 'page-item' . ($disabled ? ' disabled' : '') . ($active ? ' active' : '');
        return '<li class="' . $cls . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $label . '</a></li>';
    };
    $html = '<nav aria-label="Navigasi halaman"><ul class="pagination pagination-sm mb-0 flex-wrap">';
    $html .= $link($p['page'] - 1, '&laquo;', $p['page'] <= 1);
    $start = max(1, $p['page'] - 2);
    $end   = min($p['pages'], $p['page'] + 2);
    if ($start > 1) {
        $html .= $link(1, '1') . ($start > 2 ? '<li class="page-item disabled"><span class="page-link">…</span></li>' : '');
    }
    for ($i = $start; $i <= $end; $i++) {
        $html .= $link($i, (string) $i, false, $i === $p['page']);
    }
    if ($end < $p['pages']) {
        $html .= ($end < $p['pages'] - 1 ? '<li class="page-item disabled"><span class="page-link">…</span></li>' : '') . $link($p['pages'], (string) $p['pages']);
    }
    $html .= $link($p['page'] + 1, '&raquo;', $p['page'] >= $p['pages']);
    return $html . '</ul></nav>';
}

// ------------------------------------------------------------------ Aturan bisnis: status & denda
function badge_status(string $status): string
{
    $map = [
        'dipinjam'  => ['primary', 'bi-book',                'Dipinjam'],
        'terlambat' => ['danger',  'bi-exclamation-circle',  'Terlambat'],
        'kembali'   => ['success', 'bi-check-circle',        'Kembali'],
    ];
    [$c, $i, $l] = $map[$status] ?? ['secondary', 'bi-question-circle', ucfirst($status)];
    return '<span class="badge badge-soft bg-' . $c . '-subtle text-' . $c . '-emphasis"><i class="bi ' . $i . ' me-1"></i>' . $l . '</span>';
}

function badge_bayar(?string $status): string
{
    if ($status === null) {
        return '<span class="text-muted">-</span>';
    }
    return $status === 'lunas'
        ? '<span class="badge badge-soft bg-success-subtle text-success-emphasis">Lunas</span>'
        : '<span class="badge badge-soft bg-warning-subtle text-warning-emphasis">Belum dibayar</span>';
}

/**
 * Hitung denda: keterlambatan (per buku per hari) + denda kondisi buku (rusak/hilang, per buku).
 * @return array{telat:int, denda_telat:int, denda_kondisi:int, total:int}
 */
function hitung_denda(int $hariTelat, int $jumlahBuku, string $kondisi = 'baik'): array
{
    $hariTelat   = max(0, $hariTelat);
    $dendaTelat  = $hariTelat * $jumlahBuku * DENDA_PER_HARI;
    $perBuku     = match ($kondisi) {
        'rusak'  => DENDA_BUKU_RUSAK,
        'hilang' => DENDA_BUKU_HILANG,
        default  => 0,
    };
    $dendaKondisi = $perBuku * $jumlahBuku;
    return ['telat' => $hariTelat, 'denda_telat' => $dendaTelat, 'denda_kondisi' => $dendaKondisi, 'total' => $dendaTelat + $dendaKondisi];
}

/** Ubah status 'dipinjam' menjadi 'terlambat' bila sudah lewat jatuh tempo. */
function perbarui_status_terlambat(PDO $pdo): void
{
    $pdo->prepare("UPDATE peminjaman SET status = 'terlambat' WHERE status = 'dipinjam' AND tanggal_jatuh_tempo < ?")
        ->execute([date('Y-m-d')]);
}

/** Warna sampul buku (warna tinta redup, rata) deterministik berdasarkan id kategori. */
function warna_sampul(int $idKategori): string
{
    $palet = ['#2b3a55', '#7a2f23', '#2f4a3f', '#6b5a2e', '#47395e', '#3b3b3b'];
    return $palet[$idKategori % count($palet)];
}
