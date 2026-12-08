<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin','panitia','verifikator']);
$q = trim($_GET['q'] ?? '');
$st = $_GET['status'] ?? '';
if (!in_array($st, ['Menunggu','Diverifikasi','Ditolak'], true)) $st = '';
$w = []; $t = ''; $p = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $w[] = '(s.nama_lengkap LIKE ? OR s.nisn LIKE ? OR p.no_pendaftaran LIKE ?)';
    $t .= 'sss';
    array_push($p, $like, $like, $like);
}
if ($st !== '') { $w[] = 'p.status_verifikasi=?'; $t .= 's'; $p[] = $st; }
$from = ' FROM pendaftaran p JOIN siswa s ON s.id=p.siswa_id JOIN jurusan j ON j.id=p.jurusan_id' . ($w ? ' WHERE ' . implode(' AND ', $w) : '');
$total = (int) db_one('SELECT COUNT(*) c' . $from, $t, $p)['c'];
[$page, $pages, $off] = paginate($total);
$rows = db_all('SELECT p.id,p.no_pendaftaran,p.status_verifikasi,p.hasil_seleksi,s.nama_lengkap,s.nisn,s.foto,j.kode' . $from . ' ORDER BY p.id DESC LIMIT ? OFFSET ?', $t . 'ii', array_merge($p, [10, $off]));
$judul = 'Data Pendaftar';
include __DIR__ . '/../includes/header.php';
?>
<h4>Data Pendaftar</h4>
<?php if (!has_role(['admin','verifikator'])): ?><div class="alert alert-info py-2">Anda masuk sebagai Panitia: halaman ini hanya dapat dibaca.</div><?php endif; ?>
<form class="row g-2 mb-3">
  <div class="col-md-4"><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama / NISN / no. pendaftaran"></div>
  <div class="col-md-3"><select name="status" class="form-select"><option value="">Semua status</option>
    <?php foreach (['Menunggu','Diverifikasi','Ditolak'] as $s): ?><option <?= $s === $st ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
  <div class="col-md-5"><button class="btn btn-primary">Cari</button> <a href="pendaftar.php" class="btn btn-outline-secondary">Reset</a></div>
</form>
<p class="text-muted">Total: <b><?= $total ?></b> pendaftar</p>
<div class="table-responsive"><table class="table table-striped bg-white align-middle">
  <thead><tr><th>Foto</th><th>No. Daftar</th><th>Nama / NISN</th><th>Jurusan</th><th>Verifikasi</th><th>Hasil</th><th>Aksi</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?php if ($r['foto']): ?><img src="<?= FOTO_URL . e($r['foto']) ?>" class="foto-mini" alt="Foto"><?php else: ?><span class="text-muted small">-</span><?php endif; ?></td>
    <td><?= e($r['no_pendaftaran']) ?></td><td><?= e($r['nama_lengkap']) ?><br><small class="text-muted"><?= e($r['nisn']) ?></small></td><td><?= e($r['kode']) ?></td>
    <td><?= badge($r['status_verifikasi']) ?></td><td><?= badge($r['hasil_seleksi']) ?></td>
    <td><a href="pendaftar_detail.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary">Detail</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted">Tidak ada data.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= pager($page, $pages) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
