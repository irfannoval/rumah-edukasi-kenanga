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
                                $modal_html = '';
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
                                <?php 
                                    ob_start();
                                ?>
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
                                <?php
                                    $modal_html .= ob_get_clean();
                                endwhile; ?>
                            </tbody>
                        </table>
                        <?php echo $modal_html; ?>
                    </div>
                </div>
            </div>
        
<style>
/* ========== RESPONSIVE MOBILE ========== */
@media (max-width: 768px) {
    main.col-md-9,
    main.ms-sm-auto,
    main.col-lg-10 {
        padding-left: 15px !important;
        padding-right: 15px !important;
        padding-top: 20px !important;
    }
    
    .page-header {
        padding: 20px !important;
        margin-bottom: 20px !important;
    }
    
    .page-header h1 {
        font-size: 1.5rem !important;
    }
    
    .page-header .breadcrumb {
        font-size: 0.85rem !important;
    }
    
    .modern-card {
        margin-bottom: 15px !important;
        border-radius: 12px !important;
    }
    
    .modern-card .card-header {
        padding: 15px !important;
        font-size: 0.95rem !important;
    }
    
    .modern-card .card-body {
        padding: 15px !important;
    }
    
    .modern-table {
        font-size: 0.85rem !important;
    }
    
    .modern-table th,
    .modern-table td {
        padding: 10px 8px !important;
    }
    
    .modern-table .btn {
        font-size: 0.75rem !important;
        padding: 4px 8px !important;
    }
    
    .btn {
        font-size: 0.85rem !important;
        padding: 8px 16px !important;
    }
    
    .btn-modern-primary,
    .btn-modern-success,
    .btn-modern-danger,
    .btn-modern-warning {
        padding: 8px 16px !important;
        font-size: 0.85rem !important;
    }
    
    .form-label {
        font-size: 0.9rem !important;
    }
    
    .form-control,
    .form-select {
        font-size: 0.9rem !important;
        padding: 8px 12px !important;
    }
    
    .modal-dialog {
        margin: 10px !important;
    }
    
    .modal-content {
        border-radius: 12px !important;
    }
    
    .modal-header,
    .modal-body,
    .modal-footer {
        padding: 15px !important;
    }
    
    .badge {
        font-size: 0.75rem !important;
        padding: 4px 8px !important;
    }
    
    .stat-card .card-body {
        padding: 20px !important;
    }
    
    .stat-card h2 {
        font-size: 2rem !important;
    }
    
    .stat-card p {
        font-size: 0.85rem !important;
    }
    
    .icon-box {
        width: 50px !important;
        height: 50px !important;
        font-size: 1.5rem !important;
    }
    
    .alert {
        font-size: 0.9rem !important;
        padding: 12px !important;
    }
    
    .pagination {
        font-size: 0.85rem !important;
    }
    
    .quick-action-btn {
        padding: 15px !important;
        margin-bottom: 10px;
    }
    
    .quick-action-btn i {
        font-size: 2rem !important;
    }
    
    .quick-action-btn p {
        font-size: 0.85rem !important;
    }
    
    .activity-item {
        padding: 12px !important;
        margin-bottom: 8px !important;
    }
    
    .activity-item h6 {
        font-size: 0.9rem !important;
    }
    
    .activity-item small {
        font-size: 0.75rem !important;
    }
    
    .empty-state {
        padding: 40px 15px !important;
    }
    
    .empty-state i {
        font-size: 3rem !important;
    }
    
    .table-responsive {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }
    
    .card-img-top {
        height: 150px !important;
    }
    
    .list-group-item {
        padding: 10px 12px !important;
        font-size: 0.9rem !important;
    }
    
    .nav-tabs {
        font-size: 0.85rem !important;
    }
    
    .accordion-button {
        font-size: 0.9rem !important;
        padding: 12px !important;
    }
}

@media (max-width: 576px) {
    .page-header h1 {
        font-size: 1.3rem !important;
    }
    
    .stat-card h2 {
        font-size: 1.8rem !important;
    }
    
    .modern-table {
        font-size: 0.8rem !important;
    }
    
    .modern-table th,
    .modern-table td {
        padding: 8px 6px !important;
    }
    
    .btn {
        padding: 6px 12px !important;
        font-size: 0.8rem !important;
    }
    
    .modal-dialog {
        margin: 5px !important;
    }
}
</style>

</main>
    </div>
</div>

<?php
$db->close();
include '../includes/footer.php';
?>
