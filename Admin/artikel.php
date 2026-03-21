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
    
    // Get gambar untuk dihapus
    $stmt = $conn->prepare("SELECT gambar FROM artikel WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $artikel = $result->fetch_assoc();
    
    // Delete file gambar
    if ($artikel && $artikel['gambar'] && file_exists("../uploads/artikel/" . $artikel['gambar'])) {
        unlink("../uploads/artikel/" . $artikel['gambar']);
    }
    
    // Delete dari database
    $stmt = $conn->prepare("DELETE FROM artikel WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $success = 'Artikel berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus artikel!';
    }
    $stmt->close();
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $judul = clean_input($_POST['judul']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $judul)));
    $excerpt = clean_input($_POST['excerpt']);
    $konten = $_POST['konten']; // Allow HTML
    $kategori = $_POST['kategori'];
    $status = $_POST['status'];
    $admin_id = $_SESSION['user_id'];
    $tanggal_publish = ($status == 'published') ? date('Y-m-d H:i:s') : NULL;
    
    // Handle upload gambar
    $gambar = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['gambar']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if ($_FILES['gambar']['size'] <= 5 * 1024 * 1024) { // Max 5MB
                $new_filename = 'artikel_' . time() . '_' . uniqid() . '.' . $ext;
                $upload_path = '../uploads/artikel/';
                
                if (!is_dir($upload_path)) {
                    mkdir($upload_path, 0755, true);
                }
                
                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path . $new_filename)) {
                    $gambar = $new_filename;
                    
                    // Delete old image if editing
                    if ($id > 0) {
                        $stmt = $conn->prepare("SELECT gambar FROM artikel WHERE id = ?");
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $old = $result->fetch_assoc();
                        if ($old && $old['gambar'] && file_exists($upload_path . $old['gambar'])) {
                            unlink($upload_path . $old['gambar']);
                        }
                    }
                } else {
                    $error = 'Gagal upload gambar!';
                }
            } else {
                $error = 'Ukuran gambar maksimal 5MB!';
            }
        } else {
            $error = 'Format gambar harus JPG, JPEG, PNG, atau GIF!';
        }
    }
    
    if (!isset($error) || empty($error)) {
        if ($id > 0) {
            // Update
            if ($gambar) {
                $stmt = $conn->prepare("UPDATE artikel SET judul=?, slug=?, excerpt=?, konten=?, gambar=?, kategori=?, status=?, tanggal_publish=? WHERE id=?");
                $stmt->bind_param("ssssssssi", $judul, $slug, $excerpt, $konten, $gambar, $kategori, $status, $tanggal_publish, $id);
            } else {
                $stmt = $conn->prepare("UPDATE artikel SET judul=?, slug=?, excerpt=?, konten=?, kategori=?, status=?, tanggal_publish=? WHERE id=?");
                $stmt->bind_param("sssssssi", $judul, $slug, $excerpt, $konten, $kategori, $status, $tanggal_publish, $id);
            }
        } else {
            // Insert
            if (empty($gambar)) {
                $gambar = 'default_artikel.jpg'; // Gambar default
            }
            $stmt = $conn->prepare("INSERT INTO artikel (judul, slug, excerpt, konten, gambar, kategori, admin_id, status, tanggal_publish) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssss", $judul, $slug, $excerpt, $konten, $gambar, $kategori, $admin_id, $status, $tanggal_publish);
        }
        
        if ($stmt->execute()) {
            $success = $id > 0 ? 'Artikel berhasil diupdate!' : 'Artikel berhasil ditambahkan!';
        } else {
            $error = 'Gagal menyimpan artikel! ' . $conn->error;
        }
        $stmt->close();
    }
}

// Get all artikel
$result = $conn->query("SELECT a.*, u.nama_lengkap as penulis FROM artikel a LEFT JOIN users u ON a.admin_id = u.id ORDER BY a.created_at DESC");

$page_title = 'Kelola Artikel & Berita';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <!-- Page Header -->
            <div class="page-header animate-fade-in">
                <h1><i class="bi bi-newspaper me-2"></i>Kelola Artikel & Berita</h1>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">Kelola Artikel</li>
                    </ol>
                </nav>
            </div>
            
            <?php if ($success): ?>
            <div class="alert alert-success alert-modern alert-dismissible fade show animate-fade-in">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-modern alert-dismissible fade show animate-fade-in">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <!-- Card Table -->
            <div class="card modern-card animate-fade-in">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-list-ul me-2"></i>Daftar Artikel</span>
                        <button class="btn btn-modern-primary btn-sm" data-bs-toggle="modal" data-bs-target="#artikelModal" onclick="resetForm()">
                            <i class="bi bi-plus-circle me-2"></i>Tambah Artikel
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table modern-table datatable">
                            <thead>
                                <tr>
                                    <th width="5%">No</th>
                                    <th width="10%">Gambar</th>
                                    <th width="30%">Judul</th>
                                    <th width="12%">Kategori</th>
                                    <th width="10%">Penulis</th>
                                    <th width="8%">Status</th>
                                    <th width="12%">Tanggal</th>
                                    <th width="13%">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($row = $result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <?php if ($row['gambar'] && file_exists("../uploads/artikel/" . $row['gambar'])): ?>
                                            <img src="../uploads/artikel/<?php echo $row['gambar']; ?>" 
                                                 alt="Gambar" class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                                        <?php else: ?>
                                            <div class="bg-light text-center" style="width: 60px; height: 60px; line-height: 60px;">
                                                <i class="bi bi-image text-muted"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($row['judul']); ?></strong>
                                        <br><small class="text-muted"><?php echo substr(strip_tags($row['excerpt']), 0, 50); ?>...</small>
                                    </td>
                                    <td>
                                        <span class="badge badge-modern bg-info"><?php echo $row['kategori']; ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($row['penulis']); ?></td>
                                    <td>
                                        <?php if ($row['status'] == 'published'): ?>
                                            <span class="badge badge-modern bg-success">Published</span>
                                        <?php else: ?>
                                            <span class="badge badge-modern bg-secondary">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small><?php echo date('d M Y', strtotime($row['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <button class="btn btn-modern-warning btn-sm" 
                                                onclick="editArtikel(<?php echo htmlspecialchars(json_encode($row)); ?>)">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                        <a href="?delete=<?php echo $row['id']; ?>" 
                                           class="btn btn-modern-danger btn-sm" 
                                           onclick="return confirm('Hapus artikel ini?')">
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

<!-- Modal Add/Edit -->
<div class="modal fade modal-modern" id="artikelModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Artikel
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="modern-form">
                <div class="modal-body">
                    <input type="hidden" name="id" id="artikel_id">
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Judul Artikel *</label>
                            <input type="text" class="form-control" name="judul" id="judul" required>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Kategori *</label>
                            <select class="form-select" name="kategori" id="kategori" required>
                                <option value="Kegiatan">Kegiatan</option>
                                <option value="Pengumuman">Pengumuman</option>
                                <option value="Tips">Tips</option>
                                <option value="Berita">Berita</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Gambar Featured</label>
                        <input type="file" class="form-control" name="gambar" accept="image/*">
                        <small class="text-muted">Format: JPG, PNG, GIF. Maksimal 5MB. Rekomendasi ukuran: 1200x600px</small>
                        <div id="preview_container" style="display: none; margin-top: 10px;">
                            <img id="preview_image" src="" style="max-width: 200px; border-radius: 10px;">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Ringkasan/Excerpt *</label>
                        <textarea class="form-control" name="excerpt" id="excerpt" rows="3" required 
                                  placeholder="Tulis ringkasan singkat artikel (maks 200 karakter)"></textarea>
                        <small class="text-muted">Ringkasan ini akan tampil di landing page</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Konten Lengkap *</label>
                        <textarea class="form-control" name="konten" id="konten" rows="10" required></textarea>
                        <small class="text-muted">Gunakan HTML untuk formatting (bold, list, heading, dll)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Status *</label>
                        <div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="status" id="status_draft" value="draft" checked>
                                <label class="form-check-label" for="status_draft">Draft (Belum Publish)</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="status" id="status_published" value="published">
                                <label class="form-check-label" for="status_published">Published (Tampil di Landing)</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-modern-primary">
                        <i class="bi bi-save me-2"></i>Simpan Artikel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.querySelector('.modern-form').reset();
    document.getElementById('artikel_id').value = '';
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-plus-circle me-2"></i>Tambah Artikel';
    document.getElementById('preview_container').style.display = 'none';
}

function editArtikel(data) {
    document.getElementById('artikel_id').value = data.id;
    document.getElementById('judul').value = data.judul;
    document.getElementById('excerpt').value = data.excerpt;
    document.getElementById('konten').value = data.konten;
    document.getElementById('kategori').value = data.kategori;
    
    if (data.status == 'published') {
        document.getElementById('status_published').checked = true;
    } else {
        document.getElementById('status_draft').checked = true;
    }
    
    if (data.gambar) {
        document.getElementById('preview_container').style.display = 'block';
        document.getElementById('preview_image').src = '../uploads/artikel/' + data.gambar;
    }
    
    document.getElementById('modalTitle').innerHTML = '<i class="bi bi-pencil-square me-2"></i>Edit Artikel';
    
    var modal = new bootstrap.Modal(document.getElementById('artikelModal'));
    modal.show();
}

// Preview image before upload
document.querySelector('input[name="gambar"]').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview_container').style.display = 'block';
            document.getElementById('preview_image').src = e.target.result;
        }
        reader.readAsDataURL(e.target.files[0]);
    }
});
</script>

<?php include '../includes/footer.php'; ?>
