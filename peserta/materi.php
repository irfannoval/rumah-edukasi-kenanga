<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];

// Get materi dari kegiatan yang sudah didaftar dan disetujui
$query = "SELECT m.*, k.nama_kegiatan, u.nama_lengkap as nama_pengajar 
          FROM materi m 
          JOIN kegiatan k ON m.kegiatan_id = k.id 
          LEFT JOIN users u ON m.pengajar_id = u.id 
          WHERE EXISTS (
              SELECT 1 FROM pendaftaran_peserta p 
              WHERE p.kegiatan_id = k.id 
              AND p.peserta_id = $user_id 
              AND p.status_pendaftaran = 'diterima'
          )
          ORDER BY m.tanggal_upload DESC";
$result = $conn->query($query);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-file-earmark-text me-2"></i>Materi Pembelajaran</h1>
            </div>
            
            <div class="alert alert-info mb-4">
                <i class="bi bi-info-circle me-2"></i>
                <strong>Info:</strong> Anda dapat mengakses materi dari kegiatan yang telah Anda ikuti.
            </div>
            
            <?php if ($result->num_rows > 0): ?>
            <div class="row">
                <?php while ($materi = $result->fetch_assoc()): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title mb-0"><?php echo $materi['judul_materi']; ?></h5>
                                <span class="badge bg-<?php 
                                    echo $materi['file_type'] == 'pdf' ? 'danger' : 
                                         (in_array($materi['file_type'], ['ppt', 'pptx']) ? 'warning' : 'info'); 
                                ?>">
                                    <?php echo strtoupper($materi['file_type']); ?>
                                </span>
                            </div>
                            
                            <?php if ($materi['deskripsi']): ?>
                            <p class="card-text text-muted small"><?php echo $materi['deskripsi']; ?></p>
                            <?php endif; ?>
                            
                            <hr>
                            
                            <div class="mb-2">
                                <i class="bi bi-book text-primary me-2"></i>
                                <small><strong>Kegiatan:</strong> <?php echo $materi['nama_kegiatan']; ?></small>
                            </div>
                            
                            <div class="mb-2">
                                <i class="bi bi-person text-primary me-2"></i>
                                <small><strong>Pengajar:</strong> <?php echo $materi['nama_pengajar']; ?></small>
                            </div>
                            
                            <div class="mb-2">
                                <i class="bi bi-file-earmark text-primary me-2"></i>
                                <small><strong>Ukuran:</strong> <?php echo round($materi['file_size'] / 1024, 2); ?> KB</small>
                            </div>
                            
                            <div class="mb-3">
                                <i class="bi bi-calendar text-primary me-2"></i>
                                <small><strong>Upload:</strong> <?php echo format_date(date('Y-m-d', strtotime($materi['tanggal_upload']))); ?></small>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <a href="<?php echo BASE_URL; ?>uploads/materi/<?php echo $materi['file_path']; ?>" 
                                   class="btn btn-success" download>
                                    <i class="bi bi-download me-2"></i>Download Materi
                                </a>
                                <button class="btn btn-outline-primary btn-sm" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#detailModal<?php echo $materi['id']; ?>">
                                    <i class="bi bi-eye me-2"></i>Lihat Detail
                                </button>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-light text-muted small">
                            <i class="bi bi-clock me-1"></i>
                            Diupload <?php echo format_datetime($materi['tanggal_upload']); ?>
                        </div>
                    </div>
                </div>
                
                <!-- Modal Detail -->
                <div class="modal fade" id="detailModal<?php echo $materi['id']; ?>" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Detail Materi</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <h6><?php echo $materi['judul_materi']; ?></h6>
                                
                                <?php if ($materi['deskripsi']): ?>
                                <div class="alert alert-light">
                                    <strong>Deskripsi:</strong><br>
                                    <?php echo nl2br($materi['deskripsi']); ?>
                                </div>
                                <?php endif; ?>
                                
                                <hr>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6>Informasi Kegiatan</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <td><i class="bi bi-book me-2"></i>Kegiatan</td>
                                                <td><?php echo $materi['nama_kegiatan']; ?></td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-person me-2"></i>Pengajar</td>
                                                <td><?php echo $materi['nama_pengajar']; ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <h6>Informasi File</h6>
                                        <table class="table table-sm">
                                            <tr>
                                                <td><i class="bi bi-file-earmark me-2"></i>Tipe</td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $materi['file_type'] == 'pdf' ? 'danger' : 
                                                             (in_array($materi['file_type'], ['ppt', 'pptx']) ? 'warning' : 'info'); 
                                                    ?>">
                                                        <?php echo strtoupper($materi['file_type']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-hdd me-2"></i>Ukuran</td>
                                                <td><?php echo round($materi['file_size'] / 1024, 2); ?> KB</td>
                                            </tr>
                                            <tr>
                                                <td><i class="bi bi-calendar me-2"></i>Upload</td>
                                                <td><?php echo format_datetime($materi['tanggal_upload']); ?></td>
                                            </tr>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                <a href="<?php echo BASE_URL; ?>uploads/materi/<?php echo $materi['file_path']; ?>" 
                                   class="btn btn-success" download>
                                    <i class="bi bi-download me-2"></i>Download Materi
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
                    <i class="bi bi-inbox" style="font-size: 4rem; color: #ccc;"></i>
                    <h5 class="mt-3">Belum Ada Materi</h5>
                    <p class="text-muted">
                        Anda belum memiliki akses ke materi pembelajaran.<br>
                        Silakan daftar dan ikuti kegiatan terlebih dahulu.
                    </p>
                    <a href="kegiatan.php" class="btn btn-primary">
                        <i class="bi bi-calendar-event me-2"></i>Lihat Kegiatan Tersedia
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<?php
$db->close();
include '../includes/footer.php';
?>
