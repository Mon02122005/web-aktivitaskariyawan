<?php
$page_title = isset($page_title) ? $page_title : 'Sistem Log Aktivitas Karyawan';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        :root {
            --primary-color: <?= $pengaturan['warna_tema'] ?? '#1a56a7' ?>;
            --primary-hover: <?= $pengaturan['warna_tema_hover'] ?? '#1a56a7' ?>;
            --text-light: #f8f9fa;
            --text-dark: #212529;
            --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.1);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            padding-top: 70px;
        }

        .navbar {
            box-shadow: var(--shadow-md);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover));
            transition: var(--transition);
            padding: 0.75rem 0;
        }

        .navbar-brand {
            font-weight: 600;
            display: flex;
            align-items: center;
        }

        .navbar-brand img {
            transition: var(--transition);
        }

        .navbar-brand:hover img {
            transform: rotate(-5deg) scale(1.05);
        }

        .nav-link {
            font-weight: 500;
            padding: 0.5rem 1rem;
            margin: 0 0.15rem;
            border-radius: 0.5rem;
            transition: var(--transition);
            display: flex;
            align-items: center;
        }

        .nav-link i {
            margin-right: 0.5rem;
            font-size: 1.1rem;
        }

        .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }

        .dropdown-menu {
            border: none;
            box-shadow: var(--shadow-md);
            border-radius: 0.5rem;
            padding: 0.5rem;
        }

        .dropdown-item {
            border-radius: 0.25rem;
            padding: 0.5rem 1rem;
            transition: var(--transition);
        }

        .dropdown-item:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .profile-img {
            object-fit: cover;
            border: 2px solid rgba(255, 255, 255, 0.3);
            transition: var(--transition);
        }

        .dropdown-toggle:hover .profile-img {
            border-color: white;
            transform: scale(1.05);
        }

        .alert {
            border: none;
            box-shadow: var(--shadow-sm);
        }

        @media (max-width: 992px) {
            .navbar-collapse {
                padding: 1rem 0;
            }

            .nav-link {
                margin: 0.25rem 0;
                padding: 0.75rem 1rem;
            }

            .dropdown-menu {
                margin-left: 1rem;
                width: calc(100% - 2rem);
            }
        }
    </style>
</head>

<body>
    <?php if (is_logged_in()): ?>
        <nav class="navbar navbar-expand-lg navbar-dark fixed-top">
            <div class="container">
                <a class="navbar-brand animate__animated animate__fadeIn" href="<?= is_admin() ? '../admin/dashboard' : '../user/dashboard' ?>">
                    <img src="../assets/images/<?= $pengaturan['logo'] ?? 'logo.png' ?>" alt="Logo" height="50" class="d-inline-block align-top me-2">

                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">
                        <li class="nav-item animate__animated animate__fadeInDown animate__fast">
                            <a class="nav-link" href="<?= is_admin() ? '../admin/dashboard' : '../user/dashboard' ?>">
                                <i class="bi bi-speedometer2"></i>
                                <span>Dashboard</span>
                            </a>
                        </li>
                        <?php if (is_admin()): ?>
                            <li class="nav-item animate__animated animate__fadeInDown animate__fast" style="animation-delay: 0.1s">
                                <a class="nav-link" href="../admin/manajemen_user">
                                    <i class="bi bi-people"></i>
                                    <span>Manajemen User</span>
                                </a>
                            </li>
                            <li class="nav-item animate__animated animate__fadeInDown animate__fast" style="animation-delay: 0.2s">
                                <a class="nav-link" href="../admin/validasi_log">
                                    <i class="bi bi-check-circle"></i>
                                    <span>Validasi Log</span>
                                </a>
                            </li>
                            <li class="nav-item animate__animated animate__fadeInDown animate__fast" style="animation-delay: 0.3s">
                                <a class="nav-link" href="../admin/rekap">
                                    <i class="bi bi-file-earmark-text"></i>
                                    <span>Rekap</span>
                                </a>
                            </li>
                            <li class="nav-item animate__animated animate__fadeInDown animate__fast" style="animation-delay: 0.4s">
                                <a class="nav-link" href="../admin/divisi">
                                    <i class="bi bi-diagram-3"></i>
                                    <span>Divisi</span>
                                </a>
                            </li>
                            <li class="nav-item animate__animated animate__fadeInDown animate__fast" style="animation-delay: 0.4s">
                                <a class="nav-link" href="../admin/pengaturan">
                                    <i class="bi bi-gear"></i>
                                    <span>Pengaturan</span>
                                </a>
                            </li>
                        <?php else: ?>
                            <li class="nav-item animate__animated animate__fadeInDown animate__fast" style="animation-delay: 0.1s">
                                <a class="nav-link" href="../user/isi_log">
                                    <i class="bi bi-plus-circle"></i>
                                    <span>Isi Log</span>
                                </a>
                            </li>
                            <li class="nav-item animate__animated animate__fadeInDown animate__fast" style="animation-delay: 0.2s">
                                <a class="nav-link" href="../user/riwayat">
                                    <i class="bi bi-clock-history"></i>
                                    <span>Riwayat</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <ul class="navbar-nav ms-auto">
                        <!-- Item Notifikasi untuk user -->
                        <?php if (!is_admin()): ?>
                            <li class="nav-item animate__animated animate__fadeIn">
                                <a class="nav-link position-relative" href="../user/notifikasi">
                                    <i class="bi bi-bell"></i>
                                    <span class="d-none d-lg-inline">Notifikasi</span>
                                    <?php if (has_unread_notifications()): ?>
                                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                            <?= count_unread_notifications() ?>
                                            <span class="visually-hidden">unread notifications</span>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endif; ?>

                        <!-- Item Profil User (Dropdown) -->
                        <li class="nav-item dropdown animate__animated animate__fadeIn">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <img src="../assets/uploads/profiles/<?= htmlspecialchars($current_user['foto_profil'] ?? 'default.jpg') ?>" alt="Profil" class="rounded-circle profile-img me-2" width="32" height="32">
                                <span class="d-none d-lg-inline"><?= htmlspecialchars($current_user['nama_lengkap']) ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="<?= is_admin() ? '../admin/profil' : '../user/profil' ?>">
                                        <i class="bi bi-person me-2"></i>
                                        <span>Profil</span>
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center" href="../logout">
                                        <i class="bi bi-box-arrow-right me-2"></i>
                                        <span>Logout</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    <?php endif; ?>

    <main class="container my-4">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show animate__animated animate__fadeInDown" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <div><?= $_SESSION['success'] ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show animate__animated animate__fadeInDown" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <div><?= $_SESSION['error'] ?></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>