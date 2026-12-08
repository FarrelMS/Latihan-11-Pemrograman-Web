PPDB Online SMK Nusantara (PHP + MySQL/mysqli + Bootstrap 5)

Instalasi baru:
1. Salin folder proyek ke C:\xampp\htdocs\ dan sesuaikan BASE_URL di config/app.php
2. Start Apache dan MySQL di XAMPP (MySQL port 3307 sesuai config/koneksi.php)
3. Import database.sql lewat phpMyAdmin (database db_ppdb_smk)
4. Buka setup_admin.php sekali, lalu hapus file tersebut
5. Login admin: admin@ppdb.test / admin123
6. Di folder proyek jalankan: composer install (atau composer require dompdf/dompdf) untuk laporan PDF

Database yang sudah ada sebelumnya:
Jalankan database/manajemen_user.sql di phpMyAdmin (tab SQL) agar role dan tabel activity_logs tersedia.

Role: admin, panitia, verifikator, siswa.
Laporan PDF: menu Laporan PDF (admin dan panitia).
Data contoh untuk demo: buka seed_demo.php sebagai admin, hapus file setelah selesai.
