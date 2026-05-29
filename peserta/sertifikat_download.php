<?php
require_once '../config/config.php';
check_role(['peserta']);

$db = new Database();
$conn = $db->connect();

$peserta_id = $_SESSION['user_id'];
$cert_id = isset($_GET['cert_id']) ? clean_input($_GET['cert_id']) : 0;

// Get certificate
$cert_q = $conn->query("SELECT s.*, u.nama_lengkap FROM sertifikat s 
                       LEFT JOIN users u ON s.peserta_id = u.id 
                       WHERE s.id = '$cert_id' AND s.peserta_id = '$peserta_id'");

if ($cert_q->num_rows == 0) {
    die('Sertifikat tidak ditemukan!');
}
$cert = $cert_q->fetch_assoc();

$tanggal_lulus   = date('d F Y', strtotime($cert['tanggal_lulus']));
$tanggal_expired = date('d F Y', strtotime($cert['tanggal_expired']));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat - <?php echo htmlspecialchars($cert['nama_peserta']); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Georgia', serif;
            background: #f0f0f0;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 30px 20px;
        }

        .print-actions {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }

        .btn-print {
            background: #00A8E8;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-back {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 25px;
            border-radius: 6px;
            font-size: 15px;
            text-decoration: none;
            display: inline-block;
        }

        .certificate {
            width: 297mm;
            min-height: 210mm;
            background: white;
            position: relative;
            padding: 25mm 20mm;
            border: 12px solid #00A8E8;
            outline: 4px solid #c8a84b;
            outline-offset: -18px;
        }

        .cert-header {
            text-align: center;
            border-bottom: 2px solid #00A8E8;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .cert-header .org-name {
            font-size: 28px;
            font-weight: bold;
            color: #00A8E8;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .cert-header .org-sub {
            font-size: 13px;
            color: #888;
            letter-spacing: 1px;
        }

        .cert-title { text-align: center; margin: 15px 0; }

        .cert-title h1 {
            font-size: 42px;
            font-weight: bold;
            color: #00A8E8;
            letter-spacing: 6px;
            text-transform: uppercase;
        }

        .cert-title h2 {
            font-size: 16px;
            color: #5c9f6b;
            font-weight: 600;
            letter-spacing: 2px;
            margin-top: 5px;
        }

        .cert-body { text-align: center; margin: 20px 0; }

        .cert-body .presented-to {
            font-size: 14px;
            color: #888;
            margin-bottom: 8px;
        }

        .cert-body .recipient-name {
            font-size: 34px;
            font-weight: bold;
            color: #00A8E8;
            text-transform: uppercase;
            border-bottom: 2px solid #c8a84b;
            display: inline-block;
            padding-bottom: 6px;
            margin-bottom: 15px;
        }

        .cert-body .achievement-text {
            font-size: 14px;
            color: #555;
            margin-bottom: 10px;
        }

        .cert-body .course-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin: 10px auto;
            max-width: 80%;
        }

        .cert-body .cert-details {
            margin-top: 15px;
            font-size: 13px;
            color: #666;
            line-height: 1.8;
        }

        .badge-score {
            display: inline-block;
            background: #5c9f6b;
            color: white;
            border-radius: 50px;
            padding: 8px 25px;
            font-size: 15px;
            font-weight: bold;
            margin: 10px 0;
        }

        .cert-footer {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
        }

        .signature-box { text-align: center; width: 180px; }

        .signature-line {
            border-bottom: 1px solid #333;
            margin-bottom: 6px;
            height: 50px;
        }

        .signature-title {
            font-size: 12px;
            font-weight: bold;
            color: #333;
        }

        .cert-number-box {
            text-align: right;
            font-size: 11px;
            color: #888;
        }

        .cert-number-box .cert-no {
            font-weight: bold;
            color: #333;
            font-size: 13px;
        }

        @media print {
            body { background: white; padding: 0; }
            .print-actions { display: none !important; }
            .certificate {
                width: 100%;
                border: 12px solid #00A8E8;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        @page { size: A4 landscape; margin: 0; }
    </style>
</head>
<body>

    <div class="print-actions">
        <a href="quiz.php" class="btn-back">← Kembali</a>
        <button onclick="window.print()" class="btn-print">🖨️ Print / Simpan PDF</button>
    </div>

    <div class="certificate">
        <div class="cert-header">
            <div class="org-name">Rumah Edukasi Kenanga</div>
            <div class="org-sub">Indramayu, Jawa Barat</div>
        </div>

        <div class="cert-title">
            <h1>Sertifikat</h1>
            <h2>Penghargaan Keberhasilan</h2>
        </div>

        <div class="cert-body">
            <p class="presented-to">Dengan bangga diberikan kepada:</p>
            <div class="recipient-name"><?php echo htmlspecialchars(strtoupper($cert['nama_peserta'])); ?></div>
            <p class="achievement-text">Telah berhasil menyelesaikan dan lulus dalam program pelatihan:</p>
            <div class="course-title"><?php echo htmlspecialchars($cert['judul_kegiatan']); ?></div>
            <div class="cert-details">
                <div class="badge-score">Skor: <?php echo $cert['score']; ?>%</div>
                <br>
                Tanggal Lulus: <strong><?php echo $tanggal_lulus; ?></strong>
                &nbsp;|&nbsp;
                Berlaku Hingga: <strong><?php echo $tanggal_expired; ?></strong>
            </div>
        </div>

        <div class="cert-footer">
            <div class="signature-box">
                <div class="signature-line"></div>
                <div class="signature-title">Kepala Rumah Edukasi</div>
            </div>
            <div class="cert-number-box">
                <div>Nomor Sertifikat:</div>
                <div class="cert-no"><?php echo htmlspecialchars($cert['nomor_sertifikat']); ?></div>
                <div style="margin-top:5px;">
                    Status: <span style="color:#5c9f6b;font-weight:bold;">VALID</span>
                </div>
            </div>
        </div>
    </div>

</body>
</html>
