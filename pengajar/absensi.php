<?php
require_once '../config/config.php';
check_role(['pengajar']);

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];

// Filter kegiatan
$kegiatan_id = isset($_GET['kegiatan_id']) ? intval($_GET['kegiatan_id']) : 0;

// Get kegiatan yang diampu untuk filter
$kegiatan_list = $conn->query("SELECT id, nama_kegiatan FROM kegiatan WHERE pengajar_id = $user_id ORDER BY tanggal_mulai DESC");

// Build query
$where = "k.pengajar_id = $user_id";
if ($kegiatan_id > 0) {
    $where .= " AND a.kegiatan_id = $kegiatan_id";
}

// Get absensi peserta
$query = "SELECT a.*, k.nama_kegiatan, u.nama_lengkap as nama_peserta, u.email
          FROM absensi a 
          JOIN kegiatan k ON a.kegiatan_id = k.id 
          JOIN users u ON a.peserta_id = u.id 
          WHERE $where
          ORDER BY a.created_at DESC";
$result = $conn->query($query);

// Statistik
if ($kegiatan_id > 0) {
    $stats_where = "WHERE kegiatan_id = $kegiatan_id";
} else {
    $stats_where = "WHERE kegiatan_id IN (SELECT id FROM kegiatan WHERE pengajar_id = $user_id)";
}

$stats = $conn->query("SELECT 
                       COUNT(*) as total_absensi,
                       SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
                       SUM(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 ELSE 0 END) as total_terlambat,
                       SUM(CASE WHEN status_kehadiran = 'Alpha' THEN 1 ELSE 0 END) as total_alpha
                       FROM absensi $stats_where")->fetch_assoc();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-clipboard-check me-2"></i>Absensi Peserta</h1>
            </div>
            
            <!-- Filter -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-funnel me-2"></i>Filter Absensi</h6>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-10">
                            <label class="form-label">Kegiatan</label>
                            <select class="form-select" name="kegiatan_id">
                                <option value="">Semua Kegiatan</option>
                                <?php while ($kegiatan = $kegiatan_list->fetch_assoc()): ?>
                                <option value="<?php echo $kegiatan['id']; ?>" <?php echo $kegiatan_id == $kegiatan['id'] ? 'selected' : ''; ?>>
                                    <?php echo $kegiatan['nama_kegiatan']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search me-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Statistik -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card border-left-primary shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Absensi
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_absensi']; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-success shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Hadir
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_hadir']; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-warning shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Terlambat
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_terlambat']; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-danger shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Alpha
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_alpha']; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabel Absensi -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-list-ul me-2"></i>Data Absensi Peserta</h6>
                </div>
                <div class="card-body">
                    <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover datatable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Peserta</th>
                                    <th>Email</th>
                                    <th>Kegiatan</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                    <th>Jarak</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($row = $result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo format_date($row['tanggal_absen']); ?></td>
                                    <td><?php echo $row['nama_peserta']; ?></td>
                                    <td><?php echo $row['email']; ?></td>
                                    <td><?php echo substr($row['nama_kegiatan'], 0, 25); ?>...</td>
                                    <td><?php echo format_time($row['waktu_absen']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo get_status_badge($row['status_kehadiran']); ?>">
                                            <?php echo $row['status_kehadiran']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo round($row['jarak_meter'], 2); ?>m</td>
                                    <td>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $row['id']; ?>">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#fotoModal<?php echo $row['id']; ?>">
                                            <i class="bi bi-image"></i>
                                        </button>
                                    </td>
                                </tr>
                                
                                <!-- Modal Detail -->
                                <div class="modal fade" id="detailModal<?php echo $row['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Detail Absensi</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <table class="table table-sm">
                                                    <tr>
                                                        <th width="40%">Peserta</th>
                                                        <td><?php echo $row['nama_peserta']; ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Email</th>
                                                        <td><?php echo $row['email']; ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Kegiatan</th>
                                                        <td><?php echo $row['nama_kegiatan']; ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Tanggal</th>
                                                        <td><?php echo format_date($row['tanggal_absen']); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Waktu Absen</th>
                                                        <td><?php echo format_time($row['waktu_absen']); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Status</th>
                                                        <td>
                                                            <span class="badge bg-<?php echo get_status_badge($row['status_kehadiran']); ?>">
                                                                <?php echo $row['status_kehadiran']; ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>Koordinat GPS</th>
                                                        <td>
                                                            Lat: <?php echo $row['latitude']; ?><br>
                                                            Long: <?php echo $row['longitude']; ?>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>Jarak</th>
                                                        <td><?php echo round($row['jarak_meter'], 2); ?> meter</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Modal Foto -->
                                <div class="modal fade" id="fotoModal<?php echo $row['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Foto Absensi</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-center">
                                                <img src="<?php echo BASE_URL; ?>uploads/foto_absensi/<?php echo $row['foto_absen']; ?>" 
                                                     class="img-fluid rounded" alt="Foto Absensi">
                                                <p class="mt-3 mb-0">
                                                    <strong><?php echo $row['nama_peserta']; ?></strong><br>
                                                    <?php echo format_datetime($row['created_at']); ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-inbox" style="font-size: 3rem; color: #ccc;"></i>
                        <p class="text-muted mt-3">Belum ada data absensi.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>
</div>

<style>
.border-left-primary { border-left: 4px solid #4e73df !important; }
.border-left-success { border-left: 4px solid #1cc88a !important; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
.border-left-danger { border-left: 4px solid #e74a3b !important; }
</style>

<?php
$db->close();
include '../includes/footer.php';
?>
