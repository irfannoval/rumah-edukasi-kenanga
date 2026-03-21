<?php
require_once 'config/config.php';

$db = new Database();
$conn = $db->connect();

// Get slug dari URL
$slug = isset($_GET['slug']) ? clean_input($_GET['slug']) : '';

if (empty($slug)) {
    header('Location: index.php');
    exit;
}

// Get artikel by slug
$stmt = $conn->prepare("SELECT a.*, u.nama_lengkap as penulis FROM artikel a LEFT JOIN users u ON a.admin_id = u.id WHERE a.slug = ? AND a.status = 'published'");
$stmt->bind_param("s", $slug);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    header('Location: index.php');
    exit;
}

$artikel = $result->fetch_assoc();

// Update views
$update_views = $conn->prepare("UPDATE artikel SET views = views + 1 WHERE id = ?");
$update_views->bind_param("i", $artikel['id']);
$update_views->execute();

// Get artikel terkait (same kategori, exclude current)
$related = $conn->query("SELECT * FROM artikel WHERE kategori = '{$artikel['kategori']}' AND id != {$artikel['id']} AND status = 'published' ORDER BY tanggal_publish DESC LIMIT 3");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($artikel['judul']); ?> - Rumah Edukasi Kenanga Indramayu</title>
    <meta name="description" content="<?php echo htmlspecialchars($artikel['excerpt']); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/landing.css">
    <style>
        /* Article Detail Styles */
        .article-detail {
            padding: 5rem 2rem;
            background: var(--light-bg);
            min-height: 100vh;
        }
        
        .article-container {
            max-width: 900px;
            margin: 0 auto;
        }
        
        .breadcrumb-nav {
            margin-bottom: 2rem;
        }
        
        .breadcrumb-nav a {
            color: var(--primary-blue);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .breadcrumb-nav a:hover {
            color: var(--primary-green);
        }
        
        .breadcrumb-nav span {
            color: var(--text-light);
            margin: 0 10px;
        }
        
        .article-header {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        
        .article-category {
            display: inline-block;
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-green));
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .article-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--text-dark);
            margin-bottom: 1.5rem;
            line-height: 1.3;
        }
        
        .article-meta {
            display: flex;
            gap: 2rem;
            color: var(--text-light);
            padding-bottom: 1.5rem;
            border-bottom: 2px solid var(--light-bg);
        }
        
        .article-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .article-featured-image {
            width: 100%;
            max-height: 500px;
            object-fit: cover;
            border-radius: 20px;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }
        
        .article-content {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }
        
        .article-content h2 {
            font-size: 1.8rem;
            font-weight: 700;
            margin-top: 2rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .article-content h3 {
            font-size: 1.5rem;
            font-weight: 600;
            margin-top: 1.5rem;
            margin-bottom: 1rem;
            color: var(--text-dark);
        }
        
        .article-content p {
            font-size: 1.1rem;
            line-height: 1.8;
            color: var(--text-light);
            margin-bottom: 1.5rem;
        }
        
        .article-content ul, 
        .article-content ol {
            margin-bottom: 1.5rem;
            padding-left: 2rem;
        }
        
        .article-content li {
            font-size: 1.1rem;
            line-height: 1.8;
            color: var(--text-light);
            margin-bottom: 0.5rem;
        }
        
        .article-content strong {
            color: var(--text-dark);
            font-weight: 600;
        }
        
        .share-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: var(--shadow);
            margin-bottom: 3rem;
        }
        
        .share-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .share-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .share-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white;
        }
        
        .share-facebook { background: #1877f2; }
        .share-twitter { background: #1da1f2; }
        .share-whatsapp { background: #25d366; }
        .share-telegram { background: #0088cc; }
        
        .related-articles {
            margin-top: 3rem;
        }
        
        .related-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 2rem;
            text-align: center;
            color: var(--text-dark);
        }
        
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 24px;
            background: linear-gradient(135deg, var(--primary-blue), var(--primary-green));
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }
        
        .back-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,168,232,0.3);
            color: white;
        }
        
        @media (max-width: 768px) {
            .article-header,
            .article-content {
                padding: 2rem 1.5rem;
            }
            
            .article-title {
                font-size: 1.8rem;
            }
            
            .article-meta {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .share-buttons {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- NAVBAR -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
                <img src="uploads/logo_rumah_edukasi.jpg" alt="Logo Rumah Edukasi Kenanga">
                <div class="logo-text">
                    <h2>Rumah Edukasi</h2>
                    <p>Kenanga Indramayu</p>
                </div>
            </a>
            
            <ul class="nav-menu" id="navMenu">
                <li><a href="index.php#home">Beranda</a></li>
                <li><a href="index.php#about">Tentang Kami</a></li>
                <li><a href="index.php#team">Tim Kami</a></li>
                <li><a href="index.php#artikel">Artikel</a></li>
                <li><a href="login.php" class="btn-login">Login</a></li>
            </ul>
            
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- ARTICLE DETAIL -->
    <section class="article-detail">
        <div class="article-container">
            <!-- Breadcrumb -->
            <div class="breadcrumb-nav">
                <a href="index.php"><i class="bi bi-house-fill"></i> Beranda</a>
                <span>/</span>
                <a href="index.php#artikel">Artikel</a>
                <span>/</span>
                <span><?php echo htmlspecialchars($artikel['judul']); ?></span>
            </div>
            
            <!-- Back Button -->
            <a href="index.php#artikel" class="back-button">
                <i class="bi bi-arrow-left"></i> Kembali ke Artikel
            </a>
            
            <!-- Article Header -->
            <div class="article-header">
                <span class="article-category"><?php echo htmlspecialchars($artikel['kategori']); ?></span>
                <h1 class="article-title"><?php echo htmlspecialchars($artikel['judul']); ?></h1>
                <div class="article-meta">
                    <div class="article-meta-item">
                        <i class="bi bi-person-fill"></i>
                        <span><?php echo htmlspecialchars($artikel['penulis']); ?></span>
                    </div>
                    <div class="article-meta-item">
                        <i class="bi bi-calendar3"></i>
                        <span><?php echo date('d F Y', strtotime($artikel['tanggal_publish'])); ?></span>
                    </div>
                    <div class="article-meta-item">
                        <i class="bi bi-eye-fill"></i>
                        <span><?php echo number_format($artikel['views']); ?> views</span>
                    </div>
                </div>
            </div>
            
            <!-- Featured Image -->
            <?php if ($artikel['gambar'] && file_exists('uploads/artikel/' . $artikel['gambar'])): ?>
            <img src="uploads/artikel/<?php echo htmlspecialchars($artikel['gambar']); ?>" 
                 alt="<?php echo htmlspecialchars($artikel['judul']); ?>" 
                 class="article-featured-image">
            <?php endif; ?>
            
            <!-- Article Content -->
            <div class="article-content">
                <?php echo $artikel['konten']; ?>
            </div>
            
            <!-- Share Section -->
            <div class="share-section">
                <h3 style="margin-bottom: 1rem;"><i class="bi bi-share-fill"></i> Bagikan Artikel</h3>
                <div class="share-buttons">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="share-btn share-facebook">
                        <i class="bi bi-facebook"></i> Facebook
                    </a>
                    <a href="https://wa.me/?text=<?php echo urlencode($artikel['judul'] . ' - ' . 'http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="share-btn share-whatsapp">
                        <i class="bi bi-whatsapp"></i> WhatsApp
                    </a>
                </div>
            </div>
            
            <!-- Related Articles -->
            <?php if ($related && $related->num_rows > 0): ?>
            <div class="related-articles">
                <h2 class="related-title">Artikel Terkait</h2>
                <div class="artikel-grid">
                    <?php while ($rel = $related->fetch_assoc()): ?>
                    <div class="artikel-card">
                        <div class="artikel-image">
                            <?php if ($rel['gambar'] && file_exists('uploads/artikel/' . $rel['gambar'])): ?>
                                <img src="uploads/artikel/<?php echo htmlspecialchars($rel['gambar']); ?>" 
                                     alt="<?php echo htmlspecialchars($rel['judul']); ?>">
                            <?php else: ?>
                                <img src="uploads/default_artikel.jpg" alt="Default">
                            <?php endif; ?>
                            <div class="artikel-badge"><?php echo htmlspecialchars($rel['kategori']); ?></div>
                        </div>
                        <div class="artikel-content">
                            <div class="artikel-meta">
                                <span><i class="bi bi-calendar3"></i> <?php echo date('d M Y', strtotime($rel['tanggal_publish'])); ?></span>
                            </div>
                            <h3><?php echo htmlspecialchars($rel['judul']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($rel['excerpt'], 0, 100)); ?>...</p>
                            <a href="artikel.php?slug=<?php echo htmlspecialchars($rel['slug']); ?>" class="btn-read-more">
                                Baca Selengkapnya <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h3>Rumah Edukasi Kenanga</h3>
                <p>Memberdayakan UMKM melalui edukasi berkualitas dan pendampingan berkelanjutan.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="index.php#home">Beranda</a></li>
                    <li><a href="index.php#about">Tentang Kami</a></li>
                    <li><a href="index.php#artikel">Artikel</a></li>
                    <li><a href="login.php">Login</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Kontak</h4>
                <p><i class="bi bi-geo-alt-fill"></i> Jl. Sukmajaya, Kenanga, Indramayu</p>
                <p><i class="bi bi-telephone-fill"></i> 0821-1282-5662</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 Rumah Edukasi Kenanga Indramayu. All rights reserved.</p>
        </div>
    </footer>

    <script src="assets/js/landing.js"></script>
</body>
</html>