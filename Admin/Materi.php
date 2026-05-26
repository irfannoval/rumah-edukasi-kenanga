<?php
require_once '../config/config.php';
check_role(['admin']);

$db = new Database();
$conn = $db->connect();

$success = '';
$error = '';

// Handle Delete (admin bisa hapus semua materi)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get file info
    $stmt = $conn->prepare("SELECT file_path FROM materi WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $materi = $result->fetch_assoc();
        
        // Delete from database
        $stmt2 = $conn->prepare("DELETE FROM materi WHERE id = ?");
        $stmt2->bind_param("i", $id);
        
        if ($stmt2->execute()) {
            // Delete file
            $file_path = UPLOAD_MATERI_DIR . $materi['file_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $success = 'Materi berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus materi!';
        }
        $stmt2->close();
    }
    $stmt->close();
}

// Get all kegiatan untuk filter
$kegiatan_list = $conn->query("SELECT id, nama_kegiatan FROM kegiatan ORDER BY tanggal_mulai DESC");

// Get all pengajar untuk filter
$pengajar_list = $conn->query("SELECT id, nama_lengkap FROM users WHERE role = 'pengajar' ORDER BY nama_lengkap ASC");

// Filter
$filter_kegiatan = isset($_GET['kegiatan_id']) ? intval($_GET['kegiatan_id']) : 0;
$filter_pengajar = isset($_GET['pengajar_id']) ? intval($_GET['pengajar_id']) : 0;

// Build query dengan filter
$where = [];
$params = [];
$types = '';

if ($filter_kegiatan > 0) {
    $where[] = "m.kegiatan_id = ?";
    $params[] = $filter_kegiatan;
    $types .= 'i';
}

if ($filter_pengajar > 0) {
    $where[] = "m.pengajar_id = ?";
    $params[] = $filter_pengajar;
    $types .= 'i';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get all materi (admin dapat melihat semua materi dari semua pengajar)
$query = "SELECT m.*, k.nama_kegiatan, u.nama_lengkap as nama_pengajar 
          FROM materi m 
          JOIN kegiatan k ON m.kegiatan_id = k.id 
          LEFT JOIN users u ON m.pengajar_id = u.id 
          $where_clause
          ORDER BY m.tanggal_upload DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $materi_result = $stmt->get_result();
} else {
    $materi_result = $conn->query($query);
}

// Count statistik
$stats = [
    'total_materi' => $conn->query("SELECT COUNT(*) as total FROM materi")->fetch_assoc()['total'],
    'total_pdf' => $conn->query("SELECT COUNT(*) as total FROM materi WHERE file_type = 'pdf'")->fetch_assoc()['total'],
    'total_ppt' => $conn->query("SELECT COUNT(*) as total FROM materi WHERE file_type IN ('ppt', 'pptx')")->fetch_assoc()['total'],
    'total_doc' => $conn->query("SELECT COUNT(*) as total FROM materi WHERE file_type IN ('doc', 'docx')")->fetch_assoc()['total'],
];

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-file-earmark-text me-2"></i>Kelola Materi Pembelajaran</h1>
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
            
            <!-- Statistik Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Materi
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_materi']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-file-earmark-text fa-2x text-primary"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card border-left-danger shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                        PDF
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_pdf']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-file-pdf fa-2x text-danger"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        PowerPoint
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_ppt']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-file-earmark-ppt fa-2x text-warning"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-xl-3 col-md-6 mb-3">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Word
                                    </div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_doc']; ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-file-earmark-word fa-2x text-info"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Filter -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-funnel me-2"></i>Filter Materi</h6>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label">Kegiatan</label>
                            <select class="form-select" name="kegiatan_id">
                                <option value="">Semua Kegiatan</option>
                                <?php 
                                $kegiatan_list->data_seek(0);
                                while ($kegiatan = $kegiatan_list->fetch_assoc()): 
                                ?>
                                <option value="<?php echo $kegiatan['id']; ?>" <?php echo $filter_kegiatan == $kegiatan['id'] ? 'selected' : ''; ?>>
                                    <?php echo $kegiatan['nama_kegiatan']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-5">
                            <label class="form-label">Pengajar</label>
                            <select class="form-select" name="pengajar_id">
                                <option value="">Semua Pengajar</option>
                                <?php while ($pengajar = $pengajar_list->fetch_assoc()): ?>
                                <option value="<?php echo $pengajar['id']; ?>" <?php echo $filter_pengajar == $pengajar['id'] ? 'selected' : ''; ?>>
                                    <?php echo $pengajar['nama_lengkap']; ?>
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
            
            <!-- Tabel Materi -->
            <div class="card modern-card animate-fade-in">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-list-ul me-2"></i>Daftar Materi Pembelajaran</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Materi</th>
                                    <th>Kegiatan</th>
                                    <th>Pengajar</th>
                                    <th>Tipe File</th>
                                    <th>Ukuran</th>
                                    <th>Tanggal Upload</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                $modal_html = '';
                                while ($row = $materi_result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <strong><?php echo $row['judul_materi']; ?></strong>
                                        <?php if ($row['deskripsi']): ?>
                                        <br><small class="text-muted"><?php echo substr($row['deskripsi'], 0, 50); ?>...</small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $row['nama_kegiatan']; ?></td>
                                    <td><?php echo $row['nama_pengajar']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $row['file_type'] == 'pdf' ? 'danger' : 
                                                 (in_array($row['file_type'], ['ppt', 'pptx']) ? 'warning' : 'info'); 
                                        ?>">
                                            <?php echo strtoupper($row['file_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo round($row['file_size'] / 1024, 2); ?> KB</td>
                                    <td><?php echo format_datetime($row['tanggal_upload']); ?></td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>uploads/materi/<?php echo $row['file_path']; ?>" 
                                           class="btn btn-sm btn-success" download title="Download">
                                            <i class="bi bi-download"></i>
                                        </a>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" 
                                                data-bs-target="#detailModal<?php echo $row['id']; ?>" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <a href="?delete=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-danger btn-delete" title="Hapus">
                                            <i class="bi bi-trash"></i>
                                        </a>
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
                                                <h5 class="modal-title">Detail Materi</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <table class="table table-sm">
                                                    <tr>
                                                        <th width="35%">Judul</th>
                                                        <td><?php echo $row['judul_materi']; ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Deskripsi</th>
                                                        <td><?php echo $row['deskripsi'] ?: '-'; ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Kegiatan</th>
                                                        <td><?php echo $row['nama_kegiatan']; ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Pengajar</th>
                                                        <td><?php echo $row['nama_pengajar']; ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Tipe File</th>
                                                        <td><?php echo strtoupper($row['file_type']); ?></td>
                                                    </tr>
                                                    <tr>
                                                        <th>Ukuran File</th>
                                                        <td><?php echo round($row['file_size'] / 1024, 2); ?> KB</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Tanggal Upload</th>
                                                        <td><?php echo format_datetime($row['tanggal_upload']); ?></td>
                                                    </tr>
                                                </table>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                <a href="<?php echo BASE_URL; ?>uploads/materi/<?php echo $row['file_path']; ?>" 
                                                   class="btn btn-modern-success" download>
                                                    <i class="bi bi-download me-2"></i>Download
                                                </a>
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
        </main>
    </div>
</div>

<style>
.border-left-primary { border-left: 4px solid #4e73df !important; }
.border-left-danger { border-left: 4px solid #e74a3b !important; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
.border-left-info { border-left: 4px solid #36b9cc !important; }
.text-primary { color: #4e73df !important; }
.text-danger { color: #e74a3b !important; }
.text-warning { color: #f6c23e !important; }
.text-info { color: #36b9cc !important; }
</style>

<?php
$db->close();
include '../includes/footer.php';
?>
