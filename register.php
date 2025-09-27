<?php
// register.php - Halaman registrasi santri dan affiliate
session_start();
require_once 'config.php';

// Generate kode pendaftaran untuk santri
function generateKodePendaftaran($jenjang, $conn) {
    $tahun = date('Y');
    $kode_jenjang = [
        'TK' => '001',
        'SD' => '002',
        'SMP' => '003',
        'PKBM_A' => '004',
        'PKBM_B' => '005',
        'PKBM_C' => '006',
        'LPQ' => '007'
    ];
    
    $jenjang_code = $kode_jenjang[$jenjang];
    
    // Get last number
    $sql = "SELECT kode_pendaftaran FROM santri WHERE kode_pendaftaran LIKE '$tahun$jenjang_code%' ORDER BY id DESC LIMIT 1";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $last_code = $result->fetch_assoc()['kode_pendaftaran'];
        $last_number = intval(substr($last_code, -3));
        $new_number = str_pad($last_number + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $new_number = '001';
    }
    
    return $tahun . $jenjang_code . $new_number;
}

// Process registration
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $type = $_POST['type'];
    
    if ($type == 'santri') {
        $jenjang = $_POST['jenjang'];
        $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
        $email = $conn->real_escape_string($_POST['email']);
        $no_hp = $conn->real_escape_string($_POST['no_hp']);
        $tempat_lahir = $conn->real_escape_string($_POST['tempat_lahir']);
        $tanggal_lahir = $_POST['tanggal_lahir'];
        $jenis_kelamin = $_POST['jenis_kelamin'];
        $alamat = $conn->real_escape_string($_POST['alamat']);
        $nama_ayah = $conn->real_escape_string($_POST['nama_ayah']);
        $nama_ibu = $conn->real_escape_string($_POST['nama_ibu']);
        $referral = isset($_POST['referral']) ? $conn->real_escape_string($_POST['referral']) : 'UMUM';
        
        $kode_pendaftaran = generateKodePendaftaran($jenjang, $conn);
        $username = $kode_pendaftaran;
        $password = password_hash($kode_pendaftaran, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO santri (kode_pendaftaran, username, password, jenjang, nama_lengkap, 
                email, no_hp, tempat_lahir, tanggal_lahir, jenis_kelamin, alamat, nama_ayah, 
                nama_ibu, kode_referral) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssssssssss", $kode_pendaftaran, $username, $password, $jenjang, 
                         $nama_lengkap, $email, $no_hp, $tempat_lahir, $tanggal_lahir, 
                         $jenis_kelamin, $alamat, $nama_ayah, $nama_ibu, $referral);
        
        if ($stmt->execute()) {
            $success = "Pendaftaran berhasil! Username: $username, Password: $kode_pendaftaran";
        } else {
            $error = "Pendaftaran gagal: " . $conn->error;
        }
        
    } else if ($type == 'affiliate') {
        $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
        $email = $conn->real_escape_string($_POST['email']);
        $no_hp = $conn->real_escape_string($_POST['no_hp']);
        $alamat = $conn->real_escape_string($_POST['alamat']);
        
        $username = $email;
        $password = password_hash($no_hp, PASSWORD_DEFAULT);
        $kode_referral = 'REF' . strtoupper(substr(md5($email . time()), 0, 6));
        
        $sql = "INSERT INTO affiliate (username, password, nama_lengkap, email, no_hp, alamat, kode_referral) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssss", $username, $password, $nama_lengkap, $email, $no_hp, $alamat, $kode_referral);
        
        if ($stmt->execute()) {
            $success = "Pendaftaran affiliate berhasil! Username: $email, Password: $no_hp";
        } else {
            $error = "Pendaftaran gagal: " . $conn->error;
        }
    }
}

// Get referral code from URL if exists
$ref_code = isset($_GET['ref']) ? $_GET['ref'] : '';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran - SPMB Cendekia Muslim</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            background: linear-gradient(135deg, #2E7D32, #4CAF50, #8BC34A);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #4CAF50, #8BC34A);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .logo {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            border-radius: 50%;
            border: 3px solid white;
            overflow: hidden;
        }
        
        .logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        .type-selector {
            display: flex;
            background: #f5f5f5;
            padding: 10px;
        }
        
        .type-btn {
            flex: 1;
            padding: 15px;
            background: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            color: #666;
        }
        
        .type-btn.active {
            background: linear-gradient(135deg, #FF9800, #FF5722);
            color: white;
        }
        
        .form-container {
            padding: 30px;
        }
        
        .form-section {
            display: none;
        }
        
        .form-section.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            color: #333;
            font-weight: bold;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #4CAF50;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        .section-title {
            color: #2E7D32;
            font-size: 18px;
            font-weight: bold;
            margin: 25px 0 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4CAF50;
        }
        
        .btn-submit {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #4CAF50, #8BC34A);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76,175,80,0.3);
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .links {
            text-align: center;
            margin-top: 20px;
        }
        
        .links a {
            color: #4CAF50;
            text-decoration: none;
            margin: 0 10px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo">
                <img src="ypcm.png" alt="Logo">
            </div>
            <h1>Pendaftaran Online</h1>
            <p>SPMB Cendekia Muslim Islamic School</p>
        </div>
        
        <div class="type-selector">
            <button class="type-btn active" onclick="showForm('santri')">
                <i class="fas fa-user-graduate"></i> Pendaftaran Santri
            </button>
            <button class="type-btn" onclick="showForm('affiliate')">
                <i class="fas fa-handshake"></i> Pendaftaran Affiliate
            </button>
        </div>
        
        <div class="form-container">
            <?php if (isset($success)): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <!-- Form Santri -->
            <div id="santri-form" class="form-section active">
                <form method="POST">
                    <input type="hidden" name="type" value="santri">
                    <input type="hidden" name="referral" value="<?php echo $ref_code; ?>">
                    
                    <div class="section-title">Pilih Jenjang Pendidikan</div>
                    
                    <div class="form-group">
                        <label>Jenjang Pendidikan *</label>
                        <select name="jenjang" required>
                            <option value="">-- Pilih Jenjang --</option>
                            <option value="TK">TK Akhlak Cendekia Muslim</option>
                            <option value="SD">SD Akhlak Cendekia Muslim</option>
                            <option value="SMP">SMP Akhlak Cendekia Muslim</option>
                            <option value="PKBM_A">PKBM Cendekia Muslim - Paket A</option>
                            <option value="PKBM_B">PKBM Cendekia Muslim - Paket B</option>
                            <option value="PKBM_C">PKBM Cendekia Muslim - Paket C</option>
                            <option value="LPQ">LPQ Cendekia Muslim</option>
                        </select>
                    </div>
                    
                    <div class="section-title">Data Pribadi Santri</div>
                    
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Tempat Lahir *</label>
                            <input type="text" name="tempat_lahir" required>
                        </div>
                        <div class="form-group">
                            <label>Tanggal Lahir *</label>
                            <input type="date" name="tanggal_lahir" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Jenis Kelamin *</label>
                            <select name="jenis_kelamin" required>
                                <option value="">-- Pilih --</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>No. HP/WA *</label>
                            <input type="tel" name="no_hp" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label>Alamat Lengkap *</label>
                        <textarea name="alamat" rows="3" required></textarea>
                    </div>
                    
                    <div class="section-title">Data Orang Tua</div>
                    
                    <div class="form-group">
                        <label>Nama Ayah *</label>
                        <input type="text" name="nama_ayah" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Nama Ibu *</label>
                        <input type="text" name="nama_ibu" required>
                    </div>
                    
                    <?php if ($ref_code): ?>
                        <div class="alert success">
                            <i class="fas fa-gift"></i> Anda mendaftar melalui referral: <?php echo $ref_code; ?>
                        </div>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Daftar Sekarang
                    </button>
                </form>
            </div>
            
            <!-- Form Affiliate -->
            <div id="affiliate-form" class="form-section">
                <form method="POST">
                    <input type="hidden" name="type" value="affiliate">
                    
                    <div class="section-title">Data Affiliate</div>
                    
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label>No. HP/WA *</label>
                            <input type="tel" name="no_hp" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Alamat Lengkap *</label>
                        <textarea name="alamat" rows="3" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn-submit">
                        <i class="fas fa-user-plus"></i> Daftar Sebagai Affiliate
                    </button>
                </form>
            </div>
            
            <div class="links">
                <a href="login.php"><i class="fas fa-sign-in-alt"></i> Sudah Punya Akun?</a>
                <a href="index.php"><i class="fas fa-home"></i> Beranda</a>
            </div>
        </div>
    </div>
    
    <script>
        function showForm(type) {
            // Hide all forms
            document.querySelectorAll('.form-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.type-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected form
            document.getElementById(type + '-form').classList.add('active');
            
            // Add active class to clicked button
            event.target.closest('.type-btn').classList.add('active');
        }
    </script>
</body>
</html>