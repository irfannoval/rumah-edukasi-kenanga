<?php
require_once '../config/config.php';
check_role(['admin']);

$db = new Database();
$conn = $db->connect();

// Statistik
$total_peserta = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'peserta'")->fetch_assoc()['total'];
$total_pengajar = $conn->query("SELECT COUNT(*) as total FROM users WHERE role = 'pengajar'")->fetch_assoc()['total'];
$total_kegiatan = $conn->query("SELECT COUNT(*) as total FROM kegiatan WHERE status = 'aktif'")->fetch_assoc()['total'];
$total_absensi_hari_ini = $conn->query("SELECT COUNT(*) as total FROM absensi WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['total'];

// Kegiatan terakhir
$kegiatan_query = "SELECT k.*, u.nama_lengkap as nama_pengajar 
                   FROM kegiatan k 
                   LEFT JOIN users u ON k.pengajar_id = u.id 
                   ORDER BY k.created_at DESC 
                   LIMIT 5";
$kegiatan_result = $conn->query($kegiatan_query);

// Absensi terakhir
$absensi_query = "SELECT a.*, k.nama_kegiatan, u.nama_lengkap as nama_peserta 
                  FROM absensi a 
                  JOIN kegiatan k ON a.kegiatan_id = k.id 
                  JOIN users u ON a.peserta_id = u.id 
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
                <h1 class="h2"><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-calendar3"></i> <?php echo date('d F Y'); ?>
                        </button>
                    </div>
                </div>
            </div>
            
            <!-- Statistik Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Peserta
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_peserta; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-people-fill fa-2x text-primary"></i>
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
                                        Total Pengajar
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_pengajar; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-person-video3 fa-2x text-success"></i>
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
                                        Kegiatan Aktif
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_kegiatan; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-calendar-check fa-2x text-info"></i>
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
                                        Absensi Hari Ini
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_absensi_hari_ini; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-clipboard-check fa-2x text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <!-- Kegiatan Terbaru -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="bi bi-calendar-event me-2"></i>Kegiatan Terbaru
                            </h6>
                            <a href="kegiatan.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nama Kegiatan</th>
                                            <th>Pengajar</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($kegiatan = $kegiatan_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $kegiatan['nama_kegiatan']; ?></td>
                                            <td><?php echo $kegiatan['nama_pengajar'] ?? '-'; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo get_status_badge($kegiatan['status']); ?>">
                                                    <?php echo ucfirst($kegiatan['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Absensi Terbaru -->
                <div class="col-lg-6 mb-4">
                    <div class="card shadow">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-success">
                                <i class="bi bi-clipboard-data me-2"></i>Absensi Terbaru
                            </h6>
                            <a href="absensi.php" class="btn btn-sm btn-success">Lihat Semua</a>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Peserta</th>
                                            <th>Kegiatan</th>
                                            <th>Waktu</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($absensi = $absensi_result->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo $absensi['nama_peserta']; ?></td>
                                            <td><?php echo substr($absensi['nama_kegiatan'], 0, 30); ?>...</td>
                                            <td><?php echo format_time($absensi['waktu_absen']); ?></td>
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
