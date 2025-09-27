<?php
// setup.php - File instalasi database dan konfigurasi sistem
session_start();

// Konfigurasi Database
$db_host = 'localhost';
$db_username = 'root';
$db_password = '';
$db_name = 'spmb_cendekia';

// Fungsi untuk membuat koneksi
function createConnection($host, $user, $pass, $dbname = '') {
    $conn = new mysqli($host, $user, $pass, $dbname);
    if ($conn->connect_error) {
        die("Koneksi gagal: " . $conn->connect_error);
    }
    return $conn;
}

// Cek jika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $db_host = $_POST['db_host'];
    $db_username = $_POST['db_username'];
    $db_password = $_POST['db_password'];
    $db_name = $_POST['db_name'];
    
    // Buat koneksi tanpa database
    $conn = createConnection($db_host, $db_username, $db_password);
    
    // Buat database
    $sql = "CREATE DATABASE IF NOT EXISTS $db_name CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci";
    if ($conn->query($sql) === TRUE) {
        echo "<script>alert('Database berhasil dibuat!');</script>";
    }
    
    // Pilih database
    $conn->select_db($db_name);
    
    // Buat tabel admin
    $sql = "CREATE TABLE IF NOT EXISTS admin (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama_lengkap VARCHAR(200),
        email VARCHAR(100),
        no_hp VARCHAR(20),
        foto VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Insert admin default
    $password_hash = password_hash('admin123', PASSWORD_DEFAULT);
    $sql = "INSERT IGNORE INTO admin (username, password, nama_lengkap, email) VALUES ('admin', '$password_hash', 'Administrator', 'admin@cendekiamuslim.or.id')";
    $conn->query($sql);
    
    // Buat tabel panitia
    $sql = "CREATE TABLE IF NOT EXISTS panitia (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama_lengkap VARCHAR(200),
        email VARCHAR(100),
        no_hp VARCHAR(20),
        jabatan VARCHAR(100),
        foto VARCHAR(255),
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Buat tabel santri
    $sql = "CREATE TABLE IF NOT EXISTS santri (
        id INT AUTO_INCREMENT PRIMARY KEY,
        kode_pendaftaran VARCHAR(20) UNIQUE NOT NULL,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        jenjang ENUM('TK', 'SD', 'SMP', 'PKBM_A', 'PKBM_B', 'PKBM_C', 'LPQ') NOT NULL,
        
        -- Data Pribadi
        nama_lengkap VARCHAR(200) NOT NULL,
        nisn VARCHAR(20),
        nik VARCHAR(20),
        tempat_lahir VARCHAR(100),
        tanggal_lahir DATE,
        jenis_kelamin ENUM('L', 'P'),
        agama VARCHAR(50) DEFAULT 'Islam',
        anak_ke INT,
        jumlah_saudara INT,
        
        -- Data Alamat
        alamat TEXT,
        rt VARCHAR(5),
        rw VARCHAR(5),
        kelurahan VARCHAR(100),
        kecamatan VARCHAR(100),
        kabupaten VARCHAR(100),
        provinsi VARCHAR(100),
        kode_pos VARCHAR(10),
        
        -- Data Orang Tua
        nama_ayah VARCHAR(200),
        nik_ayah VARCHAR(20),
        pendidikan_ayah VARCHAR(50),
        pekerjaan_ayah VARCHAR(100),
        penghasilan_ayah VARCHAR(50),
        no_hp_ayah VARCHAR(20),
        
        nama_ibu VARCHAR(200),
        nik_ibu VARCHAR(20),
        pendidikan_ibu VARCHAR(50),
        pekerjaan_ibu VARCHAR(100),
        penghasilan_ibu VARCHAR(50),
        no_hp_ibu VARCHAR(20),
        
        -- Data Wali (opsional)
        nama_wali VARCHAR(200),
        nik_wali VARCHAR(20),
        pendidikan_wali VARCHAR(50),
        pekerjaan_wali VARCHAR(100),
        penghasilan_wali VARCHAR(50),
        no_hp_wali VARCHAR(20),
        alamat_wali TEXT,
        
        -- Data Sekolah Asal
        asal_sekolah VARCHAR(200),
        npsn_sekolah VARCHAR(20),
        alamat_sekolah TEXT,
        
        -- Data Tambahan
        email VARCHAR(100),
        no_hp VARCHAR(20),
        hobi TEXT,
        cita_cita VARCHAR(200),
        prestasi TEXT,
        
        -- Upload Dokumen
        file_ijazah VARCHAR(255),
        file_kk VARCHAR(255),
        file_akta VARCHAR(255),
        file_foto VARCHAR(255),
        file_ktp_ortu VARCHAR(255),
        
        -- Data Referral
        kode_referral VARCHAR(50),
        
        -- Status
        status_verifikasi ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
        status_pembayaran_daftar ENUM('belum', 'pending', 'lunas') DEFAULT 'belum',
        status_pembayaran_daftar_ulang ENUM('belum', 'pending', 'lunas_50', 'lunas_75', 'lunas_100') DEFAULT 'belum',
        
        verified_by INT,
        verified_at DATETIME,
        
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (verified_by) REFERENCES panitia(id)
    )";
    $conn->query($sql);
    
    // Buat tabel affiliate
    $sql = "CREATE TABLE IF NOT EXISTS affiliate (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        nama_lengkap VARCHAR(200) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        no_hp VARCHAR(20) NOT NULL,
        alamat TEXT,
        bank VARCHAR(100),
        no_rekening VARCHAR(50),
        nama_rekening VARCHAR(200),
        kode_referral VARCHAR(50) UNIQUE NOT NULL,
        custom_link VARCHAR(100),
        total_komisi DECIMAL(10,2) DEFAULT 0,
        komisi_dicairkan DECIMAL(10,2) DEFAULT 0,
        saldo_komisi DECIMAL(10,2) DEFAULT 0,
        jumlah_santri INT DEFAULT 0,
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        foto VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Buat tabel pembayaran
    $sql = "CREATE TABLE IF NOT EXISTS pembayaran (
        id INT AUTO_INCREMENT PRIMARY KEY,
        santri_id INT NOT NULL,
        jenis_pembayaran ENUM('pendaftaran', 'daftar_ulang') NOT NULL,
        jumlah DECIMAL(10,2) NOT NULL,
        metode_pembayaran ENUM('transfer_manual', 'payment_gateway') DEFAULT 'transfer_manual',
        bukti_pembayaran VARCHAR(255),
        status ENUM('pending', 'verified', 'rejected') DEFAULT 'pending',
        keterangan TEXT,
        verified_by INT,
        verified_at DATETIME,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (santri_id) REFERENCES santri(id),
        FOREIGN KEY (verified_by) REFERENCES panitia(id)
    )";
    $conn->query($sql);
    
    // Buat tabel komisi
    $sql = "CREATE TABLE IF NOT EXISTS komisi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        affiliate_id INT NOT NULL,
        santri_id INT NOT NULL,
        jumlah_komisi DECIMAL(10,2) NOT NULL,
        status ENUM('pending', 'paid') DEFAULT 'pending',
        tanggal_bayar DATETIME,
        keterangan TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        
        FOREIGN KEY (affiliate_id) REFERENCES affiliate(id),
        FOREIGN KEY (santri_id) REFERENCES santri(id)
    )";
    $conn->query($sql);
    
    // Buat tabel pencairan_komisi
    $sql = "CREATE TABLE IF NOT EXISTS pencairan_komisi (
        id INT AUTO_INCREMENT PRIMARY KEY,
        affiliate_id INT NOT NULL,
        jumlah DECIMAL(10,2) NOT NULL,
        bank VARCHAR(100),
        no_rekening VARCHAR(50),
        nama_rekening VARCHAR(200),
        status ENUM('pending', 'approved', 'rejected', 'paid') DEFAULT 'pending',
        approved_by INT,
        approved_at DATETIME,
        bukti_transfer VARCHAR(255),
        keterangan TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (affiliate_id) REFERENCES affiliate(id),
        FOREIGN KEY (approved_by) REFERENCES panitia(id)
    )";
    $conn->query($sql);
    
    // Buat tabel pengumuman
    $sql = "CREATE TABLE IF NOT EXISTS pengumuman (
        id INT AUTO_INCREMENT PRIMARY KEY,
        judul VARCHAR(255) NOT NULL,
        isi TEXT NOT NULL,
        tanggal_mulai DATE,
        tanggal_selesai DATE,
        target ENUM('semua', 'santri', 'affiliate') DEFAULT 'semua',
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        
        FOREIGN KEY (created_by) REFERENCES panitia(id)
    )";
    $conn->query($sql);
    
    // Buat tabel chat
    $sql = "CREATE TABLE IF NOT EXISTS chat (
        id INT AUTO_INCREMENT PRIMARY KEY,
        santri_id INT NOT NULL,
        panitia_id INT,
        pengirim ENUM('santri', 'panitia') NOT NULL,
        pesan TEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        
        FOREIGN KEY (santri_id) REFERENCES santri(id),
        FOREIGN KEY (panitia_id) REFERENCES panitia(id)
    )";
    $conn->query($sql);
    
    // Buat tabel biaya_pendidikan
    $sql = "CREATE TABLE IF NOT EXISTS biaya_pendidikan (
        id INT AUTO_INCREMENT PRIMARY KEY,
        jenjang VARCHAR(50) NOT NULL,
        jenis_biaya VARCHAR(100) NOT NULL,
        nominal DECIMAL(10,2) NOT NULL,
        keterangan TEXT,
        tahun_ajaran VARCHAR(20),
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Insert data biaya pendidikan default
    $biaya_data = [
        ['TK', 'Biaya Pendaftaran', 100000, 'Biaya administrasi pendaftaran'],
        ['TK', 'SPP Bulanan', 175000, 'SPP per bulan'],
        ['TK', 'Infaq Pembangunan', 650000, 'Infaq pembangunan'],
        ['SD', 'Biaya Pendaftaran', 150000, 'Biaya administrasi pendaftaran'],
        ['SD', 'SPP Bulanan', 275000, 'SPP per bulan'],
        ['SD', 'Uang Pembangunan', 1500000, 'Uang pembangunan'],
        ['SMP', 'Biaya Pendaftaran', 200000, 'Biaya administrasi pendaftaran'],
        ['SMP', 'SPP Bulanan', 375000, 'SPP per bulan'],
        ['SMP', 'Uang Pembangunan', 1750000, 'Uang pembangunan'],
        ['PKBM_A', 'Biaya Pendaftaran', 50000, 'Biaya administrasi pendaftaran non-reguler'],
        ['PKBM_B', 'Biaya Pendaftaran', 50000, 'Biaya administrasi pendaftaran non-reguler'],
        ['PKBM_C', 'Biaya Pendaftaran', 50000, 'Biaya administrasi pendaftaran non-reguler'],
        ['LPQ', 'Biaya Pendaftaran', 100000, 'Biaya administrasi pendaftaran']
    ];
    
    foreach ($biaya_data as $biaya) {
        $sql = "INSERT IGNORE INTO biaya_pendidikan (jenjang, jenis_biaya, nominal, keterangan) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssds", $biaya[0], $biaya[1], $biaya[2], $biaya[3]);
        $stmt->execute();
    }
    
    // Buat tabel settings
    $sql = "CREATE TABLE IF NOT EXISTS settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        setting_key VARCHAR(100) UNIQUE NOT NULL,
        setting_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Insert default settings
    $settings = [
        ['logo', 'ypcm.png'],
        ['favicon', 'ypcm.png'],
        ['nama_lembaga', 'Yayasan Pendidikan Cendekia Muslim'],
        ['alamat', 'Komplek Cendekia Muslim, Jorong Pale, Nagari Pematang Panjang, Kecamatan Sijunjung, Kabupaten Sijunjung, Provinsi Sumatera Barat'],
        ['telepon', '0821-7772-9934'],
        ['email', 'info@cendekiamuslim.or.id'],
        ['website', 'https://cendekiamuslim.or.id'],
        ['bank_nama', 'Bank Syariah Indonesia (BSI)'],
        ['bank_rekening', '7229105625'],
        ['bank_atas_nama', 'YYS Pendidikan Cendekia Muslim'],
        ['wa_api_key', ''],
        ['wa_sender', ''],
        ['smtp_host', 'smtp.gmail.com'],
        ['smtp_port', '587'],
        ['smtp_user', ''],
        ['smtp_pass', ''],
        ['payment_gateway', 'midtrans'],
        ['payment_key', ''],
        ['komisi_referral', '50']
    ];
    
    foreach ($settings as $setting) {
        $sql = "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $setting[0], $setting[1]);
        $stmt->execute();
    }
    
    // Buat tabel brosur
    $sql = "CREATE TABLE IF NOT EXISTS brosur (
        id INT AUTO_INCREMENT PRIMARY KEY,
        judul VARCHAR(255) NOT NULL,
        file_path VARCHAR(255) NOT NULL,
        deskripsi TEXT,
        status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    // Buat folder upload
    $folders = [
        'uploads',
        'uploads/santri',
        'uploads/santri/foto',
        'uploads/santri/dokumen',
        'uploads/pembayaran',
        'uploads/brosur',
        'uploads/affiliate',
        'uploads/panitia'
    ];
    
    foreach ($folders as $folder) {
        if (!file_exists($folder)) {
            mkdir($folder, 0777, true);
        }
    }
    
    // Simpan konfigurasi database
    $config = "<?php
// Database Configuration
define('DB_HOST', '$db_host');
define('DB_USERNAME', '$db_username');
define('DB_PASSWORD', '$db_password');
define('DB_NAME', '$db_name');

// Koneksi Database
\$conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
if (\$conn->connect_error) {
    die('Koneksi gagal: ' . \$conn->connect_error);
}
\$conn->set_charset('utf8mb4');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Base URL
\$protocol = isset(\$_SERVER['HTTPS']) && \$_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
\$host = \$_SERVER['HTTP_HOST'];
define('BASE_URL', \$protocol . '://' . \$host . '/');
?>";
    
    file_put_contents('config.php', $config);
    
    echo "<script>alert('Setup berhasil! Silakan login dengan username: admin, password: admin123'); window.location.href='login.php';</script>";
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - SPMB Cendekia Muslim</title>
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
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        
        .setup-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            max-width: 500px;
            width: 100%;
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo img {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            border: 3px solid #4CAF50;
        }
        
        h1 {
            color: #2E7D32;
            text-align: center;
            margin-bottom: 10px;
        }
        
        h2 {
            color: #666;
            text-align: center;
            font-size: 16px;
            margin-bottom: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            color: #333;
            font-weight: bold;
            margin-bottom: 8px;
        }
        
        input {
            width: 100%;
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 10px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #4CAF50;
        }
        
        .btn-setup {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #4CAF50, #8BC34A);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn-setup:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76,175,80,0.3);
        }
        
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 10px;
            background: #FFF3CD;
            color: #856404;
            border: 1px solid #FFE69C;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="logo">
            <img src="ypcm.png" alt="Logo">
        </div>
        
        <h1>Setup Database</h1>
        <h2>SPMB Cendekia Muslim Islamic School</h2>
        
        <div class="alert">
            ⚠️ Pastikan Anda sudah membuat database MySQL sebelum melanjutkan setup
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label>Database Host</label>
                <input type="text" name="db_host" value="localhost" required>
            </div>
            
            <div class="form-group">
                <label>Database Username</label>
                <input type="text" name="db_username" value="root" required>
            </div>
            
            <div class="form-group">
                <label>Database Password</label>
                <input type="password" name="db_password">
            </div>
            
            <div class="form-group">
                <label>Database Name</label>
                <input type="text" name="db_name" value="spmb_cendekia" required>
            </div>
            
            <button type="submit" class="btn-setup">
                🚀 Install Database
            </button>
        </form>
    </div>
</body>
</html>