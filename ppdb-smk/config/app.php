<?php
if (session_status() === PHP_SESSION_NONE) session_start();
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/koneksi.php';

define('BASE_URL', '/Latihan-11-Pemrograman-Web/ppdb-smk');
define('UPLOAD_DIR', __DIR__ . '/../storage/berkas/');
define('FOTO_DIR', __DIR__ . '/../uploads/foto/');
define('FOTO_URL', BASE_URL . '/uploads/foto/');
define('ROLES', ['admin','panitia','verifikator','siswa']);
define('ROLE_LABEL', ['admin'=>'Admin','panitia'=>'Panitia','verifikator'=>'Verifikator','siswa'=>'Siswa']);
define('BIODATA_FIELDS', ['nisn','nama_lengkap','jenis_kelamin','tempat_lahir','tanggal_lahir','alamat','asal_sekolah','no_hp']);

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($path) { header('Location: ' . BASE_URL . '/' . $path); exit; }

function flash($msg = null, $type = 'success') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    if (!empty($_SESSION['flash'])) { $f = $_SESSION['flash']; unset($_SESSION['flash']); return $f; }
    return null;
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) die('Token CSRF tidak valid.');
    }
}

function has_role($roles) {
    return !empty($_SESSION['user']) && in_array($_SESSION['user']['role'], (array)$roles, true);
}

function halaman_awal($role) {
    if ($role === 'admin') return 'admin/dashboard.php';
    if ($role === 'panitia' || $role === 'verifikator') return 'staf/pendaftar.php';
    if ($role === 'siswa') return 'siswa/dashboard.php';
    return 'auth/login.php';
}

function require_role($roles) {
    if (empty($_SESSION['user'])) redirect('auth/login.php');
    $u = db_one('SELECT id, nama, role FROM users WHERE id=?', 'i', [$_SESSION['user']['id']]);
    if (!$u) {
        $_SESSION = [];
        redirect('auth/login.php');
    }
    $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama'], 'role' => $u['role']];
    if (!in_array($u['role'], (array)$roles, true)) {
        http_response_code(403);
        require __DIR__ . '/../403.php';
        exit;
    }
}

function require_login($role) { require_role((array)$role); }

function db_all($sql, $types = '', $params = []) {
    global $koneksi;
    $st = mysqli_prepare($koneksi, $sql);
    if (!$st) die('SQL error: ' . mysqli_error($koneksi));
    if ($types) mysqli_stmt_bind_param($st, $types, ...$params);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($st);
    return $rows;
}
function db_one($sql, $types = '', $params = []) { $r = db_all($sql, $types, $params); return $r[0] ?? null; }
function db_exec($sql, $types = '', $params = []) {
    global $koneksi;
    $st = mysqli_prepare($koneksi, $sql);
    if (!$st) die('SQL error: ' . mysqli_error($koneksi));
    if ($types) mysqli_stmt_bind_param($st, $types, ...$params);
    $ok = mysqli_stmt_execute($st);
    $GLOBALS['db_error'] = $ok ? '' : mysqli_stmt_error($st);
    $n = $ok ? mysqli_stmt_affected_rows($st) : false;
    mysqli_stmt_close($st);
    return $n;
}
function insert_id() { global $koneksi; return mysqli_insert_id($koneksi); }

function riwayat($pendaftaran_id, $status, $ket = '') {
    db_exec('INSERT INTO riwayat_status(pendaftaran_id,status,keterangan) VALUES(?,?,?)', 'iss', [$pendaftaran_id, $status, $ket]);
}
function badge($s) {
    $c = ['Menunggu'=>'warning','Diverifikasi'=>'info','Ditolak'=>'danger','Diterima'=>'success','Belum'=>'secondary'];
    return '<span class="badge text-bg-' . ($c[$s] ?? 'secondary') . '">' . e($s) . '</span>';
}
function siswa_login() { return db_one('SELECT * FROM siswa WHERE user_id=?', 'i', [$_SESSION['user']['id']]); }
function pendaftaran_siswa($siswa_id) {
    return db_one('SELECT p.*, j.nama AS jurusan, j.kode FROM pendaftaran p JOIN jurusan j ON j.id=p.jurusan_id WHERE p.siswa_id=?', 'i', [$siswa_id]);
}

function validasi_biodata($s) {
    $err = [];
    if (!preg_match('/^\d{10}$/', $s['nisn'])) $err[] = 'NISN harus 10 digit angka.';
    if ($s['nama_lengkap'] === '') $err[] = 'Nama lengkap wajib diisi.';
    if (!in_array($s['jenis_kelamin'], ['L','P'], true)) $err[] = 'Pilih jenis kelamin.';
    if ($s['tempat_lahir'] === '') $err[] = 'Tempat lahir wajib diisi.';
    $d = DateTime::createFromFormat('Y-m-d', $s['tanggal_lahir']);
    if (!$d || $d->format('Y-m-d') !== $s['tanggal_lahir'] || $d > new DateTime()) $err[] = 'Tanggal lahir tidak valid.';
    if ($s['alamat'] === '') $err[] = 'Alamat wajib diisi.';
    if ($s['asal_sekolah'] === '') $err[] = 'Asal sekolah wajib diisi.';
    if (!preg_match('/^[0-9+\-]{8,20}$/', $s['no_hp'])) $err[] = 'Nomor HP tidak valid.';
    return $err;
}

function cek_foto($f) {
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($f['error'] !== UPLOAD_ERR_OK) return [null, 'Upload pas foto gagal, coba lagi.'];
    if ($f['size'] > 1024 * 1024) return [null, 'Ukuran pas foto maksimal 1 MB.'];
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png'], true)) return [null, 'Pas foto harus berformat JPG atau PNG.'];
    $info = @getimagesize($f['tmp_name']);
    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png'];
    if (!$info || !isset($map[$info[2]])) return [null, 'Isi file bukan gambar JPG atau PNG yang valid.'];
    return [$map[$info[2]], null];
}

function simpan_foto($f, $siswa_id, $ext) {
    if (!is_dir(FOTO_DIR)) mkdir(FOTO_DIR, 0775, true);
    $nama = 'foto-' . $siswa_id . '-' . time() . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], FOTO_DIR . $nama)) return false;
    $lama = db_one('SELECT foto FROM siswa WHERE id=?', 'i', [$siswa_id]);
    if (db_exec('UPDATE siswa SET foto=? WHERE id=?', 'si', [$nama, $siswa_id]) === false) {
        @unlink(FOTO_DIR . $nama);
        return false;
    }
    if ($lama && $lama['foto'] && $lama['foto'] !== $nama) @unlink(FOTO_DIR . $lama['foto']);
    return $nama;
}

function foto_terkunci($siswa_id) {
    $p = db_one('SELECT status_verifikasi FROM pendaftaran WHERE siswa_id=?', 'i', [$siswa_id]);
    return $p && $p['status_verifikasi'] === 'Diverifikasi';
}

function kembalikan_ke_menunggu($siswa_id) {
    $p = db_one('SELECT id, status_verifikasi FROM pendaftaran WHERE siswa_id=?', 'i', [$siswa_id]);
    if ($p && $p['status_verifikasi'] === 'Ditolak') {
        db_exec('UPDATE pendaftaran SET status_verifikasi="Menunggu", hasil_seleksi="Belum" WHERE id=?', 'i', [$p['id']]);
        riwayat($p['id'], 'Menunggu', 'Pas foto diperbarui, menunggu verifikasi ulang');
    }
}

function hapus_siswa($siswa_id) {
    $s = db_one('SELECT foto FROM siswa WHERE id=?', 'i', [$siswa_id]);
    if (!$s) return;
    foreach (db_all('SELECT b.nama_file FROM berkas b JOIN pendaftaran p ON p.id=b.pendaftaran_id WHERE p.siswa_id=?', 'i', [$siswa_id]) as $b) {
        @unlink(UPLOAD_DIR . $b['nama_file']);
    }
    if ($s['foto']) @unlink(FOTO_DIR . $s['foto']);
    db_exec('DELETE FROM siswa WHERE id=?', 'i', [$siswa_id]);
}


function catat_log($aksi, $ket = '', $user_id = null) {
    global $koneksi;
    $uid = $user_id ?? ($_SESSION['user']['id'] ?? null);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $st = @mysqli_prepare($koneksi, 'INSERT INTO activity_logs(user_id,aksi,keterangan,ip) VALUES(?,?,?,?)');
    if (!$st) return;
    mysqli_stmt_bind_param($st, 'isss', $uid, $aksi, $ket, $ip);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
}

function role_badge($r) {
    $c = ['admin'=>'danger','panitia'=>'info','verifikator'=>'warning','siswa'=>'secondary'];
    return '<span class="badge text-bg-' . ($c[$r] ?? 'secondary') . '">' . e(ROLE_LABEL[$r] ?? $r) . '</span>';
}

function count_admins() { return (int) db_one('SELECT COUNT(*) c FROM users WHERE role="admin"')['c']; }

function paginate($total, $per = 10) {
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, (int)($_GET['page'] ?? 1)), $pages);
    return [$page, $pages, ($page - 1) * $per];
}

function pager($page, $pages) {
    if ($pages <= 1) return '';
    $q = $_GET;
    unset($q['export']);
    $h = '<nav><ul class="pagination flex-wrap">';
    for ($i = 1; $i <= $pages; $i++) {
        $q['page'] = $i;
        $h .= '<li class="page-item ' . ($i === $page ? 'active' : '') . '"><a class="page-link" href="?' . e(http_build_query($q)) . '">' . $i . '</a></li>';
    }
    return $h . '</ul></nav>';
}

function validasi_user($d, $id, $wajibPw) {
    $err = [];
    if ($d['nama'] === '') $err[] = 'Nama wajib diisi.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
    elseif (db_one('SELECT id FROM users WHERE email=? AND id<>?', 'si', [$d['email'], $id])) $err[] = 'Email sudah digunakan.';
    if (!in_array($d['role'], ROLES, true)) $err[] = 'Role tidak valid.';
    if (($wajibPw || $d['password'] !== '') && strlen($d['password']) < 8) $err[] = 'Password minimal 8 karakter.';
    return $err;
}

function ubah_status_verifikasi($id, $st, $ket = '') {
    if (!in_array($st, ['Menunggu','Diverifikasi','Ditolak'], true)) return false;
    $p = db_one('SELECT p.id, s.nama_lengkap FROM pendaftaran p JOIN siswa s ON s.id=p.siswa_id WHERE p.id=?', 'i', [$id]);
    if (!$p) return false;
    db_exec('UPDATE pendaftaran SET status_verifikasi=?, hasil_seleksi=IF(?="Diverifikasi", hasil_seleksi, "Belum") WHERE id=?', 'ssi', [$st, $st, $id]);
    riwayat($id, $st, $ket !== '' ? $ket : 'Status verifikasi diperbarui oleh ' . ROLE_LABEL[$_SESSION['user']['role']]);
    catat_log('ubah_status', 'Pendaftaran #' . $id . ' (' . $p['nama_lengkap'] . ') menjadi ' . $st);
    return true;
}
