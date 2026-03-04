<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password Admin - Rumah Edukasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .reset-container {
            max-width: 500px;
            width: 100%;
            padding: 20px;
        }
        .reset-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            padding: 40px;
        }
        .reset-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .reset-header i {
            font-size: 4rem;
            color: #00A8E8;
            margin-bottom: 20px;
        }
        .reset-header h2 {
            color: #2c3e50;
            font-weight: 600;
        }
        .alert {
            border-radius: 10px;
        }
        .btn-reset {
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            color: white;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,168,232,0.3);
            color: white;
        }
        .form-label {
            font-weight: 600;
            color: #2c3e50;
        }
        .form-control {
            border-radius: 10px;
            border: 2px solid #e3e6f0;
            padding: 12px;
        }
        .form-control:focus {
            border-color: #00A8E8;
            box-shadow: 0 0 0 0.2rem rgba(0,168,232,0.25);
        }
        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        .info-box h6 {
            color: #00A8E8;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .info-box ul {
            margin-bottom: 0;
            padding-left: 20px;
        }
        .info-box li {
            color: #6c757d;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="reset-container">
        <div class="reset-card">
            <div class="reset-header">
                <i class="bi bi-shield-lock"></i>
                <h2>Reset Password Admin</h2>
                <p class="text-muted mb-0">Rumah Edukasi Kenanga Indramayu</p>
            </div>

            <?php
            require_once 'config/config.php';

            $success = '';
            $error = '';

            if ($_SERVER['REQUEST_METHOD'] == 'POST') {
                $username = clean_input($_POST['username']);
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];

                if (empty($username) || empty($new_password) || empty($confirm_password)) {
                    $error = 'Semua field harus diisi!';
                } elseif ($new_password !== $confirm_password) {
                    $error = 'Konfirmasi password tidak cocok!';
                } elseif (strlen($new_password) < 6) {
                    $error = 'Password minimal 6 karakter!';
                } else {
                    $db = new Database();
                    $conn = $db->connect();

                    // Check if user exists and is admin
                    $stmt = $conn->prepare("SELECT id, role FROM users WHERE username = ?");
                    $stmt->bind_param("s", $username);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows == 0) {
                        $error = 'Username tidak ditemukan!';
                    } else {
                        $user = $result->fetch_assoc();
                        
                        if ($user['role'] !== 'admin') {
                            $error = 'User ini bukan admin! Hanya bisa reset password admin.';
                        } else {
                            // Update password
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
                            $update_stmt->bind_param("ss", $hashed_password, $username);

                            if ($update_stmt->execute()) {
                                $success = 'Password admin berhasil direset! Silakan login dengan password baru.';
                            } else {
                                $error = 'Gagal mereset password!';
                            }
                            $update_stmt->close();
                        }
                    }
                    $stmt->close();
                }
            }
            ?>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <div class="text-center mt-3">
                    <a href="login.php" class="btn btn-reset w-100">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Login Sekarang
                    </a>
                </div>
            <?php else: ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">
                            <i class="bi bi-person-circle me-2"></i>Username Admin
                        </label>
                        <input type="text" class="form-control" name="username" placeholder="Masukkan username admin" required autofocus>
                        <small class="text-muted">Default: admin</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            <i class="bi bi-key-fill me-2"></i>Password Baru
                        </label>
                        <input type="password" class="form-control" name="new_password" placeholder="Masukkan password baru" required minlength="6">
                        <small class="text-muted">Minimal 6 karakter</small>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">
                            <i class="bi bi-shield-check me-2"></i>Konfirmasi Password
                        </label>
                        <input type="password" class="form-control" name="confirm_password" placeholder="Ketik ulang password baru" required minlength="6">
                    </div>

                    <button type="submit" class="btn btn-reset w-100">
                        <i class="bi bi-shield-lock-fill me-2"></i>Reset Password Admin
                    </button>

                    <div class="text-center mt-3">
                        <a href="login.php" class="text-decoration-none">
                            <i class="bi bi-arrow-left me-2"></i>Kembali ke Login
                        </a>
                    </div>
                </form>

                <div class="info-box">
                    <h6><i class="bi bi-info-circle-fill me-2"></i>Informasi Penting:</h6>
                    <ul>
                        <li>Fitur ini hanya untuk reset password <strong>ADMIN</strong></li>
                        <li>Username default admin: <strong>admin</strong></li>
                        <li>Password baru minimal 6 karakter</li>
                        <li>Setelah reset, login dengan password baru</li>
                        <li>Untuk keamanan, hapus file ini setelah selesai</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>

        <div class="text-center mt-3">
            <small class="text-white">© 2026 Rumah Edukasi Kenanga Indramayu</small>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>