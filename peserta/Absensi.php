<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

// Get riwayat absensi
$query = "SELECT a.*, k.nama_kegiatan, k.lokasi 
          FROM absensi a 
          JOIN kegiatan k ON a.kegiatan_id = k.id 
          WHERE a.peserta_id = ? 
          ORDER BY a.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-clipboard-data me-2"></i>Riwayat Absensi Saya</h1>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-list-ul me-2"></i>Daftar Absensi</h5>
                </div>
                <div class="card-body">
                    <style>
                        .datatable {
                            font-size: 0.85rem;
                        }
                        .datatable th {
                            font-size: 0.8rem;
                            font-weight: 600;
                            padding: 0.6rem !important;
                            white-space: nowrap;
                        }
                        .datatable td {
                            padding: 0.5rem !important;
                            vertical-align: middle;
                        }
                        .datatable .btn {
                            padding: 0.25rem 0.5rem;
                            font-size: 0.75rem;
                        }
                        .datatable .btn-sm {
                            padding: 0.25rem 0.4rem;
                        }
                        .datatable .btn i {
                            margin-right: 0.25rem;
                        }
                        @media (max-width: 768px) {
                            .datatable {
                                font-size: 0.75rem;
                            }
                            .datatable th {
                                font-size: 0.7rem;
                                padding: 0.4rem !important;
                            }
                            .datatable td {
                                padding: 0.3rem !important;
                            }
                        }
                    </style>
                    <div class="table-responsive">
                        <table class="table table-hover datatable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Kegiatan</th>
                                    <th>Waktu Absen</th>
                                    <th>Status</th>
                                    <th>Foto</th>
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
                                    <td style="max-width: 150px; overflow: hidden; text-overflow: ellipsis;" title="<?php echo $row['nama_kegiatan']; ?>"><?php echo substr($row['nama_kegiatan'], 0, 20); ?></td>
                                    <td><?php echo format_time($row['waktu_absen']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo get_status_badge($row['status_kehadiran']); ?>">
                                            <?php echo $row['status_kehadiran']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#fotoModal<?php echo $row['id']; ?>" title="Lihat Foto">
                                            <i class="bi bi-image"></i>
                                        </button>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $row['id']; ?>" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                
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
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Modal Detail -->
                                <div class="modal fade" id="detailModal<?php echo $row['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Detail Absensi</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <table class="table table-sm">
                                                    <tr>
                                                        <th width="40%">Kegiatan</th>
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
                                                        <th>Lokasi</th>
                                                        <td><?php echo $row['lokasi']; ?></td>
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
                                                        <td><?php echo round($row['jarak_meter']); ?> meter</td>
                                                    </tr>
                                                </table>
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
