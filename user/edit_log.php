<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Cek apakah ID aktivitas valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('riwayat.php');
}

$id = (int)$_GET['id'];

// Ambil data aktivitas
global $pdo;
$stmt = $pdo->prepare("SELECT * FROM aktivitas WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$aktivitas = $stmt->fetch();

if (!$aktivitas) {
    redirect('riwayat.php');
}

// Hanya bisa edit yang statusnya menunggu atau perlu revisi
if (!in_array($aktivitas['status'], ['menunggu', 'perlu_revisi'])) {
    $_SESSION['error'] = 'Aktivitas ini tidak dapat diubah';
    redirect('riwayat.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggal = $_POST['tanggal'] ?? '';
    $waktu_mulai = $_POST['waktu_mulai'] ?? '';
    $waktu_selesai = $_POST['waktu_selesai'] ?? '';
    $deskripsi = $_POST['deskripsi'] ?? '';
    $hasil = $_POST['hasil'] ?? '';
    $dokumen = $_FILES['dokumen'] ?? null;
    $hapus_dokumen = isset($_POST['hapus_dokumen']);

    // Validasi
    if (empty($tanggal) || empty($waktu_mulai) || empty($waktu_selesai) || empty($deskripsi) || empty($hasil)) {
        $error = 'Semua field wajib diisi';
    } elseif (strtotime($waktu_selesai) <= strtotime($waktu_mulai)) {
        $error = 'Waktu selesai harus setelah waktu mulai';
    } else {
        $dokumen_path = $aktivitas['dokumen_pendukung'];

        // Hapus dokumen lama jika diminta
        if ($hapus_dokumen && $dokumen_path) {
            $file_path = "../assets/uploads/$dokumen_path";
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $dokumen_path = null;
        }

        // Upload dokumen baru jika ada
        if ($dokumen && $dokumen['error'] === UPLOAD_ERR_OK) {
            // Hapus dokumen lama jika ada
            if ($dokumen_path) {
                $file_path = "../assets/uploads/$dokumen_path";
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }

            $upload_result = upload_file($dokumen, '../assets/uploads/');
            if (isset($upload_result['error'])) {
                $error = $upload_result['error'];
            } else {
                $dokumen_path = $upload_result['success'];
            }
        }

        if (!$error) {
            try {
                $stmt = $pdo->prepare("UPDATE aktivitas 
                                      SET tanggal = ?, waktu_mulai = ?, waktu_selesai = ?, 
                                          deskripsi = ?, hasil = ?, dokumen_pendukung = ?,
                                          status = 'menunggu', catatan_admin = NULL
                                      WHERE id = ? AND user_id = ?");
                $stmt->execute([
                    $tanggal,
                    $waktu_mulai,
                    $waktu_selesai,
                    $deskripsi,
                    $hasil,
                    $dokumen_path,
                    $id,
                    $user_id
                ]);

                $_SESSION['success'] = 'Aktivitas berhasil diperbarui';
                redirect('riwayat.php');
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Edit Log Aktivitas';
include_once '../includes/header.php';
?>

<div class="row justify-content-center mb-4">
    <div class="col-lg-8 col-xl-8">
        <div class="page-header">
            <h2 class="mb-1 pt-3">Edit Aktivitas</h2>
            <p class="text-muted mb-0">Perbarui detail aktivitas Anda</p>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header py-3" style="background-color: #1a56a7; color: white;">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-pencil-square me-2"></i>Edit Log Aktivitas
                    </h5>
                    <span class="badge bg-white" style="color: #1a56a7;">
                        <?= ucfirst(str_replace('_', ' ', $aktivitas['status'])) ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="tanggal" class="form-label">Tanggal</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-calendar"></i>
                                </span>
                                <input type="date" class="form-control" id="tanggal" name="tanggal"
                                    value="<?= htmlspecialchars($_POST['tanggal'] ?? $aktivitas['tanggal']) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="waktu_mulai" class="form-label">Waktu Mulai</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-clock"></i>
                                </span>
                                <input type="time" class="form-control" id="waktu_mulai" name="waktu_mulai"
                                    value="<?= htmlspecialchars($_POST['waktu_mulai'] ?? substr($aktivitas['waktu_mulai'], 0, 5)) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label for="waktu_selesai" class="form-label">Waktu Selesai</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-clock-fill"></i>
                                </span>
                                <input type="time" class="form-control" id="waktu_selesai" name="waktu_selesai"
                                    value="<?= htmlspecialchars($_POST['waktu_selesai'] ?? substr($aktivitas['waktu_selesai'], 0, 5)) ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="deskripsi" class="form-label">Deskripsi Aktivitas</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                <i class="bi bi-text-paragraph"></i>
                            </span>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3" required><?= htmlspecialchars($_POST['deskripsi'] ?? $aktivitas['deskripsi']) ?></textarea>
                        </div>
                        <div class="form-text">Jelaskan aktivitas yang Anda lakukan secara detail</div>
                    </div>

                    <div class="mb-4">
                        <label for="hasil" class="form-label">Hasil Kerja</label>
                        <div class="input-group">
                            <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                <i class="bi bi-check-circle"></i>
                            </span>
                            <textarea class="form-control" id="hasil" name="hasil" rows="3" required><?= htmlspecialchars($_POST['hasil'] ?? $aktivitas['hasil']) ?></textarea>
                        </div>
                        <div class="form-text">Deskripsikan hasil yang diperoleh dari aktivitas ini</div>
                    </div>

                    <div class="mb-4 p-4 rounded" style="background-color: #f8f9fa;">
                        <h6 class="mb-3" style="color: #1a56a7;">
                            <i class="bi bi-file-earmark me-2"></i>Dokumen Pendukung
                        </h6>

                        <?php if ($aktivitas['dokumen_pendukung']): ?>
                            <div class="d-flex justify-content-between align-items-center mb-3 p-3 rounded" style="background-color: white;">
                                <div>
                                    <i class="bi bi-file-earmark-text me-2" style="color: #1a56a7;"></i>
                                    <a href="../assets/uploads/<?= htmlspecialchars($aktivitas['dokumen_pendukung']) ?>"
                                        target="_blank"
                                        class="text-decoration-none">
                                        <?= htmlspecialchars($aktivitas['dokumen_pendukung']) ?>
                                    </a>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="hapus_dokumen" name="hapus_dokumen">
                                    <label class="form-check-label" for="hapus_dokumen">Hapus</label>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-3">
                                <i class="bi bi-info-circle me-2"></i>Tidak ada dokumen yang diunggah
                            </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="dokumen" class="form-label">Unggah Dokumen Baru</label>
                            <div class="input-group">
                                <input type="file" class="form-control" id="dokumen" name="dokumen">
                                <button class="btn" type="button" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-upload"></i>
                                </button>
                            </div>
                            <div class="form-text">Format: JPG, PNG, PDF, DOC (Maks. 5MB)</div>
                        </div>
                    </div>

                    <div class="d-grid gap-3">
                        <button type="submit" class="btn py-2" style="background-color: #1a56a7; color: white;">
                            <i class="bi bi-save me-2"></i>Simpan Perubahan
                        </button>
                        <a href="riwayat.php" class="btn btn-outline-secondary py-2">
                            <i class="bi bi-arrow-left me-2"></i>Kembali ke Riwayat
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footeruser.php'; ?>