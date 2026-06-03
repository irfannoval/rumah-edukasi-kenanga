<?php
require_once '../config/config.php';
check_role(['pengajar']);

$db = new Database();
$conn = $db->connect();

$pengajar_id = $_SESSION['user_id'];
$quiz_id = isset($_GET['id']) ? clean_input($_GET['id']) : 0;

// Get quiz dan verify milik pengajar
$quiz_q = $conn->query("SELECT q.*, k.nama_kegiatan FROM quiz q 
                        LEFT JOIN kegiatan k ON q.kegiatan_id = k.id 
                        WHERE q.id = '$quiz_id' AND k.pengajar_id = '$pengajar_id'");
if ($quiz_q->num_rows == 0) {
    redirect('pengajar/quiz.php');
}
$quiz = $quiz_q->fetch_assoc();

// Get questions
$questions_q = $conn->query("SELECT * FROM quiz_questions WHERE quiz_id = '$quiz_id' ORDER BY urutan");

// Handle add question
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_question'])) {
    $pertanyaan = clean_input($_POST['pertanyaan']);
    $tipe = clean_input($_POST['tipe']);
    
    // Get max urutan
    $max_q = $conn->query("SELECT MAX(urutan) as max_urutan FROM quiz_questions WHERE quiz_id = '$quiz_id'");
    $max = $max_q->fetch_assoc();
    $urutan = ($max['max_urutan'] ?? 0) + 1;
    
    $query = "INSERT INTO quiz_questions (quiz_id, pertanyaan, tipe, urutan) VALUES ('$quiz_id', '$pertanyaan', '$tipe', '$urutan')";
    
    if ($conn->query($query)) {
        $question_id = $conn->insert_id;
        $_SESSION['success'] = "Pertanyaan berhasil ditambahkan!";
        redirect('pengajar/quiz_detail.php?id=' . $quiz_id . '#question-' . $question_id);
    } else {
        $_SESSION['error'] = "Gagal menambah pertanyaan!";
    }
}

// Handle add answer
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_answer'])) {
    $question_id = clean_input($_POST['question_id']);
    $jawaban = clean_input($_POST['jawaban']);
    $is_correct = isset($_POST['is_correct']) ? 1 : 0;
    
    // Get max urutan
    $max_q = $conn->query("SELECT MAX(urutan) as max_urutan FROM quiz_answers WHERE question_id = '$question_id'");
    $max = $max_q->fetch_assoc();
    $urutan = ($max['max_urutan'] ?? 0) + 1;
    
    $query = "INSERT INTO quiz_answers (question_id, jawaban, is_correct, urutan) VALUES ('$question_id', '$jawaban', '$is_correct', '$urutan')";
    
    if ($conn->query($query)) {
        $_SESSION['success'] = "Jawaban berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambah jawaban!";
    }
    redirect('pengajar/quiz_detail.php?id=' . $quiz_id . '#question-' . $question_id);
}

// Handle delete question
if (isset($_GET['delete_q'])) {
    $question_id = clean_input($_GET['delete_q']);
    $conn->query("DELETE FROM quiz_answers WHERE question_id = '$question_id'");
    $conn->query("DELETE FROM quiz_questions WHERE id = '$question_id'");
    $_SESSION['success'] = "Pertanyaan berhasil dihapus!";
    redirect('pengajar/quiz_detail.php?id=' . $quiz_id);
}

// Handle CSV import
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['import_csv'])) {
    require_once '../helpers/QuizImporter.php';
    
    // Run migration first
    require_once '../migrations/add_image_path_to_quiz_questions.php';
    
    if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] == 0) {
        $upload_dir = '../uploads/temp/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $file_tmp = $_FILES['csv_file']['tmp_name'];
        $file_name = basename($_FILES['csv_file']['name']);
        $file_path = $upload_dir . time() . '_' . $file_name;
        
        if (move_uploaded_file($file_tmp, $file_path)) {
            // Parse & import
            $importer = new QuizImporter($conn, $quiz_id, $pengajar_id);
            $parsed = $importer->parseCSV($file_path);
            
            if ($parsed) {
                if ($importer->import($parsed)) {
                    $_SESSION['success'] = "✅ Import berhasil! " . $importer->getSuccessCount() . " soal ditambahkan.";
                } else {
                    $_SESSION['error'] = "Import gagal. Periksa error di bawah.";
                }
                
                // Collect errors
                $errors = $importer->getErrors();
                if (!empty($errors)) {
                    $_SESSION['import_errors'] = $errors;
                }
            } else {
                $_SESSION['error'] = "Gagal parse CSV. " . implode(", ", $importer->getErrors());
            }
            
            // Cleanup temp file
            @unlink($file_path);
        } else {
            $_SESSION['error'] = "Gagal upload file";
        }
    } else {
        $_SESSION['error'] = "Silakan pilih file CSV";
    }
    
    redirect('pengajar/quiz_detail.php?id=' . $quiz_id);
}

// Download template CSV
if (isset($_GET['download_template'])) {
    require_once '../helpers/QuizImporter.php';
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="quiz_template_' . date('Y-m-d_H-i-s') . '.csv"');
    
    echo "\xEF\xBB\xBF"; // BOM for UTF-8
    echo QuizImporter::getTemplateCSV();
    exit;
}

// Handle publish/unpublish
if (isset($_GET['publish'])) {
    // Check minimal 1 pertanyaan
    $check = $conn->query("SELECT COUNT(*) as total FROM quiz_questions WHERE quiz_id = '$quiz_id'");
    $result = $check->fetch_assoc();
    
    if ($result['total'] == 0) {
        $_SESSION['error'] = "Quiz harus memiliki minimal 1 pertanyaan sebelum dipublikasikan!";
        redirect('pengajar/quiz_detail.php?id=' . $quiz_id);
    }
    
    // Check minimal 1 jawaban per pertanyaan
    $check2 = $conn->query("SELECT COUNT(DISTINCT qq.id) as total FROM quiz_questions qq
                           WHERE qq.quiz_id = '$quiz_id' AND NOT EXISTS 
                           (SELECT 1 FROM quiz_answers qa WHERE qa.question_id = qq.id)");
    $result2 = $check2->fetch_assoc();
    
    if ($result2['total'] > 0) {
        $_SESSION['error'] = "Semua pertanyaan harus memiliki minimal 1 jawaban!";
        redirect('pengajar/quiz_detail.php?id=' . $quiz_id);
    }
    
    // Check minimal 1 jawaban benar per pertanyaan
    $check3 = $conn->query("SELECT COUNT(DISTINCT qq.id) as total FROM quiz_questions qq
                           WHERE qq.quiz_id = '$quiz_id' AND NOT EXISTS 
                           (SELECT 1 FROM quiz_answers qa WHERE qa.question_id = qq.id AND qa.is_correct = 1)");
    $result3 = $check3->fetch_assoc();
    
    if ($result3['total'] > 0) {
        $_SESSION['error'] = "Setiap pertanyaan harus memiliki minimal 1 jawaban yang benar!";
        redirect('pengajar/quiz_detail.php?id=' . $quiz_id);
    }
    
    $new_status = $_GET['publish'] == '1' ? 'active' : 'draft';
    $conn->query("UPDATE quiz SET status = '$new_status' WHERE id = '$quiz_id'");
    $_SESSION['success'] = "Status quiz berhasil diubah menjadi " . ($new_status == 'active' ? 'Aktif' : 'Draft') . "!";
    redirect('pengajar/quiz_detail.php?id=' . $quiz_id);
}

$page_title = 'Detail Quiz - ' . $quiz['judul'];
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
    
    .modern-card {
        margin-bottom: 15px !important;
    }
    
    .card-header {
        padding: 15px !important;
    }
    
    .card-body {
        padding: 15px !important;
    }
    
    .btn {
        font-size: 0.85rem !important;
        padding: 8px 12px !important;
    }
    
    .table {
        font-size: 0.85rem !important;
    }
}
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <!-- Page Header -->
    <div class="page-header animate-fade-in">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1><i class="bi bi-question-circle me-2"></i><?php echo htmlspecialchars($quiz['judul']); ?></h1>
                <p class="text-muted mb-0">
                    <i class="bi bi-calendar-event me-1"></i><?php echo htmlspecialchars($quiz['nama_kegiatan']); ?>
                </p>
            </div>
            <div>
                <?php if ($quiz['status'] == 'draft'): ?>
                    <a href="?id=<?php echo $quiz_id; ?>&publish=1" class="btn btn-modern-success me-2">
                        <i class="bi bi-check-circle me-1"></i>Publikasikan
                    </a>
                <?php else: ?>
                    <a href="?id=<?php echo $quiz_id; ?>&publish=0" class="btn btn-modern-warning me-2">
                        <i class="bi bi-pause-circle me-1"></i>Batalkan Publikasi
                    </a>
                <?php endif; ?>
                <a href="quiz.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Kembali
                </a>
            </div>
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

    <?php if (isset($_SESSION['import_errors']) && !empty($_SESSION['import_errors'])): ?>
        <div class="alert alert-warning alert-dismissible fade show animate-fade-in" role="alert">
            <i class="bi bi-exclamation-circle me-2"></i>
            <strong>Peringatan Import:</strong>
            <ul class="mb-0 mt-2 small">
                <?php 
                foreach ($_SESSION['import_errors'] as $error) {
                    echo "<li>$error</li>";
                }
                unset($_SESSION['import_errors']);
                ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Quiz Info -->
    <div class="modern-card animate-fade-in mb-4">
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <small class="text-muted">Durasi</small>
                    <p><strong><?php echo $quiz['durasi_menit']; ?> Menit</strong></p>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Passing Score</small>
                    <p><strong><?php echo $quiz['passing_score']; ?>%</strong></p>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Status</small>
                    <p>
                        <?php
                        $status_class = $quiz['status'] == 'active' ? 'bg-success' : 'bg-warning';
                        ?>
                        <span class="badge <?php echo $status_class; ?>"><?php echo ucfirst($quiz['status']); ?></span>
                    </p>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Total Pertanyaan</small>
                    <p><strong><?php echo $questions_q->num_rows; ?> Pertanyaan</strong></p>
                </div>
            </div>
            <?php if ($quiz['deskripsi']): ?>
                <hr>
                <small class="text-muted">Deskripsi</small>
                <p><?php echo htmlspecialchars($quiz['deskripsi']); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Add Question Button -->
    <div class="mb-4 d-flex gap-2 flex-wrap">
        <button type="button" class="btn btn-modern-primary" data-bs-toggle="modal" data-bs-target="#modalAddQuestion">
            <i class="bi bi-plus-circle me-2"></i>Tambah Pertanyaan
        </button>
        
        <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalImportCSV">
            <i class="bi bi-upload me-2"></i>Import dari CSV/Excel
        </button>
        
        <a href="?id=<?php echo $quiz_id; ?>&download_template=1" class="btn btn-outline-secondary">
            <i class="bi bi-download me-2"></i>Download Template CSV
        </a>
    </div>

    <!-- Questions List -->
    <?php 
    $no = 1;
    while ($question = $questions_q->fetch_assoc()): 
        $answers_q = $conn->query("SELECT * FROM quiz_answers WHERE question_id = '{$question['id']}' ORDER BY urutan");
    ?>
        <div class="modern-card animate-fade-in mb-4" id="question-<?php echo $question['id']; ?>">
            <div class="card-header bg-light">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h5 class="mb-1">
                            <span class="badge bg-primary me-2"><?php echo $no++; ?></span>
                            <?php echo htmlspecialchars($question['pertanyaan']); ?>
                        </h5>
                        <small class="text-muted"><?php echo ucfirst(str_replace('_', ' ', $question['tipe'])); ?></small>
                    </div>
                    <a href="?id=<?php echo $quiz_id; ?>&delete_q=<?php echo $question['id']; ?>" 
                       class="btn btn-sm btn-modern-danger"
                       onclick="return confirm('Yakin hapus pertanyaan ini?')">
                        <i class="bi bi-trash"></i>
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if ($answers_q->num_rows > 0): ?>
                    <div class="answer-list mb-3">
                        <?php $ans_no = 1; while ($answer = $answers_q->fetch_assoc()): ?>
                            <div class="answer-item p-3 mb-2 border rounded-2" style="background: <?php echo $answer['is_correct'] ? '#d4edda' : '#f8f9fa'; ?>">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="flex-grow-1">
                                        <input type="radio" class="form-check-input" 
                                               <?php echo $answer['is_correct'] ? 'checked' : ''; ?> disabled>
                                        <span class="ms-2"><?php echo htmlspecialchars($answer['jawaban']); ?></span>
                                        <?php if ($answer['is_correct']): ?>
                                            <span class="badge bg-success ms-2">Jawaban Benar</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" 
                            data-bs-toggle="modal" 
                            data-bs-target="#modalAddAnswer"
                            onclick="document.getElementById('question_id_input').value = '<?php echo $question['id']; ?>'">
                        <i class="bi bi-plus-circle me-1"></i>Tambah Jawaban
                    </button>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <small>Belum ada jawaban. Tambahkan jawaban untuk pertanyaan ini.</small>
                    </div>
                    <button type="button" class="btn btn-sm btn-warning" 
                            data-bs-toggle="modal" 
                            data-bs-target="#modalAddAnswer"
                            onclick="document.getElementById('question_id_input').value = '<?php echo $question['id']; ?>'">
                        <i class="bi bi-plus-circle me-1"></i>Tambah Jawaban
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endwhile; ?>

    <?php if ($questions_q->num_rows == 0): ?>
        <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p>Belum ada pertanyaan. Tambahkan pertanyaan untuk memulai!</p>
        </div>
    <?php endif; ?>
</main>

<!-- Modal Add Question -->
<div class="modal fade" id="modalAddQuestion" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Pertanyaan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Pertanyaan *</label>
                        <textarea class="form-control" name="pertanyaan" rows="3" required></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Tipe Pertanyaan *</label>
                        <select class="form-select" name="tipe" required>
                            <option value="multiple_choice">Multiple Choice (Pilihan Ganda)</option>
                            <option value="true_false">True/False (Benar/Salah)</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_question" class="btn btn-modern-primary">
                        <i class="bi bi-check-circle me-1"></i>Tambah
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Add Answer -->
<div class="modal fade" id="modalAddAnswer" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Jawaban</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="question_id" id="question_id_input">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Jawaban *</label>
                        <textarea class="form-control" name="jawaban" rows="2" required></textarea>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_correct" id="isCorrect">
                        <label class="form-check-label" for="isCorrect">
                            <strong>Ini adalah jawaban yang benar</strong>
                        </label>
                        <small class="d-block mt-2 text-muted">Setiap pertanyaan harus memiliki minimal 1 jawaban yang benar!</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="add_answer" class="btn btn-modern-primary">
                        <i class="bi bi-check-circle me-1"></i>Tambah
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Import CSV -->
<div class="modal fade" id="modalImportCSV" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Import Soal dari CSV/Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        <strong>Format CSV:</strong>
                        <ul class="mb-0 mt-2 small">
                            <li><strong>Kolom 1:</strong> Pertanyaan (wajib)</li>
                            <li><strong>Kolom 2-5:</strong> Jawaban 1-4 (minimal 2 jawaban)</li>
                            <li><strong>Kolom 6:</strong> Index Jawaban Benar (0, 1, 2, 3...)</li>
                            <li><strong>Kolom 7:</strong> Tipe (optional: multiple_choice, true_false)</li>
                            <li><strong>Kolom 8:</strong> Path Gambar (optional)</li>
                        </ul>
                    </div>

                    <div class="mb-3">
                        <label class="form-label"><i class="bi bi-file-earmark-spreadsheet me-2"></i>File CSV/Excel</label>
                        <input type="file" class="form-control" name="csv_file" accept=".csv,.xlsx,.xls" required>
                        <small class="text-muted d-block mt-2">
                            💡 Tip: Gunakan template CSV yang sudah disediakan untuk memudahkan pengisian data
                        </small>
                    </div>

                    <div class="mb-3">
                        <a href="?id=<?php echo $quiz_id; ?>&download_template=1" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-download me-1"></i>Download Template CSV
                        </a>
                    </div>

                    <div class="accordion" id="accordionExample">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseExample">
                                    📋 Contoh Format CSV
                                </button>
                            </h2>
                            <div id="collapseExample" class="accordion-collapse collapse" data-bs-parent="#accordionExample">
                                <div class="accordion-body">
                                    <pre style="font-size: 0.85rem; background: #f5f5f5; padding: 10px; border-radius: 5px;">Pertanyaan,Jawaban 1,Jawaban 2,Jawaban 3,Jawaban 4,Jawaban Benar,Tipe,Gambar
"Apa kepanjangan HTML?","Hyper Text Markup Language","High Tech Modern Language","Home Tool Markup Language","","0","multiple_choice",""
"Ibu kota Indonesia?","Jakarta","Surabaya","Bandung","Medan","0","multiple_choice",""</pre>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="import_csv" class="btn btn-modern-primary">
                        <i class="bi bi-upload me-1"></i>Import Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
