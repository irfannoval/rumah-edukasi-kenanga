<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

$success = '';
$error = '';
$kegiatan_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get kegiatan info
if ($kegiatan_id > 0) {
    $stmt = $conn->prepare("SELECT k.*, u.nama_lengkap as nama_pengajar 
                            FROM kegiatan k 
                            LEFT JOIN users u ON k.pengajar_id = u.id 
                            WHERE k.id = ? AND k.status = 'aktif'");
    $stmt->bind_param("i", $kegiatan_id);
    $stmt->execute();
    $kegiatan = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$kegiatan) {
        $_SESSION['error'] = 'Kegiatan tidak ditemukan!';
        redirect('peserta/kegiatan.php');
    }
    
    // Cek sudah daftar atau belum
    $stmt = $conn->prepare("SELECT status_pendaftaran FROM pendaftaran_peserta WHERE kegiatan_id = ? AND peserta_id = ?");
    $stmt->bind_param("ii", $kegiatan_id, $_SESSION['user_id']);
    $stmt->execute();
    $pendaftaran = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$pendaftaran || $pendaftaran['status_pendaftaran'] != 'diterima') {
        $_SESSION['error'] = 'Anda belum terdaftar atau belum disetujui untuk kegiatan ini!';
        redirect('peserta/kegiatan.php');
    }
    
    // Cek sudah absen hari ini atau belum
    $today = date('Y-m-d');
    $stmt = $conn->prepare("SELECT id FROM absensi WHERE kegiatan_id = ? AND peserta_id = ? AND tanggal_absen = ?");
    $stmt->bind_param("iis", $kegiatan_id, $_SESSION['user_id'], $today);
    $stmt->execute();
    $sudah_absen = $stmt->get_result()->num_rows > 0;
    $stmt->close();
}

// Process absensi
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_absensi'])) {
    $foto_base64 = $_POST['foto_absen'];
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    
    // Validasi foto
    if (empty($foto_base64)) {
        $error = 'Foto absensi harus diambil!';
    } else {
        // Decode base64 image
        $foto_parts = explode(";base64,", $foto_base64);
        $foto_base64_decode = base64_decode($foto_parts[1]);
        
        // Generate filename
        $foto_name = 'absen_' . $_SESSION['user_id'] . '_' . time() . '.jpg';
        $foto_path = UPLOAD_FOTO_DIR . $foto_name;
        
        // Save image
        if (file_put_contents($foto_path, $foto_base64_decode)) {
            // Hitung jarak
            $jarak = calculate_distance($latitude, $longitude, $kegiatan['latitude'], $kegiatan['longitude']);
            
            // Cek apakah dalam radius
            if ($jarak > $kegiatan['radius_meter']) {
                $error = 'Anda berada di luar radius lokasi kegiatan! (Jarak: ' . round($jarak) . ' meter)';
                unlink($foto_path); // Hapus foto
            } else {
                // Tentukan status kehadiran
                $waktu_absen = date('H:i:s');
                $waktu_mulai = $kegiatan['waktu_mulai'];
                $batas_terlambat = date('H:i:s', strtotime($waktu_mulai . ' + ' . $kegiatan['batas_terlambat'] . ' minutes'));
                
                if ($waktu_absen <= $waktu_mulai) {
                    $status_kehadiran = 'Hadir';
                } elseif ($waktu_absen <= $batas_terlambat) {
                    $status_kehadiran = 'Terlambat';
                } else {
                    $status_kehadiran = 'Alpha';
                }
                
                // Insert absensi
                $stmt = $conn->prepare("INSERT INTO absensi (kegiatan_id, peserta_id, tanggal_absen, waktu_absen, foto_absen, latitude, longitude, jarak_meter, status_kehadiran) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("iisssddds", $kegiatan_id, $_SESSION['user_id'], $today, $waktu_absen, $foto_name, $latitude, $longitude, $jarak, $status_kehadiran);
                
                if ($stmt->execute()) {
                    // Create notification
                    create_notification($_SESSION['user_id'], 'Absensi Berhasil', 
                        'Absensi Anda untuk kegiatan ' . $kegiatan['nama_kegiatan'] . ' telah berhasil. Status: ' . $status_kehadiran, 
                        'success');
                    
                    $_SESSION['success'] = 'Absensi berhasil! Status: ' . $status_kehadiran;
                    redirect('peserta/absensi.php');
                } else {
                    $error = 'Gagal menyimpan absensi!';
                }
                $stmt->close();
            }
        } else {
            $error = 'Gagal menyimpan foto!';
        }
    }
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-camera-fill me-2"></i>Absensi Kegiatan</h1>
                <a href="kegiatan.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-2"></i>Kembali
                </a>
            </div>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($sudah_absen): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle-fill me-2"></i>Anda sudah melakukan absensi untuk kegiatan ini hari ini.
            </div>
            <?php endif; ?>
            
            <div class="row">
                <div class="col-lg-5">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Info Kegiatan</h5>
                        </div>
                        <div class="card-body">
                            <h6><?php echo $kegiatan['nama_kegiatan']; ?></h6>
                            <hr>
                            <table class="table table-sm">
                                <tr>
                                    <td width="40%"><i class="bi bi-calendar3 me-2"></i>Tanggal</td>
                                    <td><?php echo format_date($kegiatan['tanggal_mulai']); ?></td>
                                </tr>
                                <tr>
                                    <td><i class="bi bi-clock me-2"></i>Waktu</td>
                                    <td><?php echo format_time($kegiatan['waktu_mulai']); ?> - <?php echo format_time($kegiatan['waktu_selesai']); ?></td>
                                </tr>
                                <tr>
                                    <td><i class="bi bi-geo-alt me-2"></i>Lokasi</td>
                                    <td><?php echo $kegiatan['lokasi']; ?></td>
                                </tr>
                                <tr>
                                    <td><i class="bi bi-person me-2"></i>Pengajar</td>
                                    <td><?php echo $kegiatan['nama_pengajar']; ?></td>
                                </tr>
                                <tr>
                                    <td><i class="bi bi-bullseye me-2"></i>Radius</td>
                                    <td><?php echo $kegiatan['radius_meter']; ?> meter</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-camera-video me-2"></i>Ambil Foto & Lokasi</h5>
                        </div>
                        <div class="card-body">
                            <?php if (!$sudah_absen): ?>
                            <form method="POST" id="formAbsensi">
                                <div class="text-center mb-3">
                                    <video id="video" width="100%" height="auto" autoplay style="border: 2px solid #ddd; border-radius: 8px; max-height: 400px;"></video>
                                    <canvas id="canvas" style="display:none;"></canvas>
                                </div>
                                
                                <div class="d-grid gap-2 mb-3">
                                    <button type="button" class="btn btn-primary btn-lg" id="btnCapture">
                                        <i class="bi bi-camera-fill me-2"></i>Ambil Foto
                                    </button>
                                </div>
                                
                                <div id="previewSection" style="display:none;">
                                    <div class="text-center mb-3">
                                        <img id="preview" src="" alt="Preview" style="max-width: 100%; border: 2px solid #ddd; border-radius: 8px;">
                                    </div>
                                    
                                    <div class="alert alert-info">
                                        <p class="mb-2"><strong>Lokasi GPS:</strong></p>
                                        <p class="mb-0">Latitude: <span id="displayLat">-</span></p>
                                        <p class="mb-0">Longitude: <span id="displayLong">-</span></p>
                                        <p class="mb-0">Jarak: <span id="displayDistance">-</span> meter</p>
                                    </div>
                                    
                                    <input type="hidden" name="foto_absen" id="fotoAbsen">
                                    <input type="hidden" name="latitude" id="latitude">
                                    <input type="hidden" name="longitude" id="longitude">
                                    
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="submit_absensi" class="btn btn-success btn-lg">
                                            <i class="bi bi-check-circle-fill me-2"></i>Submit Absensi
                                        </button>
                                        <button type="button" class="btn btn-secondary" id="btnRetake">
                                            <i class="bi bi-arrow-counterclockwise me-2"></i>Ambil Ulang
                                        </button>
                                    </div>
                                </div>
                            </form>
                            <?php else: ?>
                            <div class="alert alert-success text-center">
                                <i class="bi bi-check-circle-fill" style="font-size: 3rem;"></i>
                                <h5 class="mt-3">Absensi Sudah Tercatat</h5>
                                <p>Anda sudah melakukan absensi hari ini.</p>
                                <a href="absensi.php" class="btn btn-primary">Lihat Riwayat Absensi</a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
const video = document.getElementById('video');
const canvas = document.getElementById('canvas');
const preview = document.getElementById('preview');
const btnCapture = document.getElementById('btnCapture');
const btnRetake = document.getElementById('btnRetake');
const previewSection = document.getElementById('previewSection');
const kegiatanLat = <?php echo $kegiatan['latitude']; ?>;
const kegiatanLong = <?php echo $kegiatan['longitude']; ?>;

// Start camera
if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
    navigator.mediaDevices.getUserMedia({ video: true })
        .then(function(stream) {
            video.srcObject = stream;
            video.play();
        })
        .catch(function(err) {
            alert('Tidak dapat mengakses kamera: ' + err.message);
        });
}

// Capture photo
btnCapture.addEventListener('click', function() {
    // Get GPS location
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function(position) {
            const userLat = position.coords.latitude;
            const userLong = position.coords.longitude;
            
            // Calculate distance
            const distance = calculateDistance(userLat, userLong, kegiatanLat, kegiatanLong);
            
            // Capture image
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            
            const imageData = canvas.toDataURL('image/jpeg');
            preview.src = imageData;
            document.getElementById('fotoAbsen').value = imageData;
            document.getElementById('latitude').value = userLat;
            document.getElementById('longitude').value = userLong;
            document.getElementById('displayLat').textContent = userLat.toFixed(6);
            document.getElementById('displayLong').textContent = userLong.toFixed(6);
            document.getElementById('displayDistance').textContent = Math.round(distance);
            
            // Hide video, show preview
            video.style.display = 'none';
            btnCapture.style.display = 'none';
            previewSection.style.display = 'block';
        }, function(error) {
            alert('Tidak dapat mengakses lokasi GPS: ' + error.message);
        });
    } else {
        alert('Browser Anda tidak mendukung Geolocation');
    }
});

// Retake photo
btnRetake.addEventListener('click', function() {
    video.style.display = 'block';
    btnCapture.style.display = 'block';
    previewSection.style.display = 'none';
});

// Calculate distance (Haversine formula)
function calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371e3; // Earth radius in meters
    const φ1 = lat1 * Math.PI / 180;
    const φ2 = lat2 * Math.PI / 180;
    const Δφ = (lat2 - lat1) * Math.PI / 180;
    const Δλ = (lon2 - lon1) * Math.PI / 180;
    
    const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
              Math.cos(φ1) * Math.cos(φ2) *
              Math.sin(Δλ/2) * Math.sin(Δλ/2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
    
    return R * c; // Distance in meters
}
</script>

<?php
$db->close();
include '../includes/footer.php';
?>
