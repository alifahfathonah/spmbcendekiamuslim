<?php
// dashboard-affiliate.php - Dashboard untuk Affiliate
session_start();
require_once 'config.php';

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'affiliate') {
    header("Location: login.php");
    exit();
}

$affiliate_id = $_SESSION['user_id'];

// Get affiliate data
$sql = "SELECT * FROM affiliate WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $affiliate_id);
$stmt->execute();
$result = $stmt->get_result();
$affiliate = $result->fetch_assoc();

// Get referral santri
$sql = "SELECT s.*, p.status as payment_status 
        FROM santri s 
        LEFT JOIN pembayaran p ON s.id = p.santri_id AND p.jenis_pembayaran = 'pendaftaran'
        WHERE s.kode_referral = ? 
        ORDER BY s.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $affiliate['kode_referral']);
$stmt->execute();
$referral_santri = $stmt->get_result();

// Get komisi history
$sql = "SELECT k.*, s.nama_lengkap, s.kode_pendaftaran 
        FROM komisi k 
        JOIN santri s ON k.santri_id = s.id 
        WHERE k.affiliate_id = ? 
        ORDER BY k.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $affiliate_id);
$stmt->execute();
$komisi_history = $stmt->get_result();

// Get pencairan history
$sql = "SELECT * FROM pencairan_komisi WHERE affiliate_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $affiliate_id);
$stmt->execute();
$pencairan_history = $stmt->get_result();

// Get top affiliates
$sql = "SELECT nama_lengkap, total_komisi, jumlah_santri 
        FROM affiliate 
        WHERE status = 'aktif' 
        ORDER BY total_komisi DESC 
        LIMIT 10";
$top_affiliates = $conn->query($sql);

// Calculate rank
$sql = "SELECT COUNT(*) + 1 as rank FROM affiliate WHERE total_komisi > ? AND status = 'aktif'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("d", $affiliate['total_komisi']);
$stmt->execute();
$result = $stmt->get_result();
$my_rank = $result->fetch_assoc()['rank'];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'update_profile') {
        $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
        $email = $conn->real_escape_string($_POST['email']);
        $no_hp = $conn->real_escape_string($_POST['no_hp']);
        $alamat = $conn->real_escape_string($_POST['alamat']);
        $bank = $conn->real_escape_string($_POST['bank']);
        $no_rekening = $conn->real_escape_string($_POST['no_rekening']);
        $nama_rekening = $conn->real_escape_string($_POST['nama_rekening']);
        
        $sql = "UPDATE affiliate SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?, 
                bank = ?, no_rekening = ?, nama_rekening = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssi", $nama_lengkap, $email, $no_hp, $alamat, 
                         $bank, $no_rekening, $nama_rekening, $affiliate_id);
        $stmt->execute();
        
        echo "<script>alert('Profile berhasil diupdate'); window.location.reload();</script>";
    }
    
    if ($action == 'custom_link') {
        $custom_link = $conn->real_escape_string($_POST['custom_link']);
        
        // Check if custom link already exists
        $sql = "SELECT id FROM affiliate WHERE custom_link = ? AND id != ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $custom_link, $affiliate_id);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows == 0) {
            $sql = "UPDATE affiliate SET custom_link = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $custom_link, $affiliate_id);
            $stmt->execute();
            
            echo "<script>alert('Custom link berhasil dibuat');</script>";
        } else {
            echo "<script>alert('Custom link sudah digunakan');</script>";
        }
    }
    
    if ($action == 'request_pencairan') {
        $jumlah = $_POST['jumlah'];
        
        if ($jumlah <= $affiliate['saldo_komisi'] && $jumlah >= 50000) {
            $sql = "INSERT INTO pencairan_komisi (affiliate_id, jumlah, bank, no_rekening, nama_rekening) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("idsss", $affiliate_id, $jumlah, $affiliate['bank'], 
                             $affiliate['no_rekening'], $affiliate['nama_rekening']);
            $stmt->execute();
            
            echo "<script>alert('Pencairan komisi berhasil diajukan');</script>";
        } else {
            echo "<script>alert('Saldo tidak mencukupi atau jumlah minimal Rp 50.000');</script>";
        }
    }
    
    if ($action == 'change_password') {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        
        // Verify old password
        if (password_verify($old_password, $affiliate['password'])) {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            $sql = "UPDATE affiliate SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $hash, $affiliate_id);
            $stmt->execute();
            
            echo "<script>alert('Password berhasil diubah');</script>";
        } else {
            echo "<script>alert('Password lama salah');</script>";
        }
    }
}

// Generate referral link
$base_url = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
if ($affiliate['custom_link']) {
    $referral_link = $base_url . "/register.php?ref=" . $affiliate['custom_link'];
} else {
    $referral_link = $base_url . "/register.php?ref=" . $affiliate['kode_referral'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Affiliate - SPMB Cendekia Muslim</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #667eea, #764ba2);
            min-height: 100vh;
        }

        /* Header */
        .header {
            background: rgba(255,255,255,0.95);
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .user-info {
            display: flex;
            align-items: center;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: white;
            font-size: 20px;
        }

        /* Container */
        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(135deg, #667eea, #764ba2);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }

        .stat-icon.purple { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #4CAF50, #8BC34A); color: white; }
        .stat-icon.orange { background: linear-gradient(135deg, #FF9800, #FFC107); color: white; }
        .stat-icon.blue { background: linear-gradient(135deg, #2196F3, #03A9F4); color: white; }

        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .card-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        /* Referral Link Box */
        .referral-box {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .referral-link {
            background: rgba(255,255,255,0.2);
            padding: 15px;
            border-radius: 5px;
            margin: 10px 0;
            word-break: break-all;
            font-family: monospace;
        }

        .copy-btn {
            background: white;
            color: #667eea;
            border: none;
            padding: 10px 20px;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
        }

        .copy-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Leaderboard */
        .leaderboard {
            background: white;
            border-radius: 15px;
            overflow: hidden;
        }

        .leaderboard-header {
            background: linear-gradient(135deg, #FFD700, #FFA000);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .leaderboard-item {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            transition: background 0.3s;
        }

        .leaderboard-item:hover {
            background: #f9f9f9;
        }

        .leaderboard-rank {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
        }

        .rank-1 { background: linear-gradient(135deg, #FFD700, #FFA000); color: white; }
        .rank-2 { background: linear-gradient(135deg, #C0C0C0, #999999); color: white; }
        .rank-3 { background: linear-gradient(135deg, #CD7F32, #8B4513); color: white; }
        .rank-other { background: #f0f0f0; color: #666; }

        .leaderboard-info {
            flex: 1;
        }

        .leaderboard-name {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .leaderboard-stats {
            font-size: 12px;
            color: #666;
        }

        .leaderboard-amount {
            font-size: 18px;
            font-weight: bold;
            color: #4CAF50;
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f5f5f5;
            padding: 12px;
            text-align: left;
            font-weight: bold;
            color: #333;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        /* Forms */
        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            color: #333;
            font-weight: bold;
            margin-bottom: 5px;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        /* Buttons */
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #4CAF50, #8BC34A);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* Badge */
        .badge {
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge.success { background: #d4edda; color: #155724; }
        .badge.warning { background: #fff3cd; color: #856404; }
        .badge.info { background: #d1ecf1; color: #0c5460; }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }

        .tab {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: bold;
            color: #666;
            transition: all 0.3s;
        }

        .tab.active {
            color: #667eea;
            border-bottom: 3px solid #667eea;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* My Rank Card */
        .rank-card {
            background: linear-gradient(135deg, #FFD700, #FFA000);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 20px;
        }

        .rank-number {
            font-size: 48px;
            font-weight: bold;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="header-content">
            <div class="user-info">
                <div class="user-avatar">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div>
                    <h2><?php echo $affiliate['nama_lengkap']; ?></h2>
                    <p>Affiliate Partner | Kode: <?php echo $affiliate['kode_referral']; ?></p>
                </div>
            </div>
            <a href="logout.php" class="btn" style="background: #f44336; color: white;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    <!-- Container -->
    <div class="container">
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo $affiliate['jumlah_santri']; ?></div>
                <div class="stat-label">Total Santri Referral</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-value">Rp <?php echo number_format($affiliate['total_komisi'], 0, ',', '.'); ?></div>
                <div class="stat-label">Total Komisi</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="stat-value">Rp <?php echo number_format($affiliate['saldo_komisi'], 0, ',', '.'); ?></div>
                <div class="stat-label">Saldo Tersedia</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="stat-value">#<?php echo $my_rank; ?></div>
                <div class="stat-label">Peringkat Anda</div>
            </div>
        </div>

        <!-- Referral Link -->
        <div class="referral-box">
            <h3><i class="fas fa-link"></i> Link Referral Anda</h3>
            <div class="referral-link" id="refLink">
                <?php echo $referral_link; ?>
            </div>
            <button class="copy-btn" onclick="copyLink()">
                <i class="fas fa-copy"></i> Copy Link
            </button>
            
            <div style="margin-top: 20px;">
                <form method="POST" style="display: flex; gap: 10px;">
                    <input type="hidden" name="action" value="custom_link">
                    <input type="text" name="custom_link" placeholder="Custom link (contoh: nama_anda)" 
                           style="flex: 1; padding: 10px; border-radius: 5px; border: none;">
                    <button type="submit" class="copy-btn">
                        <i class="fas fa-edit"></i> Buat Custom Link
                    </button>
                </form>
            </div>
        </div>

        <!-- Leaderboard -->
        <div class="content-card">
            <div class="leaderboard">
                <div class="leaderboard-header">
                    <h3><i class="fas fa-crown"></i> Top Affiliate Partners</h3>
                </div>
                
                <?php 
                $rank = 1;
                while($top = $top_affiliates->fetch_assoc()): 
                ?>
                <div class="leaderboard-item">
                    <div class="leaderboard-rank <?php echo $rank <= 3 ? 'rank-'.$rank : 'rank-other'; ?>">
                        <?php echo $rank; ?>
                    </div>
                    <div class="leaderboard-info">
                        <div class="leaderboard-name"><?php echo $top['nama_lengkap']; ?></div>
                        <div class="leaderboard-stats">
                            <?php echo $top['jumlah_santri']; ?> santri
                        </div>
                    </div>
                    <div class="leaderboard-amount">
                        Rp <?php echo number_format($top['total_komisi'], 0, ',', '.'); ?>
                    </div>
                </div>
                <?php 
                $rank++;
                endwhile; 
                ?>
            </div>
        </div>

        <!-- Tabs Content -->
        <div class="content-card">
            <div class="tabs">
                <button class="tab active" onclick="showTab('santri')">
                    <i class="fas fa-users"></i> Santri Referral
                </button>
                <button class="tab" onclick="showTab('komisi')">
                    <i class="fas fa-coins"></i> Komisi
                </button>
                <button class="tab" onclick="showTab('pencairan')">
                    <i class="fas fa-hand-holding-usd"></i> Pencairan
                </button>
                <button class="tab" onclick="showTab('profile')">
                    <i class="fas fa-user-cog"></i> Profile
                </button>
            </div>

            <!-- Santri Referral Tab -->
            <div id="santri" class="tab-content active">
                <h3 class="card-title">Daftar Santri Referral</h3>
                
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Kode</th>
                            <th>Nama</th>
                            <th>Jenjang</th>
                            <th>Status</th>
                            <th>Komisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($santri = $referral_santri->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($santri['created_at'])); ?></td>
                            <td><?php echo $santri['kode_pendaftaran']; ?></td>
                            <td><?php echo $santri['nama_lengkap']; ?></td>
                            <td><?php echo $santri['jenjang']; ?></td>
                            <td>
                                <?php if($santri['payment_status'] == 'verified'): ?>
                                    <span class="badge success">Lunas</span>
                                <?php else: ?>
                                    <span class="badge warning">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($santri['payment_status'] == 'verified'): ?>
                                    <span style="color: #4CAF50; font-weight: bold;">
                                        Rp 25.000
                                    </span>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Komisi Tab -->
            <div id="komisi" class="tab-content">
                <h3 class="card-title">Riwayat Komisi</h3>
                
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Santri</th>
                            <th>Kode</th>
                            <th>Jumlah</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($komisi = $komisi_history->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($komisi['created_at'])); ?></td>
                            <td><?php echo $komisi['nama_lengkap']; ?></td>
                            <td><?php echo $komisi['kode_pendaftaran']; ?></td>
                            <td>Rp <?php echo number_format($komisi['jumlah_komisi'], 0, ',', '.'); ?></td>
                            <td>
                                <?php if($komisi['status'] == 'paid'): ?>
                                    <span class="badge success">Dibayar</span>
                                <?php else: ?>
                                    <span class="badge info">Tersedia</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pencairan Tab -->
            <div id="pencairan" class="tab-content">
                <h3 class="card-title">Pencairan Komisi</h3>
                
                <div style="background: #e8f5e9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                    <strong>Saldo Tersedia:</strong> Rp <?php echo number_format($affiliate['saldo_komisi'], 0, ',', '.'); ?><br>
                    <small>Minimal pencairan: Rp 50.000</small>
                </div>
                
                <?php if ($affiliate['saldo_komisi'] >= 50000): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="request_pencairan">
                    <div class="form-group">
                        <label>Jumlah Pencairan</label>
                        <input type="number" name="jumlah" min="50000" max="<?php echo $affiliate['saldo_komisi']; ?>" required>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-paper-plane"></i> Ajukan Pencairan
                    </button>
                </form>
                <?php endif; ?>
                
                <h4 style="margin: 20px 0;">Riwayat Pencairan</h4>
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jumlah</th>
                            <th>Bank</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($pencairan = $pencairan_history->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo date('d/m/Y', strtotime($pencairan['created_at'])); ?></td>
                            <td>Rp <?php echo number_format($pencairan['jumlah'], 0, ',', '.'); ?></td>
                            <td><?php echo $pencairan['bank'] . ' - ' . $pencairan['no_rekening']; ?></td>
                            <td>
                                <?php if($pencairan['status'] == 'paid'): ?>
                                    <span class="badge success">Dibayar</span>
                                <?php elseif($pencairan['status'] == 'approved'): ?>
                                    <span class="badge info">Disetujui</span>
                                <?php elseif($pencairan['status'] == 'pending'): ?>
                                    <span class="badge warning">Pending</span>
                                <?php else: ?>
                                    <span class="badge danger">Ditolak</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Profile Tab -->
            <div id="profile" class="tab-content">
                <h3 class="card-title">Edit Profile</h3>
                
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" value="<?php echo $affiliate['nama_lengkap']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo $affiliate['email']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>No. HP/WA</label>
                        <input type="text" name="no_hp" value="<?php echo $affiliate['no_hp']; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" rows="3"><?php echo $affiliate['alamat']; ?></textarea>
                    </div>
                    
                    <h4 style="margin: 20px 0;">Informasi Bank</h4>
                    
                    <div class="form-group">
                        <label>Nama Bank</label>
                        <input type="text" name="bank" value="<?php echo $affiliate['bank']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>No. Rekening</label>
                        <input type="text" name="no_rekening" value="<?php echo $affiliate['no_rekening']; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Nama Pemilik Rekening</label>
                        <input type="text" name="nama_rekening" value="<?php echo $affiliate['nama_rekening']; ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Simpan Perubahan
                    </button>
                </form>
                
                <h4 style="margin: 30px 0 20px;">Ganti Password</h4>
                
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    
                    <div class="form-group">
                        <label>Password Lama</label>
                        <input type="password" name="old_password" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Password Baru</label>
                        <input type="password" name="new_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-key"></i> Ganti Password
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active from all buttons
            document.querySelectorAll('.tab').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active to clicked button
            event.target.closest('.tab').classList.add('active');
        }
        
        function copyLink() {
            const linkText = document.getElementById('refLink').innerText;
            navigator.clipboard.writeText(linkText).then(function() {
                alert('Link berhasil dicopy!');
            });
        }
    </script>
</body>
</html>