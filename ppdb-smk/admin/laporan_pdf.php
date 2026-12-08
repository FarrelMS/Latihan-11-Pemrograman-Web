<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin','panitia']);
require_once __DIR__ . '/../includes/laporan.php';
[$f, $err] = filter_laporan();
$tahunList = tahun_ajaran_tersedia();
$jurusanList = db_all('SELECT id, kode, nama FROM jurusan ORDER BY nama');
$rows = []; $rekap = []; $hit = [];
if (!$err) {
    $rows = data_pendaftar($f);
    $rekap = data_rekap($f);
    $hit = hitung_status($rows);
}
$qs = http_build_query(['ta'=>$f['ta'], 'mulai'=>$f['mulai'], 'sampai'=>$f['sampai'], 'jurusan'=>$f['jurusan'], 'status'=>$f['status']]);
$judul = 'Laporan PDF';
include __DIR__ . '/../includes/header.php';
?>
<h4>Laporan PDF</h4>
<form class="card card-body mb-3"><div class="row g-2">
  <div class="col-md-2"><label class="form-label small">Tahun Ajaran</label>
    <select name="ta" class="form-select"><?php foreach ($tahunList as $y): ?><option value="<?= $y ?>" <?= $y === $f['ta'] ? 'selected' : '' ?>><?= $y ?>/<?= $y + 1 ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label class="form-label small">Dari tanggal</label><input type="date" name="mulai" class="form-control" value="<?= e($f['mulai']) ?>"></div>
  <div class="col-md-2"><label class="form-label small">Sampai tanggal</label><input type="date" name="sampai" class="form-control" value="<?= e($f['sampai']) ?>"></div>
  <div class="col-md-3"><label class="form-label small">Jurusan</label>
    <select name="jurusan" class="form-select"><option value="0">Semua jurusan</option>
    <?php foreach ($jurusanList as $j): ?><option value="<?= $j['id'] ?>" <?= (int)$j['id'] === $f['jurusan'] ? 'selected' : '' ?>><?= e($j['kode'] . ' - ' . $j['nama']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><label class="form-label small">Status</label>
    <select name="status" class="form-select"><option value="">Semua status</option>
    <?php foreach (STATUS_LAPORAN as $s): ?><option <?= $s === $f['status'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></div>
  <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100">Terapkan</button></div>
</div></form>

<?php foreach ($err as $x): ?><div class="alert alert-danger py-2"><?= e($x) ?></div><?php endforeach; ?>

<?php if (!$err): ?>
<div class="row g-3 mb-3">
  <div class="col-6 col-md"><div class="card text-center"><div class="card-body"><div class="text-muted small">Total</div><div class="fs-3 fw-bold"><?= count($rows) ?></div></div></div></div>
  <?php foreach ($hit as $s => $n): ?>
  <div class="col-6 col-md"><div class="card text-center"><div class="card-body"><div class="text-muted small"><?= e($s) ?></div><div class="fs-3 fw-bold"><?= $n ?></div></div></div></div>
  <?php endforeach; ?>
</div>

<div class="card mb-4"><div class="card-body">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
    <h5 class="mb-0">Laporan Data Seluruh Pendaftar <small class="text-muted fs-6">(A4 landscape)</small></h5>
    <div class="d-flex gap-1">
      <a class="btn btn-sm btn-outline-primary" target="_blank" href="laporan_cetak.php?jenis=pendaftar&aksi=lihat&<?= e($qs) ?>">Lihat PDF</a>
      <a class="btn btn-sm btn-primary" href="laporan_cetak.php?jenis=pendaftar&aksi=unduh&<?= e($qs) ?>">Unduh PDF</a>
    </div>
  </div>
  <div class="table-responsive"><table class="table table-sm table-striped mb-1">
    <thead><tr><th>No. Daftar</th><th>Nama</th><th>NISN</th><th>Asal Sekolah</th><th>L/P</th><th>Jurusan</th><th>Tanggal</th><th>Status</th></tr></thead>
    <tbody>
    <?php foreach (array_slice($rows, 0, 10) as $r): ?>
      <tr><td><?= e($r['no_pendaftaran']) ?></td><td><?= e($r['nama_lengkap']) ?></td><td><?= e($r['nisn']) ?></td><td><?= e($r['asal_sekolah']) ?></td><td><?= e($r['jenis_kelamin']) ?></td><td><?= e($r['kode']) ?></td><td><?= e($r['created_at']) ?></td><td><?= e($r['status']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-muted">Tidak ada data pada filter ini.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
  <?php if (count($rows) > 10): ?><div class="small text-muted">Pratinjau 10 dari <?= count($rows) ?> data. PDF memuat semuanya.</div><?php endif; ?>
</div></div>

<div class="card mb-4"><div class="card-body">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
    <h5 class="mb-0">Laporan Rekap Pendaftar per Jurusan <small class="text-muted fs-6">(A4 portrait)</small></h5>
    <div class="d-flex gap-1">
      <a class="btn btn-sm btn-outline-primary" target="_blank" href="laporan_cetak.php?jenis=rekap&aksi=lihat&<?= e($qs) ?>">Lihat PDF</a>
      <a class="btn btn-sm btn-primary" href="laporan_cetak.php?jenis=rekap&aksi=unduh&<?= e($qs) ?>">Unduh PDF</a>
    </div>
  </div>
  <div class="table-responsive"><table class="table table-sm table-striped mb-1">
    <thead><tr><th>Kode</th><th>Jurusan</th><th>Kuota</th><th>Total</th><th>Diterima</th><th>Ditolak</th><th>Dalam Seleksi</th><th>Sisa Kuota</th></tr></thead>
    <tbody>
    <?php foreach ($rekap as $r): $sisa = $r['kuota'] - $r['diterima']; ?>
      <tr><td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?></td><td><?= $r['kuota'] ?></td><td><?= $r['total_pendaftar'] ?></td><td><?= $r['diterima'] ?></td><td><?= $r['ditolak'] ?></td><td><?= $r['dalam_seleksi'] ?></td>
      <td><?= $sisa < 0 ? '<span class="text-danger fw-bold">Lebih ' . abs($sisa) . '</span>' : $sisa ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="small text-muted">Rekap memuat seluruh status, jadi filter status tidak berlaku di laporan ini.</div>
</div></div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
