<?php
$current_page = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'];
?>

<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block sidebar collapse">
    <div class="sidebar-sticky pt-3">
        <div class="text-center mb-3">
            <div class="text-white">
                <?php if (isset($_SESSION['foto_profil']) && $_SESSION['foto_profil'] && file_exists(__DIR__ . '/../uploads/profil/' . $_SESSION['foto_profil'])): ?>
                    <img src="<?php echo BASE_URL; ?>uploads/profil/<?php echo htmlspecialchars($_SESSION['foto_profil']); ?>" 
                         alt="Foto Profil" 
                         class="rounded-circle mb-2" 
                         style="width: 80px; height: 80px; object-fit: cover; border: 3px solid white;">
                <?php else: ?>
                    <i class="bi bi-person-circle" style="font-size: 3rem;"></i>
                <?php endif; ?>
                <h6 class="mt-2"><?php echo $_SESSION['nama_lengkap']; ?></h6>
                <small class="text-uppercase badge bg-light text-dark"><?php echo $_SESSION['role']; ?></small>
            </div>
        </div>
        
        <ul class="nav flex-column">
            <?php if ($role == 'admin'): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/dashboard.php">
                    <i class="bi bi-speedometer2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'users.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/users.php">
                    <i class="bi bi-people"></i>Kelola Pengguna
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'kegiatan.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/kegiatan.php">
                    <i class="bi bi-calendar-event"></i>Kelola Kegiatan
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'pendaftaran.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/pendaftaran.php">
                    <i class="bi bi-clipboard-plus"></i>Kelola Pendaftaran
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'absensi.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/absensi.php">
                    <i class="bi bi-clipboard-check"></i>Data Absensi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'materi.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/materi.php">
                    <i class="bi bi-file-earmark-text"></i>Kelola Materi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'artikel.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/artikel.php">
                    <i class="bi bi-newspaper"></i>Kelola Artikel
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($current_page, ['quiz.php','quiz_detail.php']) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/quiz.php">
                    <i class="bi bi-question-circle"></i>Kelola Quiz
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'laporan.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>admin/laporan.php">
                    <i class="bi bi-file-bar-graph"></i>Laporan
                </a>
            </li>
            
            <?php elseif ($role == 'pengajar'): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pengajar/dashboard.php">
                    <i class="bi bi-speedometer2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'kegiatan.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pengajar/kegiatan.php">
                    <i class="bi bi-calendar-event"></i>Kegiatan Saya
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'absensi.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pengajar/absensi.php">
                    <i class="bi bi-clipboard-check"></i>Absensi Peserta
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'materi.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pengajar/materi.php">
                    <i class="bi bi-file-earmark-text"></i>Upload Materi
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($current_page, ['quiz.php','quiz_detail.php','quiz_results.php']) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>pengajar/quiz.php">
                    <i class="bi bi-question-circle"></i>Kelola Quiz
                </a>
            </li>
            
            <?php elseif ($role == 'peserta'): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>peserta/dashboard.php">
                    <i class="bi bi-speedometer2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'kegiatan.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>peserta/kegiatan.php">
                    <i class="bi bi-calendar-event"></i>Kegiatan Tersedia
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'pendaftaran.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>peserta/pendaftaran.php">
                    <i class="bi bi-clipboard-plus"></i>Pendaftaran Saya
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'absensi.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>peserta/absensi.php">
                    <i class="bi bi-clipboard-check"></i>Absensi Saya
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page == 'materi.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>peserta/materi.php">
                    <i class="bi bi-file-earmark-text"></i>Materi Pembelajaran
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo in_array($current_page, ['quiz.php','quiz_take.php','quiz_result.php','sertifikat_download.php']) ? 'active' : ''; ?>" href="<?php echo BASE_URL; ?>peserta/quiz.php">
                    <i class="bi bi-question-circle"></i>Quiz Kegiatan
                </a>
            </li>
            <?php endif; ?>
            
            <li class="nav-item mt-3">
                <a class="nav-link <?php echo $current_page == 'profil.php' ? 'active' : ''; ?>" href="<?php echo BASE_URL . $role; ?>/profil.php">
                    <i class="bi bi-person-gear"></i>Profil Saya
                </a>
            </li>
        </ul>
    </div>
</nav>
