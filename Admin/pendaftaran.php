<?php
require_once '../config/config.php';
check_role(['admin']);

$db = new Database();
$conn = $db->connect();

$success = '';
$error = '';

// Handle Approve/Reject
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        $stmt = $conn->prepare("UPDATE pendaftaran_peserta SET status_pendaftaran = 'diterima' WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // Get pendaftaran info for notification
            $stmt2 = $conn->prepare("SELECT p.peserta_id, k.nama_kegiatan FROM pendaftaran_peserta p JOIN kegiatan k ON p.kegiatan_id = k.id WHERE p.id = ?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
            $result = $stmt2->get_result()->fetch_assoc();
            
            // Create notification
            create_notification($result['peserta_id'], 'Pendaftaran Disetujui', 
                'Selamat! Pendaftaran Anda untuk kegiatan "' . $result['nama_kegiatan'] . '" telah disetujui. Anda dapat mulai melakukan absensi.', 
                'success');
            
            $success = 'Pendaftaran berhasil disetujui!';
            $stmt2->close();
        } else {
            $error = 'Gagal menyetujui pendaftaran!';
        }
        $stmt->close();
        
    } elseif ($action == 'reject') {
        $stmt = $conn->prepare("UPDATE pendaftaran_peserta SET status_pendaftaran = 'ditolak' WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // Get pendaftaran info for notification
            $stmt2 = $conn->prepare("SELECT p.peserta_id, k.nama_kegiatan FROM pendaftaran_peserta p JOIN kegiatan k ON p.kegiatan_id = k.id WHERE p.id = ?");
            $stmt2->bind_param("i", $id);
            $stmt2->execute();
            $result = $stmt2->get_result()->fetch_assoc();
            
            // Create notification
            create_notification($result['peserta_id'], 'Pendaftaran Ditolak', 
                'Mohon maaf, pendaftaran Anda untuk kegiatan "' . $result['nama_kegiatan'] . '" tidak dapat disetujui.', 
                'error');
            
            $success = 'Pendaftaran berhasil ditolak!';
            $stmt2->close();
        } else {
            $error = 'Gagal menolak pendaftaran!';
        }
        $stmt->close();
    }
}

// Get all pendaftaran
$query = "SELECT p.*, k.nama_kegiatan, u.nama_lengkap as nama_peserta, u.email, u.no_hp
          FROM pendaftaran_peserta p
          JOIN kegiatan k ON p.kegiatan_id = k.id
          JOIN users u ON p.peserta_id = u.id
          ORDER BY p.tanggal_daftar DESC";
$result = $conn->query($query);

// Count pending
$pending_count = $conn->query("SELECT COUNT(*) as total FROM pendaftaran_peserta WHERE status_pendaftaran = 'pending'")->fetch_assoc()['total'];

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="bi bi-clipboard-plus me-2"></i>Kelola Pendaftaran
                    <?php if ($pending_count > 0): ?>
                    <span class="badge bg-warning"><?php echo $pending_count; ?> Pending</span>
                    <?php endif; ?>
                </h1>
            </div>
            
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>
            
            <div class="card modern-card animate-fade-in">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal Daftar</th>
                                    <th>Peserta</th>
                                    <th>Email</th>
                                    <th>No. HP</th>
                                    <th>Kegiatan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($row = $result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo format_datetime($row['tanggal_daftar']); ?></td>
                                    <td><?php echo $row['nama_peserta']; ?></td>
                                    <td><?php echo $row['email']; ?></td>
                                    <td><?php echo $row['no_hp'] ?? '-'; ?></td>
                                    <td><?php echo $row['nama_kegiatan']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo get_status_badge($row['status_pendaftaran']); ?>">
                                            <?php echo ucfirst($row['status_pendaftaran']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['status_pendaftaran'] == 'pending'): ?>
                                        <a href="?action=approve&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-success" 
                                           onclick="return confirm('Setujui pendaftaran ini?')">
                                            <i class="bi bi-check-circle"></i> Setuju
                                        </a>
                                        <a href="?action=reject&id=<?php echo $row['id']; ?>" 
                                           class="btn btn-sm btn-danger" 
                                           onclick="return confirm('Tolak pendaftaran ini?')">
                                            <i class="bi bi-x-circle"></i> Tolak
                                        </a>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<?php
$db->close();
include '../includes/footer.php';
?>
