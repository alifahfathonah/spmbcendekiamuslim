<?php
// index.php - Landing page SPMB
require_once 'config.php';

// Get pengumuman aktif
$sql = "SELECT * FROM pengumuman WHERE status = 'aktif' AND target IN ('semua', 'santri') ORDER BY created_at DESC LIMIT 5";
$pengumuman = $conn->query($sql);

// Get biaya pendidikan
$sql = "SELECT * FROM biaya_pendidikan WHERE status = 'aktif' ORDER BY jenjang";
$biaya = $conn->query($sql);

// Get brosur
$sql = "SELECT * FROM brosur WHERE status = 'aktif' ORDER BY created_at DESC";
$brosur = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPMB Cendekia Muslim Islamic School</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: #f5f5f5;
        }

        /* Header */
        .header {
            background: linear-gradient(135deg, #2E7D32, #4CAF50, #8BC34A);
            color: white;
            padding: 20px 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-section {
            display: flex;
            align-items: center;
        }

        .logo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 2px solid #FFC107;
            overflow: hidden;
            margin-right: 15px;
        }

        .logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .logo-text h1 {
            font-size: 20px;
            margin-bottom: 3px;
        }

        .logo-text p {
            font-size: 12px;
            opacity: 0.9;
        }

        .nav-menu {
            display: flex;
            gap: 20px;
        }

        .nav-menu a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 25px;
            transition: all 0.3s;
            font-weight: bold;
        }

        .nav-menu a:hover {
            background: rgba(255,255,255,0.2);
        }

        .nav-menu .btn-daftar {
            background: linear-gradient(135deg, #FF9800, #FF5722);
            box-shadow: 0 3px 10px rgba(255,87,34,0.3);
        }

        /* Hero Section */
        .hero {
            margin-top: 90px;
            background: linear-gradient(135deg, #4CAF50, #8BC34A);
            color: white;
            padding: 60px 20px;
            text-align: center;
        }

        .hero h2 {
            font-size: 36px;
            margin-bottom: 20px;
            animation: fadeInDown 1s;
        }

        .hero p {
            font-size: 18px;
            margin-bottom: 30px;
            opacity: 0.9;
            animation: fadeInUp 1s;
        }

        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-hero {
            padding: 15px 30px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #FF9800, #FF5722);
            color: white;
            box-shadow: 0 5px 15px rgba(255,87,34,0.3);
        }

        .btn-secondary {
            background: white;
            color: #4CAF50;
            box-shadow: 0 5px 15px rgba(255,255,255,0.3);
        }

        .btn-hero:hover {
            transform: translateY(-3px);
        }

        /* Main Content */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        /* Info Cards */
        .info-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            text-align: center;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }

        .info-card i {
            font-size: 48px;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #4CAF50, #8BC34A);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .info-card h3 {
            color: #2E7D32;
            margin-bottom: 10px;
        }

        /* Jenjang Section */
        .jenjang-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .section-title {
            text-align: center;
            color: #2E7D32;
            font-size: 28px;
            margin-bottom: 30px;
            position: relative;
            padding-bottom: 15px;
        }

        .section-title:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 100px;
            height: 3px;
            background: linear-gradient(135deg, #FF9800, #FF5722);
        }

        .jenjang-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .jenjang-card {
            background: linear-gradient(135deg, #FF6B6B, #EE5A24);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }

        .jenjang-card:nth-child(2) {
            background: linear-gradient(135deg, #4834d4, #686de0);
        }

        .jenjang-card:nth-child(3) {
            background: linear-gradient(135deg, #22a6b3, #00d2d3);
        }

        .jenjang-card:nth-child(4) {
            background: linear-gradient(135deg, #f0932b, #ffbe76);
        }

        .jenjang-card:nth-child(5) {
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
        }

        .jenjang-card:nth-child(6) {
            background: linear-gradient(135deg, #00b894, #55efc4);
        }

        .jenjang-card:nth-child(7) {
            background: linear-gradient(135deg, #fdcb6e, #f39c12);
        }

        .jenjang-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .jenjang-card i {
            font-size: 36px;
            margin-bottom: 10px;
        }

        .jenjang-card h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .jenjang-card p {
            font-size: 12px;
            opacity: 0.9;
        }

        /* Biaya Section */
        .biaya-section {
            background: linear-gradient(135deg, #FFEB3B, #FFC107);
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
        }

        .biaya-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .biaya-tab {
            padding: 10px 20px;
            background: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
        }

        .biaya-tab.active {
            background: linear-gradient(135deg, #2E7D32, #4CAF50);
            color: white;
        }

        .biaya-content {
            display: none;
            background: white;
            border-radius: 15px;
            padding: 20px;
        }

        .biaya-content.active {
            display: block;
        }

        .biaya-table {
            width: 100%;
            border-collapse: collapse;
        }

        .biaya-table th {
            background: linear-gradient(135deg, #4CAF50, #8BC34A);
            color: white;
            padding: 12px;
            text-align: left;
        }

        .biaya-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        .biaya-table tr:hover {
            background: #f5f5f5;
        }

        /* Pengumuman */
        .pengumuman-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .pengumuman-item {
            background: #f8f9fa;
            border-left: 4px solid #4CAF50;
            padding: 15px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .pengumuman-item h4 {
            color: #2E7D32;
            margin-bottom: 5px;
        }

        .pengumuman-item .date {
            color: #666;
            font-size: 12px;
            margin-bottom: 10px;
        }

        /* Footer */
        .footer {
            background: linear-gradient(135deg, #2E7D32, #4CAF50);
            color: white;
            padding: 40px 20px 20px;
            margin-top: 40px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 20px;
        }

        .footer-section h4 {
            margin-bottom: 15px;
            color: #FFC107;
        }

        .footer-section p, .footer-section a {
            color: white;
            text-decoration: none;
            margin-bottom: 10px;
            display: block;
            opacity: 0.9;
        }

        .footer-section a:hover {
            opacity: 1;
            text-decoration: underline;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.2);
            opacity: 0.8;
        }

        /* Animations */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 15px;
            }

            .nav-menu {
                flex-wrap: wrap;
                justify-content: center;
            }

            .hero {
                margin-top: 140px;
            }

            .hero h2 {
                font-size: 24px;
            }

            .hero p {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-container">
            <div class="logo-section">
                <div class="logo">
                    <img src="ypcm.png" alt="Logo">
                </div>
                <div class="logo-text">
                    <h1>SPMB Cendekia Muslim</h1>
                    <p>Sistem Penerimaan Murid Baru</p>
                </div>
            </div>
            <nav class="nav-menu">
                <a href="#beranda">Beranda</a>
                <a href="#jenjang">Jenjang</a>
                <a href="#biaya">Biaya</a>
                <a href="#pengumuman">Pengumuman</a>
                <a href="login.php">Login</a>
                <a href="register.php" class="btn-daftar">Daftar Online</a>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="beranda">
        <h2>Selamat Datang di SPMB Cendekia Muslim</h2>
        <p>"The Excellence Quranic Leader and Entrepreneur School"</p>
        <p>Tahun Ajaran 2026/2027</p>
        <div class="hero-buttons">
            <a href="register.php" class="btn-hero btn-primary">
                <i class="fas fa-user-plus"></i> Daftar Sekarang
            </a>
            <a href="#biaya" class="btn-hero btn-secondary">
                <i class="fas fa-info-circle"></i> Informasi Biaya
            </a>
            <?php if ($brosur->num_rows > 0): ?>
                <?php $brosur_data = $brosur->fetch_assoc(); ?>
                <a href="uploads/brosur/<?php echo $brosur_data['file_path']; ?>" class="btn-hero btn-secondary" download>
                    <i class="fas fa-download"></i> Download Brosur
                </a>
            <?php endif; ?>
        </div>
    </section>

    <!-- Main Content -->
    <div class="container">
        <!-- Info Cards -->
        <div class="info-cards">
            <div class="info-card">
                <i class="fas fa-graduation-cap"></i>
                <h3>Pendidikan Berkualitas</h3>
                <p>Kurikulum terintegrasi dengan nilai-nilai Islam dan teknologi modern</p>
            </div>
            <div class="info-card">
                <i class="fas fa-quran"></i>
                <h3>Tahfidz 30 Juz</h3>
                <p>Program tahfidz Al-Qur'an dengan metode pembelajaran yang efektif</p>
            </div>
            <div class="info-card">
                <i class="fas fa-chalkboard-teacher"></i>
                <h3>Tenaga Pendidik Kompeten</h3>
                <p>Guru profesional dan berpengalaman dalam pendidikan Islam</p>
            </div>
            <div class="info-card">
                <i class="fas fa-building"></i>
                <h3>Fasilitas Lengkap</h3>
                <p>Ruang belajar full AC, laboratorium, perpustakaan, dan fasilitas olahraga</p>
            </div>
        </div>

        <!-- Jenjang Section -->
        <div class="jenjang-section" id="jenjang">
            <h2 class="section-title">Jenjang Pendidikan</h2>
            <div class="jenjang-grid">
                <div class="jenjang-card" onclick="location.href='register.php'">
                    <i class="fas fa-child"></i>
                    <h4>TK Akhlak</h4>
                    <p>Usia 4-6 tahun</p>
                </div>
                <div class="jenjang-card" onclick="location.href='register.php'">
                    <i class="fas fa-school"></i>
                    <h4>SD Akhlak</h4>
                    <p>Kelas 1-6</p>
                </div>
                <div class="jenjang-card" onclick="location.href='register.php'">
                    <i class="fas fa-user-graduate"></i>
                    <h4>SMP Akhlak</h4>
                    <p>Kelas 7-9</p>
                </div>
                <div class="jenjang-card" onclick="location.href='register.php'">
                    <i class="fas fa-users"></i>
                    <h4>PKBM Paket A</h4>
                    <p>Setara SD</p>
                </div>
                <div class="jenjang-card" onclick="location.href='register.php'">
                    <i class="fas fa-users"></i>
                    <h4>PKBM Paket B</h4>
                    <p>Setara SMP</p>
                </div>
                <div class="jenjang-card" onclick="location.href='register.php'">
                    <i class="fas fa-users"></i>
                    <h4>PKBM Paket C</h4>
                    <p>Setara SMA</p>
                </div>
                <div class="jenjang-card" onclick="location.href='register.php'">
                    <i class="fas fa-book-open"></i>
                    <h4>LPQ</h4>
                    <p>Tahsin & Tahfidz</p>
                </div>
            </div>
        </div>

        <!-- Biaya Section -->
        <div class="biaya-section" id="biaya">
            <h2 class="section-title">Informasi Biaya Pendidikan</h2>
            <div class="biaya-tabs">
                <button class="biaya-tab active" onclick="showBiaya('tk')">TK</button>
                <button class="biaya-tab" onclick="showBiaya('sd')">SD</button>
                <button class="biaya-tab" onclick="showBiaya('smp')">SMP</button>
                <button class="biaya-tab" onclick="showBiaya('pkbm')">PKBM</button>
                <button class="biaya-tab" onclick="showBiaya('lpq')">LPQ</button>
            </div>

            <div id="biaya-tk" class="biaya-content active">
                <h3>Biaya Masuk TK Akhlak Cendekia Muslim</h3>
                <table class="biaya-table">
                    <thead>
                        <tr>
                            <th>Rincian</th>
                            <th>Putra</th>
                            <th>Putri</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Biaya Formulir</td>
                            <td>Rp 100.000</td>
                            <td>Rp 100.000</td>
                        </tr>
                        <tr>
                            <td>SPP Bulan Juli</td>
                            <td>Rp 175.000</td>
                            <td>Rp 175.000</td>
                        </tr>
                        <tr>
                            <td>Infaq Pembangunan</td>
                            <td>Rp 650.000</td>
                            <td>Rp 650.000</td>
                        </tr>
                        <tr>
                            <td>Kegiatan Per Semester</td>
                            <td>Rp 300.000</td>
                            <td>Rp 300.000</td>
                        </tr>
                        <tr>
                            <td>Tes Gwinfil</td>
                            <td>Rp 350.000</td>
                            <td>Rp 350.000</td>
                        </tr>
                        <tr>
                            <td>Buku Aktivitas 2 Semester</td>
                            <td>Rp 175.000</td>
                            <td>Rp 175.000</td>
                        </tr>
                        <tr>
                            <td>Seragam</td>
                            <td>Rp 550.000</td>
                            <td>Rp 650.000</td>
                        </tr>
                        <tr style="font-weight: bold; background: #f0f0f0;">
                            <td>Total</td>
                            <td>Rp 2.300.000</td>
                            <td>Rp 2.400.000</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div id="biaya-sd" class="biaya-content">
                <h3>Biaya Masuk SD Akhlak Cendekia Muslim</h3>
                <table class="biaya-table">
                    <thead>
                        <tr>
                            <th>Rincian</th>
                            <th>Putra</th>
                            <th>Putri</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Biaya Formulir</td>
                            <td>Rp 150.000</td>
                            <td>Rp 150.000</td>
                        </tr>
                        <tr>
                            <td>SPP Bulan Juli</td>
                            <td>Rp 275.000</td>
                            <td>Rp 275.000</td>
                        </tr>
                        <tr>
                            <td>Kegiatan Siswa Semester 1</td>
                            <td>Rp 500.000</td>
                            <td>Rp 500.000</td>
                        </tr>
                        <tr>
                            <td>Buku & Map Raport</td>
                            <td>Rp 250.000</td>
                            <td>Rp 250.000</td>
                        </tr>
                        <tr>
                            <td>Tes Gwinfil + Selempang</td>
                            <td>Rp 450.000</td>
                            <td>Rp 450.000</td>
                        </tr>
                        <tr>
                            <td>Mobiler Sekolah</td>
                            <td>Rp 900.000</td>
                            <td>Rp 900.000</td>
                        </tr>
                        <tr>
                            <td>Seragam Sekolah</td>
                            <td>Rp 800.000</td>
                            <td>Rp 950.000</td>
                        </tr>
                        <tr>
                            <td>Literacy & Tahfidz Camp</td>
                            <td>Rp 200.000</td>
                            <td>Rp 200.000</td>
                        </tr>
                        <tr>
                            <td>Uang Pembangunan (Angsuran 1)</td>
                            <td>Rp 1.500.000</td>
                            <td>Rp 1.500.000</td>
                        </tr>
                        <tr style="font-weight: bold; background: #f0f0f0;">
                            <td>Total</td>
                            <td>Rp 4.875.000</td>
                            <td>Rp 5.025.000</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div id="biaya-smp" class="biaya-content">
                <h3>Biaya Masuk SMP Akhlak Cendekia Muslim</h3>
                <table class="biaya-table">
                    <thead>
                        <tr>
                            <th>Rincian</th>
                            <th>Putra</th>
                            <th>Putri</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Biaya Formulir</td>
                            <td>Rp 200.000</td>
                            <td>Rp 200.000</td>
                        </tr>
                        <tr>
                            <td>SPP Bulan Juli</td>
                            <td>Rp 375.000</td>
                            <td>Rp 375.000</td>
                        </tr>
                        <tr>
                            <td>Kegiatan Siswa Semester 1</td>
                            <td>Rp 700.000</td>
                            <td>Rp 700.000</td>
                        </tr>
                        <tr>
                            <td>Buku & Map Raport</td>
                            <td>Rp 200.000</td>
                            <td>Rp 200.000</td>
                        </tr>
                        <tr>
                            <td>Tes Gwinfil + Selempang</td>
                            <td>Rp 500.000</td>
                            <td>Rp 500.000</td>
                        </tr>
                        <tr>
                            <td>Mobiler Sekolah</td>
                            <td>Rp 950.000</td>
                            <td>Rp 950.000</td>
                        </tr>
                        <tr>
                            <td>Seragam Sekolah</td>
                            <td>Rp 1.000.000</td>
                            <td>Rp 1.150.000</td>
                        </tr>
                        <tr>
                            <td>Literacy & Tahfidz Camp</td>
                            <td>Rp 250.000</td>
                            <td>Rp 250.000</td>
                        </tr>
                        <tr>
                            <td>Uang Pembangunan (Angsuran 1)</td>
                            <td>Rp 1.750.000</td>
                            <td>Rp 1.750.000</td>
                        </tr>
                        <tr style="font-weight: bold; background: #f0f0f0;">
                            <td>Total</td>
                            <td>Rp 5.725.000</td>
                            <td>Rp 5.875.000</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div id="biaya-pkbm" class="biaya-content">
                <h3>Biaya PKBM Cendekia Muslim</h3>
                <table class="biaya-table">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Biaya Pendaftaran</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Paket A (Setara SD)</td>
                            <td>Rp 50.000 (Non-Reguler)<br>Rp 100.000 (Reguler)</td>
                            <td>Waktu belajar fleksibel</td>
                        </tr>
                        <tr>
                            <td>Paket B (Setara SMP)</td>
                            <td>Rp 50.000 (Non-Reguler)<br>Rp 100.000 (Reguler)</td>
                            <td>Sabtu & Minggu untuk reguler</td>
                        </tr>
                        <tr>
                            <td>Paket C (Setara SMA)</td>
                            <td>Rp 50.000 (Non-Reguler)<br>Rp 100.000 (Reguler)</td>
                            <td>Pendampingan kewirausahaan</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div id="biaya-lpq" class="biaya-content">
                <h3>Biaya LPQ Cendekia Muslim</h3>
                <table class="biaya-table">
                    <thead>
                        <tr>
                            <th>Program</th>
                            <th>Biaya</th>
                            <th>Jadwal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Tahsin Al-Qur'an</td>
                            <td rowspan="2">Rp 100.000/bulan</td>
                            <td rowspan="2">
                                Pilihan waktu:<br>
                                • 14:30 - 16:00 WIB<br>
                                • 16:00 - 17:30 WIB<br>
                                • 18:30 - 20:00 WIB
                            </td>
                        </tr>
                        <tr>
                            <td>Tahfidz Al-Qur'an</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pengumuman Section -->
        <div class="pengumuman-section" id="pengumuman">
            <h2 class="section-title">Pengumuman Terbaru</h2>
            <?php if ($pengumuman->num_rows > 0): ?>
                <?php while($row = $pengumuman->fetch_assoc()): ?>
                    <div class="pengumuman-item">
                        <h4><?php echo $row['judul']; ?></h4>
                        <div class="date">
                            <i class="fas fa-calendar"></i> 
                            <?php echo date('d M Y', strtotime($row['created_at'])); ?>
                        </div>
                        <p><?php echo $row['isi']; ?></p>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #666;">Belum ada pengumuman</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h4>Kontak Kami</h4>
                <p><i class="fas fa-map-marker-alt"></i> Komplek Cendekia Muslim, Jorong Pale</p>
                <p>Nagari Pematang Panjang, Kec. Sijunjung</p>
                <p>Kabupaten Sijunjung, Sumatera Barat</p>
                <p><i class="fas fa-phone"></i> 0821-7772-9934</p>
                <p><i class="fas fa-envelope"></i> info@cendekiamuslim.or.id</p>
            </div>
            <div class="footer-section">
                <h4>Jam Operasional</h4>
                <p>Senin - Kamis: 08:00 - 16:30 WIB</p>
                <p>Jum'at: 08:00 - 16:00 WIB</p>
                <p>Sabtu: 08:00 - 14:00 WIB</p>
                <p>Minggu: Libur</p>
            </div>
            <div class="footer-section">
                <h4>Link Cepat</h4>
                <a href="register.php">Pendaftaran Online</a>
                <a href="login.php">Login</a>
                <a href="#biaya">Informasi Biaya</a>
                <a href="#pengumuman">Pengumuman</a>
            </div>
            <div class="footer-section">
                <h4>Media Sosial</h4>
                <a href="#"><i class="fab fa-facebook"></i> Perguruan Islam Cendekia Muslim</a>
                <a href="#"><i class="fab fa-instagram"></i> @ypcendekiamuslim</a>
                <a href="#"><i class="fab fa-youtube"></i> Cendekia Muslim TV</a>
                <a href="https://cendekiamuslim.or.id"><i class="fas fa-globe"></i> www.cendekiamuslim.or.id</a>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2025 Yayasan Pendidikan Cendekia Muslim. All Rights Reserved.</p>
        </div>
    </footer>

    <script>
        // Show biaya content
        function showBiaya(jenjang) {
            // Hide all content
            document.querySelectorAll('.biaya-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active from all tabs
            document.querySelectorAll('.biaya-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected content
            document.getElementById('biaya-' + jenjang).classList.add('active');
            
            // Add active to clicked tab
            event.target.classList.add('active');
        }

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>