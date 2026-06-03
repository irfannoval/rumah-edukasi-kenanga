<?php
require_once '../config/config.php';
check_role(['pengajar']);

$db = new Database();
$conn = $db->connect();

$pengajar_id = $_SESSION['user_id'];

// Get all quiz dari kegiatan pengajar
$quiz_query = "SELECT q.*, k.nama_kegiatan,
               (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as total_pertanyaan,
               (SELECT COUNT(*) FROM quiz_results WHERE quiz_id = q.id) as total_peserta,
               (SELECT COUNT(*) FROM quiz_results WHERE quiz_id = q.id AND status = 'pass') as peserta_lulus
               FROM quiz q
               LEFT JOIN kegiatan k ON q.kegiatan_id = k.id
               WHERE k.pengajar_id = '$pengajar_id'
               ORDER BY q.created_at DESC";
$quiz_result = $conn->query($quiz_query);

// Handle create quiz
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_quiz'])) {
    $kegiatan_id = clean_input($_POST['kegiatan_id']);
    $judul = clean_input($_POST['judul']);
    $deskripsi = clean_input($_POST['deskripsi']);
    $passing_score = clean_input($_POST['passing_score']);
    $durasi_menit = clean_input($_POST['durasi_menit']);
    
    // Verify kegiatan milik pengajar ini
    $check = $conn->query("SELECT id FROM kegiatan WHERE id = '$kegiatan_id' AND pengajar_id = '$pengajar_id'");
    if ($check->num_rows == 0) {
        $_SESSION['error'] = "Kegiatan tidak ditemukan atau bukan milik Anda!";
        redirect('pengajar/quiz.php');
    }
    
    $query = "INSERT INTO quiz (kegiatan_id, judul, deskripsi, passing_score, durasi_menit, status, created_by)
              VALUES ('$kegiatan_id', '$judul', '$deskripsi', '$passing_score', '$durasi_menit', 'draft', '$pengajar_id')";
    
    if ($conn->query($query)) {
        $new_quiz_id = $conn->insert_id;
        $_SESSION['success'] = "Quiz berhasil dibuat! Silakan tambahkan pertanyaan.";
        redirect('pengajar/quiz_detail.php?id=' . $new_quiz_id);
    } else {
        $_SESSION['error'] = "Gagal membuat quiz: " . $conn->error;
    }
}

// Handle delete quiz
if (isset($_GET['delete'])) {
    $quiz_id = clean_input($_GET['delete']);
    
    // Verify quiz milik pengajar ini
    $check = $conn->query("SELECT q.id FROM quiz q 
                          LEFT JOIN kegiatan k ON q.kegiatan_id = k.id 
                          WHERE q.id = '$quiz_id' AND k.pengajar_id = '$pengajar_id'");
    if ($check->num_rows == 0) {
        $_SESSION['error'] = "Quiz tidak ditemukan!";
        redirect('pengajar/quiz.php');
    }
    
    // Delete related data
    $conn->query("DELETE FROM quiz_answers WHERE question_id IN (SELECT id FROM quiz_questions WHERE quiz_id = '$quiz_id')");
    $conn->query("DELETE FROM quiz_questions WHERE quiz_id = '$quiz_id'");
    $conn->query("DELETE FROM quiz_responses WHERE quiz_id = '$quiz_id'");
    $conn->query("DELETE FROM quiz_results WHERE quiz_id = '$quiz_id'");
    $conn->query("DELETE FROM quiz WHERE id = '$quiz_id'");
    
    $_SESSION['success'] = "Quiz berhasil dihapus!";
    redirect('pengajar/quiz.php');
}

$page_title = 'Kelola Quiz Saya';
include '../includes/header.php';
?>

<style>
/* ========== RESPONSIVE MOBILE ========== */
@media (max-width: 768px) {
    main.col-md-9,
    main.ms-sm-auto,
    main.col-lg-10 {
        padding-left: 15px !important;
        padding-right: 15px !important;
        padding-top: 20px !important;
    }
    
    .page-header {
        padding: 20px 15px !important;
    }
    
    .page-header h1 {
        font-size: 1.5rem !important;
    }
    
    .modern-card {
        margin-bottom: 15px !important;
    }
    
    .modern-card .card-header {
        font-size: 0.95rem !important;
        padding: 15px !important;
    }
    
    .modern-card .card-body {
        padding: 15px !important;
    }
    
    .table {
        font-size: 0.85rem !important;
    }
    
    .btn {
        font-size: 0.85rem !important;
        padding: 8px 12px !important;
    }
}

@media (max-width: 576px) {
    .page-header h1 {
        font-size: 1.3rem !important;
    }
    
    .table th, .table td {
        padding: 8px 4px !important;
    }
}
</style>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <!-- Page Header -->
    <div class="page-header animate-fade-in">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1><i class="bi bi-question-circle me-2"></i>Kelola Quiz Saya</h1>
                <p class="text-muted mb-0">Buat dan kelola quiz untuk kegiatan Anda</p>
            </div>
            <button type="button" class="btn btn-modern-primary" data-bs-toggle="modal" data-bs-target="#modalCreateQuiz">
                <i class="bi bi-plus-circle me-2"></i>Buat Quiz Baru
            </button>
        </div>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show animate-fade-in" role="alert">
            <i class="bi bi-check-circle me-2"></i>
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show animate-fade-in" role="alert">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Quiz List -->
    <div class="modern-card animate-fade-in">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-list-check me-2"></i>Daftar Quiz Saya</h5>
        </div>
        <div class="card-body">
            <?php if ($quiz_result->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table modern-table">
                        <thead>
                            <tr>
                                <th>Judul Quiz</th>
                                <th>Kegiatan</th>
                                <th>Passing Score</th>
                                <th>Peserta/Lulus</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($quiz = $quiz_result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($quiz['judul']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo $quiz['durasi_menit']; ?> menit | <?php echo $quiz['total_pertanyaan']; ?> pertanyaan</small>
                                    </td>
                                    <td><?php echo htmlspecialchars($quiz['nama_kegiatan']); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $quiz['passing_score']; ?>%</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?php echo $quiz['total_peserta']; ?></span>
                                        <span class="badge bg-success"><?php echo $quiz['peserta_lulus']; ?></span>
                                    </td>
                                    <td>
                                        <?php 
                                        $status_class = $quiz['status'] == 'active' ? 'bg-success' : ($quiz['status'] == 'draft' ? 'bg-warning' : 'bg-danger');
                                        $status_text = ucfirst($quiz['status']);
                                        ?>
                                        <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="quiz_detail.php?id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-modern-info" title="Edit">
                                                <i class="bi bi-pencil-square"></i>
                                            </a>
                                            <a href="quiz_results.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-modern-success" title="Lihat Hasil">
                                                <i class="bi bi-bar-chart"></i>
                                            </a>
                                            <a href="?delete=<?php echo $quiz['id']; ?>" class="btn btn-sm btn-modern-danger" 
                                               onclick="return confirm('Yakin hapus quiz ini beserta semua data?')" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <p>Belum ada quiz. Buat quiz baru untuk memulai!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
    </div>
</div>

<!-- Modal Create Quiz -->
<div class="modal fade" id="modalCreateQuiz" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Buat Quiz Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pilih Kegiatan Anda *</label>
                        <select class="form-select" name="kegiatan_id" required>
                            <option value="">-- Pilih Kegiatan --</option>
                            <?php
                            $kegiatan_q = $conn->query("SELECT id, nama_kegiatan FROM kegiatan WHERE pengajar_id = '$pengajar_id' AND status = 'aktif' ORDER BY nama_kegiatan");
                            while ($k = $kegiatan_q->fetch_assoc()) {
                                echo "<option value='{$k['id']}'>" . htmlspecialchars($k['nama_kegiatan']) . "</option>";
                            }
                            ?>
                        </select>
                        <small class="text-muted d-block mt-2">Hanya kegiatan Anda yang aktif yang dapat dipilih</small>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Judul Quiz *</label>
                        <input type="text" class="form-control" name="judul" placeholder="Contoh: Quiz Evaluasi Sesi 1" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Deskripsi</label>
                        <textarea class="form-control" name="deskripsi" rows="3" placeholder="Jelaskan tujuan quiz"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Passing Score (%)</label>
                            <input type="number" class="form-control" name="passing_score" value="70" min="0" max="100" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Durasi (Menit)</label>
                            <input type="number" class="form-control" name="durasi_menit" value="30" min="1" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="create_quiz" class="btn btn-modern-primary">
                        <i class="bi bi-check-circle me-1"></i>Buat Quiz
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
