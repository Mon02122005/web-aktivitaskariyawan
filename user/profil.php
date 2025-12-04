<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$current_user = get_user_by_id($user_id);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_lengkap = $_POST['nama_lengkap'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';
    $foto_profil = $_FILES['foto_profil'] ?? null;

    // Validasi
    if (empty($nama_lengkap) || empty($email)) {
        $error = 'Nama lengkap dan email wajib diisi';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } elseif (!empty($password) && $password !== $password_confirm) {
        $error = 'Konfirmasi password tidak cocok';
    } else {
        $foto_path = $current_user['foto_profil'];

        // Upload foto profil jika ada
        if ($foto_profil && $foto_profil['error'] === UPLOAD_ERR_OK) {
            // Hapus foto lama jika bukan default
            if ($foto_path !== 'default.jpg') {
                $old_file = "../assets/uploads/profiles/$foto_path";
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }

            $upload_result = upload_file($foto_profil, '../assets/uploads/profiles/');
            if (isset($upload_result['error'])) {
                $error = $upload_result['error'];
            } else {
                $foto_path = $upload_result['success'];
            }
        }

        if (!$error) {
            try {
                global $pdo;

                // Update data tanpa password
                if (empty($password)) {
                    $stmt = $pdo->prepare("UPDATE users 
                                          SET nama_lengkap = ?, email = ?, foto_profil = ?
                                          WHERE id = ?");
                    $stmt->execute([
                        $nama_lengkap,
                        $email,
                        $foto_path,
                        $user_id
                    ]);
                } else {
                    // Update data dengan password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users 
                                          SET nama_lengkap = ?, email = ?, foto_profil = ?, password = ?
                                          WHERE id = ?");
                    $stmt->execute([
                        $nama_lengkap,
                        $email,
                        $foto_path,
                        $hashed_password,
                        $user_id
                    ]);
                }

                // Update session
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $_SESSION['foto_profil'] = $foto_path;

                $_SESSION['success'] = 'Profil berhasil diperbarui';
                redirect('profil.php');
            } catch (PDOException $e) {
                // Cek jika error karena duplikat email
                if ($e->errorInfo[1] === 1062) {
                    $error = 'Email sudah digunakan oleh user lain';
                } else {
                    $error = 'Terjadi kesalahan: ' . $e->getMessage();
                }
            }
        }
    }
}

$page_title = 'Profil Saya';
include_once '../includes/header.php';
?>


<div class="row justify-content-center mb-4">
    <div class="col-lg-8 col-xl-8">
        <div class="page-header">
            <h2 class="mb-2 pt-3">Profil Saya</h2>
            <p class="text-muted mb-0">Kelola informasi akun dan preferensi Anda</p>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header py-3" style="background-color: #1a56a7; color: white;">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-person-gear me-2"></i>Pengaturan Profil
                    </h5>
                    <span class="badge bg-white" style="color: #1a56a7;">
                        <?= htmlspecialchars($current_user['divisi']) ?>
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
                            <label for="username" class="form-label">Username</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-person-vcard"></i>
                                </span>
                                <input type="text" class="form-control" id="username"
                                    value="<?= htmlspecialchars($current_user['username']) ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="divisi" class="form-label">Divisi</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-people"></i>
                                </span>
                                <input type="text" class="form-control" id="divisi"
                                    value="<?= htmlspecialchars($current_user['divisi']) ?>" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-person"></i>
                                </span>
                                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap"
                                    value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? $current_user['nama_lengkap']) ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label">Email</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-envelope"></i>
                                </span>
                                <input type="email" class="form-control" id="email" name="email"
                                    value="<?= htmlspecialchars($_POST['email'] ?? $current_user['email']) ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label">Password Baru</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-lock"></i>
                                </span>
                                <input type="password" class="form-control" id="password" name="password">
                            </div>
                            <div class="form-text">Kosongkan jika tidak ingin mengubah</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="password_confirm" class="form-label">Konfirmasi Password</label>
                            <div class="input-group">
                                <span class="input-group-text" style="background-color: #e9f0fb; color: #1a56a7;">
                                    <i class="bi bi-lock-fill"></i>
                                </span>
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm">
                            </div>
                        </div>
                    </div>

                    <div class="mb-4 p-4 rounded" style="background-color: #f8f9fa;">
                        <h6 class="mb-3" style="color: #1a56a7;">
                            <i class="bi bi-image me-2"></i>Foto Profil
                        </h6>

                        <div class="d-flex align-items-center mb-3">
                            <div class="position-relative me-4">
                                <img src="../assets/uploads/profiles/<?= htmlspecialchars($current_user['foto_profil']) ?>"
                                    alt="Foto Profil" class="rounded-circle shadow-sm" width="100" height="100">
                                <span class="position-absolute bottom-0 end-0 bg-white rounded-circle p-1 border">
                                    <i class="bi bi-camera" style="color: #1a56a7;"></i>
                                </span>
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" class="form-control" id="foto_profil" name="foto_profil" accept="image/*">
                                <div class="form-text mt-2">Format: JPG, PNG (Maks. 2MB)</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-3">
                        <button type="submit" class="btn py-2" style="background-color: #1a56a7; color: white;">
                            <i class="bi bi-save me-2"></i>Simpan Perubahan
                        </button>
                        <a href="dashboard.php" class="btn btn-outline-secondary py-2">
                            <i class="bi bi-arrow-left me-2"></i>Kembali ke Dashboard
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footeruser.php'; ?>