<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin']);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$row = db_one('SELECT * FROM users WHERE id=?', 'i', [$id]);
if (!$row) { flash('Pengguna tidak ditemukan.', 'danger'); redirect('admin/users.php'); }
$d = ['nama'=>$row['nama'],'email'=>$row['email'],'role'=>$row['role'],'password'=>''];
$edit = true;
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['nama','email','role'] as $k) $d[$k] = trim($_POST[$k] ?? '');
    $d['password'] = $_POST['password'] ?? '';
    $err = validasi_user($d, $id, false);
    if ($row['role'] === 'admin' && $d['role'] !== 'admin') {
        if ($id === (int)$_SESSION['user']['id']) $err[] = 'Anda tidak dapat menurunkan role akun Anda sendiri.';
        elseif (count_admins() <= 1) $err[] = 'Admin terakhir tidak boleh diturunkan role-nya.';
    }
    if (!$err) {
        if ($d['password'] !== '') $hasil = db_exec('UPDATE users SET nama=?,email=?,role=?,password=? WHERE id=?', 'ssssi', [$d['nama'], $d['email'], $d['role'], password_hash($d['password'], PASSWORD_DEFAULT), $id]);
        else $hasil = db_exec('UPDATE users SET nama=?,email=?,role=? WHERE id=?', 'sssi', [$d['nama'], $d['email'], $d['role'], $id]);
        if ($hasil === false) {
            $err[] = 'Gagal menyimpan: ' . $GLOBALS['db_error'];
        } else {
            catat_log('edit_user', 'Mengubah pengguna #' . $id . ' (' . $d['email'] . ', ' . $d['role'] . ')');
            flash('Pengguna berhasil diperbarui.');
            redirect('admin/users.php');
        }
    }
}
$judul = 'Edit Pengguna';
include __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-body p-4">
  <h4 class="mb-3">Edit Pengguna <small class="text-muted fs-6">#<?= $id ?></small></h4>
  <?php foreach ($err as $x): ?><div class="alert alert-danger py-2"><?= e($x) ?></div><?php endforeach; ?>
  <?php include __DIR__ . '/../includes/user_form.php'; ?>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
