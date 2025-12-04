<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in() || is_admin()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Cek apakah ID aktivitas valid
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect('riwayat.php');
}

$id = (int)$_GET['id'];

// Ambil data aktivitas untuk memastikan dokumen bisa dihapus
global $pdo;
$stmt = $pdo->prepare("SELECT * FROM aktivitas WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);
$aktivitas = $stmt->fetch();

if (!$aktivitas) {
    redirect('riwayat.php');
}

// Hanya bisa hapus yang statusnya menunggu atau perlu revisi
if (!in_array($aktivitas['status'], ['menunggu', 'perlu_revisi'])) {
    $_SESSION['error'] = 'Aktivitas ini tidak dapat dihapus';
    redirect('riwayat.php');
}

// Hapus dokumen jika ada
if ($aktivitas['dokumen_pendukung']) {
    $file_path = "../assets/uploads/" . $aktivitas['dokumen_pendukung'];
    if (file_exists($file_path)) {
        unlink($file_path);
    }
}

// Hapus dari database
$stmt = $pdo->prepare("DELETE FROM aktivitas WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $user_id]);

$_SESSION['success'] = 'Aktivitas berhasil dihapus';
redirect('riwayat.php');
