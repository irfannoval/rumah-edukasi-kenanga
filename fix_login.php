<?php
/**
 * FILE DIAGNOSA & FIX LOGIN
 * Simpan sebagai: fix_login.php di folder rumah_edukasi
 * Akses: http://localhost/rumah_edukasi/fix_login.php
 */

require_once 'config/database.php';

echo "<h2>🔧 DIAGNOSA & FIX LOGIN PROBLEM</h2>";
echo "<hr>";

// 1. CEK KONEKSI DATABASE
echo "<h3>1. Cek Koneksi Database</h3>";
$db = new Database();
$conn = $db->connect();

if ($conn) {
    echo "✅ Koneksi database BERHASIL!<br><br>";
} else {
    echo "❌ Koneksi database GAGAL! Cek config/database.php<br><br>";
    exit;
}

// 2. CEK TABEL USERS
echo "<h3>2. Cek Tabel Users</h3>";
$check_table = $conn->query("SHOW TABLES LIKE 'users'");
if ($check_table->num_rows > 0) {
    echo "✅ Tabel 'users' ada!<br><br>";
} else {
    echo "❌ Tabel 'users' TIDAK ADA! Import database dulu!<br><br>";
    exit;
}

// 3. CEK DATA USER
echo "<h3>3. Data User di Database</h3>";
$result = $conn->query("SELECT id, username, nama_lengkap, role, status, LEFT(password, 20) as pwd_preview FROM users");

if ($result->num_rows > 0) {
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'>
            <th>ID</th>
            <th>Username</th>
            <th>Nama</th>
            <th>Role</th>
            <th>Status</th>
            <th>Password (Preview)</th>
          </tr>";
    
    while ($user = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td><strong>" . $user['username'] . "</strong></td>";
        echo "<td>" . $user['nama_lengkap'] . "</td>";
        echo "<td>" . $user['role'] . "</td>";
        echo "<td>" . $user['status'] . "</td>";
        echo "<td><code>" . $user['pwd_preview'] . "...</code></td>";
        echo "</tr>";
    }
    echo "</table><br>";
} else {
    echo "❌ Tidak ada data user! Database kosong!<br><br>";
}

// 4. TEST PASSWORD VERIFY
echo "<h3>4. Test Password Verify</h3>";

$test_passwords = [
    'password',
    'password123',
    'admin',
    '123456'
];

$stmt = $conn->prepare("SELECT username, password FROM users WHERE username = 'admin'");
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();

if ($admin) {
    echo "Testing username: <strong>admin</strong><br>";
    echo "Password hash di DB: <code>" . substr($admin['password'], 0, 30) . "...</code><br><br>";
    
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>Password yang Dicoba</th><th>Hasil</th></tr>";
    
    $password_found = false;
    foreach ($test_passwords as $pwd) {
        $verify = password_verify($pwd, $admin['password']);
        $result_text = $verify ? "✅ COCOK!" : "❌ Tidak cocok";
        $color = $verify ? "green" : "red";
        
        echo "<tr>";
        echo "<td><strong>" . $pwd . "</strong></td>";
        echo "<td style='color: $color;'>" . $result_text . "</td>";
        echo "</tr>";
        
        if ($verify) {
            $password_found = true;
            $correct_password = $pwd;
        }
    }
    echo "</table><br>";
    
    if ($password_found) {
        echo "✅ <strong style='color: green;'>Password ditemukan: '$correct_password'</strong><br><br>";
    } else {
        echo "❌ <strong style='color: red;'>Tidak ada password yang cocok dari list testing!</strong><br><br>";
    }
} else {
    echo "❌ User 'admin' tidak ditemukan!<br><br>";
}

// 5. OPSI FIX
echo "<hr>";
echo "<h3>5. Perbaiki Password</h3>";

if (isset($_GET['fix']) && $_GET['fix'] == 'yes') {
    echo "<div style='background: #ffffcc; padding: 15px; border: 2px solid orange;'>";
    echo "<strong>⚠️ SEDANG MEMPERBAIKI...</strong><br><br>";
    
    // Hash password "password"
    $new_password = password_hash('password', PASSWORD_DEFAULT);
    
    // Update semua user
    $update_sql = "UPDATE users SET password = ? WHERE username IN ('admin', 'pengajar1', 'peserta1')";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("s", $new_password);
    
    if ($stmt->execute()) {
        echo "✅ <strong style='color: green;'>PASSWORD BERHASIL DIRESET!</strong><br><br>";
        echo "Gunakan kredensial berikut untuk login:<br>";
        echo "<ul>";
        echo "<li><strong>Username:</strong> admin | <strong>Password:</strong> password</li>";
        echo "<li><strong>Username:</strong> pengajar1 | <strong>Password:</strong> password</li>";
        echo "<li><strong>Username:</strong> peserta1 | <strong>Password:</strong> password</li>";
        echo "</ul>";
        echo "<a href='login.php' style='display: inline-block; background: green; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-top: 10px;'>🚀 COBA LOGIN SEKARANG</a>";
    } else {
        echo "❌ <strong style='color: red;'>Gagal update password!</strong><br>";
        echo "Error: " . $conn->error;
    }
    
    echo "</div>";
} else {
    echo "<div style='background: #ffeeee; padding: 15px; border: 2px solid red;'>";
    echo "<p><strong>Mau reset password semua user jadi 'password'?</strong></p>";
    echo "<a href='?fix=yes' style='display: inline-block; background: red; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>🔧 FIX SEKARANG</a>";
    echo "</div>";
}

echo "<hr>";
echo "<h3>6. Cek File Login.php</h3>";

$login_file = 'login.php';
if (file_exists($login_file)) {
    echo "✅ File login.php ada<br>";
    
    // Cek apakah ada kode debug yang masih tertinggal
    $login_content = file_get_contents($login_file);
    
    if (strpos($login_content, 'echo "User ditemukan:') !== false || 
        strpos($login_content, 'echo "Verify:') !== false) {
        echo "⚠️ <strong style='color: orange;'>PERINGATAN: Masih ada kode debug di login.php!</strong><br>";
        echo "Hapus semua baris yang ada 'echo' untuk debugging!<br>";
    } else {
        echo "✅ Tidak ada kode debug yang mengganggu<br>";
    }
} else {
    echo "❌ File login.php tidak ditemukan!<br>";
}

$conn->close();
?>

<style>
body {
    font-family: Arial, sans-serif;
    margin: 20px;
    background: #f5f5f5;
}
h2, h3 {
    color: #333;
}
code {
    background: #f0f0f0;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: monospace;
}
</style>
