<?php
require_once __DIR__ . '/../config/database.php';

function redirect($url)
{
    header("Location: $url");
    exit();
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function is_admin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function get_pengaturan()
{
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM pengaturan LIMIT 1");
    return $stmt->fetch();
}

function upload_file($file, $target_dir)
{
    $target_file = $target_dir . basename($file["name"]);
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Generate unique filename
    $new_filename = uniqid() . '.' . $imageFileType;
    $target_file = $target_dir . $new_filename;

    // Check file size (max 5MB)
    if ($file["size"] > 5000000) {
        return ['error' => 'File terlalu besar. Maksimal 5MB'];
    }

    // Allow certain file formats
    $allowed_types = ['jpg', 'png', 'jpeg', 'gif', 'pdf', 'doc', 'docx'];
    if (!in_array($imageFileType, $allowed_types)) {
        return ['error' => 'Hanya file JPG, JPEG, PNG, GIF, PDF, DOC, DOCX yang diperbolehkan'];
    }

    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ['success' => $new_filename];
    } else {
        return ['error' => 'Terjadi kesalahan saat mengupload file'];
    }
}

function get_user_by_id($id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function get_aktivitas_user($user_id, $filter = [], $offset = 0, $limit = null)
{
    global $pdo;

    $sql = "SELECT * FROM aktivitas WHERE user_id = :user_id";
    $params = ['user_id' => $user_id];

    if (!empty($filter['tanggal_dari']) && !empty($filter['tanggal_sampai'])) {
        $sql .= " AND tanggal BETWEEN :tanggal_dari AND :tanggal_sampai";
        $params['tanggal_dari'] = $filter['tanggal_dari'];
        $params['tanggal_sampai'] = $filter['tanggal_sampai'];
    }

    if (!empty($filter['status'])) {
        $sql .= " AND status = :status";
        $params['status'] = $filter['status'];
    }

    $sql .= " ORDER BY tanggal DESC, waktu_mulai DESC";

    if ($limit !== null) {
        $sql .= " LIMIT :offset, :limit";
        $params['offset'] = (int)$offset;
        $params['limit'] = (int)$limit;
    }

    // Tambahkan LIMIT jika ada parameter limit di bagian dashboard user
    if (!empty($filter['limit'])) {
        $sql .= " LIMIT :filter_limit";
        $params['filter_limit'] = (int)$filter['limit'];
    }

    $stmt = $pdo->prepare($sql);

    // Bind parameters
    foreach ($params as $key => $value) {
        $paramType = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
        $stmt->bindValue(':' . $key, $value, $paramType);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function count_aktivitas_by_status($user_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT status, COUNT(*) as total FROM aktivitas WHERE user_id = ? GROUP BY status");
    $stmt->execute([$user_id]);
    $result = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $defaults = ['menunggu' => 0, 'disetujui' => 0, 'ditolak' => 0, 'perlu_revisi' => 0];
    return array_merge($defaults, $result);
}

function get_all_users()
{
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM users ORDER BY nama_lengkap");
    return $stmt->fetchAll();
}

function get_all_aktivitas($filter = [], $offset = 0, $limit = null)
{
    global $pdo;

    $sql = "SELECT a.*, u.nama_lengkap, u.divisi FROM aktivitas a JOIN users u ON a.user_id = u.id";
    $params = [];
    $paramTypes = [];

    // Atur filter tanggal default jika tidak disediakan
    if (empty($filter['tanggal_dari']) && empty($filter['tanggal_sampai'])) {
        $filter['tanggal_dari'] = date('Y-m-01');
        $filter['tanggal_sampai'] = date('Y-m-t');
    }

    // Tanggal dari
    if (!empty($filter['tanggal_dari'])) {
        $sql .= " WHERE a.tanggal >= ?";
        $params[] = $filter['tanggal_dari'];
        $paramTypes[] = PDO::PARAM_STR;
    }

    // Tanggal sampai
    if (!empty($filter['tanggal_sampai'])) {
        $sql .= (strpos($sql, 'WHERE') !== false ? " AND" : " WHERE") . " a.tanggal <= ?";
        $params[] = $filter['tanggal_sampai'];
        $paramTypes[] = PDO::PARAM_STR;
    }

    // Status
    if (!empty($filter['status'])) {
        $sql .= (strpos($sql, 'WHERE') !== false ? " AND" : " WHERE") . " a.status = ?";
        $params[] = $filter['status'];
        $paramTypes[] = PDO::PARAM_STR;
    }

    // Divisi
    if (!empty($filter['divisi'])) {
        $sql .= (strpos($sql, 'WHERE') !== false ? " AND" : " WHERE") . " u.divisi = ?";
        $params[] = $filter['divisi'];
        $paramTypes[] = PDO::PARAM_STR;
    }

    // User ID
    if (!empty($filter['user_id'])) {
        $sql .= (strpos($sql, 'WHERE') !== false ? " AND" : " WHERE") . " a.user_id = ?";
        $params[] = $filter['user_id'];
        $paramTypes[] = PDO::PARAM_INT;
    }

    $sql .= " ORDER BY a.tanggal DESC, a.waktu_mulai DESC";

    // Tambahkan LIMIT jika disediakan
    if ($limit !== null) {
        $sql .= " LIMIT ?, ?";
        $params[] = (int)$offset;
        $paramTypes[] = PDO::PARAM_INT;
        $params[] = (int)$limit;
        $paramTypes[] = PDO::PARAM_INT;
    }

    // Tambahkan LIMIT jika ada parameter limit di bagain dashboard admin
    if (!empty($filter['limit'])) {
        $sql .= " LIMIT ?";
        $params[] = (int)$filter['limit'];
    }
    $stmt = $pdo->prepare($sql);

    // Bind parameter dengan tipe yang sesuai
    foreach ($params as $i => $param) {
        $stmt->bindValue($i + 1, $param, $paramTypes[$i] ?? PDO::PARAM_STR);
    }

    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function get_statistik_aktivitas()
{
    global $pdo;

    $statistik = [];

    // Total aktivitas per divisi
    $stmt = $pdo->query("SELECT u.divisi, COUNT(*) as total FROM aktivitas a JOIN users u ON a.user_id = u.id GROUP BY u.divisi");
    $statistik['per_divisi'] = $stmt->fetchAll();

    // Total aktivitas per status
    $stmt = $pdo->query("SELECT status, COUNT(*) as total FROM aktivitas GROUP BY status");
    $statistik['per_status'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    // User paling aktif
    $stmt = $pdo->query("SELECT u.nama_lengkap, COUNT(a.id) as total FROM users u LEFT JOIN aktivitas a ON u.id = a.user_id GROUP BY u.id ORDER BY total DESC LIMIT 5");
    $statistik['user_aktif'] = $stmt->fetchAll();

    // User yang belum mengisi hari ini
    $today = date('Y-m-d');
    $stmt = $pdo->query("SELECT u.id, u.nama_lengkap, u.divisi FROM users u WHERE u.role = 'user' AND u.id NOT IN (SELECT DISTINCT user_id FROM aktivitas WHERE tanggal = '$today')");
    $statistik['belum_mengisi'] = $stmt->fetchAll();

    return $statistik;
}

function get_users_with_pagination($offset, $rows_per_page)
{
    global $pdo;

    $stmt = $pdo->prepare("SELECT * FROM users ORDER BY id DESC LIMIT :offset, :rows_per_page");
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':rows_per_page', $rows_per_page, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// Fungsi untuk mengirim notifikasi
function send_notification($user_id, $message, $link = null)
{
    global $pdo;

    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, link, is_read, created_at) 
                          VALUES (?, ?, ?, 0, NOW())");
    return $stmt->execute([$user_id, $message, $link]);
}

// Fungsi untuk mengecek notifikasi belum dibaca
function has_unread_notifications()
{
    global $pdo, $current_user;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications 
                          WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$current_user['id']]);
    return $stmt->fetchColumn() > 0;
}

// Fungsi untuk menghitung notifikasi belum dibaca
function count_unread_notifications()
{
    global $pdo, $current_user;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications 
                          WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$current_user['id']]);
    return $stmt->fetchColumn();
}

function waktu_lalu($datetime)
{
    $now = new DateTime('now', new DateTimeZone('Asia/Makassar'));

    try {
        $ago = new DateTime($datetime, new DateTimeZone('Asia/Makassar'));
    } catch (Exception $e) {
        // Fallback jika format datetime tidak valid
        $ago = new DateTime('now', new DateTimeZone('Asia/Makassar'));
    }

    $diff = $now->diff($ago);

    // Jika kurang dari 1 menit
    if ($diff->i == 0 && $diff->h == 0 && $diff->d == 0 && $diff->m == 0 && $diff->y == 0) {
        return 'baru saja';
    }

    // Buat daftar satuan waktu
    $units = [
        'y' => 'tahun',
        'm' => 'bulan',
        'd' => 'hari',
        'h' => 'jam',
        'i' => 'menit'
    ];

    foreach ($units as $key => $unit) {
        if ($diff->$key > 0) {
            return $diff->$key . ' ' . $unit . ' yang lalu';
        }
    }

    return 'baru saja';
}
