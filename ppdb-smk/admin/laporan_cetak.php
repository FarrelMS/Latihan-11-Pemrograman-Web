<?php
require_once __DIR__ . '/../config/app.php';
require_role(['admin','panitia']);
require_once __DIR__ . '/../includes/laporan.php';

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    flash('Dompdf belum terpasang. Jalankan "composer require dompdf/dompdf" di folder proyek.', 'danger');
    redirect('admin/laporan_pdf.php');
}
require_once $autoload;

[$f, $err] = filter_laporan();
$jenis = $_GET['jenis'] ?? '';
$aksi = ($_GET['aksi'] ?? 'lihat') === 'unduh' ? 'unduh' : 'lihat';
if (!in_array($jenis, ['pendaftar','rekap'], true)) $err[] = 'Jenis laporan tidak valid.';
if ($err) {
    flash(implode(' ', $err), 'danger');
    redirect('admin/laporan_pdf.php');
}

try {
    if ($jenis === 'pendaftar') {
        $html = html_laporan_pendaftar(data_pendaftar($f), $f);
        $orientasi = 'landscape';
        $nama = 'laporan-data-pendaftar-' . $f['ta'] . '-' . ($f['ta'] + 1) . '.pdf';
        $judulLog = 'Laporan Data Seluruh Pendaftar';
    } else {
        $html = html_laporan_rekap(data_rekap($f), $f);
        $orientasi = 'portrait';
        $nama = 'laporan-rekap-per-jurusan-' . $f['ta'] . '-' . ($f['ta'] + 1) . '.pdf';
        $judulLog = 'Laporan Rekap Pendaftar per Jurusan';
    }
    $options = new \Dompdf\Options();
    $options->set('isRemoteEnabled', false);
    $options->set('defaultFont', 'DejaVu Sans');
    $options->setChroot(realpath(__DIR__ . '/..'));
    $dompdf = new \Dompdf\Dompdf($options);
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->setPaper('A4', $orientasi);
    $dompdf->render();
    $canvas = $dompdf->getCanvas();
    $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
    $canvas->page_text($canvas->get_width() - 130, $canvas->get_height() - 28, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 8, [0, 0, 0]);
    catat_log('laporan_pdf', $judulLog . ' (' . $aksi . ', TA ' . $f['ta'] . '/' . ($f['ta'] + 1) . ')');
    $dompdf->stream($nama, ['Attachment' => $aksi === 'unduh']);
} catch (Throwable $e) {
    error_log('Laporan PDF gagal: ' . $e->getMessage());
    flash('Laporan PDF gagal dibuat. Silakan coba lagi.', 'danger');
    redirect('admin/laporan_pdf.php');
}
exit;
