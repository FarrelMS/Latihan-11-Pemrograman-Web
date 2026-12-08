<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin','panitia','verifikator']);
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$bisaUbah = has_role(['admin','verifikator']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['admin','verifikator']);
    csrf_check();
    if (ubah_status_verifikasi($id, $_POST['status'] ?? '', trim($_POST['keterangan'] ?? ''))) flash('Status verifikasi diperbarui.');
    else flash('Gagal memperbarui status.', 'danger');
    redirect('staf/pendaftar_detail.php?id=' . $id);
}
$d = db_one('SELECT p.id AS pid, p.no_pendaftaran, p.status_verifikasi, p.hasil_seleksi, p.created_at, s.nisn, s.nama_lengkap, s.jenis_kelamin,
  s.tempat_lahir, s.tanggal_lahir, s.alamat, s.asal_sekolah, s.no_hp, s.foto, j.kode, j.nama AS jurusan
  FROM pendaftaran p JOIN siswa s ON s.id=p.siswa_id JOIN jurusan j ON j.id=p.jurusan_id WHERE p.id=?', 'i', [$id]);
if (!$d) { flash('Data pendaftar tidak ditemukan.', 'danger'); redirect('staf/pendaftar.php'); }
$label = ['kk'=>'Kartu Keluarga','akta'=>'Akta Kelahiran','rapor'=>'Rapor'];
$berkas = [];
foreach (db_all('SELECT * FROM berkas WHERE pendaftaran_id=?', 'i', [$id]) as $b) $berkas[$b['jenis']] = $b;
$riwayat = db_all('SELECT * FROM riwayat_status WHERE pendaftaran_id=? ORDER BY id DESC', 'i', [$id]);
$judul = 'Detail Pendaftar';
include __DIR__ . '/../includes/header.php';
?>
<a href="pendaftar.php" class="btn btn-sm btn-outline-secondary mb-3">&laquo; Kembali</a>
<div class="row g-3">
  <div class="col-md-8"><div class="card"><div class="card-body">
    <div class="d-flex gap-3">
      <?php if ($d['foto']): ?><img src="<?= FOTO_URL . e($d['foto']) ?>" class="foto-34" alt="Pas foto"><?php else: ?><div class="foto-34 d-flex align-items-center justify-content-center text-muted small">Belum ada foto</div><?php endif; ?>
      <div>
        <h5><?= e($d['nama_lengkap']) ?></h5>
        <table class="table table-sm table-borderless w-auto mb-0">
          <tr><th>No. Pendaftaran</th><td><?= e($d['no_pendaftaran']) ?></td></tr>
          <tr><th>NISN</th><td><?= e($d['nisn']) ?></td></tr>
          <tr><th>Jenis Kelamin</th><td><?= $d['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
          <tr><th>TTL</th><td><?= e($d['tempat_lahir'] . ', ' . $d['tanggal_lahir']) ?></td></tr>
          <tr><th>Alamat</th><td><?= e($d['alamat']) ?></td></tr>
          <tr><th>Asal Sekolah</th><td><?= e($d['asal_sekolah']) ?></td></tr>
          <tr><th>No. HP</th><td><?= e($d['no_hp']) ?></td></tr>
          <tr><th>Jurusan</th><td><?= e($d['kode'] . ' - ' . $d['jurusan']) ?></td></tr>
          <tr><th>Verifikasi</th><td><?= badge($d['status_verifikasi']) ?></td></tr>
          <tr><th>Hasil Seleksi</th><td><?= badge($d['hasil_seleksi']) ?></td></tr>
        </table>
      </div>
    </div>
  </div></div></div>
  <div class="col-md-4">
    <div class="card mb-3"><div class="card-body">
      <h6>Berkas</h6>
      <?php foreach ($label as $k => $l): ?>
        <div class="d-flex justify-content-between small border-bottom py-1"><span><?= $l ?></span>
        <?php if (isset($berkas[$k])): ?><a target="_blank" href="<?= BASE_URL ?>/unduh.php?id=<?= $berkas[$k]['id'] ?>">Lihat</a><?php else: ?><span class="text-muted">Belum ada</span><?php endif; ?></div>
      <?php endforeach; ?>
    </div></div>
    <div class="card"><div class="card-body">
      <h6>Ubah Status Verifikasi</h6>
      <?php if ($bisaUbah): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
          <select name="status" class="form-select form-select-sm mb-2">
            <?php foreach (['Menunggu','Diverifikasi','Ditolak'] as $s): ?><option <?= $s === $d['status_verifikasi'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
          </select>
          <input name="keterangan" class="form-control form-control-sm mb-2" placeholder="Keterangan (opsional)">
          <button class="btn btn-sm btn-primary">Simpan</button>
        </form>
      <?php else: ?><p class="small text-muted mb-0">Panitia hanya dapat melihat data pendaftar.</p><?php endif; ?>
    </div></div>
  </div>
</div>
<h5 class="mt-4">Riwayat Status</h5>
<table class="table table-sm table-striped bg-white">
  <thead><tr><th>Waktu</th><th>Status</th><th>Keterangan</th></tr></thead>
  <tbody>
  <?php foreach ($riwayat as $r): ?><tr><td><?= e($r['created_at']) ?></td><td><?= e($r['status']) ?></td><td><?= e($r['keterangan']) ?></td></tr><?php endforeach; ?>
  </tbody>
</table>
<?php include __DIR__ . '/../includes/footer.php'; ?>
