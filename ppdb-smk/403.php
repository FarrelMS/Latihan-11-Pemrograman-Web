<?php
require_once __DIR__ . '/config/app.php';
http_response_code(403);
$judul = 'Akses Ditolak';
include __DIR__ . '/includes/header.php';
?>
<div class="text-center py-5">
  <h1 class="display-1 fw-bold text-danger">403</h1>
  <h4>Akses Ditolak</h4>
  <p class="text-muted">Anda tidak memiliki hak akses untuk membuka halaman ini.</p>
  <a href="<?= BASE_URL . '/' . halaman_awal($_SESSION['user']['role'] ?? '') ?>" class="btn btn-primary">Kembali</a>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
