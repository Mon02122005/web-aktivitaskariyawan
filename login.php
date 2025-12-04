<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

// Proteksi tambahan untuk session
if (!session_id()) {
    session_start([
        'cookie_lifetime' => 86400,
        'cookie_secure' => true,
        'cookie_httponly' => true,
        'use_strict_mode' => true
    ]);
}
if (is_logged_in()) {
    redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');
}

// Cek admin dengan prepared statement
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
$stmt->execute();
$admin_exists = $stmt->fetch()['count'] > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle Login dengan proteksi tambahan
    if (isset($_POST['login'])) {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        // Validasi input
        if (empty($username) || empty($password)) {
            $_SESSION['error'] = 'Username dan password wajib diisi';
            redirect('login.php');
        }

        // Gunakan prepared statement untuk mencegah SQL Injection
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // Regenerasi session ID untuk mencegah fixation
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = htmlspecialchars($user['username'], ENT_QUOTES);
            $_SESSION['role'] = htmlspecialchars($user['role'], ENT_QUOTES);
            $_SESSION['nama_lengkap'] = htmlspecialchars($user['nama_lengkap'], ENT_QUOTES);

            redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');
        } else {
            $_SESSION['error'] = 'Username atau password salah';
            redirect('login.php');
        }
    }

    // Handle Signup dengan validasi lebih ketat
    if (isset($_POST['signup'])) {
        $data = [
            'username' => trim($_POST['username'] ?? ''),
            'password' => $_POST['password'] ?? '',
            'nama_lengkap' => trim($_POST['nama_lengkap'] ?? ''),
            'email' => filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL),
            'divisi' => trim($_POST['divisi'] ?? ''),
            'jabatan' => trim($_POST['jabatan'] ?? ''),
            'role' => $admin_exists ? 'user' : 'admin'
        ];

        // Validasi data lebih ketat
        $errors = [];

        // Validasi username (hanya alfanumerik dan underscore)
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
            $errors[] = 'Username hanya boleh mengandung huruf, angka dan underscore';
        }

        // Validasi password strength
        if (strlen($data['password']) < 8) {
            $errors[] = 'Password minimal 8 karakter';
        }

        // Validasi email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format email tidak valid';
        }

        // Cek field wajib
        $required_fields = ['username', 'password', 'nama_lengkap', 'email', 'divisi', 'jabatan'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                $errors[] = 'Semua field wajib diisi';
                break;
            }
        }

        if (!empty($errors)) {
            $_SESSION['error'] = implode('<br>', $errors);
            redirect('login.php?action=signup');
        }

        // Hash password dengan cost yang lebih tinggi
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);

        // Handle upload foto profil dengan validasi
        $foto_profil = 'default.jpg';
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB

            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($file_info, $_FILES['foto_profil']['tmp_name']);
            finfo_close($file_info);

            if (!in_array($mime_type, $allowed_types)) {
                $_SESSION['error'] = 'Hanya file JPEG, PNG atau GIF yang diizinkan';
                redirect('login.php?action=signup');
            }

            if ($_FILES['foto_profil']['size'] > $max_size) {
                $_SESSION['error'] = 'Ukuran file maksimal 2MB';
                redirect('login.php?action=signup');
            }

            $ext = pathinfo($_FILES['foto_profil']['name'], PATHINFO_EXTENSION);
            $foto_profil = uniqid('profile_', true) . '.' . strtolower($ext);
            $upload_dir = 'assets/uploads/profiles/';

            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            // Pindahkan file dengan nama acak
            $destination = $upload_dir . $foto_profil;
            if (!move_uploaded_file($_FILES['foto_profil']['tmp_name'], $destination)) {
                $_SESSION['error'] = 'Gagal mengupload foto profil';
                redirect('login.php?action=signup');
            }
        }
        $data['foto_profil'] = $foto_profil;

        try {
            $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, email, divisi, jabatan, foto_profil, role) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['username'],
                $data['password'],
                $data['nama_lengkap'],
                $data['email'],
                $data['divisi'],
                $data['jabatan'],
                $data['foto_profil'],
                $data['role']
            ]);

            $_SESSION['success'] = 'Registrasi berhasil! ' . (!$admin_exists ? 'Anda terdaftar sebagai admin pertama.' : '');
            redirect('login.php');
        } catch (PDOException $e) {
            $error_msg = 'Registrasi gagal: ';
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $error_msg .= 'Username atau email sudah digunakan';
            } else {
                $error_msg .= 'Terjadi kesalahan sistem';
            }
            $_SESSION['error'] = $error_msg;
            redirect('login.php?action=signup');
        }
    }
}

$page_title = isset($_GET['action']) && $_GET['action'] === 'signup' ? 'Signup' : 'Login';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> | Sistem Kami</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
</head>

<body>
    <div class="container">
        <div class="auth-container">
            <?php if (isset($_GET['action']) && $_GET['action'] === 'signup'): ?>
                <!-- Signup Form Modern -->
                <div class="auth-card card mb-4">
                    <div class="auth-header">
                        <img src="assets/images/<?= get_pengaturan()['logo'] ?? 'logo.png' ?>" alt="Logo" class="logo">
                        <h3>Buat Akun Baru</h3>
                        <p>Bergabung dengan sistem kami</p>
                    </div>
                    <div class="auth-body">
                        <?php if (!$admin_exists): ?>
                            <div class="alert alert-primary mb-4">
                                <i class="fas fa-crown me-2"></i> Anda akan terdaftar sebagai <strong>Admin Pertama</strong>
                            </div>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show mb-4">
                                <?= $_SESSION['error'] ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data" novalidate>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="username" name="username" placeholder="Username" required>
                                        <label for="username">Username</label>
                                        <small class="text-muted">Huruf, angka atau underscore</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating password-container">
                                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                                        <label for="password">Password</label>
                                        <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                                        <small class="text-muted">Minimal 8 karakter</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" placeholder="Nama Lengkap" required>
                                <label for="nama_lengkap">Nama Lengkap</label>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="email" name="email" placeholder="Email" required>
                                <label for="email">Email</label>
                            </div>
                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <select class="form-select" id="divisi" name="divisi" required>
                                            <option value="">Pilih Divisi</option>
                                            <?php
                                            // Ambil data divisi dari database
                                            $stmt = $pdo->query("SELECT * FROM divisi ORDER BY nama_divisi");
                                            while ($divisi = $stmt->fetch(PDO::FETCH_ASSOC)):
                                            ?>
                                                <option value="<?= htmlspecialchars($divisi['nama_divisi']) ?>">
                                                    <?= htmlspecialchars($divisi['nama_divisi']) ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <label for="divisi">Divisi</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating">
                                        <input type="text" class="form-control" id="jabatan" name="jabatan" placeholder="Jabatan" required>
                                        <label for="jabatan">Jabatan</label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="foto_profil" class="form-label">Foto Profil</label>
                                <input type="file" class="form-control" id="foto_profil" name="foto_profil" accept="image/*">
                                <small class="text-muted">Maksimal 2MB (JPEG, PNG, GIF)</small>
                            </div>

                            <div class="d-grid gap-2 mb-3">
                                <button type="submit" name="signup" class="btn btn-primary py-3">
                                    <i class="fas fa-user-plus me-2"></i>
                                    <?= !$admin_exists ? 'Daftar Sebagai Admin' : 'Buat Akun' ?>
                                </button>
                            </div>

                            <div class="text-center">
                                <a href="login.php" class="text-decoration-none">
                                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Login
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

            <?php else: ?>
                <!-- Login Form Modern -->
                <div class="auth-card card mb-4">
                    <div class="auth-header">
                        <img src="assets/images/<?= get_pengaturan()['logo'] ?? 'logo.png' ?>" alt="Logo" class="logo">
                        <h3>Selamat Datang Kembali</h3>
                        <p>Silakan login untuk melanjutkan</p>
                    </div>
                    <div class="auth-body">
                        <?php if (isset($_SESSION['success'])): ?>
                            <div class="alert alert-success alert-dismissible fade show mb-4">
                                <?= $_SESSION['success'] ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['success']); ?>
                        <?php endif; ?>

                        <?php if (isset($_SESSION['error'])): ?>
                            <div class="alert alert-danger alert-dismissible fade show mb-4">
                                <?= $_SESSION['error'] ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <?php unset($_SESSION['error']); ?>
                        <?php endif; ?>

                        <form method="POST" novalidate>
                            <div class="form-floating mb-3">
                                <input type="text" class="form-control" id="username" name="username" placeholder="Username" required autofocus>
                                <label for="username">Username</label>
                            </div>

                            <div class="form-floating mb-3 password-container">
                                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                                <label for="password">Password</label>
                                <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                            </div>

                            <div class="d-grid gap-2 mb-3">
                                <button type="submit" name="login" class="btn btn-primary py-3">
                                    <i class="fas fa-sign-in-alt me-2"></i>Login
                                </button>
                            </div>

                            <div class="divider">ATAU</div>

                            <div class="d-grid gap-2">
                                <?php if ($admin_exists): ?>
                                    <a href="login.php?action=signup" class="btn btn-outline-primary py-3">
                                        <i class="fas fa-user-plus me-2"></i>Buat Akun Baru
                                    </a>
                                <?php else: ?>
                                    <a href="login.php?action=signup" class="btn btn-outline-primary py-3">
                                        <i class="fas fa-user-shield me-2"></i>Registrasi Admin Pertama
                                    </a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this;

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Jika ada form signup, tambahkan event listener untuk password di sana juga
        if (document.getElementById('toggleSignupPassword')) {
            document.getElementById('toggleSignupPassword').addEventListener('click', function() {
                const passwordInput = document.getElementById('signupPassword');
                const icon = this;

                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        }
    </script>
</body>

</html>