<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (!is_logged_in()) {
    redirect('../login.php');
}

// Set timezone WITA (Manado/Makassar)
date_default_timezone_set('Asia/Makassar');

// Cek apakah user sudah mengisi log hari ini
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM aktivitas WHERE user_id = ? AND tanggal = ?");
$stmt->execute([$current_user['id'], $today]);
$has_filled_log = $stmt->fetchColumn() > 0;

// Jika sudah mengisi log, hapus notifikasi pengingat
if ($has_filled_log) {
    $pdo->prepare("DELETE FROM notifications WHERE user_id = ? AND message LIKE '%mengisi aktivitas%'")->execute([$current_user['id']]);
}

// Tandai semua notifikasi sebagai dibaca
$pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$current_user['id']]);

// Ambil notifikasi yang tersisa
$stmt = $pdo->prepare("SELECT 
    id, 
    message, 
    link, 
    DATE_FORMAT(created_at, '%Y-%m-%d %H:%i:%s') as formatted_date
    FROM notifications 
    WHERE user_id = ? 
    ORDER BY created_at DESC");
$stmt->execute([$current_user['id']]);
$notifications = $stmt->fetchAll();

$page_title = 'Notifikasi';
include_once '../includes/header.php';
?>

<!-- CSS Modern -->
<link rel="stylesheet" href="../assets/css/notifikasi.css">

<div class="container py-5">
    <div class="notification-card">
        <div class="notification-header d-flex justify-content-between align-items-center">
            <div>
                <h2 class="mb-0"><i class="bi bi-bell-fill me-2"></i>Notifikasi</h2>
                <p class="mb-0 opacity-75">Daftar semua pemberitahuan Anda</p>
            </div>
            <span class="badge bg-white text-primary rounded-pill"><?= count($notifications) ?> baru</span>
        </div>

        <div class="bg-white notification-list">
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="bi bi-bell-slash"></i>
                    </div>
                    <h4>Tidak ada notifikasi</h4>
                    <p class="mb-0">Anda tidak memiliki pemberitahuan baru</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $notif): ?>
                    <a href="<?= htmlspecialchars($notif['link'] ?? '#') ?>" class="text-decoration-none">
                        <div class="notification-item">
                            <div class="notification-icon">
                                <i class="bi bi-info-circle"></i>
                            </div>
                            <div class="notification-content">
                                <p class="mb-1 text-dark"><?= htmlspecialchars($notif['message']) ?></p>
                            </div>
                            <div class="notification-time">
                                <?= waktu_lalu($notif['formatted_date']) ?>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>