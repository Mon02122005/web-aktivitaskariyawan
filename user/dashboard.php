<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$aktivitas_statistik = count_aktivitas_by_status($user_id);
$aktivitas_terakhir = get_aktivitas_user($user_id, ['limit' => 5]);

$page_title = 'Dashboard';
include_once '../includes/header.php';
?>

<div class="container-fluid mt-4">
    <!-- Header dengan jarak dari navbar -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-1 pt-3">Dashboard User</h2>
            <p class="text-muted">Ringkasan aktivitas dan statistik Anda</p>
        </div>
    </div>

    <!-- Card Statistik -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2" style="border-left: 4px solid #1a56a7!important;">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1" style="color: #1a56a7!important;">
                                Total Aktivitas</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= array_sum($aktivitas_statistik) ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tasks fa-2x" style="color: #1a56a7!important;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Disetujui</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $aktivitas_statistik['disetujui'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x" style="color: #28a745!important;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Menunggu</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $aktivitas_statistik['menunggu'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x" style="color: #ffc107!important;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Ditolak</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $aktivitas_statistik['ditolak'] ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x" style="color: #dc3545!important;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Konten Utama -->
    <div class="row">
        <!-- Tabel Aktivitas Terakhir -->
        <div class="col-lg-8 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between" style="background-color: #1a56a7!important;">
                    <h6 class="m-0 font-weight-bold text-white">Aktivitas Terakhir</h6>
                    <a href="riwayat" class="btn btn-sm btn-light">
                        <i class="fas fa-arrow-right"></i> Lihat Semua
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($aktivitas_terakhir)): ?>
                        <div class="alert alert-info">Belum ada aktivitas yang dicatat</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Waktu</th>
                                        <th>Deskripsi</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($aktivitas_terakhir as $akt): ?>
                                        <tr>
                                            <td><?= date('d M Y', strtotime($akt['tanggal'])) ?></td>
                                            <td class="badge bg-light text-dark"><?= date('H:i', strtotime($akt['waktu_mulai'])) ?> - <?= date('H:i', strtotime($akt['waktu_selesai'])) ?></td>
                                            <td><?= htmlspecialchars(substr($akt['deskripsi'], 0, 50)) ?>...</td>
                                            <td>
                                                <?php
                                                $status_config = [
                                                    'menunggu' => [
                                                        'class' => 'bg-secondary',
                                                        'text' => 'text-white',
                                                        'label' => 'Menunggu'
                                                    ],
                                                    'disetujui' => [
                                                        'class' => 'bg-success',
                                                        'text' => 'text-white',
                                                        'label' => 'Disetujui'
                                                    ],
                                                    'ditolak' => [
                                                        'class' => 'bg-danger',
                                                        'text' => 'text-white',
                                                        'label' => 'Ditolak'
                                                    ],
                                                    'perlu_revisi' => [
                                                        'class' => 'bg-warning',
                                                        'text' => 'text-dark',
                                                        'label' => 'Perlu Revisi'
                                                    ]
                                                ];
                                                $status = $akt['status'];
                                                ?>
                                                <span class="badge <?= $status_config[$status]['class'] ?> <?= $status_config[$status]['text'] ?>">
                                                    <?= $status_config[$status]['label'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Grafik Statistik -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3" style="background-color: #1a56a7!important;">
                    <h6 class="m-0 font-weight-bold text-white">Statistik Aktivitas</h6>
                </div>
                <div class="card-body">
                    <canvas id="aktivitasChart" height="250"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('aktivitasChart').getContext('2d');
        const chart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Disetujui', 'Ditolak', 'Menunggu', 'Perlu Revisi'],
                datasets: [{
                    data: [
                        <?= $aktivitas_statistik['disetujui'] ?>,
                        <?= $aktivitas_statistik['ditolak'] ?>,
                        <?= $aktivitas_statistik['menunggu'] ?>,
                        <?= $aktivitas_statistik['perlu_revisi'] ?>
                    ],
                    backgroundColor: [
                        '#28a745',
                        '#dc3545',
                        '#6c757d',
                        '#ffc107'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            color: '#6c757d',
                            font: {
                                size: 12
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });
    });
</script>

<?php include_once '../includes/footeruser.php'; ?>