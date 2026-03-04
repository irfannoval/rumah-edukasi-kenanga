<?php
require_once '../config/config.php';
check_role(['pengajar']);

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];

// Statistik
$total_kegiatan = $conn->query("SELECT COUNT(*) as total FROM kegiatan WHERE pengajar_id = $user_id")->fetch_assoc()['total'];
$total_kegiatan_aktif = $conn->query("SELECT COUNT(*) as total FROM kegiatan WHERE pengajar_id = $user_id AND status = 'aktif'")->fetch_assoc()['total'];
$total_materi = $conn->query("SELECT COUNT(*) as total FROM materi WHERE pengajar_id = $user_id")->fetch_assoc()['total'];

// Total peserta dari semua kegiatan pengajar
$total_peserta_query = "SELECT COUNT(DISTINCT p.peserta_id) as total 
                        FROM pendaftaran_peserta p 
                        JOIN kegiatan k ON p.kegiatan_id = k.id 
                        WHERE k.pengajar_id = $user_id 
                        AND p.status_pendaftaran = 'diterima'";
$total_peserta = $conn->query($total_peserta_query)->fetch_assoc()['total'];

// Kegiatan yang diampu
$kegiatan_query = "SELECT * FROM kegiatan 
                   WHERE pengajar_id = $user_id 
                   AND status = 'aktif' 
                   ORDER BY tanggal_mulai ASC 
                   LIMIT 5";
$kegiatan_result = $conn->query($kegiatan_query);

// Absensi terbaru dari kegiatan yang diampu
$absensi_query = "SELECT a.*, k.nama_kegiatan, u.nama_lengkap as nama_peserta 
                  FROM absensi a 
                  JOIN kegiatan k ON a.kegiatan_id = k.id 
                  JOIN users u ON a.peserta_id = u.id 
                  WHERE k.pengajar_id = $user_id 
                  ORDER BY a.created_at DESC 
                  LIMIT 10";
$absensi_result = $conn->query($absensi_query);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-speedometer2 me-2"></i>Dashboard Pengajar</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-calendar3"></i> <?php echo date('d F Y'); ?>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Welcome Card -->
            <div class="alert alert-success mb-4" role="alert">
                <h4 class="alert-heading"><i class="bi bi-emoji-smile me-2"></i>Selamat Datang, <?php echo $_SESSION['nama_lengkap']; ?>!</h4>
                <p class="mb-0">Semangat mengajar dan berbagi ilmu untuk memajukan UMKM Indonesia.</p>
            </div>
            
            <!-- Statistik Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Kegiatan
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_kegiatan; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-calendar-event fa-2x text-primary"></i>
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
                                        Kegiatan Aktif
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_kegiatan_aktif; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-check-circle fa-2x text-success"></i>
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
                                        Total Peserta
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_peserta; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-people fa-2x text-info"></i>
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
                                        Materi Diupload
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_materi; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-file-earmark-text fa-2x text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Kegiatan yang Diampu -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-calendar-event me-2"></i>Kegiatan yang Diampu
                            </h6>
                            <a href="kegiatan.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                        </div>
                        <div class="card-body">
                            <?php if ($kegiatan_result->num_rows > 0): ?>
                            <div class="list-group">
                                <?php while ($kegiatan = $kegiatan_result->fetch_assoc()): ?>
                                <div class="list-group-item">
                                    <div class="d-flex w-100 justify-content-between">
                                        <h6 class="mb-1"><?php echo $kegiatan['nama_kegiatan']; ?></h6>
                                        <small><?php echo format_date($kegiatan['tanggal_mulai']); ?></small>
                                    </div>
                                    <p class="mb-1"><i class="bi bi-geo-alt me-1"></i><?php echo $kegiatan['lokasi']; ?></p>
                                    <small>
                                        <i class="bi bi-clock me-1"></i><?php echo format_time($kegiatan['waktu_mulai']); ?> - <?php echo format_time($kegiatan['waktu_selesai']); ?>
                                    </small>
                                </div>
                                <?php endwhile; ?>
                            </div>
                            <?php else: ?>
                            <p class="text-muted text-center">Belum ada kegiatan yang diampu.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Absensi Terbaru -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-success">
                                <i class="bi bi-clipboard-check me-2"></i>Absensi Terbaru
                            </h6>
                            <a href="absensi.php" class="btn btn-sm btn-success">Lihat Semua</a>
                        </div>
                        <div class="card-body">
                            <?php if ($absensi_result->num_rows > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Peserta</th>
                                            <th>Kegiatan</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($absensi = $absensi_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $absensi['nama_peserta']; ?></td>
                                            <td><?php echo substr($absensi['nama_kegiatan'], 0, 20); ?>...</td>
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
                            <p class="text-muted text-center">Belum ada absensi.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="card shadow mb-4">
                <div class="card-header">
                    <h6 class="m-0 font-weight-bold text-primary">
                        <i class="bi bi-lightning me-2"></i>Aksi Cepat
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-md-4 mb-3">
                            <a href="materi.php" class="btn btn-primary btn-lg w-100">
                                <i class="bi bi-cloud-upload d-block" style="font-size: 2rem;"></i>
                                Upload Materi
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="absensi.php" class="btn btn-success btn-lg w-100">
                                <i class="bi bi-clipboard-data d-block" style="font-size: 2rem;"></i>
                                Lihat Absensi
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <a href="kegiatan.php" class="btn btn-info btn-lg w-100">
                                <i class="bi bi-calendar-event d-block" style="font-size: 2rem;"></i>
                                Kegiatan Saya
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
.border-left-primary { border-left: 4px solid #4e73df !important; }
.border-left-success { border-left: 4px solid #1cc88a !important; }
.border-left-info { border-left: 4px solid #36b9cc !important; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
.text-primary { color: #4e73df !important; }
.text-success { color: #1cc88a !important; }
.text-info { color: #36b9cc !important; }
.text-warning { color: #f6c23e !important; }
</style>

<?php
$db->close();
include '../includes/footer.php';
?>
