<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../login.php');
}

$pengaturan = get_pengaturan();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_instansi = $_POST['nama_instansi'] ?? '';
    $warna_tema = $_POST['warna_tema'] ?? '#1a56a7';
    $logo = $_FILES['logo'] ?? null;

    if (empty($nama_instansi)) {
        $error = 'Nama instansi wajib diisi';
    } else {
        $logo_path = $pengaturan['logo'];

        if ($logo && $logo['error'] === UPLOAD_ERR_OK) {
            if ($logo_path !== 'logo.png') {
                $old_file = "../assets/images/$logo_path";
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }

            $upload_result = upload_file($logo, '../assets/images/');
            if (isset($upload_result['error'])) {
                $error = $upload_result['error'];
            } else {
                $logo_path = $upload_result['success'];
            }
        }

        if (!$error) {
            try {
                global $pdo;

                $stmt = $pdo->query("SELECT COUNT(*) FROM pengaturan");
                $count = $stmt->fetchColumn();

                if ($count > 0) {
                    $stmt = $pdo->prepare("UPDATE pengaturan 
                                          SET nama_instansi = ?, logo = ?, warna_tema = ?");
                    $stmt->execute([$nama_instansi, $logo_path, $warna_tema]);
                } else {
                    $stmt = $pdo->prepare("INSERT INTO pengaturan (nama_instansi, logo, warna_tema) 
                                          VALUES (?, ?, ?)");
                    $stmt->execute([$nama_instansi, $logo_path, $warna_tema]);
                }

                $_SESSION['success'] = 'Pengaturan berhasil disimpan';
                redirect('pengaturan.php');
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

$page_title = 'Pengaturan Sistem';
include_once '../includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-1">Pengaturan Sistem</h2>
            <p class="text-muted">Konfigurasi dasar aplikasi dan tampilan sistem</p>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show mx-3 mt-3" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?= htmlspecialchars($error) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <div class="card-body p-4">
                    <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-lg-8">
                                <div class="mb-4">
                                    <label for="nama_instansi" class="form-label fw-bold">Nama Instansi</label>
                                    <div class="input-group input-group-lg">
                                        <span class="input-group-text bg-primary text-white">
                                            <i class="fas fa-building"></i>
                                        </span>
                                        <input type="text" class="form-control" id="nama_instansi"
                                            name="nama_instansi" placeholder="Masukkan nama instansi"
                                            value="<?= htmlspecialchars($_POST['nama_instansi'] ?? $pengaturan['nama_instansi']) ?>" required>
                                        <div class="invalid-feedback">
                                            Harap isi nama instansi
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label for="warna_tema" class="form-label fw-bold">Warna Tema</label>
                                    <div class="d-flex align-items-center gap-3">
                                        <input type="color" class="form-control form-control-color p-1 border"
                                            id="warna_tema" name="warna_tema" style="width: 60px; height: 60px;"
                                            value="<?= htmlspecialchars($_POST['warna_tema'] ?? $pengaturan['warna_tema']) ?>">
                                        <div>
                                            <p class="mb-1">Pilih warna utama untuk tema aplikasi</p>
                                            <small class="text-muted">Warna akan mempengaruhi tampilan antarmuka sistem</small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="card border-0 shadow-none bg-light">
                                    <div class="card-body text-center">
                                        <div class="mb-3">
                                            <img src="../assets/images/<?= htmlspecialchars($pengaturan['logo']) ?>"
                                                alt="Logo Instansi" class="img-thumbnail rounded"
                                                style="max-height: 180px; width: auto;" id="logo-preview">
                                        </div>
                                        <div class="mb-3">
                                            <label for="logo" class="btn btn-primary w-100">
                                                <i class="fas fa-upload me-2"></i> Unggah Logo Baru
                                                <input type="file" id="logo" name="logo" accept="image/*"
                                                    class="d-none" onchange="previewLogo(this)">
                                            </label>
                                        </div>
                                        <small class="text-muted d-block">Format: PNG, JPG (Maks. 2MB)</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-3 mt-4 pt-3 border-top">
                            <button type="reset" class="btn btn-outline-secondary px-4">
                                <i class="fas fa-undo me-2"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="fas fa-save me-2"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function previewLogo(input) {
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('logo-preview').src = e.target.result;
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    // Validasi form
    (function() {
        'use strict'
        var forms = document.querySelectorAll('.needs-validation')
        Array.prototype.slice.call(forms)
            .forEach(function(form) {
                form.addEventListener('submit', function(event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
    })()
</script>

<?php include_once '../includes/footer.php'; ?>