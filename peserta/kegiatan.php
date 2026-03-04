<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

$success = '';
$error = '';

// Handle pendaftaran
if (isset($_GET['daftar'])) {
    $kegiatan_id = intval($_GET['daftar']);
    
    // Cek apakah sudah terdaftar
    $stmt = $conn->prepare("SELECT id FROM pendaftaran_peserta WHERE kegiatan_id = ? AND peserta_id = ?");
    $stmt->bind_param("ii", $kegiatan_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $error = 'Anda sudah terdaftar di kegiatan ini!';
    } else {
        // Insert pendaftaran
        $stmt2 = $conn->prepare("INSERT INTO pendaftaran_peserta (kegiatan_id, peserta_id, status_pendaftaran) VALUES (?, ?, 'pending')");
        $stmt2->bind_param("ii", $kegiatan_id, $_SESSION['user_id']);
        
        if ($stmt2->execute()) {
            $success = 'Pendaftaran berhasil! Menunggu persetujuan admin.';
            
            // Create notification
            create_notification($_SESSION['user_id'], 'Pendaftaran Kegiatan', 
                'Pendaftaran Anda sedang diproses. Harap menunggu persetujuan dari admin.', 'info');
        } else {
            $error = 'Gagal mendaftar kegiatan!';
        }
        $stmt2->close();
    }
    $stmt->close();
}

// Get kegiatan aktif yang belum didaftar
$user_id = $_SESSION['user_id'];
$query = "SELECT k.*, u.nama_lengkap as nama_pengajar,
          (SELECT COUNT(*) FROM pendaftaran_peserta WHERE kegiatan_id = k.id AND peserta_id = $user_id) as sudah_daftar,
          (SELECT status_pendaftaran FROM pendaftaran_peserta WHERE kegiatan_id = k.id AND peserta_id = $user_id) as status_daftar
          FROM kegiatan k 
          LEFT JOIN users u ON k.pengajar_id = u.id 
          WHERE k.status = 'aktif' 
          AND k.tanggal_selesai >= CURDATE()
          ORDER BY k.tanggal_mulai ASC";
$result = $conn->query($query);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-calendar-event me-2"></i>Kegiatan Tersedia</h1>
            </div>
            
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="row">
                <?php 
                if ($result->num_rows > 0):
                    while ($kegiatan = $result->fetch_assoc()): 
                ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $kegiatan['nama_kegiatan']; ?></h5>
                            <p class="card-text text-muted"><?php echo substr($kegiatan['deskripsi'], 0, 100); ?>...</p>
                            
                            <hr>
                            
                            <div class="mb-2">
                                <i class="bi bi-calendar3 text-primary me-2"></i>
                                <small><?php echo format_date($kegiatan['tanggal_mulai']); ?> - <?php echo format_date($kegiatan['tanggal_selesai']); ?></small>
                            </div>
                            
                            <div class="mb-2">
                                <i class="bi bi-clock text-primary me-2"></i>
                                <small><?php echo format_time($kegiatan['waktu_mulai']); ?> - <?php echo format_time($kegiatan['waktu_selesai']); ?></small>
                            </div>
                            
                            <div class="mb-2">
                                <i class="bi bi-geo-alt text-primary me-2"></i>
                                <small><?php echo $kegiatan['lokasi']; ?></small>
                            </div>
                            
                            <div class="mb-3">
                                <i class="bi bi-person-video3 text-primary me-2"></i>
                                <small><?php echo $kegiatan['nama_pengajar'] ?? 'Belum ditentukan'; ?></small>
                            </div>
                            
                            <?php if ($kegiatan['sudah_daftar'] > 0): ?>
                                <?php if ($kegiatan['status_daftar'] == 'pending'): ?>
                                <button class="btn btn-warning btn-sm w-100" disabled>
                                    <i class="bi bi-clock-history me-2"></i>Menunggu Persetujuan
                                </button>
                                <?php elseif ($kegiatan['status_daftar'] == 'diterima'): ?>
                                <a href="absensi_kegiatan.php?id=<?php echo $kegiatan['id']; ?>" class="btn btn-success btn-sm w-100">
                                    <i class="bi bi-camera-fill me-2"></i>Absensi Sekarang
                                </a>
                                <?php else: ?>
                                <button class="btn btn-danger btn-sm w-100" disabled>
                                    <i class="bi bi-x-circle me-2"></i>Pendaftaran Ditolak
                                </button>
                                <?php endif; ?>
                            <?php else: ?>
                            <a href="?daftar=<?php echo $kegiatan['id']; ?>" class="btn btn-primary btn-sm w-100" onclick="return confirm('Yakin ingin mendaftar kegiatan ini?')">
                                <i class="bi bi-clipboard-plus me-2"></i>Daftar Kegiatan
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-footer bg-light">
                            <button class="btn btn-sm btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $kegiatan['id']; ?>">
                                <i class="bi bi-info-circle me-2"></i>Lihat Detail
                            </button>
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
                                                <td><i class="bi bi-person-video3 me-2"></i>Pengajar</td>
                                                <td><?php echo $kegiatan['nama_pengajar'] ?? 'Belum ditentukan'; ?></td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-bullseye me-2"></i>Radius Absensi</td>
                                                <td><?php echo $kegiatan['radius_meter']; ?> meter</td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                <?php if ($kegiatan['sudah_daftar'] == 0): ?>
                                <a href="?daftar=<?php echo $kegiatan['id']; ?>" class="btn btn-primary" onclick="return confirm('Yakin ingin mendaftar kegiatan ini?')">
                                    <i class="bi bi-clipboard-plus me-2"></i>Daftar Kegiatan
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php 
                    endwhile;
                else:
                ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle me-2"></i>
                        Belum ada kegiatan tersedia saat ini.
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<?php
$db->close();
include '../includes/footer.php';
?>
