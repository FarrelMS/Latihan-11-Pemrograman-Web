<?php
define('STATUS_LAPORAN', ['Menunggu','Diverifikasi','Diterima','Ditolak']);
define('STATUS_SQL', "(CASE WHEN p.hasil_seleksi='Diterima' THEN 'Diterima' WHEN p.hasil_seleksi='Ditolak' OR p.status_verifikasi='Ditolak' THEN 'Ditolak' ELSE p.status_verifikasi END)");

function tgl_indo($ymd) {
    $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $d = DateTime::createFromFormat('Y-m-d', substr($ymd, 0, 10));
    return $d ? $d->format('j') . ' ' . $bulan[(int)$d->format('n')] . ' ' . $d->format('Y') : $ymd;
}

function tgl_valid($s) {
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

function tahun_ajaran_tersedia() {
    $th = [(int)date('Y')];
    foreach (db_all('SELECT DISTINCT YEAR(created_at) y FROM pendaftaran') as $r) $th[] = (int)$r['y'];
    $th = array_values(array_unique($th));
    rsort($th);
    return $th;
}

function filter_laporan() {
    $err = [];
    $ta = (int)($_GET['ta'] ?? date('Y'));
    if (!in_array($ta, tahun_ajaran_tersedia(), true)) {
        $err[] = 'Tahun ajaran tidak valid.';
        $ta = (int)date('Y');
    }
    $awal = $ta . '-01-01';
    $akhir = $ta . '-12-31';
    $mulai = trim((string)($_GET['mulai'] ?? ''));
    $sampai = trim((string)($_GET['sampai'] ?? ''));
    if ($mulai === '') $mulai = $awal;
    if ($sampai === '') $sampai = $akhir;
    if (!tgl_valid($mulai) || !tgl_valid($sampai)) {
        $err[] = 'Format tanggal tidak valid.';
        $mulai = $awal;
        $sampai = $akhir;
    } else {
        if ($mulai > $sampai) $err[] = 'Tanggal mulai tidak boleh setelah tanggal sampai.';
        if ($mulai < $awal || $sampai > $akhir) $err[] = 'Periode harus berada di dalam tahun ajaran ' . $ta . '/' . ($ta + 1) . '.';
    }
    $jurusan = (int)($_GET['jurusan'] ?? 0);
    if ($jurusan && !db_one('SELECT id FROM jurusan WHERE id=?', 'i', [$jurusan])) {
        $err[] = 'Jurusan tidak valid.';
        $jurusan = 0;
    }
    $status = (string)($_GET['status'] ?? '');
    if ($status !== '' && !in_array($status, STATUS_LAPORAN, true)) {
        $err[] = 'Status tidak valid.';
        $status = '';
    }
    $sampaiNext = (new DateTime($sampai))->modify('+1 day')->format('Y-m-d');
    return [['ta'=>$ta, 'mulai'=>$mulai, 'sampai'=>$sampai, 'sampai_next'=>$sampaiNext, 'jurusan'=>$jurusan, 'status'=>$status], $err];
}

function data_pendaftar($f) {
    $w = ['p.created_at >= ?', 'p.created_at < ?'];
    $t = 'ss';
    $p = [$f['mulai'] . ' 00:00:00', $f['sampai_next'] . ' 00:00:00'];
    if ($f['jurusan']) { $w[] = 'p.jurusan_id=?'; $t .= 'i'; $p[] = $f['jurusan']; }
    if ($f['status'] !== '') { $w[] = STATUS_SQL . ' = ?'; $t .= 's'; $p[] = $f['status']; }
    return db_all('SELECT p.no_pendaftaran, s.nama_lengkap, s.nisn, s.asal_sekolah, s.jenis_kelamin, j.kode, j.nama AS jurusan, p.created_at, ' . STATUS_SQL . ' AS status
        FROM pendaftaran p JOIN siswa s ON s.id=p.siswa_id JOIN jurusan j ON j.id=p.jurusan_id
        WHERE ' . implode(' AND ', $w) . ' ORDER BY p.created_at DESC, p.id DESC', $t, $p);
}

function data_rekap($f) {
    $t = 'ss';
    $p = [$f['mulai'] . ' 00:00:00', $f['sampai_next'] . ' 00:00:00'];
    $where = '';
    if ($f['jurusan']) { $where = ' WHERE j.id=?'; $t .= 'i'; $p[] = $f['jurusan']; }
    $rows = db_all('SELECT j.kode, j.nama, j.kuota, COUNT(p.id) AS total_pendaftar,
        COALESCE(SUM(CASE WHEN p.hasil_seleksi="Diterima" THEN 1 ELSE 0 END),0) AS diterima,
        COALESCE(SUM(CASE WHEN p.hasil_seleksi="Ditolak" OR p.status_verifikasi="Ditolak" THEN 1 ELSE 0 END),0) AS ditolak,
        COALESCE(SUM(CASE WHEN p.hasil_seleksi="Belum" AND p.status_verifikasi IN ("Menunggu","Diverifikasi") THEN 1 ELSE 0 END),0) AS dalam_seleksi
        FROM jurusan j LEFT JOIN pendaftaran p ON p.jurusan_id=j.id AND p.created_at >= ? AND p.created_at < ?' . $where . '
        GROUP BY j.id, j.kode, j.nama, j.kuota ORDER BY j.nama', $t, $p);
    foreach ($rows as &$r) {
        foreach (['kuota','total_pendaftar','diterima','ditolak','dalam_seleksi'] as $k) $r[$k] = (int)$r[$k];
    }
    unset($r);
    return $rows;
}

function hitung_status($rows) {
    $h = array_fill_keys(STATUS_LAPORAN, 0);
    foreach ($rows as $r) $h[$r['status']]++;
    return $h;
}

function label_jurusan($f) {
    if (!$f['jurusan']) return 'Semua jurusan';
    $j = db_one('SELECT kode, nama FROM jurusan WHERE id=?', 'i', [$f['jurusan']]);
    return $j ? $j['kode'] . ' - ' . $j['nama'] : 'Semua jurusan';
}

function css_laporan() {
    return '@page { margin: 34px 34px 56px 34px; }
body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5px; color: #111; }
table { border-collapse: collapse; width: 100%; }
.kop { border-bottom: 2px solid #111; margin-bottom: 8px; }
.kop td { vertical-align: middle; padding-bottom: 6px; }
.kop-logo { width: 62px; }
.sekolah { font-size: 15px; font-weight: bold; }
.judul { text-align: center; font-size: 12px; font-weight: bold; margin: 8px 0; }
.meta td { padding: 1px 4px 1px 0; font-size: 8.5px; }
.data { margin-top: 8px; }
.data th { background: #e5e7eb; border: 1px solid #555; padding: 4px; text-align: center; }
.data td { border: 1px solid #555; padding: 3px 4px; }
.data tr { page-break-inside: avoid; }
.data thead { display: table-header-group; }
.tengah { text-align: center; }
.kanan { text-align: right; }
.total td { font-weight: bold; background: #f3f4f6; }
.merah { color: #b91c1c; font-weight: bold; }
.ringkas { margin-top: 10px; }
.ket { margin-top: 10px; font-size: 8px; }
.ttd { margin-top: 24px; page-break-inside: avoid; }
.ttd td { width: 50%; text-align: center; vertical-align: top; }';
}

function kop_laporan($judul, $f, $jl, $sl) {
    $logo = '';
    $lp = __DIR__ . '/../assets/img/logo.png';
    if (is_file($lp)) $logo = '<img src="data:image/png;base64,' . base64_encode(file_get_contents($lp)) . '" height="52">';
    ob_start(); ?>
<table class="kop"><tr>
<?php if ($logo): ?><td class="kop-logo"><?= $logo ?></td><?php endif; ?>
<td><div class="sekolah">SMK NUSANTARA</div><div>Panitia Penerimaan Peserta Didik Baru (PPDB) Online</div></td>
</tr></table>
<div class="judul"><?= e($judul) ?></div>
<table class="meta">
<tr><td>Tahun Ajaran</td><td>: <?= e($f['ta'] . '/' . ($f['ta'] + 1)) ?></td><td>Tanggal Cetak</td><td>: <?= e(tgl_indo(date('Y-m-d')) . ' ' . date('H:i')) ?></td></tr>
<tr><td>Periode</td><td>: <?= e(tgl_indo($f['mulai']) . ' s.d. ' . tgl_indo($f['sampai'])) ?></td><td>Petugas</td><td>: <?= e($_SESSION['user']['nama']) ?></td></tr>
<tr><td>Jurusan</td><td>: <?= e($jl) ?></td><td>Status</td><td>: <?= e($sl) ?></td></tr>
</table>
<?php return ob_get_clean();
}

function pengesahan_laporan() {
    ob_start(); ?>
<table class="ttd"><tr>
<td>Mengetahui,<br>Ketua Panitia PPDB<br><br><br><br><br>______________________</td>
<td>Petugas Pencetak<br><br><br><br><br><br><?= e($_SESSION['user']['nama']) ?></td>
</tr></table>
<?php return ob_get_clean();
}

function html_laporan_pendaftar($rows, $f) {
    $hit = hitung_status($rows);
    $sl = $f['status'] === '' ? 'Semua status' : $f['status'];
    ob_start(); ?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><style><?= css_laporan() ?></style></head><body>
<?= kop_laporan('LAPORAN DATA SELURUH PENDAFTAR', $f, label_jurusan($f), $sl) ?>
<table class="data">
<thead><tr><th>No</th><th>No. Pendaftaran</th><th>Nama Lengkap</th><th>NISN</th><th>Asal Sekolah</th><th>L/P</th><th>Jurusan</th><th>Tanggal Daftar</th><th>Status</th></tr></thead>
<tbody>
<?php if (!$rows): ?>
<tr><td colspan="9" class="tengah">Tidak ada data pendaftar pada filter yang dipilih.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $i => $r): ?>
<tr><td class="tengah"><?= $i + 1 ?></td><td><?= e($r['no_pendaftaran']) ?></td><td><?= e($r['nama_lengkap']) ?></td><td><?= e($r['nisn']) ?></td><td><?= e($r['asal_sekolah']) ?></td><td class="tengah"><?= e($r['jenis_kelamin']) ?></td><td><?= e($r['kode']) ?></td><td><?= e(date('d-m-Y H:i', strtotime($r['created_at']))) ?></td><td class="tengah"><?= e($r['status']) ?></td></tr>
<?php endforeach; ?>
</tbody>
</table>
<table class="ringkas" style="width:auto">
<tr><td>Total pendaftar</td><td>: <b><?= count($rows) ?></b></td></tr>
<?php foreach ($hit as $s => $n): ?><tr><td><?= e($s) ?></td><td>: <?= $n ?></td></tr><?php endforeach; ?>
</table>
<div class="ket"><b>Keterangan:</b><br>Status Menunggu dan Diverifikasi berarti pendaftar masih dalam proses seleksi. Status Diterima dan Ditolak merupakan hasil akhir.</div>
<?= pengesahan_laporan() ?>
</body></html>
<?php return ob_get_clean();
}

function html_laporan_rekap($rows, $f) {
    $tot = ['kuota'=>0, 'total_pendaftar'=>0, 'diterima'=>0, 'ditolak'=>0, 'dalam_seleksi'=>0];
    foreach ($rows as $r) foreach ($tot as $k => $v) $tot[$k] += $r[$k];
    $sisa = function ($kuota, $diterima) {
        $s = $kuota - $diterima;
        return $s < 0 ? '<span class="merah">Lebih ' . abs($s) . '</span>' : (string)$s;
    };
    ob_start(); ?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"><style><?= css_laporan() ?></style></head><body>
<?= kop_laporan('LAPORAN REKAP PENDAFTAR PER JURUSAN', $f, label_jurusan($f), 'Semua status (rekap memuat seluruh status)') ?>
<table class="data">
<thead><tr><th>No</th><th>Kode</th><th>Jurusan</th><th>Kuota</th><th>Total Pendaftar</th><th>Diterima</th><th>Ditolak</th><th>Dalam Seleksi</th><th>Sisa Kuota</th></tr></thead>
<tbody>
<?php if (!$rows): ?>
<tr><td colspan="9" class="tengah">Tidak ada data jurusan.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $i => $r): ?>
<tr><td class="tengah"><?= $i + 1 ?></td><td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?></td><td class="tengah"><?= $r['kuota'] ?></td><td class="tengah"><?= $r['total_pendaftar'] ?></td><td class="tengah"><?= $r['diterima'] ?></td><td class="tengah"><?= $r['ditolak'] ?></td><td class="tengah"><?= $r['dalam_seleksi'] ?></td><td class="tengah"><?= $sisa($r['kuota'], $r['diterima']) ?></td></tr>
<?php endforeach; ?>
<?php if ($rows): ?>
<tr class="total"><td colspan="3" class="kanan">Total</td><td class="tengah"><?= $tot['kuota'] ?></td><td class="tengah"><?= $tot['total_pendaftar'] ?></td><td class="tengah"><?= $tot['diterima'] ?></td><td class="tengah"><?= $tot['ditolak'] ?></td><td class="tengah"><?= $tot['dalam_seleksi'] ?></td><td class="tengah"><?= $sisa($tot['kuota'], $tot['diterima']) ?></td></tr>
<?php endif; ?>
</tbody>
</table>
<div class="ket"><b>Keterangan:</b><br>Dalam Seleksi adalah jumlah pendaftar berstatus Menunggu dan Diverifikasi. Sisa Kuota adalah kuota dikurangi jumlah diterima. Bila diterima melebihi kuota, ditampilkan sebagai Lebih n.</div>
<?= pengesahan_laporan() ?>
</body></html>
<?php return ob_get_clean();
}
