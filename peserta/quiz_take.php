<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

$peserta_id = $_SESSION['user_id'];
$quiz_id = isset($_GET['quiz_id']) ? clean_input($_GET['quiz_id']) : 0;

// Get quiz details
$quiz_q = $conn->query("SELECT q.* FROM quiz q WHERE q.id = '$quiz_id' AND q.status = 'active'");
if ($quiz_q->num_rows == 0) {
    redirect('peserta/quiz.php');
}
$quiz = $quiz_q->fetch_assoc();

// Check if peserta sudah pernah ikut quiz ini
$existing = $conn->query("SELECT id FROM quiz_results WHERE quiz_id = '$quiz_id' AND peserta_id = '$peserta_id'");
if ($existing->num_rows > 0) {
    // Hapus jawaban sebelumnya jika ada
    $old_result = $existing->fetch_assoc();
    $conn->query("DELETE FROM quiz_responses WHERE quiz_id = '$quiz_id' AND peserta_id = '$peserta_id'");
    $conn->query("DELETE FROM quiz_results WHERE id = '{$old_result['id']}'");
}

// Get questions
$questions_q = $conn->query("SELECT * FROM quiz_questions WHERE quiz_id = '$quiz_id' ORDER BY urutan");
$total_questions = $questions_q->num_rows;

// Handle submit quiz
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_quiz'])) {
    $durasi_detik = clean_input($_POST['durasi_detik']);
    $total_benar = 0;
    
    // Save responses and check answers
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'answer_') === 0) {
            $question_id = str_replace('answer_', '', $key);
            $answer_id = clean_input($value);
            
            // Check if correct
            $check = $conn->query("SELECT is_correct FROM quiz_answers WHERE id = '$answer_id'");
            $answer = $check->fetch_assoc();
            $is_correct = $answer['is_correct'] ? 1 : 0;
            
            if ($is_correct) $total_benar++;
            
            // Save response
            $conn->query("INSERT INTO quiz_responses 
                         (quiz_id, peserta_id, question_id, answer_id, is_correct) 
                         VALUES ('$quiz_id', '$peserta_id', '$question_id', '$answer_id', '$is_correct')");
        }
    }
    
    // Calculate score
    $score = round(($total_benar / $total_questions) * 100);
    $status = $score >= $quiz['passing_score'] ? 'pass' : 'fail';
    
    // Save result
    $conn->query("INSERT INTO quiz_results 
                 (quiz_id, peserta_id, total_pertanyaan, jawaban_benar, score, status, waktu_mulai, waktu_selesai, durasi_detik)
                 VALUES ('$quiz_id', '$peserta_id', '$total_questions', '$total_benar', '$score', '$status', NOW(), NOW(), '$durasi_detik')");
    
    // Jika PASS, auto generate sertifikat
    if ($status == 'pass') {
        generate_certificate($quiz_id, $peserta_id, $conn);
    }
    
    redirect('peserta/quiz_result.php?quiz_id=' . $quiz_id);
}

function generate_certificate($quiz_id, $peserta_id, $conn) {
    // Get data yang diperlukan
    $quiz_q = $conn->query("SELECT * FROM quiz WHERE id = '$quiz_id'");
    $quiz = $quiz_q->fetch_assoc();
    
    $peserta_q = $conn->query("SELECT * FROM users WHERE id = '$peserta_id'");
    $peserta = $peserta_q->fetch_assoc();
    
    $kegiatan_q = $conn->query("SELECT nama_kegiatan FROM kegiatan WHERE id = '{$quiz['kegiatan_id']}'");
    $kegiatan = $kegiatan_q->fetch_assoc();
    
    $result_q = $conn->query("SELECT * FROM quiz_results WHERE quiz_id = '$quiz_id' AND peserta_id = '$peserta_id' ORDER BY id DESC LIMIT 1");
    $result = $result_q->fetch_assoc();
    
    // Generate nomor sertifikat unik
    $nomor_sertifikat = 'CERT-' . date('Ymd') . '-' . str_pad($peserta_id, 4, '0', STR_PAD_LEFT) . '-' . str_pad($quiz_id, 4, '0', STR_PAD_LEFT);
    
    // Generate QR code (placeholder)
    $qr_code = 'https://rumah-edukasi.local/verify-certificate.php?code=' . md5($nomor_sertifikat);
    
    // Insert sertifikat
    $conn->query("INSERT INTO sertifikat 
                 (nomor_sertifikat, quiz_result_id, kegiatan_id, peserta_id, judul_kegiatan, 
                  nama_peserta, score, tanggal_lulus, tanggal_expired, status)
                 VALUES 
                 ('$nomor_sertifikat', '{$result['id']}', '{$quiz['kegiatan_id']}', '$peserta_id', 
                  '{$kegiatan['nama_kegiatan']}', '{$peserta['nama_lengkap']}', '{$result['score']}', 
                  CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 'valid')");
}

$page_title = 'Mengerjakan Quiz - ' . $quiz['judul'];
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
    }
    
    .page-header {
        padding: 20px 15px !important;
    }
    
    .page-header h1 {
        font-size: 1.5rem !important;
    }
    
    .quiz-container {
        padding: 15px !important;
    }
    
    .question-card {
        padding: 15px !important;
    }
    
    .form-check {
        margin-bottom: 12px !important;
    }
}

.timer-warning {
    animation: pulse 1s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.7; }
}

.timer-box {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 15px;
    border-radius: 8px;
    text-align: center;
    font-weight: bold;
    margin-bottom: 20px;
}

.timer-display {
    font-size: 2rem;
}

.question-card {
    background: white;
    border-left: 4px solid #00A8E8;
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.question-number {
    display: inline-block;
    background: #00A8E8;
    color: white;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    margin-bottom: 10px;
}

.question-text {
    font-size: 1.1rem;
    font-weight: 500;
    margin-bottom: 15px;
    color: #2d2d2d;
}

.option-label {
    display: block;
    padding: 12px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    margin-bottom: 10px;
    cursor: pointer;
    transition: all 0.3s ease;
}

.option-label:hover {
    background: #f8f9fa;
    border-color: #00A8E8;
}

.option-label input:checked + .option-text {
    font-weight: 600;
    color: #00A8E8;
}

.option-label input:checked {
    border-color: #00A8E8;
    background: #e3f2fd;
}
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <!-- Back Button -->
    <a href="quiz.php" class="btn btn-secondary mb-3">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>

    <div class="quiz-container">
        <!-- Quiz Header -->
        <div class="mb-4">
            <h1><?php echo htmlspecialchars($quiz['judul']); ?></h1>
            <p class="text-muted">Durasi: <?php echo $quiz['durasi_menit']; ?> menit | Total: <?php echo $total_questions; ?> pertanyaan</p>
        </div>

        <!-- Timer -->
        <div class="timer-box" id="timerBox">
            <div class="timer-label">Waktu Tersisa</div>
            <div class="timer-display" id="timer">
                <span id="minutes">00</span>:<span id="seconds">00</span>
            </div>
        </div>

        <!-- Form -->
        <form method="POST" id="quizForm">
            <input type="hidden" name="durasi_detik" id="durasiDetik" value="0">

            <?php 
            $no = 1;
            while ($question = $questions_q->fetch_assoc()): 
                $answers_q = $conn->query("SELECT * FROM quiz_answers WHERE question_id = '{$question['id']}' ORDER BY urutan");
            ?>
                <div class="question-card animate-fade-in" style="animation-delay: <?php echo ($no * 0.1); ?>s;">
                    <span class="question-number">Pertanyaan <?php echo $no; ?></span>
                    <h5 class="question-text"><?php echo htmlspecialchars($question['pertanyaan']); ?></h5>

                    <div class="options">
                        <?php while ($answer = $answers_q->fetch_assoc()): ?>
                            <label class="option-label form-check">
                                <input type="radio" 
                                       name="answer_<?php echo $question['id']; ?>" 
                                       value="<?php echo $answer['id']; ?>"
                                       class="form-check-input" 
                                       required>
                                <span class="option-text"><?php echo htmlspecialchars($answer['jawaban']); ?></span>
                            </label>
                        <?php endwhile; ?>
                    </div>
                </div>
            <?php $no++; endwhile; ?>

            <!-- Submit Button -->
            <div class="d-grid gap-2 mt-4">
                <button type="submit" name="submit_quiz" class="btn btn-lg btn-modern-success" 
                        onclick="return confirm('Yakin ingin mengumpulkan jawaban?')">
                    <i class="bi bi-check-circle me-2"></i>Selesai & Kumpulkan Jawaban
                </button>
            </div>
        </form>
    </div>
</main>
    </div>
</div>

<script>
// Timer
const durationMinutes = <?php echo $quiz['durasi_menit']; ?>;
let timeLeftSeconds = durationMinutes * 60;
const durasiDetikInput = document.getElementById('durasiDetik');

function updateTimer() {
    const minutes = Math.floor(timeLeftSeconds / 60);
    const seconds = timeLeftSeconds % 60;
    
    document.getElementById('minutes').textContent = String(minutes).padStart(2, '0');
    document.getElementById('seconds').textContent = String(seconds).padStart(2, '0');
    
    durasiDetikInput.value = (durationMinutes * 60) - timeLeftSeconds;
    
    // Warning jika kurang dari 5 menit
    const timerBox = document.getElementById('timerBox');
    if (timeLeftSeconds < 300) {
        timerBox.classList.add('timer-warning');
        timerBox.style.background = 'linear-gradient(135deg, #f5576c 0%, #f093fb 100%)';
    }
    
    // Auto submit jika waktu habis
    if (timeLeftSeconds <= 0) {
        alert('Waktu sudah habis! Quiz akan dikumpulkan secara otomatis.');
        document.getElementById('quizForm').submit();
    }
    
    timeLeftSeconds--;
}

// Start timer
setInterval(updateTimer, 1000);
updateTimer();

// Prevent page reload
window.addEventListener('beforeunload', function(e) {
    e.preventDefault();
    e.returnValue = '';
    return 'Jawaban Anda belum dikumpulkan. Yakin ingin meninggalkan halaman?';
});
</script>

<?php include '../includes/footer.php'; ?>
