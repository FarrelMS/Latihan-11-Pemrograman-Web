<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin']);
$q = trim($_GET['q'] ?? '');
$role = $_GET['role'] ?? '';
if (!in_array($role, ROLES, true)) $role = '';
$w = []; $t = ''; $p = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $w[] = '(nama LIKE ? OR email LIKE ? OR id=?)';
    $t .= 'ssi';
    array_push($p, $like, $like, (int)$q);
}
if ($role !== '') { $w[] = 'role=?'; $t .= 's'; $p[] = $role; }
$where = $w ? ' WHERE ' . implode(' AND ', $w) : '';

if (isset($_GET['export'])) {
    $all = db_all('SELECT id,nama,email,role,created_at,updated_at FROM users' . $where . ' ORDER BY id', $t, $p);
    catat_log('export_user', 'Export ' . count($all) . ' pengguna ke CSV');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pengguna_' . date('Ymd_His') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['ID','Nama','Email','Role','Dibuat','Diubah']);
    foreach ($all as $r) fputcsv($o, array_values($r));
    fclose($o);
    exit;
}

$total = (int) db_one('SELECT COUNT(*) c FROM users' . $where, $t, $p)['c'];
[$page, $pages, $off] = paginate($total);
$rows = db_all('SELECT * FROM users' . $where . ' ORDER BY id DESC LIMIT ? OFFSET ?', $t . 'ii', array_merge($p, [10, $off]));
$qs = http_build_query(['q' => $q, 'role' => $role, 'export' => 1]);
$judul = 'Manajemen Pengguna';
include __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h4 class="mb-0">Manajemen Pengguna</h4>
  <a href="user_tambah.php" class="btn btn-primary">+ Tambah Pengguna</a>
</div>
<form class="row g-2 mb-3">
  <div class="col-md-4"><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama / email / ID"></div>
  <div class="col-md-3"><select name="role" class="form-select"><option value="">Semua role</option>
    <?php foreach (ROLES as $r): ?><option value="<?= $r ?>" <?= $r === $role ? 'selected' : '' ?>><?= e(ROLE_LABEL[$r]) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-5"><button class="btn btn-primary">Cari</button> <a href="users.php" class="btn btn-outline-secondary">Reset</a> <a href="?<?= e($qs) ?>" class="btn btn-success">Ekspor CSV</a></div>
</form>
<p class="text-muted">Total: <b><?= $total ?></b> pengguna</p>
<div class="table-responsive"><table class="table table-striped bg-white align-middle">
  <thead><tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= $r['id'] ?></td><td><?= e($r['nama']) ?></td><td><?= e($r['email']) ?></td><td><?= role_badge($r['role']) ?></td><td><?= e($r['created_at']) ?></td>
    <td class="d-flex gap-1">
      <a href="user_edit.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
      <form method="post" action="user_hapus.php" data-confirm="Hapus pengguna ini?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
        <button class="btn btn-sm btn-outline-danger" <?= (int)$r['id'] === (int)$_SESSION['user']['id'] ? 'disabled' : '' ?>>Hapus</button></form>
    </td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted">Tidak ada data.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= pager($page, $pages) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
