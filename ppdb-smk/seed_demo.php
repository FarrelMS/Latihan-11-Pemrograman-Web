<?php
require_once __DIR__ . '/config/app.php';
require_role(['admin']);
$data = [
    ['Ahmad Fauzi', 'L', 'RPL', 'Menunggu', 'Belum', '01-10 09:15:00'],
    ['Siti Aminah', 'P', 'RPL', 'Diverifikasi', 'Diterima', '01-20 10:05:00'],
    ['Rizky "Boy" <Ananda> & Sari', 'L', 'RPL', 'Diverifikasi', 'Diterima', '02-03 13:40:00'],
    ['Dewi Lestari', 'P', 'TKJ', 'Diverifikasi', 'Belum', '02-14 08:30:00'],
    ['Budi Santoso', 'L', 'TKJ', 'Diverifikasi', 'Ditolak', '02-25 15:10:00'],
    ['Rina Marlina', 'P', 'TKJ', 'Menunggu', 'Belum', '03-05 11:20:00'],
    ['Agus Prasetyo', 'L', 'AKL', 'Ditolak', 'Belum', '03-18 14:00:00'],
    ['Nur Aisyah', 'P', 'AKL', 'Diverifikasi', 'Diterima', '03-31 23:59:00'],
    ['Putra Wijaya', 'L', 'TBG', 'Menunggu', 'Belum', '04-12 09:00:00'],
    ['Maya Sari', 'P', 'TBG', 'Diverifikasi', 'Belum', '05-08 16:45:00'],
    ['Dimas Aji', 'L', 'TKR', 'Diverifikasi', 'Diterima', '06-21 10:30:00'],
    ['Lina Kartika', 'P', 'TKR', 'Ditolak', 'Belum', '07-02 08:10:00'],
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'buat') {
        if (db_one('SELECT id FROM users WHERE email=?', 's', ['demo1@ppdb.test'])) {
            flash('Data demo sudah ada.', 'warning');
        } else {
            $hash = password_hash('demo12345', PASSWORD_DEFAULT);
            $tahun = date('Y');
            foreach ($data as $i => $d) {
                $n = $i + 1;
                $nn = str_pad($n, 2, '0', STR_PAD_LEFT);
                $j = db_one('SELECT id FROM jurusan WHERE kode=?', 's', [$d[2]]) ?: db_one('SELECT id FROM jurusan ORDER BY id LIMIT 1');
                if (!$j) continue;
                db_exec('INSERT INTO users(nama,email,password,role) VALUES(?,?,?,"siswa")', 'sss', [$d[0], 'demo' . $n . '@ppdb.test', $hash]);
                $uid = insert_id();
                db_exec('INSERT INTO siswa(user_id,nisn,nama_lengkap,jenis_kelamin,tempat_lahir,tanggal_lahir,alamat,asal_sekolah,no_hp) VALUES(?,?,?,?,?,?,?,?,?)', 'issssssss',
                    [$uid, '90000000' . $nn, $d[0], $d[1], 'Surabaya', '2010-05-10', 'Jl. Contoh No. ' . $n, 'SMP Negeri ' . $n, '0812345678' . $nn]);
                $sid = insert_id();
                db_exec('INSERT INTO pendaftaran(no_pendaftaran,siswa_id,jurusan_id,status_verifikasi,hasil_seleksi,created_at) VALUES(?,?,?,?,?,?)', 'siisss',
                    ['PPDB-' . $tahun . '-D' . str_pad($n, 3, '0', STR_PAD_LEFT), $sid, $j['id'], $d[3], $d[4], $tahun . '-' . $d[5]]);
                $pid = insert_id();
                riwayat($pid, 'Menunggu', 'Pendaftaran data demo');
                if ($d[3] !== 'Menunggu') riwayat($pid, $d[3], 'Data demo');
            }
            catat_log('seed_demo', 'Membuat data demo pendaftar');
            flash('12 data demo berhasil dibuat.');
        }
    } elseif ($aksi === 'hapus') {
        db_exec('DELETE FROM users WHERE email LIKE ?', 's', ['demo%@ppdb.test']);
        catat_log('seed_demo', 'Menghapus data demo pendaftar');
        flash('Data demo dihapus.');
    }
    redirect('seed_demo.php');
}
$ada = (int) db_one('SELECT COUNT(*) c FROM users WHERE email LIKE ?', 's', ['demo%@ppdb.test'])['c'];
$judul = 'Data Demo';
include __DIR__ . '/includes/header.php';
?>
<div class="card"><div class="card-body p-4">
  <h4>Data Demo Pendaftar</h4>
  <p class="text-muted">Membuat 12 pendaftar contoh dengan berbagai jurusan, status, dan tanggal untuk mencoba laporan. Akun demo memakai password demo12345. Saat ini ada <b><?= $ada ?></b> akun demo.</p>
  <div class="d-flex gap-2">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="buat"><button class="btn btn-primary">Buat data demo</button></form>
    <form method="post" data-confirm="Hapus semua data demo?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><button class="btn btn-outline-danger">Hapus data demo</button></form>
  </div>
</div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
