<?php
require_once '../config/config.php';
check_role(['pengajar', 'admin']);

$db = new Database();
$conn = $db->connect();

$success = '';
$error = '';

// Handle Upload Materi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file_materi'])) {
    $kegiatan_id = intval($_POST['kegiatan_id']);
    $judul_materi = clean_input($_POST['judul_materi']);
    $deskripsi = clean_input($_POST['deskripsi']);
    
    $file = $_FILES['file_materi'];
    $file_name = $file['name'];
    $file_tmp = $file['tmp_name'];
    $file_size = $file['size'];
    $file_error = $file['error'];
    
    if ($file_error === 0) {
        if ($file_size <= MAX_FILE_SIZE) {
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            if (in_array($file_ext, ALLOWED_MATERI_TYPES)) {
                $new_file_name = 'materi_' . time() . '_' . uniqid() . '.' . $file_ext;
                $file_destination = UPLOAD_MATERI_DIR . $new_file_name;
                
                if (move_uploaded_file($file_tmp, $file_destination)) {
                    $stmt = $conn->prepare("INSERT INTO materi (kegiatan_id, judul_materi, deskripsi, file_path, file_type, file_size, pengajar_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param("issssii", $kegiatan_id, $judul_materi, $deskripsi, $new_file_name, $file_ext, $file_size, $_SESSION['user_id']);
                    
                    if ($stmt->execute()) {
                        $success = 'Materi berhasil diupload!';
                    } else {
                        $error = 'Gagal menyimpan data materi!';
                        unlink($file_destination);
                    }
                    $stmt->close();
                } else {
                    $error = 'Gagal mengupload file!';
                }
            } else {
                $error = 'Tipe file tidak diizinkan! Hanya: ' . implode(', ', ALLOWED_MATERI_TYPES);
            }
        } else {
            $error = 'Ukuran file terlalu besar! Maksimal 5MB';
        }
    } else {
        $error = 'Error saat mengupload file!';
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    // Get file info
    $stmt = $conn->prepare("SELECT file_path FROM materi WHERE id = ? AND pengajar_id = ?");
    $stmt->bind_param("ii", $id, $_SESSION['user_id']);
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

// Get kegiatan list (kegiatan yang diampu pengajar)
if ($_SESSION['role'] == 'admin') {
    $kegiatan_query = "SELECT id, nama_kegiatan FROM kegiatan WHERE status = 'aktif' ORDER BY tanggal_mulai DESC";
} else {
    $kegiatan_query = "SELECT id, nama_kegiatan FROM kegiatan WHERE pengajar_id = {$_SESSION['user_id']} AND status = 'aktif' ORDER BY tanggal_mulai DESC";
}
$kegiatan_result = $conn->query($kegiatan_query);

// Get materi list
if ($_SESSION['role'] == 'admin') {
    $materi_query = "SELECT m.*, k.nama_kegiatan, u.nama_lengkap as nama_pengajar 
                     FROM materi m 
                     JOIN kegiatan k ON m.kegiatan_id = k.id 
                     LEFT JOIN users u ON m.pengajar_id = u.id 
                     ORDER BY m.tanggal_upload DESC";
} else {
    $materi_query = "SELECT m.*, k.nama_kegiatan 
                     FROM materi m 
                     JOIN kegiatan k ON m.kegiatan_id = k.id 
                     WHERE m.pengajar_id = {$_SESSION['user_id']} 
                     ORDER BY m.tanggal_upload DESC";
}
$materi_result = $conn->query($materi_query);

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-file-earmark-text me-2"></i>Kelola Materi Pembelajaran</h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="bi bi-cloud-upload me-2"></i>Upload Materi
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
            
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Judul Materi</th>
                                    <th>Kegiatan</th>
                                    <?php if ($_SESSION['role'] == 'admin'): ?>
                                    <th>Pengajar</th>
                                    <?php endif; ?>
                                    <th>Tipe File</th>
                                    <th>Ukuran</th>
                                    <th>Tanggal Upload</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($row = $materi_result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo $row['judul_materi']; ?></td>
                                    <td><?php echo $row['nama_kegiatan']; ?></td>
                                    <?php if ($_SESSION['role'] == 'admin'): ?>
                                    <td><?php echo $row['nama_pengajar']; ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <span class="badge bg-info"><?php echo strtoupper($row['file_type']); ?></span>
                                    </td>
                                    <td><?php echo round($row['file_size'] / 1024, 2); ?> KB</td>
                                    <td><?php echo format_datetime($row['tanggal_upload']); ?></td>
                                    <td>
                                        <a href="<?php echo BASE_URL; ?>uploads/materi/<?php echo $row['file_path']; ?>" 
                                           class="btn btn-sm btn-success" download>
                                            <i class="bi bi-download"></i>
                                        </a>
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
        </main>
    </div>
</div>

<!-- Modal Upload -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Upload Materi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Kegiatan *</label>
                        <select class="form-select" name="kegiatan_id" required>
                            <option value="">Pilih Kegiatan</option>
                            <?php 
                            $kegiatan_result->data_seek(0);
                            while ($kegiatan = $kegiatan_result->fetch_assoc()): 
                            ?>
                            <option value="<?php echo $kegiatan['id']; ?>"><?php echo $kegiatan['nama_kegiatan']; ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Judul Materi *</label>
                        <input type="text" class="form-control" name="judul_materi" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" rows="3"></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">File Materi *</label>
                        <input type="file" class="form-control" name="file_materi" required accept=".pdf,.ppt,.pptx,.doc,.docx">
                        <small class="text-muted">Format: PDF, PPT, PPTX, DOC, DOCX (Max: 5MB)</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Upload</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$db->close();
include '../includes/footer.php';
?>
