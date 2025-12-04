<?php
require_once 'includes/auth.php';

if (is_logged_in()) {
    redirect(is_admin() ? 'admin/dashboard.php' : 'user/dashboard.php');
} else {
    redirect('login.php');
}
