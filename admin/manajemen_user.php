<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../../login.php');
}

$error = '';
$success = '';

// Konfigurasi pagination
$rows_per_page = 5; // Default rows per page
if (isset($_GET['rows'])) {
    $rows_per_page = (int)$_GET['rows'];
    // Batasi pilihan rows per page untuk keamanan
    $allowed_rows = [5, 10, 15, 20];
    if (!in_array($rows_per_page, $allowed_rows)) {
        $rows_per_page = 5;
    }
}

// Hitung total users
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'")->fetchColumn();
$total_pages = ceil($total_users / $rows_per_page);

// Dapatkan halaman saat ini
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($current_page < 1) {
    $current_page = 1;
} elseif ($current_page > $total_pages && $total_pages > 0) {
    $current_page = $total_pages;
}

// Hitung offset untuk query
$offset = ($current_page - 1) * $rows_per_page;

// Tambah/Edit User
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? 0;
    $username = $_POST['username'] ?? '';
    $nama_lengkap = $_POST['nama_lengkap'] ?? '';
    $email = $_POST['email'] ?? '';
    $divisi = $_POST['divisi'] ?? '';
    $jabatan = $_POST['jabatan'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // Validasi
    if (empty($username) || empty($nama_lengkap) || empty($email) || empty($divisi) || empty($jabatan)) {
        $error = 'Semua field wajib diisi kecuali password';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid';
    } elseif (!empty($password) && $password !== $password_confirm) {
        $error = 'Konfirmasi password tidak cocok';
    } else {
        try {
            global $pdo;

            if ($id > 0) {
                // Edit user
                if (empty($password)) {
                    $stmt = $pdo->prepare("UPDATE users 
                                          SET username = ?, nama_lengkap = ?, email = ?, 
                                              divisi = ?, jabatan = ?, role = ?
                                          WHERE id = ?");
                    $stmt->execute([
                        $username,
                        $nama_lengkap,
                        $email,
                        $divisi,
                        $jabatan,
                        $role,
                        $id
                    ]);
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users 
                                          SET username = ?, nama_lengkap = ?, email = ?, 
                                              divisi = ?, jabatan = ?, role = ?, password = ?
                                          WHERE id = ?");
                    $stmt->execute([
                        $username,
                        $nama_lengkap,
                        $email,
                        $divisi,
                        $jabatan,
                        $role,
                        $hashed_password,
                        $id
                    ]);
                }

                $success = 'User berhasil diperbarui';
            } else {
                // Tambah user baru
                if (empty($password)) {
                    $error = 'Password wajib diisi untuk user baru';
                } else {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, email, divisi, jabatan, role) 
                                          VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $username,
                        $hashed_password,
                        $nama_lengkap,
                        $email,
                        $divisi,
                        $jabatan,
                        $role
                    ]);

                    $success = 'User baru berhasil ditambahkan';
                }
            }

            if ($success) {
                $_SESSION['success'] = $success;
                redirect('manajemen_user.php');
            }
        } catch (PDOException $e) {
            // Cek jika error karena duplikat username atau email
            if ($e->errorInfo[1] === 1062) {
                $error = strpos($e->getMessage(), 'username') ? 'Username sudah digunakan' : 'Email sudah digunakan';
            } else {
                $error = 'Terjadi kesalahan: ' . $e->getMessage();
            }
        }
    }
}

// Hapus User
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    // Cek apakah user yang dihapus bukan admin
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if ($user && $user['role'] !== 'admin') {
        try {
            // Hapus foto profil jika bukan default
            $stmt = $pdo->prepare("SELECT foto_profil FROM users WHERE id = ?");
            $stmt->execute([$id]);
            $foto_profil = $stmt->fetchColumn();

            if ($foto_profil !== 'default.jpg') {
                $file_path = "../assets/images/profil/$foto_profil";
                if (file_exists($file_path)) {
                    unlink($file_path);
                }
            }

            // Hapus user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);

            $_SESSION['success'] = 'User berhasil dihapus';
            redirect('manajemen_user.php');
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan: ' . $e->getMessage();
        }
    } else {
        $error = 'Tidak dapat menghapus admin';
    }
}

// Ambil data user untuk edit
$user_to_edit = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $user_to_edit = get_user_by_id($id);

    if (!$user_to_edit || $user_to_edit['role'] === 'admin' && $user_to_edit['id'] !== $_SESSION['user_id']) {
        redirect('manajemen_user.php');
    }
}

// Ambil semua user
$users = get_all_users();

// Ambil data user dengan pagination
$users = get_users_with_pagination($offset, $rows_per_page);

$page_title = 'Manajemen User';
include_once '../includes/header.php';
?>

<!-- CSS Modern -->
<link rel="stylesheet" href="../assets/css/manajemen_user.css">

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-1">Manajemen Pengguna</h2>
            <p class="text-muted">Kelola data pengguna sistem</p>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card card-modern">
                <div class="card-header card-header-modern d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="bi bi-people me-2"></i>Daftar Pengguna</h4>
                    <button class="btn btn-light btn-modern" data-bs-toggle="modal" data-bs-target="#tambahUserModal">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Pengguna
                    </button>
                </div>

                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-modern"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <!-- Row Selection dan Pagination Info -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 gap-md-0 mb-3">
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
                            <span class="text-muted text-nowrap">
                                Menampilkan <?= ($offset + 1) ?>-<?= min($offset + $rows_per_page, $total_users) ?> dari <?= $total_users ?> pengguna
                            </span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Nama Lengkap</th>
                                    <th>Email</th>
                                    <th>Divisi</th>
                                    <th>Jabatan</th>
                                    <th>Role</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($user['username']) ?></td>
                                        <td><?= htmlspecialchars($user['nama_lengkap']) ?></td>
                                        <td><?= htmlspecialchars($user['email']) ?></td>
                                        <td><?= htmlspecialchars($user['divisi']) ?></td>
                                        <td><?= htmlspecialchars($user['jabatan']) ?></td>
                                        <td>
                                            <span class="badge badge-modern <?= $user['role'] === 'admin' ? 'bg-danger' : 'bg-primary' ?>">
                                                <?= ucfirst($user['role']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="?edit=<?= $user['id'] ?>" class="btn btn-warning btn-modern" title="Edit">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <?php if ($user['role'] !== 'admin' || $user['id'] === $_SESSION['user_id']): ?>
                                                    <a href="?hapus=<?= $user['id'] ?>" class="btn btn-danger btn-modern" title="Hapus" onclick="return confirm('Yakin ingin menghapus user ini?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>


                    <!-- Modal Tambah/Edit User -->
                    <div class="modal fade" id="tambahUserModal" tabindex="-1" aria-labelledby="tambahUserModalLabel" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header modal-header-modern">
                                    <h5 class="modal-title" id="tambahUserModalLabel">
                                        <?= $user_to_edit ? 'Edit Pengguna' : 'Tambah Pengguna Baru' ?>
                                    </h5>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                </div>

                                <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="id" value="<?= $user_to_edit ? $user_to_edit['id'] : 0 ?>">

                                        <div class="mb-3">
                                            <label for="username" class="form-label">Username</label>
                                            <input type="text" class="form-control form-control-modern" id="username" name="username"
                                                value="<?= htmlspecialchars($user_to_edit ? $user_to_edit['username'] : '') ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                                            <input type="text" class="form-control form-control-modern" id="nama_lengkap" name="nama_lengkap"
                                                value="<?= htmlspecialchars($user_to_edit ? $user_to_edit['nama_lengkap'] : '') ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="email" class="form-label">Email</label>
                                            <input type="email" class="form-control form-control-modern" id="email" name="email"
                                                value="<?= htmlspecialchars($user_to_edit ? $user_to_edit['email'] : '') ?>" required>
                                        </div>

                                        <div class="row mb-3">
                                            <div class="row mb-3">
                                                <div class="col-md-6">
                                                    <label for="divisi" class="form-label">Divisi</label>
                                                    <select class="form-select form-control-modern" id="divisi" name="divisi" required>
                                                        <option value="">Pilih Divisi</option>
                                                        <?php
                                                        $stmt = $pdo->query("SELECT * FROM divisi ORDER BY nama_divisi");
                                                        while ($divisi = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
                                                            <option value="<?= htmlspecialchars($divisi['nama_divisi']) ?>"
                                                                <?= $user_to_edit && $user_to_edit['divisi'] === $divisi['nama_divisi'] ? 'selected' : '' ?>>
                                                                <?= htmlspecialchars($divisi['nama_divisi']) ?>
                                                            </option>
                                                        <?php endwhile; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="jabatan" class="form-label">Jabatan</label>
                                                    <input type="text" class="form-control form-control-modern" id="jabatan" name="jabatan"
                                                        value="<?= htmlspecialchars($user_to_edit ? $user_to_edit['jabatan'] : '') ?>" required>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="role" class="form-label">Role</label>
                                            <select class="form-select form-control-modern" id="role" name="role" <?= $user_to_edit && $user_to_edit['id'] === $_SESSION['user_id'] ? 'disabled' : '' ?>>
                                                <option value="user" <?= $user_to_edit && $user_to_edit['role'] === 'user' ? 'selected' : '' ?>>User</option>
                                                <option value="admin" <?= $user_to_edit && $user_to_edit['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                            </select>
                                            <?php if ($user_to_edit && $user_to_edit['id'] === $_SESSION['user_id']): ?>
                                                <input type="hidden" name="role" value="admin">
                                            <?php endif; ?>
                                        </div>

                                        <div class="mb-3">
                                            <label for="password" class="form-label">Password <?= $user_to_edit ? '(Kosongkan jika tidak ingin mengubah)' : '' ?></label>
                                            <input type="password" class="form-control form-control-modern" id="password" name="password" <?= !$user_to_edit ? 'required' : '' ?>>
                                        </div>

                                        <div class="mb-3">
                                            <label for="password_confirm" class="form-label">Konfirmasi Password</label>
                                            <input type="password" class="form-control form-control-modern" id="password_confirm" name="password_confirm" <?= !$user_to_edit ? 'required' : '' ?>>
                                        </div>
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-primary-modern btn-modern">Simpan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center mt-4">
                                <!-- Previous Button -->
                                <li class="page-item <?= $current_page == 1 ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $current_page - 1 ?>&rows=<?= $rows_per_page ?>" aria-label="Previous">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>

                                <!-- Page Numbers -->
                                <?php
                                $start_page = max(1, $current_page - 2);
                                $end_page = min($total_pages, $current_page + 2);

                                if ($start_page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="?page=1&rows=' . $rows_per_page . '">1</a></li>';
                                    if ($start_page > 2) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                }

                                for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <li class="page-item <?= $i == $current_page ? 'active' : '' ?>">
                                        <a class="page-link" href="?page=<?= $i ?>&rows=<?= $rows_per_page ?>"><?= $i ?></a>
                                    </li>
                                <?php endfor;

                                if ($end_page < $total_pages) {
                                    if ($end_page < $total_pages - 1) {
                                        echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                                    }
                                    echo '<li class="page-item"><a class="page-link" href="?page=' . $total_pages . '&rows=' . $rows_per_page . '">' . $total_pages . '</a></li>';
                                }
                                ?>

                                <!-- Next Button -->
                                <li class="page-item <?= $current_page == $total_pages ? 'disabled' : '' ?>">
                                    <a class="page-link" href="?page=<?= $current_page + 1 ?>&rows=<?= $rows_per_page ?>" aria-label="Next">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($user_to_edit): ?>
            // Buka modal edit jika ada parameter edit
            const modal = new bootstrap.Modal(document.getElementById('tambahUserModal'));
            modal.show();
        <?php endif; ?>
    });
</script>

<?php include_once '../includes/footer.php'; ?>