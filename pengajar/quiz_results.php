<?php
require_once '../config/config.php';
check_role(['pengajar']);

$db = new Database();
$conn = $db->connect();

$pengajar_id = $_SESSION['user_id'];
$quiz_id = isset($_GET['quiz_id']) ? clean_input($_GET['quiz_id']) : 0;

// Get quiz dan verify milik pengajar
$quiz_q = $conn->query("SELECT q.*, k.nama_kegiatan FROM quiz q 
                        LEFT JOIN kegiatan k ON q.kegiatan_id = k.id 
                        WHERE q.id = '$quiz_id' AND k.pengajar_id = '$pengajar_id'");
if ($quiz_q->num_rows == 0) {
    redirect('quiz.php');
}
$quiz = $quiz_q->fetch_assoc();

// Get quiz results
$results_q = $conn->query("SELECT qr.*, u.nama_lengkap, u.email,
                          (SELECT COUNT(*) FROM quiz_questions WHERE quiz_id = '$quiz_id') as total_pertanyaan
                          FROM quiz_results qr
                          JOIN users u ON qr.peserta_id = u.id
                          WHERE qr.quiz_id = '$quiz_id'
                          ORDER BY qr.created_at DESC");

// Calculate statistics
$stats_q = $conn->query("SELECT 
                        COUNT(*) as total_peserta,
                        SUM(CASE WHEN status = 'pass' THEN 1 ELSE 0 END) as total_lulus,
                        SUM(CASE WHEN status = 'fail' THEN 1 ELSE 0 END) as total_gagal,
                        AVG(score) as avg_score,
                        MAX(score) as max_score,
                        MIN(score) as min_score,
                        AVG(durasi_detik) as avg_durasi
                        FROM quiz_results
                        WHERE quiz_id = '$quiz_id'");
$stats = $stats_q->fetch_assoc();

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
    
    .stat-card {
        margin-bottom: 15px !important;
    }
    
    .stat-card .card-body {
        padding: 20px !important;
    }
    
    .modern-card {
        margin-bottom: 15px !important;
    }
    
    .table {
        font-size: 0.85rem !important;
    }
    
    .btn {
        font-size: 0.85rem !important;
        padding: 8px 12px !important;
    }
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 4px solid #00A8E8;
    margin-bottom: 20px;
}

.stat-value {
    font-size: 2.5rem;
    font-weight: 700;
    color: #00A8E8;
}

.stat-label {
    font-size: 0.9rem;
    color: #6c757d;
    margin-top: 10px;
}

.score-badge {
    padding: 6px 12px;
    border-radius: 6px;
    font-weight: 600;
    font-size: 0.9rem;
}

.score-badge.pass {
    background: #d4edda;
    color: #155724;
}

.score-badge.fail {
    background: #f8d7da;
    color: #721c24;
}
</style>

<main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
    <!-- Page Header -->
    <div class="page-header animate-fade-in">
        <div class="d-flex justify-content-between align-items-center flex-wrap">
            <div>
                <h1><i class="bi bi-bar-chart me-2"></i>Hasil Quiz</h1>
                <p class="text-muted mb-0">
                    <strong><?php echo htmlspecialchars($quiz['judul']); ?></strong> - 
                    <?php echo htmlspecialchars($quiz['nama_kegiatan']); ?>
                </p>
            </div>
            <a href="quiz.php" class="btn btn-secondary">
                <i class="bi bi-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>

    <!-- Statistics Cards -->
    <?php if ($stats['total_peserta'] > 0): ?>
        <div class="row animate-fade-in mb-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-value"><?php echo $stats['total_peserta']; ?></div>
                    <div class="stat-label">Total Peserta</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #28a745;">
                    <div class="stat-value" style="color: #28a745;"><?php echo $stats['total_lulus']; ?></div>
                    <div class="stat-label">Lulus</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #dc3545;">
                    <div class="stat-value" style="color: #dc3545;"><?php echo $stats['total_gagal']; ?></div>
                    <div class="stat-label">Tidak Lulus</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card" style="border-left-color: #ffc107;">
                    <div class="stat-value" style="color: #ffc107;"><?php echo round($stats['avg_score']); ?>%</div>
                    <div class="stat-label">Rata-rata Score</div>
                </div>
            </div>
        </div>

        <!-- Additional Stats -->
        <div class="modern-card animate-fade-in mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-3">
                        <small class="text-muted">Score Tertinggi</small>
                        <p><strong><?php echo round($stats['max_score']); ?>%</strong></p>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Score Terendah</small>
                        <p><strong><?php echo round($stats['min_score']); ?>%</strong></p>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Pass Rate</small>
                        <p><strong><?php echo round(($stats['total_lulus'] / $stats['total_peserta']) * 100); ?>%</strong></p>
                    </div>
                    <div class="col-md-3">
                        <small class="text-muted">Waktu Tempuh Rata-rata</small>
                        <p><strong><?php echo round($stats['avg_durasi'] / 60); ?> menit</strong></p>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Results Table -->
    <div class="modern-card animate-fade-in">
        <div class="card-header">
            <h5 class="mb-0"><i class="bi bi-list-check me-2"></i>Hasil Peserta</h5>
        </div>
        <div class="card-body">
            <?php if ($results_q->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table modern-table">
                        <thead>
                            <tr>
                                <th>Nama Peserta</th>
                                <th>Score</th>
                                <th>Jawaban Benar</th>
                                <th>Status</th>
                                <th>Waktu Tempuh</th>
                                <th>Tanggal Mengerjakan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($result = $results_q->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($result['nama_lengkap']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($result['email']); ?></small>
                                    </td>
                                    <td>
                                        <span class="score-badge <?php echo $result['status']; ?>">
                                            <?php echo $result['score']; ?>%
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo $result['jawaban_benar']; ?>/<?php echo $result['total_pertanyaan']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($result['status'] == 'pass') {
                                            echo '<span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Lulus</span>';
                                        } else {
                                            echo '<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Tidak Lulus</span>';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <small><?php echo floor($result['durasi_detik'] / 60); ?> menit</small>
                                    </td>
                                    <td>
                                        <small><?php echo date('d M Y H:i', strtotime($result['created_at'])); ?></small>
                                    </td>
                                    <td>
                                        <a href="quiz_detail_result.php?result_id=<?php echo $result['id']; ?>" 
                                           class="btn btn-sm btn-outline-info" title="Lihat Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-inbox"></i>
                    <p>Belum ada peserta yang mengerjakan quiz ini</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
