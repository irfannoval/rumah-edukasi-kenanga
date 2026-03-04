<?php
require_once '../config/config.php';
check_role(['pengajar']);

$db = new Database();
$conn = $db->connect();

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle Upload Foto
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['upload_foto'])) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] == 0) {
            $file = $_FILES['foto_profil'];
            
            // Validate file type
            if (!in_array($file['type'], $allowed_types)) {
                $error = 'Format file tidak valid! Gunakan JPG, JPEG, atau PNG.';
            } elseif ($file['size'] > $max_size) {
                $error = 'Ukuran file terlalu besar! Maksimal 2MB.';
            } else {
                // Create upload directory if not exists
                $upload_dir = '../uploads/profil/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Delete old photo if exists
                $stmt = $conn->prepare("SELECT foto_profil FROM users WHERE id = ?");
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $old_photo = $stmt->get_result()->fetch_assoc()['foto_profil'];
                if ($old_photo && file_exists($upload_dir . $old_photo)) {
                    unlink($upload_dir . $old_photo);
                }
                $stmt->close();
                
                // Generate unique filename
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'profil_' . $user_id . '_' . time() . '.' . $extension;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    // Update database
                    $stmt = $conn->prepare("UPDATE users SET foto_profil = ? WHERE id = ?");
                    $stmt->bind_param("si", $filename, $user_id);
                    
                    if ($stmt->execute()) {
                        $_SESSION['foto_profil'] = $filename;
                        $success = 'Foto profil berhasil diupload!';
                    } else {
                        $error = 'Gagal menyimpan foto ke database!';
                    }
                    $stmt->close();
                } else {
                    $error = 'Gagal mengupload foto!';
                }
            }
        } else {
            $error = 'Silakan pilih foto terlebih dahulu!';
        }
    }
    
    // Handle Delete Foto
    if (isset($_POST['delete_foto'])) {
        $stmt = $conn->prepare("SELECT foto_profil FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $photo = $stmt->get_result()->fetch_assoc()['foto_profil'];
        $stmt->close();
        
        if ($photo) {
            $filepath = '../uploads/profil/' . $photo;
            if (file_exists($filepath)) {
                unlink($filepath);
            }
            
            $stmt = $conn->prepare("UPDATE users SET foto_profil = NULL WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['foto_profil'] = null;
                $success = 'Foto profil berhasil dihapus!';
            } else {
                $error = 'Gagal menghapus foto!';
            }
            $stmt->close();
        }
    }
    
    if (isset($_POST['update_profile'])) {
        $nama_lengkap = clean_input($_POST['nama_lengkap']);
        $email = clean_input($_POST['email']);
        $no_hp = clean_input($_POST['no_hp']);
        
        // Check email exists
        $check = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $check->bind_param("si", $email, $user_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Email sudah digunakan oleh user lain!';
        } else {
            $stmt = $conn->prepare("UPDATE users SET nama_lengkap=?, email=?, no_hp=? WHERE id=?");
            $stmt->bind_param("sssi", $nama_lengkap, $email, $no_hp, $user_id);
            
            if ($stmt->execute()) {
                $_SESSION['nama_lengkap'] = $nama_lengkap;
                $success = 'Profil berhasil diupdate!';
            } else {
                $error = 'Gagal update profil!';
            }
            $stmt->close();
        }
        $check->close();
    }
    
    // Handle Change Password
    if (isset($_POST['change_password'])) {
        $password_lama = $_POST['password_lama'];
        $password_baru = $_POST['password_baru'];
        $konfirmasi_password = $_POST['konfirmasi_password'];
        
        if ($password_baru !== $konfirmasi_password) {
            $error = 'Konfirmasi password tidak cocok!';
        } else {
            // Verify old password
            $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            
            if (password_verify($password_lama, $result['password'])) {
                $new_password_hash = password_hash($password_baru, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $update->bind_param("si", $new_password_hash, $user_id);
                
                if ($update->execute()) {
                    $success = 'Password berhasil diubah!';
                } else {
                    $error = 'Gagal mengubah password!';
                }
                $update->close();
            } else {
                $error = 'Password lama tidak sesuai!';
            }
            $stmt->close();
        }
    }
}

// Get User Data
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$page_title = 'Profil Saya';
include '../includes/header.php';
?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
        <h1 class="h2"><i class="bi bi-person-circle"></i> Profil Saya</h1>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i><?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Profile Card -->
        <div class="col-md-4 mb-4">
            <div class="card">
                <div class="card-body text-center">
                    <div class="mb-3">
                        <?php if ($user['foto_profil'] && file_exists('../uploads/profil/' . $user['foto_profil'])): ?>
                            <img src="<?php echo BASE_URL; ?>uploads/profil/<?php echo htmlspecialchars($user['foto_profil']); ?>" 
                                 alt="Foto Profil" 
                                 class="rounded-circle mb-3" 
                                 style="width: 150px; height: 150px; object-fit: cover; border: 4px solid #00A8E8;">
                        <?php else: ?>
                            <i class="bi bi-person-circle" style="font-size: 150px; color: #00A8E8;"></i>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Upload/Delete Photo Form -->
                    <form method="POST" enctype="multipart/form-data" class="mb-3">
                        <div class="mb-2">
                            <input type="file" class="form-control form-control-sm" name="foto_profil" accept="image/jpeg,image/jpg,image/png" id="fotoInput">
                            <small class="text-muted">Max 2MB (JPG, PNG)</small>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" name="upload_foto" class="btn btn-primary btn-sm">
                                <i class="bi bi-upload me-1"></i>Upload Foto
                            </button>
                            <?php if ($user['foto_profil']): ?>
                                <button type="submit" name="delete_foto" class="btn btn-danger btn-sm" onclick="return confirm('Hapus foto profil?')">
                                    <i class="bi bi-trash me-1"></i>Hapus Foto
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                    
                    <h5 class="card-title"><?php echo htmlspecialchars($user['nama_lengkap']); ?></h5>
                    <p class="text-muted"><?php echo htmlspecialchars($user['email']); ?></p>
                    <span class="badge bg-primary"><?php echo strtoupper($user['role']); ?></span>
                    <hr>
                    <div class="text-start">
                        <p class="mb-2"><i class="bi bi-telephone me-2"></i> <?php echo htmlspecialchars($user['no_hp'] ?: '-'); ?></p>
                        <p class="mb-2"><i class="bi bi-calendar me-2"></i> Bergabung: <?php echo date('d M Y', strtotime($user['created_at'])); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Edit Profile Form -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="bi bi-pencil-square me-2"></i>Edit Profil
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nama_lengkap" value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">No. HP</label>
                            <input type="text" class="form-control" name="no_hp" value="<?php echo htmlspecialchars($user['no_hp'] ?: ''); ?>" placeholder="08xx-xxxx-xxxx">
                        </div>
                        <button type="submit" name="update_profile" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>

            <!-- Change Password Form -->
            <div class="card">
                <div class="card-header">
                    <i class="bi bi-key me-2"></i>Ubah Password
                </div>
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Password Lama <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password_lama" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password Baru <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password_baru" required minlength="6">
                            <small class="text-muted">Minimal 6 karakter</small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="konfirmasi_password" required minlength="6">
                        </div>
                        <button type="submit" name="change_password" class="btn btn-warning">
                            <i class="bi bi-shield-lock me-2"></i>Ubah Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Preview foto sebelum upload
document.getElementById('fotoInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            // Preview bisa ditambahkan di sini jika diperlukan
            console.log('File selected:', file.name);
        }
        reader.readAsDataURL(file);
    }
});
</script>

<?php include '../includes/footer.php'; ?>