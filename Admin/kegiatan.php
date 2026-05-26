<?php
require_once '../config/config.php';
check_role(['admin']);

$db = new Database();
$conn = $db->connect();

$success = '';
$error = '';

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM kegiatan WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success = 'Kegiatan berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus kegiatan!';
    }
    $stmt->close();
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $nama_kegiatan = clean_input($_POST['nama_kegiatan']);
    $deskripsi = clean_input($_POST['deskripsi']);
    $tanggal_mulai = $_POST['tanggal_mulai'];
    $tanggal_selesai = $_POST['tanggal_selesai'];
    $waktu_mulai = $_POST['waktu_mulai'];
    $waktu_selesai = $_POST['waktu_selesai'];
    $lokasi = clean_input($_POST['lokasi']);
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    $radius_meter = intval($_POST['radius_meter']);
    $batas_terlambat = intval($_POST['batas_terlambat']);
    $pengajar_id = intval($_POST['pengajar_id']);
    $status = $_POST['status'];
    
    if ($id > 0) {
        // Update
        $stmt = $conn->prepare("UPDATE kegiatan SET nama_kegiatan=?, deskripsi=?, tanggal_mulai=?, tanggal_selesai=?, waktu_mulai=?, waktu_selesai=?, lokasi=?, latitude=?, longitude=?, radius_meter=?, batas_terlambat=?, pengajar_id=?, status=? WHERE id=?");
        $stmt->bind_param("sssssssddiissi", $nama_kegiatan, $deskripsi, $tanggal_mulai, $tanggal_selesai, $waktu_mulai, $waktu_selesai, $lokasi, $latitude, $longitude, $radius_meter, $batas_terlambat, $pengajar_id, $status, $id);
    } else {
        // Insert
        $stmt = $conn->prepare("INSERT INTO kegiatan (nama_kegiatan, deskripsi, tanggal_mulai, tanggal_selesai, waktu_mulai, waktu_selesai, lokasi, latitude, longitude, radius_meter, batas_terlambat, pengajar_id, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssssddiiis", $nama_kegiatan, $deskripsi, $tanggal_mulai, $tanggal_selesai, $waktu_mulai, $waktu_selesai, $lokasi, $latitude, $longitude, $radius_meter, $batas_terlambat, $pengajar_id, $status);
    }
    
    if ($stmt->execute()) {
        $success = $id > 0 ? 'Kegiatan berhasil diupdate!' : 'Kegiatan berhasil ditambahkan!';
    } else {
        $error = 'Gagal menyimpan kegiatan!';
    }
    $stmt->close();
}

// Get all kegiatan
$query = "SELECT k.*, u.nama_lengkap as nama_pengajar 
          FROM kegiatan k 
          LEFT JOIN users u ON k.pengajar_id = u.id 
          ORDER BY k.created_at DESC";
$result = $conn->query($query);

// Get pengajar list
$pengajar_query = "SELECT id, nama_lengkap FROM users WHERE role = 'pengajar' AND status = 'aktif'";
$pengajar_result = $conn->query($pengajar_query);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-calendar-event me-2"></i>Kelola Kegiatan</h1>
                <button class="btn btn-modern-primary" data-bs-toggle="modal" data-bs-target="#kegiatanModal" onclick="resetForm()">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Kegiatan
                </button>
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
            
            <div class="card modern-card animate-fade-in">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kegiatan</th>
                                    <th>Tanggal</th>
                                    <th>Waktu</th>
                                    <th>Pengajar</th>
                                    <th>Status</th>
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
                                    <td><?php echo $row['nama_kegiatan']; ?></td>
                                    <td><?php echo format_date($row['tanggal_mulai']); ?></td>
                                    <td><?php echo format_time($row['waktu_mulai']); ?></td>
                                    <td><?php echo $row['nama_pengajar'] ?? '-'; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo get_status_badge($row['status']); ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" onclick="editKegiatan(<?php echo htmlspecialchars(json_encode($row)); ?>)">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger btn-delete">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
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

<!-- Modal Kegiatan -->
<div class="modal fade modal-modern" id="kegiatanModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah Kegiatan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="kegiatan_id">
                    
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Nama Kegiatan *</label>
                            <input type="text" class="form-control" name="nama_kegiatan" id="nama_kegiatan" required>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea class="form-control" name="deskripsi" id="deskripsi" rows="3"></textarea>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Mulai *</label>
                            <input type="date" class="form-control" name="tanggal_mulai" id="tanggal_mulai" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal Selesai *</label>
                            <input type="date" class="form-control" name="tanggal_selesai" id="tanggal_selesai" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Waktu Mulai *</label>
                            <input type="time" class="form-control" name="waktu_mulai" id="waktu_mulai" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Waktu Selesai *</label>
                            <input type="time" class="form-control" name="waktu_selesai" id="waktu_selesai" required>
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Lokasi *</label>
                            <input type="text" class="form-control" name="lokasi" id="lokasi" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Latitude *</label>
                            <input type="number" step="0.000001" class="form-control" name="latitude" id="latitude" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Longitude *</label>
                            <input type="number" step="0.000001" class="form-control" name="longitude" id="longitude" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Radius (meter) *</label>
                            <input type="number" class="form-control" name="radius_meter" id="radius_meter" value="100" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Batas Terlambat (menit) *</label>
                            <input type="number" class="form-control" name="batas_terlambat" id="batas_terlambat" value="15" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Pengajar *</label>
                            <select class="form-select" name="pengajar_id" id="pengajar_id" required>
                                <option value="">Pilih Pengajar</option>
                                <?php 
                                $pengajar_result->data_seek(0);
                                while ($pengajar = $pengajar_result->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $pengajar['id']; ?>"><?php echo $pengajar['nama_lengkap']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" id="status" required>
                                <option value="aktif">Aktif</option>
                                <option value="selesai">Selesai</option>
                                <option value="dibatalkan">Dibatalkan</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-modern-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('modalTitle').textContent = 'Tambah Kegiatan';
    document.getElementById('kegiatan_id').value = '';
    document.querySelector('form').reset();
}

function editKegiatan(data) {
    document.getElementById('modalTitle').textContent = 'Edit Kegiatan';
    document.getElementById('kegiatan_id').value = data.id;
    document.getElementById('nama_kegiatan').value = data.nama_kegiatan;
    document.getElementById('deskripsi').value = data.deskripsi;
    document.getElementById('tanggal_mulai').value = data.tanggal_mulai;
    document.getElementById('tanggal_selesai').value = data.tanggal_selesai;
    document.getElementById('waktu_mulai').value = data.waktu_mulai;
    document.getElementById('waktu_selesai').value = data.waktu_selesai;
    document.getElementById('lokasi').value = data.lokasi;
    document.getElementById('latitude').value = data.latitude;
    document.getElementById('longitude').value = data.longitude;
    document.getElementById('radius_meter').value = data.radius_meter;
    document.getElementById('batas_terlambat').value = data.batas_terlambat;
    document.getElementById('pengajar_id').value = data.pengajar_id;
    document.getElementById('status').value = data.status;
    
    new bootstrap.Modal(document.getElementById('kegiatanModal')).show();
}
</script>

<?php
$db->close();
include '../includes/footer.php';
?>
