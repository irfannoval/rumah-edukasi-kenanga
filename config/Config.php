<?php
// config/config.php
// Konfigurasi umum aplikasi

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Base URL
define('BASE_URL', 'http://localhost/rumah_edukasi/');

// Direktori upload
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_FOTO_DIR', UPLOAD_DIR . 'foto_absensi/');
define('UPLOAD_MATERI_DIR', UPLOAD_DIR . 'materi/');
define('UPLOAD_PROFILE_DIR', UPLOAD_DIR . 'profile/');

// Ukuran file maksimum (dalam bytes)
define('MAX_FILE_SIZE', 5242880); // 5MB
define('MAX_IMAGE_SIZE', 2097152); // 2MB

// File types yang diizinkan
define('ALLOWED_MATERI_TYPES', ['pdf', 'ppt', 'pptx', 'doc', 'docx']);
define('ALLOWED_IMAGE_TYPES', ['jpg', 'jpeg', 'png']);

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Auto load database
require_once __DIR__ . '/database.php';

// Helper functions
function redirect($url) {
    header("Location: " . BASE_URL . $url);
    exit();
}

function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function check_login() {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function check_role($allowed_roles = []) {
    check_login();
    if (!in_array($_SESSION['role'], $allowed_roles)) {
        redirect('index.php');
    }
}

function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function calculate_distance($lat1, $lon1, $lat2, $lon2) {
    // Haversine formula untuk menghitung jarak antara dua koordinat
    $earth_radius = 6371000; // dalam meter
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    
    $distance = $earth_radius * $c;
    
    return $distance; // dalam meter
}

function format_date($date) {
    return date('d F Y', strtotime($date));
}

function format_datetime($datetime) {
    return date('d F Y H:i', strtotime($datetime));
}

function format_time($time) {
    return date('H:i', strtotime($time));
}

function get_status_badge($status) {
    $badges = [
        'Hadir' => 'success',
        'Terlambat' => 'warning',
        'Alpha' => 'danger',
        'aktif' => 'success',
        'nonaktif' => 'secondary',
        'pending' => 'warning',
        'diterima' => 'success',
        'ditolak' => 'danger'
    ];
    
    return isset($badges[$status]) ? $badges[$status] : 'secondary';
}

function create_notification($user_id, $judul, $pesan, $tipe = 'info') {
    $db = new Database();
    $conn = $db->connect();
    
    $stmt = $conn->prepare("INSERT INTO notifikasi (user_id, judul, pesan, tipe) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $judul, $pesan, $tipe);
    $stmt->execute();
    $stmt->close();
    $db->close();
}

// Create upload directories if not exist
if (!file_exists(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0777, true);
if (!file_exists(UPLOAD_FOTO_DIR)) mkdir(UPLOAD_FOTO_DIR, 0777, true);
if (!file_exists(UPLOAD_MATERI_DIR)) mkdir(UPLOAD_MATERI_DIR, 0777, true);
if (!file_exists(UPLOAD_PROFILE_DIR)) mkdir(UPLOAD_PROFILE_DIR, 0777, true);
?>
