<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

// Check if activity ID is valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('validasi_log.php');
}

$id = (int)$_GET['id'];

// Get activity data
global $pdo;
$stmt = $pdo->prepare("SELECT a.*, u.nama_lengkap, u.divisi, u.jabatan 
                      FROM aktivitas a JOIN users u ON a.user_id = u.id 
                      WHERE a.id = ?");
$stmt->execute([$id]);
$aktivitas = $stmt->fetch();

if (!$aktivitas) {
    redirect('validasi_log.php');
}
// Handle form submission for validation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $status = $_POST['status'];
    $catatan = $_POST['catatan'] ?? '';
    $id = (int)$_POST['id'];

    try {
        $stmt = $pdo->prepare("UPDATE aktivitas SET status = ?, catatan_admin = ? WHERE id = ?");
        $stmt->execute([$status, $catatan, $id]);

        // Set success message and redirect
        $_SESSION['success_message'] = "Validasi log aktivitas berhasil diperbarui!";
        redirect('detail_log.php?id=' . $id);
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Gagal memvalidasi: " . $e->getMessage();
        redirect('detail_log.php?id=' . $id);
    }
}
// Define status styles
$status_style = [
    'menunggu' => 'bg-secondary',
    'disetujui' => 'bg-success',
    'ditolak' => 'bg-danger',
    'perlu_revisi' => 'bg-warning'
];

$page_title = 'Detail Log Aktivitas';
include_once '../includes/header.php';
?>

<!-- Modern CSS with #1a56a7 blue -->
<link rel="stylesheet" href="../assets/css/detail_log.css">

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card card-modern">
                <div class="card-header card-header-modern d-flex align-items-center">
                    <i class="bi bi-card-checklist fs-3 me-3"></i>
                    <h4 class="mb-0">Detail Log Aktivitas</h4>
                </div>
                <div class="card-body p-4">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="info-box">
                                <h5 class="section-title d-flex align-items-center">
                                    <i class="bi bi-person me-2"></i>Informasi Karyawan
                                </h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2"><strong>Nama:</strong> <?= htmlspecialchars($aktivitas['nama_lengkap']) ?></li>
                                    <li class="mb-2"><strong>Divisi:</strong> <?= htmlspecialchars($aktivitas['divisi']) ?></li>
                                    <li><strong>Jabatan:</strong> <?= htmlspecialchars($aktivitas['jabatan']) ?></li>
                                </ul>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="info-box">
                                <h5 class="section-title d-flex align-items-center">
                                    <i class="bi bi-calendar-event me-2"></i>Informasi Aktivitas
                                </h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2"><strong>Tanggal:</strong> <?= date('d M Y', strtotime($aktivitas['tanggal'])) ?></li>
                                    <li class="mb-2"><strong>Waktu:</strong>
                                        <?= date('H:i', strtotime($aktivitas['waktu_mulai'])) ?> - <?= date('H:i', strtotime($aktivitas['waktu_selesai'])) ?>
                                    </li>
                                    <li class="d-flex align-items-center">
                                        <strong class="me-2">Status:</strong>
                                        <span class="badge badge-modern <?= $status_style[$aktivitas['status']] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $aktivitas['status'])) ?>
                                        </span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <div class="content-box">
                        <h5 class="section-title d-flex align-items-center">
                            <i class="bi bi-text-paragraph me-2"></i>Deskripsi Aktivitas
                        </h5>
                        <div class="text-content"><?= nl2br(htmlspecialchars($aktivitas['deskripsi'])) ?></div>
                    </div>

                    <div class="content-box">
                        <h5 class="section-title d-flex align-items-center">
                            <i class="bi bi-check-circle me-2"></i>Hasil Kerja
                        </h5>
                        <div class="text-content"><?= nl2br(htmlspecialchars($aktivitas['hasil'])) ?></div>
                    </div>

                    <?php if ($aktivitas['dokumen_pendukung']): ?>
                        <div class="content-box">
                            <h5 class="section-title d-flex align-items-center">
                                <i class="bi bi-file-earmark me-2"></i>Dokumen Pendukung
                            </h5>
                            <a href="../assets/uploads/<?= htmlspecialchars($aktivitas['dokumen_pendukung']) ?>"
                                download="<?= htmlspecialchars($aktivitas['dokumen_pendukung']) ?>"
                                class="btn btn-outline-primary btn-modern">
                                <i class="bi bi-download me-2"></i>Unduh Dokumen
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if ($aktivitas['status'] !== 'menunggu' && !empty($aktivitas['catatan_admin'])): ?>
                        <div class="content-box">
                            <h5 class="section-title d-flex align-items-center">
                                <i class="bi bi-chat-square-text me-2"></i>Catatan Admin
                            </h5>
                            <div class="text-content"><?= nl2br(htmlspecialchars($aktivitas['catatan_admin'])) ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between mt-4">
                        <a href="validasi_log.php" class="btn btn-secondary btn-modern">
                            <i class="bi bi-arrow-left me-2"></i>Kembali
                        </a>

                        <?php if ($aktivitas['status'] === 'menunggu'): ?>
                            <button class="btn btn-primary-modern btn-modern"
                                data-bs-toggle="modal"
                                data-bs-target="#validasiModal"
                                data-id="<?= $aktivitas['id'] ?>"
                                data-status="<?= $aktivitas['status'] ?>"
                                data-catatan="<?= htmlspecialchars($aktivitas['catatan_admin'] ?? '') ?>">
                                <i class="bi bi-check2 me-2"></i>Validasi
                            </button>
                        <?php else: ?>
                            <button class="btn btn-primary-modern btn-modern"
                                data-bs-toggle="modal"
                                data-bs-target="#validasiModal"
                                data-id="<?= $aktivitas['id'] ?>"
                                data-status="<?= $aktivitas['status'] ?>"
                                data-catatan="<?= htmlspecialchars($aktivitas['catatan_admin'] ?? '') ?>">
                                <i class="bi bi-pencil me-2"></i>Ubah Validasi
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Validation Modal -->
<div class="modal fade" id="validasiModal" tabindex="-1" aria-labelledby="validasiModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header modal-header-modern">
                <h5 class="modal-title" id="validasiModalLabel">
                    <?= $aktivitas['status'] === 'menunggu' ? 'Validasi' : 'Ubah Validasi' ?> Log Aktivitas
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id" id="validasi_id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="validasi_status" class="form-label">Status</label>
                        <select class="form-select" id="validasi_status" name="status" required>
                            <option value="disetujui" <?= $aktivitas['status'] === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                            <option value="ditolak" <?= $aktivitas['status'] === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
                            <option value="perlu_revisi" <?= $aktivitas['status'] === 'perlu_revisi' ? 'selected' : '' ?>>Perlu Revisi</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="validasi_catatan" class="form-label">Catatan (Opsional)</label>
                        <textarea class="form-control" id="validasi_catatan" name="catatan" rows="4"><?= htmlspecialchars($aktivitas['catatan_admin'] ?? '') ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-modern btn-modern">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const validasiModal = document.getElementById('validasiModal');
        if (validasiModal) {
            validasiModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const modal = this;
                modal.querySelector('#validasi_id').value = button.getAttribute('data-id');
                modal.querySelector('#validasi_status').value = button.getAttribute('data-status');
                modal.querySelector('#validasi_catatan').value = button.getAttribute('data-catatan');
            });
        }
    });
</script>

<?php include_once '../includes/footer.php'; ?>