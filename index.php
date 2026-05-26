<?php
// Get artikel terbaru
require_once 'config/config.php';
$db = new Database();
$conn = $db->connect();
$artikel_result = $conn->query("SELECT * FROM artikel WHERE status = 'published' ORDER BY tanggal_publish DESC LIMIT 6");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rumah Edukasi Kenanga Indramayu - Memberdayakan UMKM Melalui Edukasi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>
    
    <!-- NAVBAR -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="#home" class="logo">
                <img src="logo.jpeg" alt="Logo Rumah Edukasi Kenanga">
                <div class="logo-text">
                    <h2>Rumah Edukasi</h2>
                    <p>Kenanga Indramayu</p>
                </div>
            </a>
            
            <ul class="nav-menu" id="navMenu">
                <li><a href="#home">Beranda</a></li>
                <li><a href="#about">Tentang Kami</a></li>
                <li><a href="#team">Tim Kami</a></li>
                <li><a href="#info">Informasi</a></li>
                <li><a href="login.php" class="btn-login">Login</a></li>
            </ul>
            
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>
    
    <!-- HERO SECTION -->
    <section class="hero" id="home">
        <div class="hero-container">
            <div class="hero-content">
                <h1>Memberdayakan UMKM Melalui Edukasi Berkualitas</h1>
                <p>Terwujudnya peningkatan perekonomian masyarakat dengan dukungan dunia usaha yang mandiri, inovatif dan berdaya saing.</p>
                <div class="hero-buttons">
                    <a href="register.php" class="btn-primary">
                        <i class="bi bi-person-plus-fill"></i> Daftar Sekarang
                    </a>
                    <a href="Login.php" class="btn-secondary">
                        <i class="bi bi-info-circle-fill"></i> Login+
                    </a>
                </div>
            </div>
            <div class="hero-image">
                <img src="fotobersama.jpg" alt="Rumah Edukasi Kenanga">
            </div>
        </div>
    </section>
    
    <!-- STATS SECTION -->
    <section class="stats">
        <div class="stats-container">
            <div class="stat-item">
                <span class="stat-number" data-target="100">50+</span>
                <span class="stat-label">Peserta Aktif</span>
            </div>
            <div class="stat-item">
                <span class="stat-number" data-target="10">10+</span>
                <span class="stat-label">Program Pelatihan</span>
            </div>
            <div class="stat-item">
                <span class="stat-number" data-target="10">10+</span>
                <span class="stat-label">Fasilitator Ahli</span>
            </div>
            <div class="stat-item">
                <span class="stat-number" data-target="98">98%</span>
                <span class="stat-label">Tingkat Kepuasan (%)</span>
            </div>
        </div>
    </section>
    
    <!-- ABOUT SECTION -->
    <section class="about" id="about">
        <div class="section-title">
            <h2>Tentang Rumah Edukasi Kenanga</h2>
            <p>Rumah Edukasi Kenanga berdiri pada tahun 2012, bertujuan untuk menjadi wadah berkupulnya para purna migran Indramayu dan sarana belajar mengajar ilmu kewirausahaan, bertujuan untuk menciptakan wirausaha baru, sehingga angka keberangkatan pekerja migran keluar negeri dapat diminimalisir dan menjadi wirausaha mandiri di negeri sendiri.</p>
        </div>
        
        <div class="about-container">
            <div class="about-content">
                <h3>Visi & Misi Kami</h3>
                <p><strong>Visi:</strong> Terwujudnya peningkatan perekonomian masyarakat dengan dukungan dunia usaha yang mandiri, inovatif dan berdaya saing.</p>
                <p><strong>Misi:</strong> Menciptakan wirausaha baru dengan mengangkat potensi local, baik SDM maupun SDA, meninkatkan jiwa kewirausahaan dan keunggulan kompotitif pelaku usaha, menimimalisir angka keberangkatan pekerja migran perempuan (ibu-ibu) ke luar negeri, menciptakan generasi pecinta AlQur'an anak-anak pekerja migran Indramayu.</p>
                
                <div class="features-grid">
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-book-fill"></i></div>
                        <div class="feature-text">
                            <h4>Manajemen Keuangan</h4>
                            <p>Proses perencanaan, pengorganisasian, pengendalian, dan pengawasan sumber daya keuangan untuk mencapai tujuan bisnis.</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-people-fill"></i></div>
                        <div class="feature-text">
                            <h4>Bussines Plen</h4>
                            <p>Dokumen tertulis yang menjelaskan visi, strategi, dan langkah-langkah untuk mencapai tujuan bisnis.</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-laptop-fill"></i></div>
                        <div class="feature-text">
                            <h4>Digital Marketing</h4>
                            <p>Strategi pemasaran menggunakan platform digital (internet, media sosial, email) untuk menjangkau konsumen.</p>
                        </div>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon"><i class="bi bi-award-fill"></i></div>
                        <div class="feature-text">
                            <h4>Brending Dan Desain</h4>
                            <p>Proses membangun identitas dan citra unik bisnis di mata konsumen melalui visual dan komunikasi.</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="about-image">
                <img src="kegiatan.jpg" alt="About" style="width: 100%; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.1);">
            </div>
        </div>
    </section>
    
    <!-- TEAM SECTION -->
    <section class="team" id="team">
        <div class="section-title">
            <h2>Tim Kami</h2>
            <p>Orang-orang Luar Biasa di Balik Kesuksesan Rumah Edukasi</p>
        </div>
        
        <div class="team-container">
            <!-- PEMBINA -->
            <div class="team-category">
                <h3>👔 Pembina</h3>
                <div class="team-grid">
                    <div class="team-card">
                        <div class="team-photo">
                            <img src="Dwi Iqbal Noviawan, S.Sos.jpg" alt="Dwi Iqbal Noviawan" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="team-avatar" style="display:none;">DIN</div>
                        </div>
                        <h4>Dwi Iqbal Noviawan, S.Sos.</h4>
                        <p class="team-role">Pembina</p>
                        <p class="team-description">Pembina yang berpengalaman dalam membimbing dan mengembangkan program edukasi untuk UMKM.</p>
                    </div>
                </div>
            </div>
            
            <!-- PIMPINAN -->
            <div class="team-category">
                <h3>🎯 Pimpinan</h3>
                <div class="team-grid">
                    <div class="team-card">
                        <div class="team-photo">
                            <img src="Darwinah, S.Pd.jpg" alt="Darwinah" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="team-avatar" style="display:none;">DW</div>
                        </div>
                        <h4>Darwinah, S.Pd.</h4>
                        <p class="team-role">Pimpinan</p>
                        <p class="team-description">Memimpin Rumah Edukasi dengan visi memberdayakan UMKM melalui pendidikan yang berkelanjutan dan berkualitas.</p>
                    </div>
                </div>
            </div>
            
            <!-- SEKRETARIS -->
            <div class="team-category">
                <h3>📝 Sekretaris</h3>
                <div class="team-grid">
                    <div class="team-card">
                        <div class="team-photo">
                            <img src="Ns. Zakki Husni Mubarok, S.Kep., M.Pd.jpg" alt="Zakki Husni Mubarok" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="team-avatar" style="display:none;">ZHM</div>
                        </div>
                        <h4>NS. Zakki Husni Mubarok, S.Kep., M.Pd.</h4>
                        <p class="team-role">Sekretaris</p>
                        <p class="team-description">Mengelola administrasi dan koordinasi program dengan teliti dan profesional.</p>
                    </div>
                </div>
            </div>
            
            <!-- BENDAHARA -->
            <div class="team-category">
                <h3>💰 Bendahara</h3>
                <div class="team-grid">
                    <div class="team-card">
                        <div class="team-photo">
                            <img src="Caswati .jpg" alt="Caswati" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="team-avatar" style="display:none;">CW</div>
                        </div>
                        <h4>Caswati</h4>
                        <p class="team-role">Bendahara</p>
                        <p class="team-description">Mengelola keuangan organisasi dengan transparan dan akuntabel untuk keberlanjutan program.</p>
                    </div>
                </div>
            </div>
            
            <!-- FASILITATOR -->
            <div class="team-category">
                <h3>👨‍🏫 Fasilitator</h3>
                <div class="team-grid">
                    <div class="team-card">
                        <div class="team-photo">
                            <img src="Riyan Rudiyana.jpg" alt="Riyan Rudiyana" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="team-avatar" style="display:none;">RR</div>
                        </div>
                        <h4>Riyan Rudiyana</h4>
                        <p class="team-role">Fasilitator S.P</p>
                        <p class="team-description">Expert dalam memberikan pelatihan dan pendampingan kepada pelaku UMKM dengan pendekatan yang praktis dan aplikatif.</p>
                    </div>
                    <div class="team-card">
                        <div class="team-photo">
                            <img src="Retno Indra Siswanto.jpg" alt="Retno Indra Siswanto" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="team-avatar" style="display:none;">RIS</div>
                        </div>
                        <h4>Retno Indra Siswanto</h4>
                        <p class="team-role">Fasilitator Amk</p>
                        <p class="team-description">Berpengalaman dalam memfasilitasi program pelatihan dengan metode yang interaktif dan mudah dipahami.</p>
                    </div>
                </div>
            </div>
            
            <!-- TIM IT -->
            <div class="team-category">
                <h3>💻 Tim IT</h3>
                <div class="team-grid">
                    <div class="team-card">
                        <div class="team-photo">
                            <img src="agus amrullah.jpg" alt="Agus Amrullah" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                            <div class="team-avatar" style="display:none;">AA</div>
                        </div>
                        <h4>Agus Amrullah</h4>
                        <p class="team-role">IT Support</p>
                        <p class="team-description">Mengelola sistem informasi dan teknologi untuk mendukung operasional Rumah Edukasi secara optimal.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

     <!-- ARTIKEL & BERITA SECTION -->
    <section class="artikel" id="artikel">
        <div class="section-title">
            <h2>Artikel & Berita Terbaru</h2>
            <p>Informasi, Tips, dan Update Kegiatan Rumah Edukasi</p>
        </div>
        
        <div class="artikel-container">
            <div class="artikel-grid">
                <?php 
                if ($artikel_result && $artikel_result->num_rows > 0):
                    while ($artikel = $artikel_result->fetch_assoc()): 
                ?>
                <div class="artikel-card">
                    <div class="artikel-image">
                        <?php if ($artikel['gambar'] && file_exists('uploads/artikel/' . $artikel['gambar'])): ?>
                            <img src="uploads/artikel/<?php echo htmlspecialchars($artikel['gambar']); ?>" 
                                 alt="<?php echo htmlspecialchars($artikel['judul']); ?>">
                        <?php else: ?>
                            <img src="uploads/default_artikel.jpg" alt="Default">
                        <?php endif; ?>
                        <div class="artikel-badge"><?php echo htmlspecialchars($artikel['kategori']); ?></div>
                    </div>
                    <div class="artikel-content">
                        <div class="artikel-meta">
                            <span><i class="bi bi-calendar3"></i> <?php echo date('d M Y', strtotime($artikel['tanggal_publish'])); ?></span>
                            <span><i class="bi bi-eye"></i> <?php echo $artikel['views']; ?> views</span>
                        </div>
                        <h3><?php echo htmlspecialchars($artikel['judul']); ?></h3>
                        <p><?php echo htmlspecialchars(substr($artikel['excerpt'], 0, 100)); ?>...</p>
                        <a href="artikel.php?slug=<?php echo htmlspecialchars($artikel['slug']); ?>" class="btn-read-more">
                            Baca Selengkapnya <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
                <?php 
                    endwhile;
                else:
                ?>
                <div class="col-12 text-center">
                    <p class="text-muted">Belum ada artikel tersedia.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    
    <!-- INFO SECTION -->
    <section class="info" id="info">
        <div class="section-title">
            <h2>Informasi Umum</h2>
            <p>Semua yang Perlu Anda Ketahui Tentang Rumah Edukasi Kenanga</p>
        </div>
        <div class="info-grid-centered">
    <div class="info-card">
        <div class="info-icon"><i class="bi bi-calendar-event-fill"></i></div>
        <h3>Jadwal Pelatihan</h3>
        <p>Pelatihan rutin dilaksanakan setiap minggu dengan berbagai topik. Jadwal fleksibel dapat disesuaikan dengan kebutuhan peserta.</p>
    </div>
    
    <div class="info-card">
        <div class="info-icon"><i class="bi bi-geo-alt-fill"></i></div>
        <h3>Lokasi</h3>
        <p>Jl. Sukmajaya, kenanga, Kec. Sindang, kabupaten Indramayu, jawa barat 45226.</p>
    </div>
    
    <div class="info-card">
        <div class="info-icon"><i class="bi bi-telephone-fill"></i></div>
        <h3>Hubungi Kami</h3>
        <p>WhatsApp: 0831-6765-7000<br>Jam Operasional: 08:00 - 17:00 WIB</p>
    </div>
    
    <div class="info-card">
        <div class="info-icon"><i class="bi bi-gift-fill"></i></div>
        <h3>Fasilitas</h3>
        <p>Ruang kelas ber-AC, WiFi gratis, komputer & proyektor, area diskusi.</p>
    </div>
</div>
                
    </section>
    
    <!-- FOOTER -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-about">
                <h3>Rumah Edukasi Kenanga</h3>
                <p>Terwujudnya peningkatan perekonomian masyarakat dengan dukungan dunia usaha yang mandiri, inovatif dan berdaya saing.</p>
                <div class="social-links">
                    <a href="https://www.facebook.com/share/v/1RgPpNqDiS/" target="_blank"><i class="bi bi-facebook"></i></a>
                    <a href="https://www.instagram.com/rumahedukasikenanga" target="_blank"><i class="bi bi-instagram"></i></a>
                    <a href="https://www.youtube.com/@rumahedukasikenangaofficial" target="_blank"><i class="bi bi-youtube"></i></a>
                </div>
            </div>
            
            <div class="footer-links">
                <h4>Link Cepat</h4>
                <ul>
                    <li><a href="#home">Beranda</a></li>
                    <li><a href="#about">Tentang Kami</a></li>
                    <li><a href="#team">Tim Kami</a></li>
                    <li><a href="#info">Informasi</a></li>
                    <li><a href="login.php">Login</a></li>
                </ul>
            </div>
            
            <div class="footer-links">
                <h4>Program</h4>
                <ul>
                    <li><a href="#">Digital Marketing</a></li>
                    <li><a href="#">Manajemen Keuangan</a></li>
                    <li><a href="#">Branding & Design</a></li>
                    <li><a href="#">Business Plan</a></li>
                </ul>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2026 Rumah Edukasi Kenanga Indramayu. All rights reserved.</p>
        </div>
    </footer>
    
    <!-- SCROLL TO TOP -->
    <div class="scroll-top" id="scroll-top"></div>
    <script src="assets/js/landing.js"></script>
</body>
</html>