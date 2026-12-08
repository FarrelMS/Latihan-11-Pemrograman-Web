<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('admin/users.php');
csrf_check();
$id = (int)($_POST['id'] ?? 0);
$target = db_one('SELECT * FROM users WHERE id=?', 'i', [$id]);
if (!$target) {
    flash('Pengguna tidak ditemukan.', 'danger');
} elseif ($id === (int)$_SESSION['user']['id']) {
    flash('Anda tidak dapat menghapus akun Anda sendiri.', 'danger');
} elseif ($target['role'] === 'admin' && count_admins() <= 1) {
    flash('Admin terakhir tidak boleh dihapus.', 'danger');
} elseif (db_one('SELECT p.id FROM pendaftaran p JOIN siswa s ON s.id=p.siswa_id WHERE s.user_id=? LIMIT 1', 'i', [$id])) {
    flash('Akun dengan riwayat pendaftaran tidak boleh dihapus permanen.', 'danger');
} else {
    mysqli_begin_transaction($koneksi);
    $siswa = db_one('SELECT id FROM siswa WHERE user_id=?', 'i', [$id]);
    if ($siswa) hapus_siswa($siswa['id']);
    if (db_exec('DELETE FROM users WHERE id=?', 'i', [$id]) === false) {
        mysqli_rollback($koneksi);
        flash('Gagal menghapus pengguna.', 'danger');
    } else {
        mysqli_commit($koneksi);
        catat_log('hapus_user', 'Menghapus pengguna #' . $id . ' (' . $target['email'] . ')');
        flash('Pengguna berhasil dihapus.');
    }
}
redirect('admin/users.php');
