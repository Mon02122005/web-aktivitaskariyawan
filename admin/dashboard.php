<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}
// Handle pengiriman pengingat langsung dari dashboard
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_reminder']) && isset($_POST['user_id'])) {
    $user_id = (int)$_POST['user_id'];

    // Dapatkan data user
    $stmt = $pdo->prepare("SELECT nama_lengkap, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    if ($user) {
        // Kirim notifikasi
        $message = "Admin mengirimkan pengingat untuk mengisi aktivitas hari ini";
        $link = "../user/isi_log";

        if (send_notification($user_id, $message, $link)) {
            $_SESSION['success'] = "Pengingat berhasil dikirim ke " . htmlspecialchars($user['nama_lengkap']);
        } else {
            $_SESSION['error'] = "Gagal mengirim pengingat";
        }

        // Redirect ke halaman yang sama untuk menghindari resubmit form
        redirect('dashboard.php');
    }
}
// Ambil data statistik dengan pengecekan error
$statistik = get_statistik_aktivitas();
$aktivitas_terakhir = get_all_aktivitas(['limit' => 5]);

// Pastikan struktur data statistik lengkap
$statistik = array_merge([
    'per_status' => [
        'disetujui' => 0,
        'menunggu' => 0,
        'ditolak' => 0,
        'perlu_revisi' => 0
    ],
    'per_divisi' => [],
    'belum_mengisi' => []
], (array)$statistik);

$belum_mengisi = $statistik['belum_mengisi'];

$page_title = 'Dashboard Admin';
include_once '../includes/header.php';

?>

<!-- CSS Tambahan untuk Modern Look -->
<link rel="stylesheet" href="../assets/css/dashboardadmin.css">

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-0">Dashboard Admin</h2>
            <p class="text-muted">Ringkasan aktivitas dan statistik sistem</p>
        </div>
    </div>

    <div class="row">
        <!-- Card Total Karyawan -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card card-dashboard border-start border-4 border-primary">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <h6 class="text-uppercase text-muted mb-2">Total Karyawan</h6>
                            <?php
                            $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'");
                            $total_karyawan = $stmt->fetchColumn();
                            ?>
                            <h2 class="mb-0"><?= $total_karyawan ?></h2>
                        </div>
                        <div class="col-auto">
                            <div class="card-icon bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Aktivitas Disetujui -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card card-dashboard border-start border-4 border-success">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <h6 class="text-uppercase text-muted mb-2">Disetujui</h6>
                            <h2 class="mb-0"><?= $statistik['per_status']['disetujui'] ?? 0 ?></h2>
                        </div>
                        <div class="col-auto">
                            <div class="card-icon bg-success bg-opacity-10 text-success">
                                <i class="bi bi-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Menunggu Validasi -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card card-dashboard border-start border-4 border-warning">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <h6 class="text-uppercase text-muted mb-2">Menunggu</h6>
                            <h2 class="mb-0"><?= $statistik['per_status']['menunggu'] ?? 0 ?></h2>
                        </div>
                        <div class="col-auto">
                            <div class="card-icon bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Belum Mengisi -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card card-dashboard border-start border-4 border-danger">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col">
                            <h6 class="text-uppercase text-muted mb-2">Belum Mengisi</h6>
                            <h2 class="mb-0"><?= count($belum_mengisi) ?></h2>
                        </div>
                        <div class="col-auto">
                            <div class="card-icon bg-danger bg-opacity-10 text-danger">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Aktivitas Terakhir -->
        <div class="col-lg-8 mb-4">
            <div class="card card-dashboard h-100">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Aktivitas Terakhir</h5>
                    <a href="validasi_log" class="btn btn-sm btn-outline-primary">
                        Lihat Semua <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($aktivitas_terakhir)): ?>
                        <div class="alert alert-info">Belum ada aktivitas yang dicatat</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-borderless">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Karyawan</th>
                                        <th>Divisi</th>
                                        <th>Deskripsi</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($aktivitas_terakhir as $akt): ?>
                                        <tr>
                                            <td><?= date('d M Y', strtotime($akt['tanggal'])) ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="ms-2">
                                                        <div class="fw-bold"><?= htmlspecialchars($akt['nama_lengkap']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= htmlspecialchars($akt['divisi'] ?? '-') ?></td>
                                            <td><?= htmlspecialchars(substr($akt['deskripsi'], 0, 50)) ?>...</td>
                                            <td>
                                                <?php
                                                $badge_class = [
                                                    'menunggu' => 'bg-secondary',
                                                    'disetujui' => 'bg-success',
                                                    'ditolak' => 'bg-danger',
                                                    'perlu_revisi' => 'bg-warning'
                                                ];
                                                $status = $akt['status'] ?? 'menunggu';
                                                ?>
                                                <span class="badge badge-status <?= $badge_class[$status] ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $status)) ?>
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

        <!-- Statistik per Divisi -->
        <div class="col-lg-4 mb-4">
            <div class="card card-dashboard h-100">
                <div class="card-header card-header-custom">
                    <h5 class="mb-0">Statistik per Divisi</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="divisiChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Karyawan Belum Mengisi -->
    <div class="row">
        <div class="col-12">
            <div class="card card-dashboard">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Karyawan Belum Mengisi Hari Ini</h5>
                    <span class="badge bg-primary-custom"><?= count($belum_mengisi) ?> Orang</span>
                </div>
                <div class="card-body">
                    <?php if (empty($belum_mengisi)): ?>
                        <div class="alert alert-success bg-opacity-10 border border-success border-opacity-25">
                            <i class="bi bi-check-circle-fill me-2"></i> Semua karyawan sudah mengisi aktivitas hari ini
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-borderless">
                                <thead class="bg-light">
                                    <tr>
                                        <th>Nama Karyawan</th>
                                        <th>Divisi</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($belum_mengisi as $user): ?>
                                        <tr>
                                            <td class="align-middle">
                                                <div class="d-flex align-items-center">
                                                    <div class="ms-2">
                                                        <div class="fw-bold"><?= htmlspecialchars($user['nama_lengkap'] ?? 'Unknown') ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="align-middle"><?= htmlspecialchars($user['divisi'] ?? '-') ?></td>
                                            <td class="align-middle">
                                                <form method="post" class="d-inline">
                                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?? '' ?>">
                                                    <button type="submit" name="send_reminder" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-send me-1"></i> Kirim Pengingat
                                                    </button>
                                                </form>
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
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Chart divisi
        const divisiCtx = document.getElementById('divisiChart').getContext('2d');

        // Data untuk chart
        const divisiLabels = <?= !empty($statistik['per_divisi']) ? json_encode(array_column($statistik['per_divisi'], 'divisi')) : json_encode(['Belum ada data']) ?>;
        const divisiData = <?= !empty($statistik['per_divisi']) ? json_encode(array_column($statistik['per_divisi'], 'total')) : json_encode([0]) ?>;

        const divisiChart = new Chart(divisiCtx, {
            type: 'bar',
            data: {
                labels: divisiLabels,
                datasets: [{
                    label: 'Jumlah Aktivitas',
                    data: divisiData,
                    backgroundColor: '#1a56a7',
                    borderColor: '#1a56a7',
                    borderWidth: 1,
                    borderRadius: 6,
                    hoverBackgroundColor: '#13478f'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#1a56a7',
                        padding: 12,
                        titleFont: {
                            size: 14,
                            weight: 'bold'
                        },
                        bodyFont: {
                            size: 12
                        },
                        cornerRadius: 8
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            drawBorder: false,
                            color: 'rgba(0, 0, 0, 0.05)'
                        },
                        ticks: {
                            stepSize: 1
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });
    });
</script>

<?php include_once '../includes/footer.php'; ?>