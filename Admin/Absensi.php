<?php
require_once '../config/config.php';
check_role(['admin']);

$db = new Database();
$conn = $db->connect();

// Get all absensi
$query = "SELECT a.*, k.nama_kegiatan, u.nama_lengkap as nama_peserta 
          FROM absensi a 
          JOIN kegiatan k ON a.kegiatan_id = k.id 
          JOIN users u ON a.peserta_id = u.id 
          ORDER BY a.created_at DESC";
$result = $conn->query($query);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-clipboard-data me-2"></i>Data Absensi</h1>
            </div>
            
            <div class="card modern-card animate-fade-in">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Peserta</th>
                                    <th>Kegiatan</th>
                                    <th>Waktu Absen</th>
                                    <th>Status</th>
                                    <th>Jarak (m)</th>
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
                                    <td><?php echo substr($row['nama_kegiatan'], 0, 30); ?>...</td>
                                    <td><?php echo format_time($row['waktu_absen']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo get_status_badge($row['status_kehadiran']); ?>">
                                            <?php echo $row['status_kehadiran']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo round($row['jarak_meter'], 2); ?></td>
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
                                <div class="modal fade modal-modern" id="detailModal<?php echo $row['id']; ?>" tabindex="-1">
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
                                                        <th>Latitude</th>
                                                        <td><?php echo $row['latitude']; ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Longitude</th>
                                                        <td><?php echo $row['longitude']; ?></td>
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
                                <div class="modal fade modal-modern" id="fotoModal<?php echo $row['id']; ?>" tabindex="-1">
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
                </div>
            </div>
        </main>
    </div>
</div>

<?php
$db->close();
include '../includes/footer.php';
?>
