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
    if ($id != $_SESSION['user_id']) { // Tidak bisa hapus diri sendiri
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $success = 'User berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus user!';
        }
        $stmt->close();
    } else {
        $error = 'Tidak dapat menghapus akun sendiri!';
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
    $username = clean_input($_POST['username']);
    $nama_lengkap = clean_input($_POST['nama_lengkap']);
    $email = clean_input($_POST['email']);
    $no_hp = clean_input($_POST['no_hp']);
    $alamat = clean_input($_POST['alamat']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    $password = $_POST['password'];
    
    if ($id > 0) {
        // Update
        if (!empty($password)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET username=?, password=?, nama_lengkap=?, email=?, no_hp=?, alamat=?, role=?, status=? WHERE id=?");
            $stmt->bind_param("ssssssssi", $username, $hashed_password, $nama_lengkap, $email, $no_hp, $alamat, $role, $status, $id);
        } else {
            $stmt = $conn->prepare("UPDATE users SET username=?, nama_lengkap=?, email=?, no_hp=?, alamat=?, role=?, status=? WHERE id=?");
            $stmt->bind_param("sssssssi", $username, $nama_lengkap, $email, $no_hp, $alamat, $role, $status, $id);
        }
    } else {
        // Insert
        if (empty($password)) {
            $error = 'Password harus diisi untuk user baru!';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, email, no_hp, alamat, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $username, $hashed_password, $nama_lengkap, $email, $no_hp, $alamat, $role, $status);
        }
    }
    
    if (!isset($error) && $stmt->execute()) {
        $success = $id > 0 ? 'User berhasil diupdate!' : 'User berhasil ditambahkan!';
    } elseif (!isset($error)) {
        $error = 'Gagal menyimpan user!';
    }
    if (isset($stmt)) $stmt->close();
}

// Get all users
$result = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-people me-2"></i>Kelola Pengguna</h1>
                <button class="btn btn-modern-primary" data-bs-toggle="modal" data-bs-target="#userModal" onclick="resetForm()">
                    <i class="bi bi-plus-circle me-2"></i>Tambah User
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
                                    <th>Username</th>
                                    <th>Nama Lengkap</th>
                                    <th>Email</th>
                                    <th>Role</th>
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
                                    <td><?php echo $row['username']; ?></td>
                                    <td><?php echo $row['nama_lengkap']; ?></td>
                                    <td><?php echo $row['email']; ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo ucfirst($row['role']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo get_status_badge($row['status']); ?>">
                                            <?php echo ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning" onclick='editUser(<?php echo json_encode($row); ?>)'>
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                        <a href="?delete=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger btn-delete">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                        <?php endif; ?>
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

<!-- Modal User -->
<div class="modal fade modal-modern" id="userModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Tambah User</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="user_id">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username *</label>
                            <input type="text" class="form-control" name="username" id="username" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Lengkap *</label>
                            <input type="text" class="form-control" name="nama_lengkap" id="nama_lengkap" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" id="email" required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">No. HP</label>
                            <input type="text" class="form-control" name="no_hp" id="no_hp">
                        </div>
                        
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Alamat</label>
                            <textarea class="form-control" name="alamat" id="alamat" rows="2"></textarea>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Role *</label>
                            <select class="form-select" name="role" id="role" required>
                                <option value="peserta">Peserta</option>
                                <option value="pengajar">Pengajar</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Status *</label>
                            <select class="form-select" name="status" id="status" required>
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Password <span id="passwordNote">(Kosongkan jika tidak diubah)</span></label>
                            <input type="password" class="form-control" name="password" id="password">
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
    document.getElementById('modalTitle').textContent = 'Tambah User';
    document.getElementById('user_id').value = '';
    document.getElementById('passwordNote').textContent = '';
    document.getElementById('password').required = true;
    document.querySelector('form').reset();
}

function editUser(data) {
    document.getElementById('modalTitle').textContent = 'Edit User';
    document.getElementById('user_id').value = data.id;
    document.getElementById('username').value = data.username;
    document.getElementById('nama_lengkap').value = data.nama_lengkap;
    document.getElementById('email').value = data.email;
    document.getElementById('no_hp').value = data.no_hp || '';
    document.getElementById('alamat').value = data.alamat || '';
    document.getElementById('role').value = data.role;
    document.getElementById('status').value = data.status;
    document.getElementById('password').value = '';
    document.getElementById('password').required = false;
    document.getElementById('passwordNote').textContent = '(Kosongkan jika tidak diubah)';
    
    new bootstrap.Modal(document.getElementById('userModal')).show();
}
</script>

<?php
$db->close();
include '../includes/footer.php';
?>
