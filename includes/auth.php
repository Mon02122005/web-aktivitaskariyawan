<?php
session_start();
require_once __DIR__ . '/functions.php';

if (!is_logged_in() && basename($_SERVER['PHP_SELF']) != 'login.php') {
    redirect('login.php');
}

if (is_logged_in()) {
    $current_user = get_user_by_id($_SESSION['user_id']);
    $pengaturan = get_pengaturan();
}
