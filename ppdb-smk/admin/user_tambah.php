<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin']);
$d = ['nama'=>'','email'=>'','role'=>'siswa','password'=>''];
$edit = false;
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['nama','email','role'] as $k) $d[$k] = trim($_POST[$k] ?? '');
    $d['password'] = $_POST['password'] ?? '';
    $err = validasi_user($d, 0, true);
    if (!$err) {
        if (db_exec('INSERT INTO users(nama,email,password,role) VALUES(?,?,?,?)', 'ssss', [$d['nama'], $d['email'], password_hash($d['password'], PASSWORD_DEFAULT), $d['role']]) === false) {
            $err[] = 'Gagal menyimpan: ' . $GLOBALS['db_error'];
        } else {
            catat_log('tambah_user', 'Menambah pengguna ' . $d['email'] . ' (' . $d['role'] . ')');
            flash('Pengguna berhasil ditambahkan.');
            redirect('admin/users.php');
        }
    }
}
$judul = 'Tambah Pengguna';
include __DIR__ . '/../includes/header.php';
?>
<div class="card"><div class="card-body p-4">
  <h4 class="mb-3">Tambah Pengguna</h4>
  <?php foreach ($err as $x): ?><div class="alert alert-danger py-2"><?= e($x) ?></div><?php endforeach; ?>
  <?php include __DIR__ . '/../includes/user_form.php'; ?>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
