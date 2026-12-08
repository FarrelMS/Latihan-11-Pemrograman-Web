<?php
require_once __DIR__ . '/../config/app.php';
require_login('admin');
$tot = db_one('SELECT COUNT(*) total,
  COALESCE(SUM(status_verifikasi="Menunggu"),0) menunggu, COALESCE(SUM(status_verifikasi="Diverifikasi"),0) diverifikasi,
  COALESCE(SUM(status_verifikasi="Ditolak"),0) ditolak, COALESCE(SUM(hasil_seleksi="Diterima"),0) diterima FROM pendaftaran');
$perJurusan = db_all('SELECT j.kode,j.nama,j.kuota,COUNT(p.id) pendaftar, COALESCE(SUM(p.hasil_seleksi="Diterima"),0) diterima
  FROM jurusan j LEFT JOIN pendaftaran p ON p.jurusan_id=j.id GROUP BY j.id ORDER BY j.nama');
$jmlRole = array_fill_keys(ROLES, 0);
foreach (db_all('SELECT role, COUNT(*) c FROM users GROUP BY role') as $r) $jmlRole[$r['role']] = (int)$r['c'];
$logTerbaru = db_all('SELECT l.*, u.nama FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT 5');
$judul = 'Dashboard Admin';
include __DIR__ . '/../includes/header.php';
$kartu = ['Total Pendaftar'=>$tot['total'],'Menunggu'=>$tot['menunggu'],'Diverifikasi'=>$tot['diverifikasi'],'Ditolak'=>$tot['ditolak'],'Diterima'=>$tot['diterima']];
?>
<h3 class="mb-3">Dashboard Admin</h3>
<h5>Pendaftar per Status</h5>
<div class="row g-3 mb-4">
<?php foreach ($kartu as $l => $v): ?>
  <div class="col-6 col-md"><div class="card text-center"><div class="card-body"><div class="text-muted small"><?= $l ?></div><div class="fs-2 fw-bold"><?= (int)$v ?></div></div></div></div>
<?php endforeach; ?>
</div>
<h5>Pengguna per Role</h5>
<div class="row g-3 mb-4">
<?php foreach ($jmlRole as $r => $v): ?>
  <div class="col-6 col-md-3"><div class="card text-center"><div class="card-body"><div class="small"><?= role_badge($r) ?></div><div class="fs-2 fw-bold"><?= $v ?></div></div></div></div>
<?php endforeach; ?>
</div>
<h5>Pendaftar per Jurusan</h5>
<table class="table table-striped bg-white mb-4">
  <thead><tr><th>Kode</th><th>Jurusan</th><th>Kuota</th><th>Pendaftar</th><th>Diterima</th><th>Sisa Kuota</th></tr></thead>
  <tbody>
  <?php foreach ($perJurusan as $r): ?>
    <tr><td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?></td><td><?= $r['kuota'] ?></td><td><?= $r['pendaftar'] ?></td><td><?= $r['diterima'] ?></td><td><?= max(0, $r['kuota'] - $r['diterima']) ?></td></tr>
  <?php endforeach; ?>
  </tbody>
</table>
<div class="d-flex justify-content-between align-items-center"><h5>Aktivitas Terbaru</h5><a href="log.php" class="btn btn-sm btn-outline-secondary">Lihat semua</a></div>
<table class="table table-sm table-striped bg-white">
  <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th></tr></thead>
  <tbody>
  <?php foreach ($logTerbaru as $l): ?>
    <tr><td><?= e($l['created_at']) ?></td><td><?= e($l['nama'] ?? '-') ?></td><td><?= e($l['aksi']) ?></td><td><?= e($l['keterangan']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$logTerbaru): ?><tr><td colspan="4" class="text-center text-muted">Belum ada aktivitas.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
