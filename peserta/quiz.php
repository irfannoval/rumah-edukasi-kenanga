<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

$peserta_id = $_SESSION['user_id'];

// Get all quiz dari kegiatan yang peserta ikuti
$quiz_query = "SELECT q.*, k.nama_kegiatan, k.id as kegiatan_id,
               (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = q.id) as total_pertanyaan,
               (SELECT id FROM quiz_results WHERE quiz_id = q.id AND peserta_id = '$peserta_id' LIMIT 1) as sudah_ikut
               FROM quiz q
               LEFT JOIN kegiatan k ON q.kegiatan_id = k.id
               WHERE q.status = 'active' 
               AND q.kegiatan_id IN (
                   SELECT kegiatan_id FROM pendaftaran_peserta 
                   WHERE peserta_id = '$peserta_id' AND status_pendaftaran = 'diterima'
               )
               ORDER BY q.created_at DESC";
$quiz_result = $conn->query($quiz_query);

$page_title = 'Quiz';
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>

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
    
    .quiz-card {
        margin-bottom: 15px !important;
    }
    
    .btn {
        font-size: 0.85rem !important;
        padding: 8px 12px !important;
    }
    
    .card {
        margin-bottom: 15px !important;
    }
}

@media (max-width: 576px) {
    .page-header h1 {
        font-size: 1.3rem !important;
    }
    
    .quiz-card {
        padding: 15px !important;
    }
}

.quiz-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    border-left: 4px solid #00A8E8;
}

.quiz-card:hover {
    box-shadow: 0 4px 16px rgba(0,0,0,0.15);
    transform: translateY(-2px);
}

.quiz-card h5 {
    color: #2d2d2d;
    font-weight: 600;
}

.quiz-badge {
    display: inline-block;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 500;
}

.quiz-badge.available {
    background: #d4edda;
    color: #155724;
}

.quiz-badge.completed {
    background: #cfe2ff;
    color: #084298;
}

.quiz-badge.pending {
    background: #fff3cd;
    color: #856404;
}

.quiz-info {
    display: flex;
    gap: 20px;
    margin: 15px 0;
    flex-wrap: wrap;
}

.quiz-info-item {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.9rem;
    color: #6c757d;
}

.quiz-info-item i {
    color: #00A8E8;
    font-size: 1rem;
}
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <!-- Page Header -->
    <div class="page-header animate-fade-in">
        <div>
            <h1><i class="bi bi-question-circle me-2"></i>Quiz Kegiatan</h1>
            <p class="text-muted mb-0">Ikuti quiz untuk menguji pemahaman Anda dan dapatkan sertifikat</p>
        </div>
    </div>

    <!-- Quiz List -->
    <div class="animate-fade-in">
        <?php if ($quiz_result->num_rows > 0): ?>
            <div class="row">
                <?php while ($quiz = $quiz_result->fetch_assoc()): 
                    $sudah_ikut = !is_null($quiz['sudah_ikut']);
                ?>
                    <div class="col-md-6 mb-4 animate-fade-in">
                        <div class="quiz-card">
                            <!-- Header -->
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="mb-2"><?php echo htmlspecialchars($quiz['judul']); ?></h5>
                                    <small class="text-muted d-block mb-2">
                                        <i class="bi bi-tags me-1"></i><?php echo htmlspecialchars($quiz['nama_kegiatan']); ?>
                                    </small>
                                </div>
                                <?php if ($sudah_ikut): ?>
                                    <span class="quiz-badge completed">Sudah Dikerjakan</span>
                                <?php else: ?>
                                    <span class="quiz-badge available">Tersedia</span>
                                <?php endif; ?>
                            </div>

                            <!-- Info -->
                            <div class="quiz-info">
                                <div class="quiz-info-item">
                                    <i class="bi bi-clock"></i>
                                    <span><?php echo $quiz['durasi_menit']; ?> menit</span>
                                </div>
                                <div class="quiz-info-item">
                                    <i class="bi bi-question-lg"></i>
                                    <span><?php echo $quiz['total_pertanyaan']; ?> pertanyaan</span>
                                </div>
                                <div class="quiz-info-item">
                                    <i class="bi bi-target"></i>
                                    <span>Min. <?php echo $quiz['passing_score']; ?>%</span>
                                </div>
                            </div>

                            <!-- Deskripsi -->
                            <?php if ($quiz['deskripsi']): ?>
                                <p class="text-muted small mb-3">
                                    <?php echo htmlspecialchars($quiz['deskripsi']); ?>
                                </p>
                            <?php endif; ?>

                            <!-- Button -->
                            <div class="d-grid gap-2">
                                <a href="quiz_take.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                   class="btn btn-modern-primary">
                                    <i class="bi bi-play-circle me-2"></i>
                                    <?php echo $sudah_ikut ? 'Ulang Quiz' : 'Mulai Quiz'; ?>
                                </a>
                                <?php if ($sudah_ikut): ?>
                                    <a href="quiz_result.php?quiz_id=<?php echo $quiz['id']; ?>" 
                                       class="btn btn-outline-info btn-sm">
                                        <i class="bi bi-bar-chart me-1"></i>Lihat Hasil
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <p>Tidak ada quiz tersedia</p>
                <small class="text-muted">Daftar kegiatan terlebih dahulu untuk mengakses quiz</small>
            </div>
        <?php endif; ?>
    </div>
</main>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
            