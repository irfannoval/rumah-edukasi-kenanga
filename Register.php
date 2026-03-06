<?php
require_once 'config/config.php';

// Redirect jika sudah login
if (is_logged_in()) {
    redirect('index.php');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = clean_input($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nama_lengkap = clean_input($_POST['nama_lengkap']);
    $email = clean_input($_POST['email']);
    $no_hp = clean_input($_POST['no_hp']);
    $alamat = clean_input($_POST['alamat']);
    
    // Validasi
    if (empty($username) || empty($password) || empty($nama_lengkap) || empty($email)) {
        $error = 'Semua field wajib diisi!';
    } elseif ($password !== $confirm_password) {
        $error = 'Password dan konfirmasi password tidak sama!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } else {
        $db = new Database();
        $conn = $db->connect();
        
        // Cek username sudah ada
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username atau email sudah digunakan!';
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user baru
            $stmt = $conn->prepare("INSERT INTO users (username, password, nama_lengkap, email, no_hp, alamat, role, status) VALUES (?, ?, ?, ?, ?, ?, 'peserta', 'aktif')");
            $stmt->bind_param("ssssss", $username, $hashed_password, $nama_lengkap, $email, $no_hp, $alamat);
            
            if ($stmt->execute()) {
                $success = 'Registrasi berhasil! Silakan login.';
            } else {
                $error = 'Terjadi kesalahan saat registrasi. Silakan coba lagi.';
            }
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
    <title>Registrasi - Rumah Edukasi Kenanga Indramayu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .register-container {
            max-width: 900px;
            width: 100%;
        }

        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
            animation: slideUp 0.6s ease;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .register-header {
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
            color: white;
            padding: 40px;
            text-align: center;
        }

        .register-header i {
            font-size: 4rem;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .register-header h2 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .register-header p {
            opacity: 0.9;
            font-size: 1.1rem;
        }

        .register-body {
            padding: 40px;
        }

        .form-label {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            border-radius: 10px;
            border: 2px solid #e3e6f0;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #00A8E8;
            box-shadow: 0 0 0 0.2rem rgba(0, 168, 232, 0.25);
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
            z-index: 10;
        }

        .has-icon .form-control {
            padding-left: 45px;
        }

        .btn-register {
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
            border: none;
            color: white;
            padding: 15px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 168, 232, 0.3);
            color: white;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #e3e6f0;
        }

        .login-link a {
            color: #00A8E8;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .login-link a:hover {
            color: #5C9F6B;
            text-decoration: underline;
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .password-strength {
            height: 5px;
            border-radius: 5px;
            margin-top: 8px;
            background: #e3e6f0;
            overflow: hidden;
        }

        .password-strength-bar {
            height: 100%;
            transition: all 0.3s ease;
        }

        .strength-weak { 
            width: 33%; 
            background: linear-gradient(90deg, #e74c3c 0%, #c0392b 100%);
        }

        .strength-medium { 
            width: 66%; 
            background: linear-gradient(90deg, #f39c12 0%, #e67e22 100%);
        }

        .strength-strong { 
            width: 100%; 
            background: linear-gradient(135deg, #00A8E8 0%, #5C9F6B 100%);
        }

        .password-strength-text {
            font-size: 0.85rem;
            margin-top: 5px;
        }

        @media (max-width: 768px) {
            .register-header {
                padding: 30px 20px;
            }

            .register-header h2 {
                font-size: 1.5rem;
            }

            .register-header i {
                font-size: 3rem;
            }

            .register-body {
                padding: 30px 20px;
            }

            .btn-register {
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <i class="bi bi-person-plus-fill"></i>
                <h2>Registrasi Peserta</h2>
                <p>Rumah Edukasi Kenanga Indramayu</p>
            </div>

            <div class="register-body">
                <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle-fill me-2"></i>
                    <?php echo $success; ?>
                    <div class="mt-3">
                        <a href="login.php" class="btn btn-success">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login Sekarang
                        </a>
                    </div>
                </div>
                <?php else: ?>
                    <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <?php echo $error; ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST" id="registerForm">
                        <div class="row">
                            <!-- Username -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-person me-2"></i>Username *
                                </label>
                                <div class="position-relative has-icon">
                                    <i class="bi bi-person input-icon"></i>
                                    <input type="text" class="form-control" name="username" 
                                           placeholder="Masukkan username" required>
                                </div>
                            </div>

                            <!-- Nama Lengkap -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-card-text me-2"></i>Nama Lengkap *
                                </label>
                                <div class="position-relative has-icon">
                                    <i class="bi bi-card-text input-icon"></i>
                                    <input type="text" class="form-control" name="nama_lengkap" 
                                           placeholder="Masukkan nama lengkap" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Email -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-envelope me-2"></i>Email *
                                </label>
                                <div class="position-relative has-icon">
                                    <i class="bi bi-envelope input-icon"></i>
                                    <input type="email" class="form-control" name="email" 
                                           placeholder="contoh@email.com" required>
                                </div>
                            </div>

                            <!-- No. HP -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-phone me-2"></i>No. HP
                                </label>
                                <div class="position-relative has-icon">
                                    <i class="bi bi-phone input-icon"></i>
                                    <input type="text" class="form-control" name="no_hp" 
                                           placeholder="08xx-xxxx-xxxx">
                                </div>
                            </div>
                        </div>

                        <!-- Alamat -->
                        <div class="mb-3">
                            <label class="form-label">
                                <i class="bi bi-geo-alt me-2"></i>Alamat
                            </label>
                            <textarea class="form-control" name="alamat" rows="3" 
                                      placeholder="Masukkan alamat lengkap"></textarea>
                        </div>

                        <div class="row">
                            <!-- Password -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-lock me-2"></i>Password *
                                </label>
                                <div class="position-relative has-icon">
                                    <i class="bi bi-lock input-icon"></i>
                                    <input type="password" class="form-control" name="password" 
                                           id="password" placeholder="Minimal 6 karakter" 
                                           required minlength="6">
                                </div>
                                <div class="password-strength">
                                    <div class="password-strength-bar" id="strengthBar"></div>
                                </div>
                                <small class="password-strength-text text-muted" id="strengthText">
                                    Minimal 6 karakter
                                </small>
                            </div>

                            <!-- Konfirmasi Password -->
                            <div class="col-md-6 mb-3">
                                <label class="form-label">
                                    <i class="bi bi-shield-check me-2"></i>Konfirmasi Password *
                                </label>
                                <div class="position-relative has-icon">
                                    <i class="bi bi-shield-check input-icon"></i>
                                    <input type="password" class="form-control" name="confirm_password" 
                                           id="confirmPassword" placeholder="Ketik ulang password" 
                                           required minlength="6">
                                </div>
                                <small class="text-muted" id="matchText"></small>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-register">
                            <i class="bi bi-person-plus me-2"></i>Daftar Sekarang
                        </button>

                        <div class="login-link">
                            <span class="text-muted">Sudah punya akun?</span>
                            <a href="login.php">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Login di sini
                            </a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Password strength checker
        const password = document.getElementById('password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');

        password.addEventListener('input', function() {
            const val = this.value;
            let strength = 0;

            if (val.length >= 6) strength++;
            if (val.length >= 10) strength++;
            if (/[a-z]/.test(val) && /[A-Z]/.test(val)) strength++;
            if (/\d/.test(val)) strength++;
            if (/[^a-zA-Z\d]/.test(val)) strength++;

            strengthBar.className = 'password-strength-bar';
            
            if (strength <= 2) {
                strengthBar.classList.add('strength-weak');
                strengthText.textContent = 'Password lemah';
                strengthText.style.color = '#e74c3c';
            } else if (strength <= 4) {
                strengthBar.classList.add('strength-medium');
                strengthText.textContent = 'Password sedang';
                strengthText.style.color = '#f39c12';
            } else {
                strengthBar.classList.add('strength-strong');
                strengthText.textContent = 'Password kuat';
                strengthText.style.color = '#00A8E8';
            }
        });

        // Password match checker
        const confirmPassword = document.getElementById('confirmPassword');
        const matchText = document.getElementById('matchText');

        confirmPassword.addEventListener('input', function() {
            if (this.value === password.value && this.value !== '') {
                matchText.textContent = '✓ Password cocok';
                matchText.style.color = '#00A8E8';
            } else if (this.value !== '') {
                matchText.textContent = '✗ Password tidak cocok';
                matchText.style.color = '#e74c3c';
            } else {
                matchText.textContent = '';
            }
        });
    </script>
</body>
</html>