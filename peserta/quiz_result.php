<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

$peserta_id = $_SESSION['user_id'];
$quiz_id = isset($_GET['quiz_id']) ? clean_input($_GET['quiz_id']) : 0;

// Get quiz
$quiz_q = $conn->query("SELECT * FROM quiz WHERE id = '$quiz_id'");
if ($quiz_q->num_rows == 0) {
    redirect('peserta/quiz.php');
}
$quiz = $quiz_q->fetch_assoc();

// Get result
$result_q = $conn->query("SELECT * FROM quiz_results WHERE quiz_id = '$quiz_id' AND peserta_id = '$peserta_id' ORDER BY id DESC LIMIT 1");
if ($result_q->num_rows == 0) {
    redirect('peserta/quiz.php');
}
$result = $result_q->fetch_assoc();

// Get certificate jika PASS
$cert = null;
if ($result['status'] == 'pass') {
    $cert_q = $conn->query("SELECT * FROM sertifikat WHERE quiz_result_id = '{$result['id']}'");
    if ($cert_q->num_rows > 0) {
        $cert = $cert_q->fetch_assoc();
    }
}

// Get peserta info
$peserta_q = $conn->query("SELECT * FROM users WHERE id = '$peserta_id'");
$peserta = $peserta_q->fetch_assoc();

// Get kegiatan
$kegiatan_q = $conn->query("SELECT * FROM kegiatan WHERE id = '{$quiz['kegiatan_id']}'");
$kegiatan = $kegiatan_q->fetch_assoc();

// Get jawaban peserta
$responses_q = $conn->query("SELECT qr.*, qq.pertanyaan, qa.jawaban as jawaban_dipilih, qa.is_correct 
                             FROM quiz_responses qr
                             JOIN quiz_questions qq ON qr.question_id = qq.id
                             JOIN quiz_answers qa ON qr.answer_id = qa.id
                             WHERE qr.quiz_id = '$quiz_id' AND qr.peserta_id = '$peserta_id'
                             ORDER BY qq.urutan");

$page_title = 'Hasil Quiz - ' . $quiz['judul'];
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
    }
    
    .page-header {
        padding: 20px 15px !important;
    }
    
    .page-header h1 {
        font-size: 1.5rem !important;
    }
    
    .result-card {
        padding: 15px !important;
    }
    
    .score-display {
        font-size: 2.5rem !important;
    }
    
    .btn {
        font-size: 0.85rem !important;
        padding: 8px 12px !important;
        margin-bottom: 8px;
    }
}

.result-card {
    background: white;
    border-radius: 12px;
    padding: 30px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    margin-bottom: 20px;
    text-align: center;
}

.score-circle {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 20px;
    font-weight: bold;
    color: white;
}

.score-circle.pass {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
}

.score-circle.fail {
    background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
}

.score-display {
    font-size: 3rem;
    font-weight: 900;
}

.result-status {
    font-size: 1.5rem;
    font-weight: 600;
    margin: 20px 0;
}

.result-info {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 15px;
    margin-top: 30px;
    padding-top: 30px;
    border-top: 1px solid #e0e0e0;
}

.info-item {
    text-align: center;
}

.info-label {
    font-size: 0.9rem;
    color: #6c757d;
    margin-bottom: 5px;
}

.info-value {
    font-size: 1.5rem;
    font-weight: 600;
    color: #00A8E8;
}

.certificate-box {
    background: linear-gradient(135deg, #ffd89b 0%, #19547b 100%);
    color: white;
    padding: 30px;
    border-radius: 12px;
    margin-top: 30px;
    text-align: center;
}

.certificate-box h3 {
    margin-bottom: 10px;
}

.answer-item {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 15px;
    border-left: 4px solid #6c757d;
}

.answer-item.correct {
    background: #d4edda;
    border-left-color: #28a745;
}

.answer-item.wrong {
    background: #f8d7da;
    border-left-color: #dc3545;
}

.answer-text {
    margin-top: 10px;
    font-size: 0.9rem;
}
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <!-- Page Header -->
    <div class="page-header animate-fade-in mb-4">
        <div>
            <h1><i class="bi bi-check-circle me-2"></i>Hasil Quiz</h1>
            <p class="text-muted mb-0"><?php echo htmlspecialchars($quiz['judul']); ?></p>
        </div>
    </div>

    <!-- Result Card -->
    <div class="result-card animate-fade-in" style="animation-delay: 0.1s;">
        <div class="score-circle <?php echo $result['status']; ?>">
            <div class="score-display"><?php echo $result['score']; ?>%</div>
        </div>

        <div class="result-status">
            <?php if ($result['status'] == 'pass'): ?>
                <span style="color: #28a745;"><i class="bi bi-check-circle me-2"></i>LULUS</span>
            <?php else: ?>
                <span style="color: #dc3545;"><i class="bi bi-x-circle me-2"></i>BELUM LULUS</span>
            <?php endif; ?>
        </div>

        <p class="text-muted mb-0">
            Nilai minimum untuk lulus: <strong><?php echo $quiz['passing_score']; ?>%</strong>
        </p>

        <div class="result-info">
            <div class="info-item">
                <div class="info-label">Jawaban Benar</div>
                <div class="info-value"><?php echo $result['jawaban_benar']; ?>/<?php echo $result['total_pertanyaan']; ?></div>
            </div>
            <div class="info-item">
                <div class="info-label">Waktu Tempuh</div>
                <div class="info-value"><?php echo floor($result['durasi_detik'] / 60); ?> menit</div>
            </div>
            <div class="info-item">
                <div class="info-label">Tanggal</div>
                <div class="info-value"><?php echo date('d M Y', strtotime($result['created_at'])); ?></div>
            </div>
        </div>

        <?php if ($result['status'] == 'pass' && $cert): ?>
            <div class="certificate-box">
                <i class="bi bi-award" style="font-size: 2rem;"></i>
                <h3>Selamat!</h3>
                <p class="mb-3">Anda telah menyelesaikan quiz dengan sukses</p>
                <p class="small mb-3">Sertifikat Anda telah dibuat dan siap diunduh</p>
                <a href="sertifikat_download.php?cert_id=<?php echo $cert['id']; ?>" 
                   class="btn btn-light" style="color: #19547b;">
                    <i class="bi bi-download me-1"></i>Download Sertifikat PDF
                </a>
            </div>
        <?php elseif ($result['status'] == 'fail'): ?>
            <div style="background: #fff3cd; padding: 20px; border-radius: 8px; margin-top: 20px;">
                <p class="mb-0">
                    <i class="bi bi-info-circle me-2"></i>
                    Nilai Anda belum mencapai standar minimum. Silakan ulang quiz untuk meningkatkan nilai.
                </p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Detail Jawaban -->
    <div class="modern-card animate-fade-in" style="animation-delay: 0.2s;">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-list-check me-2"></i>Detail Jawaban Anda</h5>
        </div>
        <div class="card-body">
            <?php 
            $no = 1;
            while ($response = $responses_q->fetch_assoc()): 
                $is_correct = $response['is_correct'];
            ?>
                <div class="answer-item <?php echo $is_correct ? 'correct' : 'wrong'; ?>">
                    <div>
                        <strong>Pertanyaan <?php echo $no; ?>:</strong> <?php echo htmlspecialchars($response['pertanyaan']); ?>
                    </div>
                    <div class="answer-text">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="small text-muted">Jawaban Anda:</span>
                                <div><?php echo htmlspecialchars($response['jawaban_dipilih']); ?></div>
                            </div>
                            <span class="badge <?php echo $is_correct ? 'bg-success' : 'bg-danger'; ?>">
                                <i class="bi <?php echo $is_correct ? 'bi-check-circle' : 'bi-x-circle'; ?> me-1"></i>
                                <?php echo $is_correct ? 'Benar' : 'Salah'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php $no++; endwhile; ?>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="d-flex gap-2 mt-4 flex-wrap">
        <a href="quiz.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Quiz
        </a>
        <?php if ($result['status'] == 'fail'): ?>
            <a href="quiz_take.php?quiz_id=<?php echo $quiz_id; ?>" class="btn btn-modern-primary">
                <i class="bi bi-repeat me-1"></i>Ulang Quiz
            </a>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
