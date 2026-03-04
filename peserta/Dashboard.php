<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];

// Statistik
$total_kegiatan_terdaftar = $conn->query("SELECT COUNT(*) as total FROM pendaftaran_peserta WHERE peserta_id = $user_id AND status_pendaftaran = 'diterima'")->fetch_assoc()['total'];
$total_absensi = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE peserta_id = $user_id")->fetch_assoc()['total'];
$total_hadir = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE peserta_id = $user_id AND status_kehadiran = 'Hadir'")->fetch_assoc()['total'];
$total_terlambat = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE peserta_id = $user_id AND status_kehadiran = 'Terlambat'")->fetch_assoc()['total'];

// Kegiatan terdaftar yang aktif
$kegiatan_query = "SELECT k.*, u.nama_lengkap as nama_pengajar 
                   FROM kegiatan k 
                   JOIN pendaftaran_peserta p ON k.id = p.kegiatan_id 
                   LEFT JOIN users u ON k.pengajar_id = u.id 
                   WHERE p.peserta_id = $user_id 
                   AND p.status_pendaftaran = 'diterima' 
                   AND k.status = 'aktif' 
                   ORDER BY k.tanggal_mulai ASC 
                   LIMIT 5";
$kegiatan_result = $conn->query($kegiatan_query);

// Absensi terakhir
$absensi_query = "SELECT a.*, k.nama_kegiatan 
                  FROM absensi a 
                  JOIN kegiatan k ON a.kegiatan_id = k.id 
                  WHERE a.peserta_id = $user_id 
                  ORDER BY a.created_at DESC 
                  LIMIT 5";
$absensi_result = $conn->query($absensi_query);

// Notifikasi belum dibaca
$notif_query = "SELECT * FROM notifikasi WHERE user_id = $user_id AND is_read = 0 ORDER BY created_at DESC LIMIT 3";
$notif_result = $conn->query($notif_query);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-speedometer2 me-2"></i>Dashboard Peserta</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-calendar3"></i> <?php echo date('d F Y'); ?>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Welcome Card -->
            <div class="alert alert-primary mb-4" role="alert">
                <h4 class="alert-heading"><i class="bi bi-emoji-smile me-2"></i>Selamat Datang, <?php echo $_SESSION['nama_lengkap']; ?>!</h4>
                <p class="mb-0">Selamat belajar dan semoga sukses dalam mengikuti kegiatan edukasi UMKM di Rumah Edukasi Kenanga Indramayu.</p>
            </div>
            
            <!-- Statistik Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Kegiatan Terdaftar
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_kegiatan_terdaftar; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-calendar-check fa-2x text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Hadir
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_hadir; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-check-circle fa-2x text-success"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Terlambat
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_terlambat; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-clock-history fa-2x text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Total Absensi
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_absensi; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-clipboard-data fa-2x text-info"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Notifikasi -->
            <?php if ($notif_result->num_rows > 0): ?>
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-warning">
                        <i class="bi bi-bell-fill me-2"></i>Notifikasi Terbaru
                    </h6>
                </div>
                <div class="card-body">
                    <?php while ($notif = $notif_result->fetch_assoc()): ?>
                    <div class="alert alert-<?php echo $notif['tipe']; ?> alert-dismissible fade show" role="alert">
                        <strong><?php echo $notif['judul']; ?></strong><br>
                        <?php echo $notif['pesan']; ?>
                        <small class="d-block mt-1 text-muted"><?php echo format_datetime($notif['created_at']); ?></small>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <!-- Kegiatan Saya -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-calendar-event me-2"></i>Kegiatan Terdaftar
                            </h6>
                            <a href="kegiatan.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                        </div>
                        <div class="card-body">
                            <?php if ($kegiatan_result->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while ($kegiatan = $kegiatan_result->fetch_assoc()): ?>
                                <a href="absensi_kegiatan.php?id=<?php echo $kegiatan['id']; ?>" class="list-group-item list-group-item-action">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo $kegiatan['nama_kegiatan']; ?></h6>
                                        <small><?php echo format_date($kegiatan['tanggal_mulai']); ?></small>
                                    </div>
                                    <p class="mb-1"><i class="bi bi-person me-1"></i><?php echo $kegiatan['nama_pengajar']; ?></p>
                                    <small><i class="bi bi-clock me-1"></i><?php echo format_time($kegiatan['waktu_mulai']); ?> - <?php echo format_time($kegiatan['waktu_selesai']); ?></small>
                                </a>
                                <?php endwhile; ?>
                            </div>
                            <?php else: ?>
                            <p class="text-muted text-center">Anda belum terdaftar di kegiatan manapun.</p>
                            <a href="kegiatan.php" class="btn btn-primary btn-sm d-block">Cari Kegiatan</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Riwayat Absensi -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-success">
                                <i class="bi bi-clipboard-check me-2"></i>Riwayat Absensi
                            </h6>
                            <a href="absensi.php" class="btn btn-sm btn-success">Lihat Semua</a>
                        </div>
                        <div class="card-body">
                            <?php if ($absensi_result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Kegiatan</th>
                                            <th>Tanggal</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($absensi = $absensi_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo substr($absensi['nama_kegiatan'], 0, 25); ?>...</td>
                                            <td><?php echo format_date($absensi['tanggal_absen']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo get_status_badge($absensi['status_kehadiran']); ?>">
                                                    <?php echo $absensi['status_kehadiran']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php else: ?>
                            <p class="text-muted text-center">Belum ada riwayat absensi.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
.border-left-primary {
    border-left: 4px solid #4e73df !important;
}
.border-left-success {
    border-left: 4px solid #1cc88a !important;
}
.border-left-info {
    border-left: 4px solid #36b9cc !important;
}
.border-left-warning {
    border-left: 4px solid #f6c23e !important;
}
.text-primary { color: #4e73df !important; }
.text-success { color: #1cc88a !important; }
.text-info { color: #36b9cc !important; }
.text-warning { color: #f6c23e !important; }
</style>

<?php
$db->close();
include '../includes/footer.php';
?>
