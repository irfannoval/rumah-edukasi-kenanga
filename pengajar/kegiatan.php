<?php
require_once '../config/config.php';
check_role(['pengajar']);

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];

// Get kegiatan yang diampu
$query = "SELECT k.*, 
          (SELECT COUNT(*) FROM pendaftaran_peserta WHERE kegiatan_id = k.id AND status_pendaftaran = 'diterima') as total_peserta,
          (SELECT COUNT(*) FROM absensi WHERE kegiatan_id = k.id) as total_absensi
          FROM kegiatan k 
          WHERE k.pengajar_id = $user_id 
          ORDER BY k.tanggal_mulai DESC";
$result = $conn->query($query);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-calendar-event me-2"></i>Kegiatan yang Diampu</h1>
            </div>
            
            <?php if ($result->num_rows > 0): ?>
            <div class="row">
                <?php while ($kegiatan = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 shadow-sm border-left-<?php echo get_status_badge($kegiatan['status']); ?>">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title mb-0"><?php echo $kegiatan['nama_kegiatan']; ?></h5>
                                <span class="badge bg-<?php echo get_status_badge($kegiatan['status']); ?>">
                                    <?php echo ucfirst($kegiatan['status']); ?>
                                </span>
                            </div>
                            
                            <p class="card-text text-muted small"><?php echo substr($kegiatan['deskripsi'], 0, 80); ?>...</p>
                            
                            <hr>
                            
                            <div class="row text-center mb-3">
                                <div class="col-6">
                                    <div class="border-end">
                                        <h4 class="mb-0 text-primary"><?php echo $kegiatan['total_peserta']; ?></h4>
                                        <small class="text-muted">Peserta</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <h4 class="mb-0 text-success"><?php echo $kegiatan['total_absensi']; ?></h4>
                                    <small class="text-muted">Absensi</small>
                                </div>
                            </div>
                            
                            <div class="mb-2">
                                <i class="bi bi-calendar3 text-primary me-2"></i>
                                <small><?php echo format_date($kegiatan['tanggal_mulai']); ?> - <?php echo format_date($kegiatan['tanggal_selesai']); ?></small>
                            </div>
                            
                            <div class="mb-2">
                                <i class="bi bi-clock text-primary me-2"></i>
                                <small><?php echo format_time($kegiatan['waktu_mulai']); ?> - <?php echo format_time($kegiatan['waktu_selesai']); ?></small>
                            </div>
                            
                            <div class="mb-3">
                                <i class="bi bi-geo-alt text-primary me-2"></i>
                                <small><?php echo $kegiatan['lokasi']; ?></small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="absensi.php?kegiatan_id=<?php echo $kegiatan['id']; ?>" class="btn btn-primary btn-sm">
                                    <i class="bi bi-clipboard-check me-2"></i>Lihat Absensi
                                </a>
                                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $kegiatan['id']; ?>">
                                    <i class="bi bi-eye me-2"></i>Detail Kegiatan
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Modal Detail -->
                <div class="modal fade" id="detailModal<?php echo $kegiatan['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title"><?php echo $kegiatan['nama_kegiatan']; ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <h6>Deskripsi</h6>
                                <p><?php echo $kegiatan['deskripsi']; ?></p>
                                
                                <hr>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Informasi Waktu</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <td><i class="bi bi-calendar3 me-2"></i>Tanggal Mulai</td>
                                                <td><?php echo format_date($kegiatan['tanggal_mulai']); ?></td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-calendar3 me-2"></i>Tanggal Selesai</td>
                                                <td><?php echo format_date($kegiatan['tanggal_selesai']); ?></td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-clock me-2"></i>Waktu</td>
                                                <td><?php echo format_time($kegiatan['waktu_mulai']); ?> - <?php echo format_time($kegiatan['waktu_selesai']); ?></td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-hourglass me-2"></i>Batas Terlambat</td>
                                                <td><?php echo $kegiatan['batas_terlambat']; ?> menit</td>
                                            </tr>
                                        </table>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <h6>Informasi Lokasi</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <td><i class="bi bi-geo-alt me-2"></i>Lokasi</td>
                                                <td><?php echo $kegiatan['lokasi']; ?></td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-pin-map me-2"></i>Latitude</td>
                                                <td><?php echo $kegiatan['latitude']; ?></td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-pin-map me-2"></i>Longitude</td>
                                                <td><?php echo $kegiatan['longitude']; ?></td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-bullseye me-2"></i>Radius</td>
                                                <td><?php echo $kegiatan['radius_meter']; ?> meter</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                                
                                <hr>
                                
                                <div class="row text-center">
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h3 class="text-primary mb-0"><?php echo $kegiatan['total_peserta']; ?></h3>
                                                <small>Total Peserta Terdaftar</small>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card bg-light">
                                            <div class="card-body">
                                                <h3 class="text-success mb-0"><?php echo $kegiatan['total_absensi']; ?></h3>
                                                <small>Total Absensi Tercatat</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                <a href="absensi.php?kegiatan_id=<?php echo $kegiatan['id']; ?>" class="btn btn-primary">
                                    <i class="bi bi-clipboard-check me-2"></i>Lihat Absensi
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="bi bi-calendar-x" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3">Belum Ada Kegiatan</h5>
                    <p class="text-muted">
                        Anda belum ditugaskan untuk mengampu kegiatan apapun.<br>
                        Silakan hubungi admin untuk penugasan kegiatan.
                    </p>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<style>
.border-left-success { border-left: 4px solid #1cc88a !important; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
.border-left-danger { border-left: 4px solid #e74a3b !important; }
</style>

<?php
$db->close();
include '../includes/footer.php';
?>
