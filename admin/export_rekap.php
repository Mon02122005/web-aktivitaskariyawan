<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

// Filter
$filter = [
    'tanggal_dari' => $_GET['tanggal_dari'] ?? date('Y-m-01'),
    'tanggal_sampai' => $_GET['tanggal_sampai'] ?? date('Y-m-t'),
    'divisi' => $_GET['divisi'] ?? '',
    'user_id' => $_GET['user_id'] ?? ''
];

$aktivitas = get_all_aktivitas($filter);

// Header untuk download file Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="rekap_aktivitas_' . date('Ymd') . '.xls"');

// Output Excel
echo '<table border="1">
    <tr>
        <th colspan="7" style="text-align:center;font-size:16px;background-color:#d3d3d3;">REKAP AKTIVITAS KARYAWAN</th>
    </tr>
    <tr>
        <th colspan="7" style="text-align:center;">Periode: ' . date('d/m/Y', strtotime($filter['tanggal_dari'])) . ' - ' . date('d/m/Y', strtotime($filter['tanggal_sampai'])) . '</th>
    </tr>
    <tr>
        <th style="background-color:#f2f2f2;">No</th>
        <th style="background-color:#f2f2f2;">Tanggal</th>
        <th style="background-color:#f2f2f2;">Nama Karyawan</th>
        <th style="background-color:#f2f2f2;">Divisi</th>
        <th style="background-color:#f2f2f2;">Waktu</th>
        <th style="background-color:#f2f2f2;">Deskripsi Aktivitas</th>
        <th style="background-color:#f2f2f2;">Hasil Kerja</th>
        <th style="background-color:#f2f2f2;">Status</th>
    </tr>';

$no = 1;
foreach ($aktivitas as $akt) {
    echo '<tr>
        <td>' . $no++ . '</td>
        <td>' . date('d/m/Y', strtotime($akt['tanggal'])) . '</td>
        <td>' . htmlspecialchars($akt['nama_lengkap']) . '</td>
        <td>' . htmlspecialchars($akt['divisi']) . '</td>
        <td>' . date('H:i', strtotime($akt['waktu_mulai'])) . '-' . date('H:i', strtotime($akt['waktu_selesai'])) . '</td>
        <td>' . htmlspecialchars($akt['deskripsi']) . '</td>
        <td>' . htmlspecialchars($akt['hasil']) . '</td>
        <td>' . ucfirst(str_replace('_', ' ', $akt['status'])) . '</td>
    </tr>';
}

echo '</table>';
exit;
