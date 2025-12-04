</main>

<footer class="pt-5 pb-4" style="background-color: #1a56a7; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;">
    <div class="container">
        <div class="row g-4">
            <!-- Tentang Sistem -->
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center mb-3">
                    <img src="../assets/images/<?= $pengaturan['logo'] ?? 'logo.png' ?>" alt="Logo" height="50" class="me-2">
                    <h5 class="text-white mb-0 fw-semibold" style="font-size: 1.2rem;"><?= htmlspecialchars($pengaturan['nama_instansi'] ?? 'Sistem Log Aktivitas Karyawan') ?></h5>
                </div>
                <p class="text-white mb-3" style="opacity: 0.85; font-size: 0.9rem; line-height: 1.6;">
                    Sistem profesional untuk manajemen log aktivitas karyawan dengan fitur lengkap dan antarmuka yang intuitif.
                </p>
                <div class="social-icons">
                    <a href="#" class="text-white me-3" style="opacity: 0.8; transition: all 0.3s ease;">
                        <i class="bi bi-facebook" style="font-size: 1.2rem;"></i>
                    </a>
                    <a href="#" class="text-white me-3" style="opacity: 0.8; transition: all 0.3s ease;">
                        <i class="bi bi-linkedin" style="font-size: 1.2rem;"></i>
                    </a>
                    <a href="#" class="text-white" style="opacity: 0.8; transition: all 0.3s ease;">
                        <i class="bi bi-instagram" style="font-size: 1.2rem;"></i>
                    </a>
                </div>
            </div>

            <!-- Kontak -->
            <div class="col-lg-4 col-md-6">
                <h5 class="text-white fw-semibold mb-4" style="font-size: 1.2rem;">Kontak Kami</h5>
                <ul class="list-unstyled text-white" style="opacity: 0.85;">
                    <li class="mb-3 d-flex align-items-start">
                        <i class="bi bi-geo-alt-fill me-3 mt-1" style="font-size: 1rem;"></i>
                        <span style="line-height: 1.5; font-size: 0.9rem;"><?= htmlspecialchars($pengaturan['alamat_instansi'] ?? 'Koya, Kec. Tondano Sel., Kabupaten Minahasa, Sulawesi Utara') ?></span>
                    </li>
                    <li class="mb-3 d-flex align-items-center">
                        <i class="bi bi-telephone-fill me-3" style="font-size: 1rem;"></i>
                        <span style="font-size: 0.9rem;"><?= htmlspecialchars($pengaturan['telepon_instansi'] ?? '(0431) 321847') ?></span>
                    </li>
                    <li class="d-flex align-items-center">
                        <i class="bi bi-envelope-fill me-3" style="font-size: 1rem;"></i>
                        <span style="font-size: 0.9rem;"><?= htmlspecialchars($pengaturan['email_instansi'] ?? 'adminunima@unima.ac.id') ?></span>
                    </li>
                </ul>
            </div>

            <!-- Tautan Cepat -->
            <div class="col-lg-4 col-md-6">
                <h5 class="text-white fw-semibold mb-4" style="font-size: 1.2rem;">Tautan Cepat</h5>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <a href="<?= is_admin() ? '../admin/dashboard' : '../user/dashboard' ?>"
                            class="text-white text-decoration-none d-flex align-items-center py-1"
                            style="opacity: 0.85; font-size: 0.95rem; transition: all 0.3s ease;">
                            <i class="bi bi-arrow-right-short me-2" style="font-size: 1rem;"></i>
                            Dashboard
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../admin/manajemen_user"
                            class="text-white text-decoration-none d-flex align-items-center py-1"
                            style="opacity: 0.85; font-size: 0.95rem; transition: all 0.3s ease;">
                            <i class="bi bi-arrow-right-short me-2" style="font-size: 1rem;"></i>
                            Manajemen User
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../admin/validasi_log"
                            class="text-white text-decoration-none d-flex align-items-center py-1"
                            style="opacity: 0.85; font-size: 0.95rem; transition: all 0.3s ease;">
                            <i class="bi bi-arrow-right-short me-2" style="font-size: 1rem;"></i>
                            Validasi Log
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../admin/rekap"
                            class="text-white text-decoration-none d-flex align-items-center py-1"
                            style="opacity: 0.85; font-size: 0.95rem; transition: all 0.3s ease;">
                            <i class="bi bi-arrow-right-short me-2" style="font-size: 1rem;"></i>
                            Rekap
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../admin/pengaturan"
                            class="text-white text-decoration-none d-flex align-items-center py-1"
                            style="opacity: 0.85; font-size: 0.95rem; transition: all 0.3s ease;">
                            <i class="bi bi-arrow-right-short me-2" style="font-size: 1rem;"></i>
                            Pengaturan Sistem
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../admin/profil"
                            class="text-white text-decoration-none d-flex align-items-center py-1"
                            style="opacity: 0.85; font-size: 0.95rem; transition: all 0.3s ease;">
                            <i class="bi bi-arrow-right-short me-2" style="font-size: 1rem;"></i>
                            Profil Saya
                        </a>
                    </li>
                    <li class="mb-2">
                        <a href="../logout"
                            class="text-white text-decoration-none d-flex align-items-center py-1"
                            style="opacity: 0.85; font-size: 0.95rem; transition: all 0.3s ease;">
                            <i class="bi bi-arrow-right-short me-2" style="font-size: 1rem;"></i>
                            Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <hr class="my-4" style="border-color: rgba(255,255,255,0.15);">

        <!-- Hak Cipta -->
        <div class="row align-items-center">
            <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                <p class="text-white mb-0" style="opacity: 0.8; font-size: 0.85rem;">
                    &copy; <?= date('Y') ?> <?= htmlspecialchars($pengaturan['nama_instansi'] ?? 'Sistem Log Aktivitas Karyawan') ?>. All rights reserved.
                </p>
            </div>
            <div class="col-md-6 text-center text-md-end">
                <p class="text-white mb-0" style="opacity: 0.8; font-size: 0.85rem;">
                    <span class="d-inline-block me-1">Tim Magang</span>
                    <span class="d-inline-block mx-1">•</span>
                    <span class="d-inline-block ms-1">Dibangun dengan PHP & MySQL</span>
                </p>
            </div>
        </div>
    </div>
</footer>

<!-- Script untuk efek hover -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Script untuk efek hover
    document.querySelectorAll('footer a').forEach(link => {
        link.addEventListener('mouseover', function() {
            this.style.opacity = '1';
            this.style.textDecoration = 'underline';
            this.querySelector('i').style.transform = 'translateX(3px)';
        });

        link.addEventListener('mouseout', function() {
            this.style.opacity = '0.85';
            this.style.textDecoration = 'none';
            this.querySelector('i').style.transform = 'translateX(0)';
        });
    });
</script>
</body>

</html>