<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !is_admin()) {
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

$error = '';
$success = '';

// Proses validasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        // Proses delete
        $id = (int)$_POST['delete_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM aktivitas WHERE id = ?");
            $stmt->execute([$id]);

            $_SESSION['success'] = 'Aktivitas berhasil dihapus';
            redirect('validasi_log.php');
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    } else {
        // Proses validasi (seperti sebelumnya)
        $id = $_POST['id'] ?? 0;
        $status = $_POST['status'] ?? '';
        $catatan = $_POST['catatan'] ?? '';

        if (empty($id) || !in_array($status, ['disetujui', 'ditolak', 'perlu_revisi'])) {
            $error = 'Permintaan tidak valid';
        } else {
            try {
                global $pdo;
                $stmt = $pdo->prepare("UPDATE aktivitas SET status = ?, catatan_admin = ? WHERE id = ?");
                $stmt->execute([$status, $catatan, $id]);

                $_SESSION['success'] = 'Status aktivitas berhasil diperbarui';
                redirect('validasi_log.php');
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

// Filter
$filter = [
    'tanggal_dari' => $_GET['tanggal_dari'] ?? date('Y-m-01'),
    'tanggal_sampai' => $_GET['tanggal_sampai'] ?? date('Y-m-t'),
    'status' => $_GET['status'] ?? '',
    'divisi' => $_GET['divisi'] ?? '',
    'user_id' => $_GET['user_id'] ?? ''
];

// Hitung total aktivitas dengan filter
$where = "WHERE a.tanggal BETWEEN :tanggal_dari AND :tanggal_sampai";
$params = [
    'tanggal_dari' => $filter['tanggal_dari'],
    'tanggal_sampai' => $filter['tanggal_sampai']
];

if (!empty($filter['status'])) {
    $where .= " AND a.status = :status";
    $params['status'] = $filter['status'];
}

if (!empty($filter['divisi'])) {
    $where .= " AND u.divisi = :divisi";
    $params['divisi'] = $filter['divisi'];
}

if (!empty($filter['user_id'])) {
    $where .= " AND a.user_id = :user_id";
    $params['user_id'] = $filter['user_id'];
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM aktivitas a JOIN users u ON a.user_id = u.id $where");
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
$aktivitas = get_all_aktivitas($filter, $offset, $rows_per_page);

// Ambil daftar divisi untuk filter
$divisi_list = [];
$stmt = $pdo->query("SELECT DISTINCT divisi FROM users WHERE role = 'user' ORDER BY divisi");
$divisi_list = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Ambil daftar user untuk filter
$user_list = [];
$stmt = $pdo->query("SELECT id, nama_lengkap FROM users WHERE role = 'user' ORDER BY nama_lengkap");
$user_list = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$page_title = 'Validasi Log Aktivitas';
include_once '../includes/header.php';
?>

<!-- CSS Modern -->
<link rel="stylesheet" href="../assets/css/validasi_Log.css">

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-1">Validasi Aktivitas Karyawan</h2>
            <p class="text-muted">Validasi dan verifikasi log aktivitas harian karyawan</p>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="filter-card">
                <form method="GET">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="tanggal_dari" class="form-label">Dari Tanggal</label>
                            <input type="date" class="form-control form-control-modern" id="tanggal_dari" name="tanggal_dari"
                                value="<?= htmlspecialchars($filter['tanggal_dari']) ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="tanggal_sampai" class="form-label">Sampai Tanggal</label>
                            <input type="date" class="form-control form-control-modern" id="tanggal_sampai" name="tanggal_sampai"
                                value="<?= htmlspecialchars($filter['tanggal_sampai']) ?>">
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select form-control-modern" id="status" name="status">
                                <option value="">Semua Status</option>
                                <option value="menunggu" <?= $filter['status'] === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                                <option value="disetujui" <?= $filter['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                                <option value="ditolak" <?= $filter['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                                <option value="perlu_revisi" <?= $filter['status'] === 'perlu_revisi' ? 'selected' : '' ?>>Perlu Revisi</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="divisi" class="form-label">Divisi</label>
                            <select class="form-select form-control-modern" id="divisi" name="divisi">
                                <option value="">Semua Divisi</option>
                                <?php foreach ($divisi_list as $divisi): ?>
                                    <option value="<?= htmlspecialchars($divisi) ?>" <?= $filter['divisi'] === $divisi ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($divisi) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="user_id" class="form-label">Karyawan</label>
                            <select class="form-select form-control-modern" id="user_id" name="user_id">
                                <option value="">Semua Karyawan</option>
                                <?php foreach ($user_list as $id => $nama): ?>
                                    <option value="<?= $id ?>" <?= $filter['user_id'] == $id ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($nama) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-12 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary btn-modern me-2">
                                <i class="bi bi-funnel me-1"></i> Filter
                            </button>
                            <a href="validasi_log.php" class="btn btn-outline-secondary btn-modern">
                                <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card card-modern">
                <div class="card-header card-header-modern">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Daftar Aktivitas</h5>
                        <div class="d-flex align-items-center">
                            <span class="me-2 small">Tampilkan:</span>
                            <select class="form-select form-select-sm border-secondary"
                                style="width: 70px; appearance: none; padding-right: 25px;"
                                onchange="window.location.href='?<?= http_build_query(array_merge($filter, ['rows' => ''])) ?>&rows='+this.value">
                                <option value="5" <?= $rows_per_page == 5 ? 'selected' : '' ?>>5</option>
                                <option value="10" <?= $rows_per_page == 10 ? 'selected' : '' ?>>10</option>
                                <option value="15" <?= $rows_per_page == 15 ? 'selected' : '' ?>>15</option>
                                <option value="20" <?= $rows_per_page == 20 ? 'selected' : '' ?>>20</option>
                                <option value="50" <?= $rows_per_page == 50 ? 'selected' : '' ?>>50</option>
                            </select>
                            <span class="ms-2 small">baris</span>
                        </div>
                    </div>
                </div>

                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-modern"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if (empty($aktivitas)): ?>
                        <div class="alert alert-info alert-modern">
                            <i class="bi bi-info-circle me-2"></i> Tidak ada data aktivitas untuk filter yang dipilih
                        </div>
                    <?php else: ?>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted small">
                                Menampilkan <span class="fw-semibold"><?= ($offset + 1) ?></span>-<span class="fw-semibold"><?= min($offset + $rows_per_page, $total_aktivitas) ?></span>
                                dari <span class="fw-semibold"><?= $total_aktivitas ?></span> aktivitas
                            </span>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-modern">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Karyawan</th>
                                        <th>Divisi</th>
                                        <th>Waktu</th>
                                        <th>Deskripsi</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($aktivitas as $akt): ?>
                                        <tr>
                                            <td><?= date('d M Y', strtotime($akt['tanggal'])) ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($akt['nama_lengkap']) ?></td>
                                            <td><?= htmlspecialchars($akt['divisi']) ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark">
                                                    <?= date('H:i', strtotime($akt['waktu_mulai'])) ?>-<?= date('H:i', strtotime($akt['waktu_selesai'])) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars(substr($akt['deskripsi'], 0, 50)) ?>...</td>
                                            <td>
                                                <?php
                                                $badge_class = [
                                                    'menunggu' => 'bg-secondary',
                                                    'disetujui' => 'bg-success',
                                                    'ditolak' => 'bg-danger',
                                                    'perlu_revisi' => 'bg-warning'
                                                ];
                                                ?>
                                                <span class="badge badge-modern <?= $badge_class[$akt['status']] ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $akt['status'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex gap-2">
                                                    <button class="btn btn-primary btn-modern" data-bs-toggle="modal" data-bs-target="#validasiModal"
                                                        data-id="<?= $akt['id'] ?>" data-status="<?= $akt['status'] ?>"
                                                        data-catatan="<?= htmlspecialchars($akt['catatan_admin'] ?? '') ?>">
                                                        <i class="bi bi-check2 me-1"></i> Validasi
                                                    </button>
                                                    <a href="detail_log.php?id=<?= $akt['id'] ?>" class="btn btn-info btn-modern">
                                                        <i class="bi bi-eye me-1"></i> Detail
                                                    </a>
                                                    <form method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus aktivitas ini?')">
                                                        <input type="hidden" name="delete_id" value="<?= $akt['id'] ?>">
                                                        <button type="submit" class="btn btn-danger btn-modern">
                                                            <i class="bi bi-trash me-1"></i> Hapus
                                                        </button>
                                                    </form>
                                                </div>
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
        </div>
    </div>
</div>

<!-- Modal Validasi -->
<div class="modal fade" id="validasiModal" tabindex="-1" aria-labelledby="validasiModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header modal-header-modern">
                <h5 class="modal-title" id="validasiModalLabel">Validasi Log Aktivitas</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id" id="validasi_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="validasi_status" class="form-label">Status</label>
                        <select class="form-select form-control-modern" id="validasi_status" name="status" required>
                            <option value="disetujui">Disetujui</option>
                            <option value="ditolak">Ditolak</option>
                            <option value="perlu_revisi">Perlu Revisi</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="validasi_catatan" class="form-label">Catatan (Opsional)</label>
                        <textarea class="form-control form-control-modern" id="validasi_catatan" name="catatan" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-modern">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header modal-header-modern bg-danger text-white">
                <h5 class="modal-title" id="deleteModalLabel">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Apakah Anda yakin ingin menghapus aktivitas ini? Data yang dihapus tidak dapat dikembalikan.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Batal</button>
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="delete_id" id="delete_id">
                    <button type="submit" class="btn btn-danger btn-modern">Hapus</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Modal Validasi
        const validasiModal = document.getElementById('validasiModal');
        if (validasiModal) {
            validasiModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const status = button.getAttribute('data-status');
                const catatan = button.getAttribute('data-catatan');

                const modal = this;
                modal.querySelector('#validasi_id').value = id;
                modal.querySelector('#validasi_status').value = status;
                modal.querySelector('#validasi_catatan').value = catatan;
            });
        }

        // Modal Delete
        const deleteModal = document.getElementById('deleteModal');
        if (deleteModal) {
            deleteModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');

                const form = this.querySelector('#deleteForm');
                form.querySelector('#delete_id').value = id;
            });
        }

        // Inisialisasi modal delete untuk semua tombol hapus
        document.querySelectorAll('.btn-delete').forEach(button => {
            button.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
                document.getElementById('delete_id').value = id;
                deleteModal.show();
            });
        });
    });
</script>

<?php include_once '../includes/footer.php'; ?>