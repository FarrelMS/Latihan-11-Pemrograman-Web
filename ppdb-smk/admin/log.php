<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin']);
$total = (int) db_one('SELECT COUNT(*) c FROM activity_logs')['c'];
[$page, $pages, $off] = paginate($total);
$rows = db_all('SELECT l.*, u.nama FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id ORDER BY l.id DESC LIMIT ? OFFSET ?', 'ii', [10, $off]);
$judul = 'Log Aktivitas';
include __DIR__ . '/../includes/header.php';
?>
<h4>Log Aktivitas</h4>
<p class="text-muted">Total: <b><?= $total ?></b> aktivitas</p>
<div class="table-responsive"><table class="table table-striped bg-white">
  <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['created_at']) ?></td><td><?= e($r['nama'] ?? '-') ?></td><td><?= e($r['aksi']) ?></td><td><?= e($r['keterangan']) ?></td><td><?= e($r['ip']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted">Belum ada aktivitas.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?= pager($page, $pages) ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
