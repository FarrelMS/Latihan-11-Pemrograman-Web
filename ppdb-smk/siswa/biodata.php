<?php
require_once __DIR__ . '/../config/app.php';
require_login('siswa');
$row = siswa_login();
$s = $row ?: ['nisn'=>'','nama_lengkap'=>$_SESSION['user']['nama'],'jenis_kelamin'=>'','tempat_lahir'=>'','tanggal_lahir'=>'','alamat'=>'','asal_sekolah'=>'','no_hp'=>'','foto'=>''];
$kunci = $row ? foto_terkunci($row['id']) : false;
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (BIODATA_FIELDS as $k) $s[$k] = trim($_POST[$k] ?? '');
    $err = validasi_biodata($s);
    $f = $_FILES['foto'] ?? null;
    $ext = null;
    if (!$kunci) {
        [$ext, $e] = cek_foto($f);
        if ($e) $err[] = $e;
    }
    if (!$err) {
        $v = [$s['nisn'],$s['nama_lengkap'],$s['jenis_kelamin'],$s['tempat_lahir'],$s['tanggal_lahir'],$s['alamat'],$s['asal_sekolah'],$s['no_hp'],$_SESSION['user']['id']];
        if ($row) $hasil = db_exec('UPDATE siswa SET nisn=?,nama_lengkap=?,jenis_kelamin=?,tempat_lahir=?,tanggal_lahir=?,alamat=?,asal_sekolah=?,no_hp=? WHERE user_id=?', 'ssssssssi', $v);
        else $hasil = db_exec('INSERT INTO siswa(nisn,nama_lengkap,jenis_kelamin,tempat_lahir,tanggal_lahir,alamat,asal_sekolah,no_hp,user_id) VALUES(?,?,?,?,?,?,?,?,?)', 'ssssssssi', $v);
        if ($hasil === false) {
            $err[] = 'Gagal menyimpan: ' . $GLOBALS['db_error'];
        } else {
            $sid = $row ? $row['id'] : insert_id();
            if ($ext) {
                if (simpan_foto($f, $sid, $ext) === false) $err[] = 'Biodata tersimpan, tetapi pas foto gagal disimpan.';
                else kembalikan_ke_menunggu($sid);
            }
            if (!$err) {
                flash('Biodata berhasil disimpan.');
                redirect('siswa/biodata.php');
            }
            $row = siswa_login();
        }
    }
}
$judul = 'Biodata';
include __DIR__ . '/../includes/header.php';
$pratinjau = !empty($s['foto']) ? FOTO_URL . e($s['foto']) : 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
?>
<div class="card"><div class="card-body p-4">
  <h4 class="mb-3">Biodata Calon Siswa</h4>
  <?php foreach ($err as $x): ?><div class="alert alert-danger py-2"><?= e($x) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?>
    <div class="col-md-3">
      <label class="form-label">Pas Foto 3x4</label>
      <img id="prev" class="foto-34 d-block mb-2" src="<?= $pratinjau ?>" alt="Pas foto 3x4">
      <input type="file" name="foto" class="form-control form-control-sm" accept=".jpg,.jpeg,.png" data-preview="#prev" <?= $kunci ? 'disabled' : '' ?>>
      <div class="form-text"><?= $kunci ? 'Terkunci karena pendaftaran sudah diverifikasi.' : 'JPG/PNG, maksimal 1 MB.' ?></div>
    </div>
    <div class="col-md-9"><div class="row g-3">
      <div class="col-md-6"><label class="form-label">NISN</label><input name="nisn" maxlength="10" class="form-control" value="<?= e($s['nisn']) ?>" required></div>
      <div class="col-md-6"><label class="form-label">Nama Lengkap</label><input name="nama_lengkap" class="form-control" value="<?= e($s['nama_lengkap']) ?>" required></div>
      <div class="col-md-4"><label class="form-label">Jenis Kelamin</label>
        <select name="jenis_kelamin" class="form-select" required>
          <option value="">-- pilih --</option>
          <option value="L" <?= $s['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
          <option value="P" <?= $s['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
        </select></div>
      <div class="col-md-4"><label class="form-label">Tempat Lahir</label><input name="tempat_lahir" class="form-control" value="<?= e($s['tempat_lahir']) ?>" required></div>
      <div class="col-md-4"><label class="form-label">Tanggal Lahir</label><input type="date" name="tanggal_lahir" class="form-control" value="<?= e($s['tanggal_lahir']) ?>" required></div>
      <div class="col-12"><label class="form-label">Alamat</label><textarea name="alamat" rows="2" class="form-control" required><?= e($s['alamat']) ?></textarea></div>
      <div class="col-md-6"><label class="form-label">Asal Sekolah</label><input name="asal_sekolah" class="form-control" value="<?= e($s['asal_sekolah']) ?>" required></div>
      <div class="col-md-6"><label class="form-label">No. HP</label><input name="no_hp" class="form-control" value="<?= e($s['no_hp']) ?>" required></div>
    </div></div>
    <div class="col-12"><button class="btn btn-primary">Simpan Biodata</button></div>
  </form>
</div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
