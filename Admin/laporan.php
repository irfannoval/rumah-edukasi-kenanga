<?php
require_once '../config/config.php';
check_role(['admin']);

$db = new Database();
$conn = $db->connect();

// Filter
$kegiatan_id = isset($_GET['kegiatan_id']) ? intval($_GET['kegiatan_id']) : 0;
$tanggal_dari = isset($_GET['tanggal_dari']) ? $_GET['tanggal_dari'] : '';
$tanggal_sampai = isset($_GET['tanggal_sampai']) ? $_GET['tanggal_sampai'] : '';

// Get kegiatan list untuk filter
$kegiatan_list = $conn->query("SELECT id, nama_kegiatan FROM kegiatan ORDER BY tanggal_mulai DESC");

// Build query
$where = [];
$params = [];
$types = '';

if ($kegiatan_id > 0) {
    $where[] = "a.kegiatan_id = ?";
    $params[] = $kegiatan_id;
    $types .= 'i';
}

if (!empty($tanggal_dari)) {
    $where[] = "a.tanggal_absen >= ?";
    $params[] = $tanggal_dari;
    $types .= 's';
}

if (!empty($tanggal_sampai)) {
    $where[] = "a.tanggal_absen <= ?";
    $params[] = $tanggal_sampai;
    $types .= 's';
}

$where_clause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get laporan absensi
$query = "SELECT a.*, k.nama_kegiatan, u.nama_lengkap as nama_peserta, u.email
          FROM absensi a 
          JOIN kegiatan k ON a.kegiatan_id = k.id 
          JOIN users u ON a.peserta_id = u.id 
          $where_clause
          ORDER BY a.tanggal_absen DESC, a.waktu_absen DESC";

if (!empty($params)) {
    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($query);
}

// Statistik
$stats_query = "SELECT 
                COUNT(*) as total_absensi,
                SUM(CASE WHEN status_kehadiran = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
                SUM(CASE WHEN status_kehadiran = 'Terlambat' THEN 1 ELSE 0 END) as total_terlambat,
                SUM(CASE WHEN status_kehadiran = 'Alpha' THEN 1 ELSE 0 END) as total_alpha
                FROM absensi a $where_clause";

if (!empty($params)) {
    $stmt_stats = $conn->prepare($stats_query);
    $stmt_stats->bind_param($types, ...$params);
    $stmt_stats->execute();
    $stats = $stmt_stats->get_result()->fetch_assoc();
} else {
    $stats = $conn->query($stats_query)->fetch_assoc();
}

include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="bi bi-file-bar-graph me-2"></i>Laporan Absensi</h1>
            </div>
            
            <!-- Filter -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-funnel me-2"></i>Filter Laporan</h6>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kegiatan</label>
                            <select class="form-select" name="kegiatan_id">
                                <option value="">Semua Kegiatan</option>
                                <?php while ($kegiatan = $kegiatan_list->fetch_assoc()): ?>
                                <option value="<?php echo $kegiatan['id']; ?>" <?php echo $kegiatan_id == $kegiatan['id'] ? 'selected' : ''; ?>>
                                    <?php echo $kegiatan['nama_kegiatan']; ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Dari</label>
                            <input type="date" class="form-control" name="tanggal_dari" value="<?php echo $tanggal_dari; ?>">
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Sampai</label>
                            <input type="date" class="form-control" name="tanggal_sampai" value="<?php echo $tanggal_sampai; ?>">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">&nbsp;</label>
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-search me-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Statistik -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card border-left-primary shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Absensi
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_absensi']; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-success shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Hadir
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_hadir']; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-warning shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Terlambat
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_terlambat']; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card border-left-danger shadow">
                        <div class="card-body">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                Alpha
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                <?php echo $stats['total_alpha']; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tabel Laporan -->
            <div class="card modern-card animate-fade-in">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="mb-0"><i class="bi bi-table me-2"></i>Data Absensi</h6>
                    <button class="btn btn-sm btn-success" onclick="exportToExcel()">
                        <i class="bi bi-file-excel me-2"></i>Export Excel
                    </button>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover datatable" id="tabelLaporan">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>Kegiatan</th>
                                    <th>Peserta</th>
                                    <th>Email</th>
                                    <th>Waktu Absen</th>
                                    <th>Status</th>
                                    <th>Jarak (m)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                while ($row = $result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td><?php echo format_date($row['tanggal_absen']); ?></td>
                                    <td><?php echo $row['nama_kegiatan']; ?></td>
                                    <td><?php echo $row['nama_peserta']; ?></td>
                                    <td><?php echo $row['email']; ?></td>
                                    <td><?php echo format_time($row['waktu_absen']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo get_status_badge($row['status_kehadiran']); ?>">
                                            <?php echo $row['status_kehadiran']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo round($row['jarak_meter'], 2); ?></td>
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

<style>
.border-left-primary { border-left: 4px solid #4e73df !important; }
.border-left-success { border-left: 4px solid #1cc88a !important; }
.border-left-warning { border-left: 4px solid #f6c23e !important; }
.border-left-danger { border-left: 4px solid #e74a3b !important; }
</style>

<script>
function exportToExcel() {
    // Simple export to CSV (can be opened in Excel)
    let table = document.getElementById('tabelLaporan');
    let csv = [];
    
    // Headers
    let headers = [];
    table.querySelectorAll('thead th').forEach(th => {
        headers.push(th.innerText);
    });
    csv.push(headers.join(','));
    
    // Rows
    table.querySelectorAll('tbody tr').forEach(tr => {
        let row = [];
        tr.querySelectorAll('td').forEach(td => {
            // Remove badge HTML, just get text
            let text = td.innerText.replace(/\n/g, ' ').trim();
            row.push('"' + text + '"');
        });
        csv.push(row.join(','));
    });
    
    // Download
    let csvContent = csv.join('\n');
    let blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    let link = document.createElement('a');
    let url = URL.createObjectURL(blob);
    link.setAttribute('href', url);
    link.setAttribute('download', 'laporan_absensi_' + new Date().getTime() + '.csv');
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
</script>

<?php
$db->close();
include '../includes/footer.php';
?>
