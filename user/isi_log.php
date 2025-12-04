<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? '';
    $waktu_mulai = $_POST['waktu_mulai'] ?? '';
    $waktu_selesai = $_POST['waktu_selesai'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $hasil = $_POST['hasil'] ?? '';
    $dokumen = $_FILES['dokumen'] ?? null;

    // Validasi
    if (empty($tanggal) || empty($waktu_mulai) || empty($waktu_selesai) || empty($deskripsi) || empty($hasil)) {
        $error = 'Semua field wajib diisi';
    } elseif (strtotime($waktu_selesai) <= strtotime($waktu_mulai)) {
        $error = 'Waktu selesai harus setelah waktu mulai';
    } else {
        $dokumen_path = null;

        // Upload dokumen jika ada
        if ($dokumen && $dokumen['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_file($dokumen, '../assets/uploads/');
            if (isset($upload_result['error'])) {
                $error = $upload_result['error'];
            } else {
                $dokumen_path = $upload_result['success'];
            }
        }

        if (!$error) {
            try {
                global $pdo;
                $stmt = $pdo->prepare("INSERT INTO aktivitas (user_id, tanggal, waktu_mulai, waktu_selesai, deskripsi, hasil, dokumen_pendukung) 
                                      VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $user_id,
                    $tanggal,
                    $waktu_mulai,
                    $waktu_selesai,
                    $deskripsi,
                    $hasil,
                    $dokumen_path
                ]);

                $_SESSION['success'] = 'Aktivitas berhasil dicatat';
                redirect('isi_log.php');
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Isi Log Aktivitas';
include_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <!-- Header Section -->
    <div class="row justify-content-center mb-4">
        <div class="col-lg-8 col-xl-8">
            <div class="page-header">
                <h2 class="mb-2">Isi Log Aktivitas Harian</h2>
                <p class="text-muted mb-0">Catat aktivitas kerja Anda hari ini secara detail</p>
            </div>
        </div>
    </div>

    <!-- Form Section - Same width as header -->
    <div class="row justify-content-center">
        <div class="col-lg-8 col-xl-8">
            <div class="card shadow-sm border-0">
                <div class="card-header py-3" style="background-color: #1a56a7;">
                    <h4 class="mb-0 text-white"><i class="fas fa-clipboard-list me-2"></i>Formulir Aktivitas Harian</h4>
                </div>

                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show mb-4">
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <!-- Date and Time Row -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="tanggal" class="form-label fw-bold">Tanggal Aktivitas</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-calendar-day"></i></span>
                                    <input type="date" class="form-control" id="tanggal" name="tanggal"
                                        value="<?= htmlspecialchars($_POST['tanggal'] ?? date('Y-m-d')) ?>" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="waktu_mulai" class="form-label fw-bold">Waktu Mulai</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-clock"></i></span>
                                    <input type="time" class="form-control" id="waktu_mulai" name="waktu_mulai"
                                        value="<?= htmlspecialchars($_POST['waktu_mulai'] ?? '08:00') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label for="waktu_selesai" class="form-label fw-bold">Waktu Selesai</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-clock"></i></span>
                                    <input type="time" class="form-control" id="waktu_selesai" name="waktu_selesai"
                                        value="<?= htmlspecialchars($_POST['waktu_selesai'] ?? '17:00') ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- Activity Description -->
                        <div class="mb-4">
                            <label for="deskripsi" class="form-label fw-bold">Deskripsi Aktivitas</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" required
                                placeholder="Contoh: Meeting dengan tim produksi, Penyusunan laporan bulanan"><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                            <div class="form-text">Jelaskan aktivitas secara rinci termasuk tujuan dan peserta (jika ada)</div>
                        </div>

                        <!-- Work Results -->
                        <div class="mb-4">
                            <label for="hasil" class="form-label fw-bold">Hasil yang Dicapai</label>
                            <textarea class="form-control" id="hasil" name="hasil" rows="4" required
                                placeholder="Contoh: Disepakati timeline produksi, Laporan keuangan selesai 90%"><?= htmlspecialchars($_POST['hasil'] ?? '') ?></textarea>
                            <div class="form-text">Sebutkan output atau pencapaian dari aktivitas ini</div>
                        </div>

                        <!-- Document Upload -->
                        <div class="mb-4">
                            <label for="dokumen" class="form-label fw-bold">Dokumen Pendukung</label>
                            <input type="file" class="form-control" id="dokumen" name="dokumen" aria-describedby="fileHelp">
                            <div id="fileHelp" class="form-text">Unggah bukti pendukung (maks. 5MB): PDF, DOC, XLS, JPG, PNG</div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="d-flex justify-content-between align-items-center mt-4 pt-2">
                            <a href="dashboard.php" class="btn btn-outline-secondary px-4">
                                <i class="fas fa-arrow-left me-2"></i> Kembali
                            </a>
                            <button type="submit" class="btn text-white px-4" style="background-color: #1a56a7;">
                                <i class="fas fa-save me-2"></i> Simpan Log
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footeruser.php'; ?>