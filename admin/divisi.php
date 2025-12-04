<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || !is_admin()) {
    redirect('../../login.php');
}

// Buat tabel divisi jika belum ada
$pdo->exec("CREATE TABLE IF NOT EXISTS divisi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_divisi VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Fungsi untuk mendapatkan semua divisi
function get_all_divisi()
{
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM divisi ORDER BY nama_divisi");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fungsi untuk menambah/edit divisi
function simpan_divisi($id, $nama_divisi)
{
    global $pdo;
    try {
        if ($id > 0) {
            $stmt = $pdo->prepare("UPDATE divisi SET nama_divisi = ? WHERE id = ?");
            $stmt->execute([$nama_divisi, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO divisi (nama_divisi) VALUES (?)");
            $stmt->execute([$nama_divisi]);
        }
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

// Fungsi untuk menghapus divisi
function hapus_divisi($id)
{
    global $pdo;
    try {
        // Cek apakah ada user yang menggunakan divisi ini
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE divisi = (SELECT nama_divisi FROM divisi WHERE id = ?)");
        $stmt->execute([$id]);
        $count = $stmt->fetchColumn();

        if ($count > 0) {
            return false;
        }

        $stmt = $pdo->prepare("DELETE FROM divisi WHERE id = ?");
        $stmt->execute([$id]);
        return true;
    } catch (PDOException $e) {
        return false;
    }
}

$error = '';
$success = '';
$divisi_to_edit = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['simpan_divisi'])) {
        $id = $_POST['id'] ?? 0;
        $nama_divisi = trim($_POST['nama_divisi'] ?? '');

        if (empty($nama_divisi)) {
            $error = 'Nama divisi tidak boleh kosong';
        } elseif (simpan_divisi($id, $nama_divisi)) {
            $success = 'Divisi berhasil disimpan';
        } else {
            $error = 'Divisi sudah ada atau terjadi kesalahan';
        }
    }
}

// Handle delete request
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if (hapus_divisi($id)) {
        $success = 'Divisi berhasil dihapus';
    } else {
        $error = 'Divisi tidak bisa dihapus karena masih digunakan atau terjadi kesalahan';
    }
}

// Get divisi to edit
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM divisi WHERE id = ?");
    $stmt->execute([$id]);
    $divisi_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
}

$page_title = 'Manajemen Divisi';
include_once '../includes/header.php';
?>

<link rel="stylesheet" href="../assets/css/divisi.css">

<div class="container-fluid py-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-1">Manajemen Divisi</h2>
            <p class="text-muted">Kelola data divisi perusahaan</p>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card card-modern">
                <div class="card-header card-header-modern d-flex justify-content-between align-items-center">
                    <h4 class="mb-0"><i class="bi bi-diagram-3 me-2"></i>Daftar Divisi</h4>
                    <button class="btn btn-light btn-modern" data-bs-toggle="modal" data-bs-target="#tambahDivisiModal">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Divisi
                    </button>
                </div>

                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-modern"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success alert-modern"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-modern">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Divisi</th>
                                    <th>Tanggal Dibuat</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (get_all_divisi() as $index => $divisi): ?>
                                    <tr>
                                        <td><?= $index + 1 ?></td>
                                        <td><?= htmlspecialchars($divisi['nama_divisi']) ?></td>
                                        <td><?= date('d/m/Y H:i', strtotime($divisi['created_at'])) ?></td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="?edit=<?= $divisi['id'] ?>" class="btn btn-warning btn-modern" title="Edit">
                                                    <i class="bi bi-pencil-square"></i>
                                                </a>
                                                <a href="?hapus=<?= $divisi['id'] ?>" class="btn btn-danger btn-modern" title="Hapus"
                                                    onclick="return confirm('Yakin ingin menghapus divisi ini?')">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah/Edit Divisi -->
<div class="modal fade" id="tambahDivisiModal" tabindex="-1" aria-labelledby="tambahDivisiModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header modal-header-modern">
                <h5 class="modal-title" id="tambahDivisiModalLabel">
                    <?= $divisi_to_edit ? 'Edit Divisi' : 'Tambah Divisi Baru' ?>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" value="<?= $divisi_to_edit ? $divisi_to_edit['id'] : 0 ?>">

                    <div class="mb-3">
                        <label for="nama_divisi" class="form-label">Nama Divisi</label>
                        <input type="text" class="form-control form-control-modern" id="nama_divisi" name="nama_divisi"
                            value="<?= htmlspecialchars($divisi_to_edit ? $divisi_to_edit['nama_divisi'] : '') ?>" required>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-modern" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="simpan_divisi" class="btn btn-primary-modern btn-modern">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php if ($divisi_to_edit): ?>
            // Buka modal edit jika ada parameter edit
            const modal = new bootstrap.Modal(document.getElementById('tambahDivisiModal'));
            modal.show();
        <?php endif; ?>
    });
</script>

<?php include_once '../includes/footer.php'; ?>