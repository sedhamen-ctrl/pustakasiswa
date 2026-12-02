<?php
/**
 * auth.php - Sesi, login multi-role, dan Session Guard (NFR-02).
 *
 * Isi $_SESSION setelah login:
 *   id_user  : id petugas / id anggota
 *   tipe     : 'petugas' | 'anggota'   (tabel asal akun)
 *   role     : 'petugas' | 'anggota'   (sama dengan tipe; hanya ada 2 role)
 *   username, nama
 */

if (session_status() === PHP_SESSION_NONE) {
    session_name('pustakasiswa_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Auto logout bila tidak aktif terlalu lama
if (isset($_SESSION['id_user'])) {
    if (isset($_SESSION['aktif_terakhir']) && (time() - $_SESSION['aktif_terakhir']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        session_start();
        set_flash('warning', 'Sesi Anda berakhir karena tidak aktif. Silakan login kembali.');
    } else {
        $_SESSION['aktif_terakhir'] = time();
    }
}

// ------------------------------------------------------------------ Guard
function sudah_login(): bool
{
    return isset($_SESSION['id_user']);
}

function url_dashboard(?string $role = null): string
{
    $role ??= $_SESSION['role'] ?? '';
    return $role === 'anggota' ? 'anggota/dashboard.php' : 'petugas/dashboard.php';
}

/** Halaman internal hanya bisa dibuka setelah login. */
function wajib_login(): void
{
    if (!isset($_SESSION['id_user'])) {
        redirect('login.php');
    }
}

/** Batasi akses berdasarkan role; role lain dialihkan ke dashboard miliknya. */
function wajib_role(array $roles): void
{
    wajib_login();
    if (!in_array($_SESSION['role'], $roles, true)) {
        set_flash('danger', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect(url_dashboard());
    }
}

function wajib_petugas(): void { wajib_role(['petugas']); }
function wajib_anggota(): void { wajib_role(['anggota']); }

function is_petugas(): bool { return ($_SESSION['role'] ?? '') === 'petugas'; }

function id_user(): int { return (int) ($_SESSION['id_user'] ?? 0); }

// ------------------------------------------------------------------ Login / Logout
/**
 * Cek kredensial pada tabel petugas lalu anggota.
 * @return array|null data sesi bila valid
 */
function cek_akun(PDO $pdo, string $username, string $password): ?array
{
    $dummy = '$2y$10$kEKvKvDVC7w/XAPGs59jVOhU9RzlBxXKm5G/g1GW8p8ieRi5NfVQO'; // hash valid untuk menyamakan waktu respons

    $st = $pdo->prepare('SELECT id_petugas AS id, nama, username, password_hash FROM petugas WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    if ($row = $st->fetch()) {
        return password_verify($password, $row['password_hash'])
            ? ['id' => (int) $row['id'], 'tipe' => 'petugas', 'role' => 'petugas', 'nama' => $row['nama'], 'username' => $row['username']]
            : null;
    }

    $st = $pdo->prepare('SELECT id_anggota AS id, nama, username, password_hash FROM anggota WHERE username = ? LIMIT 1');
    $st->execute([$username]);
    if ($row = $st->fetch()) {
        return password_verify($password, $row['password_hash'])
            ? ['id' => (int) $row['id'], 'tipe' => 'anggota', 'role' => 'anggota', 'nama' => $row['nama'], 'username' => $row['username']]
            : null;
    }

    password_verify($password, $dummy); // samakan waktu respons agar username tidak bisa ditebak
    return null;
}

function mulai_sesi(array $akun): void
{
    session_regenerate_id(true);
    $_SESSION['id_user']        = $akun['id'];
    $_SESSION['tipe']           = $akun['tipe'];
    $_SESSION['role']           = $akun['role'];
    $_SESSION['nama']           = $akun['nama'];
    $_SESSION['username']       = $akun['username'];
    $_SESSION['aktif_terakhir'] = time();
    unset($_SESSION['login_gagal'], $_SESSION['login_kunci']);
}

function akhiri_sesi(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Username harus unik lintas tabel petugas & anggota (karena login memakai satu form). */
function username_dipakai(PDO $pdo, string $username, ?string $kecualiTabel = null, ?int $kecualiId = null): bool
{
    $cek = [
        'petugas' => ['SELECT COUNT(*) FROM petugas WHERE username = ?', 'id_petugas'],
        'anggota' => ['SELECT COUNT(*) FROM anggota WHERE username = ?', 'id_anggota'],
    ];
    foreach ($cek as $tabel => [$sql, $pk]) {
        $params = [$username];
        if ($kecualiTabel === $tabel && $kecualiId) {
            $sql .= " AND $pk <> ?";
            $params[] = $kecualiId;
        }
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if ((int) $st->fetchColumn() > 0) {
            return true;
        }
    }
    return false;
}
