<?php
require_once 'config/config.php';

// Redirect ke dashboard jika sudah login
if (is_logged_in()) {
    switch ($_SESSION['role']) {
        case 'admin':
            redirect('admin/dashboard.php');
            break;
        case 'pengajar':
            redirect('pengajar/dashboard.php');
            break;
        case 'peserta':
            redirect('peserta/dashboard.php');
            break;
    }
} else {
    redirect('login.php');
}
?>