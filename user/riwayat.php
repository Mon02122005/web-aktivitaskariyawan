<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

// Konfigurasi pagination
$rows_per_page = 10; // Default rows per page
if (isset($_GET['rows'])) {
    $rows_per_page = (int)$_GET['rows'];
    $allowed_rows = [5, 10, 15, 20, 50];
    if (!in_array($rows_per_page, $allowed_rows)) {
        $rows_per_page = 10;
    }
}

$user_id = $_SESSION['user_id'];
$filter = [
    'tanggal_dari' => $_GET['tanggal_dari'] ?? '',
    'tanggal_sampai' => $_GET['tanggal_sampai'] ?? '',
    'status' => $_GET['status'] ?? ''
];

// Hitung total aktivitas dengan filter
$where = "WHERE user_id = :user_id";
$params = ['user_id' => $user_id];

if (!empty($filter['tanggal_dari']) && !empty($filter['tanggal_sampai'])) {
    $where .= " AND tanggal BETWEEN :tanggal_dari AND :tanggal_sampai";
    $params['tanggal_dari'] = $filter['tanggal_dari'];
    $params['tanggal_sampai'] = $filter['tanggal_sampai'];
}

if (!empty($filter['status'])) {
    $where .= " AND status = :status";
    $params['status'] = $filter['status'];
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM aktivitas $where");
$stmt->execute($params);
$total_aktivitas = $stmt->fetchColumn();
$total_pages = ceil($total_aktivitas / $rows_per_page);

// Dapatkan halaman saat ini
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
} elseif ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
}

// Hitung offset untuk query
$offset = ($current_page - 1) * $rows_per_page;

// Ambil data aktivitas dengan pagination
$aktivitas = get_aktivitas_user($user_id, $filter, $offset, $rows_per_page);

$page_title = 'Riwayat Aktivitas';
include_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="mb-1 pt-3">Riwayat Aktivitas</h2>
        <p class="text-muted">Daftar lengkap aktivitas yang telah Anda laporkan</p>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header" style="background-color: #1a56a7; color: white;">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Daftar Aktivitas</h5>
            <div class="d-flex align-items-center">
                <a href="isi_log.php" class="btn btn-light btn-sm me-2" style="color: #1a56a7;">
                    <i class="bi bi-plus me-1"></i> Tambah Baru
                </a>
            </div>
        </div>
    </div>
    <div class="card-body">
        <div class="filter-section mb-4 p-4 rounded" style="background-color: #f8f9fa;">
            <h6 class="mb-3" style="color: #1a56a7;">Filter Data</h6>
            <form method="GET">
                <input type="hidden" name="page" value="1"> <!-- Reset to page 1 when filtering -->
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="tanggal_dari" class="form-label">Dari Tanggal</label>
                        <input type="date" class="form-control" id="tanggal_dari" name="tanggal_dari"
                            value="<?= htmlspecialchars($filter['tanggal_dari']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="tanggal_sampai" class="form-label">Sampai Tanggal</label>
                        <input type="date" class="form-control" id="tanggal_sampai" name="tanggal_sampai"
                            value="<?= htmlspecialchars($filter['tanggal_sampai']) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="status" class="form-label">Status</label>
                        <select class="form-select" id="status" name="status">
                            <option value="">Semua Status</option>
                            <option value="menunggu" <?= $filter['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                            <option value="disetujui" <?= $filter['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                            <option value="ditolak" <?= $filter['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                            <option value="perlu_revisi" <?= $filter['status'] === 'perlu_revisi' ? 'selected' : '' ?>>Perlu Revisi</option>
                        </select>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn me-2" style="background-color: #1a56a7; color: white;">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>
                        <a href="riwayat.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <?php if (empty($aktivitas)): ?>
            <div class="text-center py-5">
                <i class="bi bi-calendar-x" style="font-size: 3rem; color: #6c757d;"></i>
                <h5 class="mt-3" style="color: #1a56a7;">Tidak Ada Data Aktivitas</h5>
                <p class="text-muted">Anda belum memiliki catatan aktivitas atau filter tidak sesuai</p>
                <a href="isi_log.php" class="btn mt-3" style="background-color: #1a56a7; color: white;">
                    <i class="bi bi-plus me-1"></i> Tambah Aktivitas Baru
                </a>
            </div>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="text-nowrap">Tampilkan:</span>
                    <select class="form-select form-select-sm form-control-modern" style="width: 80px;" onchange="window.location.href='?rows='+this.value">
                        <option value="5" <?= $rows_per_page == 5 ? 'selected' : '' ?>>5</option>
                        <option value="10" <?= $rows_per_page == 10 ? 'selected' : '' ?>>10</option>
                        <option value="15" <?= $rows_per_page == 15 ? 'selected' : '' ?>>15</option>
                        <option value="20" <?= $rows_per_page == 20 ? 'selected' : '' ?>>20</option>
                    </select>
                    <span class="text-nowrap">baris per halaman</span>
                </div>
                <div class="text-md-end mt-2 mt-md-0">
                    <span class="text-muted text-nowrap d-none d-md-inline">
                        Menampilkan <?= ($offset + 1) ?>-<?= min($offset + $rows_per_page, $total_aktivitas) ?> dari <?= $total_aktivitas ?> aktivitas
                    </span>
                    <span class="text-muted text-nowrap d-md-none">
                        <?= ($offset + 1) ?>-<?= min($offset + $rows_per_page, $total_aktivitas) ?> dari <?= $total_aktivitas ?>
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead style="background-color: #f8f9fa;">
                        <tr>
                            <th style="color: #1a56a7;">Tanggal</th>
                            <th style="color: #1a56a7;">Waktu</th>
                            <th style="color: #1a56a7;">Deskripsi</th>
                            <th style="color: #1a56a7;">Hasil</th>
                            <th style="color: #1a56a7;">Dokumen</th>
                            <th style="color: #1a56a7;">Status</th>
                            <th style="color: #1a56a7;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($aktivitas as $akt): ?>
                            <tr class="border-top">
                                <td>
                                    <div><?= date('d M Y', strtotime($akt['tanggal'])) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark">
                                        <?= date('H:i', strtotime($akt['waktu_mulai'])) ?> - <?= date('H:i', strtotime($akt['waktu_selesai'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars(substr($akt['deskripsi'], 0, 50)) ?>...</div>
                                </td>
                                <td>
                                    <div class="text-muted"><?= htmlspecialchars(substr($akt['hasil'], 0, 50)) ?>...</div>
                                </td>
                                <td>
                                    <?php if ($akt['dokumen_pendukung']): ?>
                                        <a href="../assets/uploads/<?= htmlspecialchars($akt['dokumen_pendukung']) ?>"
                                            target="_blank"
                                            download="<?= htmlspecialchars($akt['dokumen_pendukung']) ?>"
                                            class="btn btn-sm"
                                            style="background-color: #e9f0fb; color: #1a56a7;">
                                            <i class="bi bi-download me-1"></i> Unduh
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $badge_class = [
                                        'menunggu' => 'bg-secondary',
                                        'disetujui' => 'bg-success',
                                        'ditolak' => 'bg-danger',
                                        'perlu_revisi' => 'bg-warning text-dark'
                                    ];
                                    ?>
                                    <span class="badge <?= $badge_class[$akt['status']] ?>">
                                        <?= ucfirst(str_replace('_', ' ', $akt['status'])) ?>
                                    </span>
                                    <?php if ($akt['status'] !== 'menunggu' && !empty($akt['catatan_admin'])): ?>
                                        <div class="mt-1 small text-muted">
                                            <i class="bi bi-info-circle"></i> <?= htmlspecialchars($akt['catatan_admin']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($akt['status'] === 'menunggu' || $akt['status'] === 'perlu_revisi'): ?>
                                        <div class="d-flex gap-2">
                                            <a href="edit_log.php?id=<?= $akt['id'] ?>"
                                                class="btn btn-sm"
                                                style="background-color: #fff3cd; color: #664d03;"
                                                title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="hapus_log.php?id=<?= $akt['id'] ?>"
                                                class="btn btn-sm"
                                                style="background-color: #f8d7da; color: #58151c;"
                                                title="Hapus"
                                                onclick="return confirm('Yakin ingin menghapus?')">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center mt-4">
                        <!-- Previous Button -->
                        <li class="page-item <?= $current_page == 1 ? 'disabled' : '' ?>">
                            <a class="page-link"
                                href="?<?= http_build_query(array_merge($filter, ['page' => $current_page - 1, 'rows' => $rows_per_page])) ?>"
                                aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
                        </li>

                        <!-- Page Numbers -->
                        <?php
                        $start_page = max(1, $current_page - 2);
                        $end_page = min($total_pages, $current_page + 2);

                        if ($start_page > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($filter, ['page' => 1, 'rows' => $rows_per_page])) . '">1</a></li>';
                            if ($start_page > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }

                        for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <li class="page-item <?= $i == $current_page ? 'active' : '' ?>">
                                <a class="page-link"
                                    href="?<?= http_build_query(array_merge($filter, ['page' => $i, 'rows' => $rows_per_page])) ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor;

                        if ($end_page < $total_pages) {
                            if ($end_page < $total_pages - 1) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                            echo '<li class="page-item"><a class="page-link" href="?' . http_build_query(array_merge($filter, ['page' => $total_pages, 'rows' => $rows_per_page])) . '">' . $total_pages . '</a></li>';
                        }
                        ?>

                        <!-- Next Button -->
                        <li class="page-item <?= $current_page == $total_pages ? 'disabled' : '' ?>">
                            <a class="page-link"
                                href="?<?= http_build_query(array_merge($filter, ['page' => $current_page + 1, 'rows' => $rows_per_page])) ?>"
                                aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include_once '../includes/footeruser.php'; ?>