<?php
require_once 'config/config.php';

// Redirect jika sudah login
if (is_logged_in()) {
    switch ($_SESSION['role']) {
        case 'admin':
            redirect('admin/dashboard.php');
            break;
        case 'pengajar':
            redirect('pengajar/dashboard.php');
            break;
        case 'peserta':
            redirect('peserta/dashboard.php');
            break;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        $db = new Database();
        $conn = $db->connect();
        
        $stmt = $conn->prepare("SELECT id, username, password, nama_lengkap, role, status, foto_profil FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            if ($user['status'] == 'nonaktif') {
                $error = 'Akun Anda tidak aktif. Silakan hubungi administrator.';
            } elseif (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['foto_profil'] = $user['foto_profil'];
                
                // Redirect berdasarkan role
                switch ($user['role']) {
                    case 'admin':
                        redirect('admin/dashboard.php');
                        break;
                    case 'pengajar':
                        redirect('pengajar/dashboard.php');
                        break;
                    case 'peserta':
                        redirect('peserta/dashboard.php');
                        break;
                }
            } else {
                $error = 'Username atau password salah!';
            }
        } else {
            $error = 'Username atau password salah!';
        }
        
        $stmt->close();
        $db->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Rumah Edukasi Kenanga Indramayu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .login-header {
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 30px;
            text-align: center;
        }
        .logo-container {
            width: 120px;
            height: 120px;
            margin: 0 auto 15px;
            background: white;
            border-radius: 50%;
            padding: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .logo-container img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }
        .login-body {
            padding: 40px;
        }
        .form-control:focus {
            border-color: #00A8E8;
            box-shadow: 0 0 0 0.2rem rgba(0, 168, 232, 0.25);
        }
        .btn-login {
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
            border: none;
            padding: 12px;
            font-weight: 600;
        }
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 168, 232, 0.4);
        }
        a {
            color: #00A8E8 !important;
        }
        a:hover {
            color: #5C9F6B !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card">
                    <div class="login-header">
                        <div class="logo-container">
                            <img src="uploads/logo_rumah_edukasi.jpg" alt="Logo Rumah Edukasi Kenanga">
                        </div>
                        <h3 class="mt-3 mb-0">Rumah Edukasi</h3>
                        <p class="mb-0">Kenanga Indramayu</p>
                    </div>
                    <div class="login-body">
                        <h5 class="text-center mb-4">Silakan Login</h5>
                        
                        <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">
                                    <i class="bi bi-person-fill me-1"></i>Username
                                </label>
                                <input type="text" class="form-control" name="username" required autofocus>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label">
                                    <i class="bi bi-lock-fill me-1"></i>Password
                                </label>
                                <input type="password" class="form-control" name="password" required>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-login w-100 mb-3">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Login
                            </button>
                        </form>
                        
                        <div class="text-center">
                            <p class="mb-0">Belum punya akun?</p>
                            <a href="register.php" class="text-decoration-none">Daftar Sekarang</a>
                        </div>
                        
                        <hr class="my-3">
                        
                        <div class="text-center text-muted small">
                            <p class="mb-0">Login Demo:</p>
                            <p class="mb-0">Admin: admin / password</p>
                            <p class="mb-0">Pengajar: pengajar1 / password</p>
                            <p class="mb-0">Peserta: peserta1 / password</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>