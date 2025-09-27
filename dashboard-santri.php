<?php
// dashboard-santri.php - Dashboard untuk Santri (REVISED VERSION)
session_start();
require_once 'config.php';
require_once 'functions.php';

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    header("Location: login.php");
    exit();
}

$santri_id = $_SESSION['user_id'];

// Get santri data dengan prepared statement
$sql = "SELECT * FROM santri WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $santri_id);
$stmt->execute();
$result = $stmt->get_result();
$santri = $result->fetch_assoc();

if (!$santri) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Get pembayaran data
$sql = "SELECT * FROM pembayaran WHERE santri_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $santri_id);
$stmt->execute();
$pembayaran_result = $stmt->get_result();

// Get pengumuman
$sql = "SELECT * FROM pengumuman WHERE status = 'aktif' 
        AND (target = 'semua' OR target = 'santri') 
        AND (tanggal_mulai IS NULL OR tanggal_mulai <= CURDATE())
        AND (tanggal_selesai IS NULL OR tanggal_selesai >= CURDATE())
        ORDER BY created_at DESC LIMIT 10";
$pengumuman_result = $conn->query($sql);

// Get unread chat count
$sql = "SELECT COUNT(*) as unread FROM chat WHERE santri_id = ? AND pengirim = 'panitia' AND is_read = 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $santri_id);
$stmt->execute();
$unread_count = $stmt->get_result()->fetch_assoc()['unread'];

// Get chat messages
$sql = "SELECT c.*, p.nama_lengkap as panitia_name 
        FROM chat c 
        LEFT JOIN panitia p ON c.panitia_id = p.id 
        WHERE c.santri_id = ? 
        ORDER BY c.created_at ASC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $santri_id);
$stmt->execute();
$chats_initial_load = $stmt->get_result();
$last_chat_id = 0;
if ($chats_initial_load->num_rows > 0) {
    $temp_chats = [];
    while($chat_row = $chats_initial_load->fetch_assoc()){
        $temp_chats[] = $chat_row;
        if ($chat_row['id'] > $last_chat_id) {
            $last_chat_id = $chat_row['id'];
        }
    }
    $chats_initial_load = new ArrayIterator($temp_chats);
} else {
    $chats_initial_load = new ArrayIterator([]);
}

// Mark chats as read
$sql = "UPDATE chat SET is_read = 1 WHERE santri_id = ? AND pengirim = 'panitia' AND is_read = 0";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $santri_id);
$stmt->execute();

// Get biaya pendidikan untuk jenjang santri
$jenjang = $santri['jenjang'];
$sql = "SELECT * FROM biaya_pendidikan WHERE jenjang = ? AND status = 'aktif' ORDER BY id";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $jenjang);
$stmt->execute();
$biaya_pendidikan_result = $stmt->get_result();

// Calculate total biaya
$total_biaya = 0;
$biaya_list = [];
while($biaya = $biaya_pendidikan_result->fetch_assoc()) {
    $total_biaya += $biaya['nominal'];
    $biaya_list[] = $biaya;
}

// Get payment summary
$sql = "SELECT 
        SUM(CASE WHEN jenis_pembayaran = 'pendaftaran' AND status = 'verified' THEN jumlah ELSE 0 END) as total_pendaftaran,
        SUM(CASE WHEN jenis_pembayaran = 'daftar_ulang' AND status = 'verified' THEN jumlah ELSE 0 END) as total_daftar_ulang,
        SUM(CASE WHEN status = 'verified' THEN jumlah ELSE 0 END) as total_bayar,
        SUM(CASE WHEN status = 'pending' THEN jumlah ELSE 0 END) as total_pending
        FROM pembayaran WHERE santri_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $santri_id);
$stmt->execute();
$payment_summary = $stmt->get_result()->fetch_assoc();

// Get settings
$settings = [];
$result = $conn->query("SELECT * FROM settings");
while($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Get brosur files
$sql = "SELECT * FROM brosur WHERE status = 'aktif' ORDER BY created_at DESC";
$brosur_list = $conn->query($sql);

// Handle POST requests (sama seperti file asli - tidak ada perubahan)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $response = ['success' => false, 'message' => ''];
    
    switch($action) {
        case 'update_profile':
            $allowed_fields = ['nama_lengkap', 'nisn', 'nik', 'tempat_lahir', 'tanggal_lahir', 
                             'jenis_kelamin', 'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan', 
                             'kabupaten', 'provinsi', 'kode_pos', 'anak_ke', 'jumlah_saudara', 
                             'nama_ayah', 'nik_ayah', 'pendidikan_ayah', 'pekerjaan_ayah', 
                             'penghasilan_ayah', 'no_hp_ayah', 'nama_ibu', 'nik_ibu', 
                             'pendidikan_ibu', 'pekerjaan_ibu', 'penghasilan_ibu', 'no_hp_ibu',
                             'nama_wali', 'nik_wali', 'pendidikan_wali', 'pekerjaan_wali',
                             'penghasilan_wali', 'no_hp_wali', 'alamat_wali',
                             'email', 'no_hp', 'asal_sekolah', 'npsn_sekolah', 'alamat_sekolah',
                             'hobi', 'cita_cita', 'prestasi'];
            
            $updates = [];
            $types = "";
            $values = [];
            
            foreach($allowed_fields as $field) {
                if(isset($_POST[$field])) {
                    $updates[] = "$field = ?";
                    if (in_array($field, ['anak_ke', 'jumlah_saudara'])) {
                        $types .= "i";
                        $values[] = intval($_POST[$field]);
                    } else {
                        $types .= "s";
                        $values[] = sanitizeInput($_POST[$field]);
                    }
                }
            }
            
            if(!empty($updates)) {
                $sql = "UPDATE santri SET " . implode(", ", $updates) . ", updated_at = NOW() WHERE id = ?";
                $types .= "i";
                $values[] = $santri_id;
                
                $stmt = $conn->prepare($sql);
                if ($stmt === false) {
                    $response['message'] = 'Gagal menyiapkan statement: ' . $conn->error;
                } else {
                    $stmt->bind_param($types, ...$values);
                    
                    if($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Data profil berhasil diperbarui';
                        logActivity($santri_id, 'santri', 'update_profile', 'Updated profile data');
                        $stmt_updated = $conn->prepare("SELECT * FROM santri WHERE id = ?");
                        $stmt_updated->bind_param("i", $santri_id);
                        $stmt_updated->execute();
                        $response['updated_santri'] = $stmt_updated->get_result()->fetch_assoc();
                    } else {
                        $response['message'] = 'Gagal memperbarui profil: ' . $stmt->error;
                    }
                }
            } else {
                $response['message'] = 'Tidak ada data yang diperbarui.';
            }
            break;
            
        case 'upload_dokumen':
            $dokumen_type = $_POST['dokumen_type'] ?? '';
            $allowed_types = ['ijazah', 'kk', 'akta', 'foto', 'ktp_ortu'];
            
            if(in_array($dokumen_type, $allowed_types) && isset($_FILES['file'])) {
                $field = 'file_' . $dokumen_type;
                if(!empty($santri[$field])) {
                    $old_path = 'uploads/santri/dokumen/' . $santri[$field];
                    if(file_exists($old_path)) {
                        unlink($old_path);
                    }
                }
                
                $upload_result = uploadFile($_FILES['file'], 'dokumen', $santri['kode_pendaftaran'] . '_' . $dokumen_type);
                
                if($upload_result['success']) {
                    $sql = "UPDATE santri SET file_$dokumen_type = ?, updated_at = NOW() WHERE id = ?";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("si", $upload_result['filename'], $santri_id);
                    
                    if($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Dokumen berhasil diupload';
                        logActivity($santri_id, 'santri', 'upload_document', "Uploaded $dokumen_type");
                        
                        if($santri['status_verifikasi'] == 'verified') {
                            $conn->query("UPDATE santri SET status_verifikasi = 'pending' WHERE id = $santri_id");
                            $response['verification_reset'] = true;
                        }
                        $stmt_updated = $conn->prepare("SELECT * FROM santri WHERE id = ?");
                        $stmt_updated->bind_param("i", $santri_id);
                        $stmt_updated->execute();
                        $response['updated_santri'] = $stmt_updated->get_result()->fetch_assoc();
                    } else {
                        $response['message'] = 'Gagal menyimpan dokumen: ' . $stmt->error;
                    }
                } else {
                    $response['message'] = $upload_result['message'];
                }
            } else {
                $response['message'] = 'Jenis dokumen tidak valid atau file tidak ditemukan.';
            }
            break;
            
        case 'upload_pembayaran':
            if($santri['status_verifikasi'] != 'verified') {
                $response['message'] = 'Data Anda belum diverifikasi. Silakan tunggu verifikasi dari panitia.';
                break;
            }
            
            $jenis = $_POST['jenis_pembayaran'] ?? '';
            $jumlah = floatval($_POST['jumlah'] ?? 0);
            $metode = $_POST['metode_pembayaran'] ?? 'transfer_manual';
            $keterangan = sanitizeInput($_POST['keterangan'] ?? '');
            
            if(!in_array($jenis, ['pendaftaran', 'daftar_ulang'])) {
                $response['message'] = 'Jenis pembayaran tidak valid';
                break;
            }
            
            if($jumlah <= 0) {
                $response['message'] = 'Jumlah pembayaran tidak valid';
                break;
            }
            
            $check_sql = "SELECT id FROM pembayaran WHERE santri_id = ? AND jenis_pembayaran = ? AND status = 'pending'";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("is", $santri_id, $jenis);
            $check_stmt->execute();
            if($check_stmt->get_result()->num_rows > 0) {
                $response['message'] = 'Anda masih memiliki pembayaran yang menunggu verifikasi untuk jenis ini.';
                break;
            }
            
            if(isset($_FILES['bukti']) && $_FILES['bukti']['error'] == 0) {
                $upload_result = uploadFile($_FILES['bukti'], 'pembayaran', $santri['kode_pendaftaran'] . '_' . $jenis . '_' . time());
                
                if($upload_result['success']) {
                    $sql = "INSERT INTO pembayaran (santri_id, jenis_pembayaran, jumlah, bukti_pembayaran, 
                            metode_pembayaran, status, keterangan, created_at, kode_pendaftaran) 
                            VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW(), ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("isdssss", $santri_id, $jenis, $jumlah, $upload_result['filename'], $metode, $keterangan, $santri['kode_pendaftaran']);
                    
                    if($stmt->execute()) {
                        if($jenis == 'pendaftaran') {
                            $conn->query("UPDATE santri SET status_pembayaran_daftar = 'pending' WHERE id = $santri_id");
                        } else {
                            $conn->query("UPDATE santri SET status_pembayaran_daftar_ulang = 'pending' WHERE id = $santri_id");
                        }
                        
                        $response['success'] = true;
                        $response['message'] = 'Bukti pembayaran berhasil diupload, menunggu verifikasi panitia';
                        logActivity($santri_id, 'santri', 'upload_payment', "Uploaded payment for $jenis");
                        
                        sendNotification('new_payment', 'panitia', [
                            'santri_name' => $santri['nama_lengkap'],
                            'payment_type' => $jenis,
                            'amount' => $jumlah
                        ]);

                        $stmt_updated_santri = $conn->prepare("SELECT * FROM santri WHERE id = ?");
                        $stmt_updated_santri->bind_param("i", $santri_id);
                        $stmt_updated_santri->execute();
                        $response['updated_santri'] = $stmt_updated_santri->get_result()->fetch_assoc();

                        $stmt_payment_summary = $conn->prepare("SELECT 
                            SUM(CASE WHEN jenis_pembayaran = 'pendaftaran' AND status = 'verified' THEN jumlah ELSE 0 END) as total_pendaftaran,
                            SUM(CASE WHEN jenis_pembayaran = 'daftar_ulang' AND status = 'verified' THEN jumlah ELSE 0 END) as total_daftar_ulang,
                            SUM(CASE WHEN status = 'verified' THEN jumlah ELSE 0 END) as total_bayar,
                            SUM(CASE WHEN status = 'pending' THEN jumlah ELSE 0 END) as total_pending
                            FROM pembayaran WHERE santri_id = ?");
                        $stmt_payment_summary->bind_param("i", $santri_id);
                        $stmt_payment_summary->execute();
                        $response['updated_payment_summary'] = $stmt_payment_summary->get_result()->fetch_assoc();

                        $stmt_new_payment = $conn->prepare("SELECT * FROM pembayaran WHERE id = ?");
                        $stmt_new_payment->bind_param("i", $conn->insert_id);
                        $stmt_new_payment->execute();
                        $response['new_payment_data'] = $stmt_new_payment->get_result()->fetch_assoc();
                    } else {
                        $response['message'] = 'Gagal menyimpan data pembayaran: ' . $stmt->error;
                    }
                } else {
                    $response['message'] = $upload_result['message'];
                }
            } else {
                $response['message'] = 'File bukti pembayaran tidak ditemukan atau error';
            }
            break;
            
        case 'send_chat':
            $pesan = trim($_POST['pesan'] ?? '');
            
            if(empty($pesan)) {
                $response['message'] = 'Pesan tidak boleh kosong';
                break;
            }
            
            if(strlen($pesan) > 1000) {
                $response['message'] = 'Pesan terlalu panjang (maksimal 1000 karakter)';
                break;
            }
            
            $sql = "INSERT INTO chat (santri_id, pengirim, pesan, created_at) VALUES (?, 'santri', ?, NOW())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $santri_id, $pesan);
            
            if($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Pesan terkirim';
                $response['chat_id'] = $conn->insert_id;
                $response['created_at'] = date('Y-m-d H:i:s');
                logActivity($santri_id, 'santri', 'send_chat', 'Sent message to panitia');
            } else {
                $response['message'] = 'Gagal mengirim pesan: ' . $stmt->error;
            }
            break;
            
        case 'change_password':
            $old_password = $_POST['old_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if($new_password !== $confirm_password) {
                $response['message'] = 'Konfirmasi password tidak cocok';
                break;
            }
            
            if(strlen($new_password) < 6) {
                $response['message'] = 'Password minimal 6 karakter';
                break;
            }
            
            if(!preg_match('/[A-Za-z]/', $new_password) || !preg_match('/[0-9]/', $new_password)) {
                $response['message'] = 'Password harus mengandung huruf dan angka';
                break;
            }
            
            if(password_verify($old_password, $santri['password'])) {
                $hash = password_hash($new_password, PASSWORD_DEFAULT);
                
                $sql = "UPDATE santri SET password = ?, updated_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $hash, $santri_id);
                
                if($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Password berhasil diubah';
                    logActivity($santri_id, 'santri', 'change_password', 'Changed password');
                } else {
                    $response['message'] = 'Gagal mengubah password: ' . $stmt->error;
                }
            } else {
                $response['message'] = 'Password lama tidak sesuai';
            }
            break;
    }
    
    if(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
    
    if($response['success']) {
        echo "<script>alert('" . $response['message'] . "'); window.location.reload();</script>";
    } else {
        echo "<script>alert('Error: " . $response['message'] . "');</script>";
    }
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && !(isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest')) {
    $stmt = $conn->prepare("SELECT * FROM santri WHERE id = ?");
    $stmt->bind_param("i", $santri_id);
    $stmt->execute();
    $santri = $stmt->get_result()->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Santri - <?php echo htmlspecialchars($santri['nama_lengkap']); ?></title>
    
    <link rel="icon" type="image/png" href="assets/img/<?php echo $settings['favicon'] ?? 'favicon.png'; ?>">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        /* Base Styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f7fa;
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Mobile Header */
        .mobile-header {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 20px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: block;
        }

        @media (min-width: 769px) {
            .mobile-header {
                display: none;
            }
        }

        .header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .header-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .header-title h1 {
            font-size: 18px;
            font-weight: 600;
        }

        .header-icons {
            display: flex;
            gap: 15px;
        }

        .header-icons i {
            font-size: 20px;
            cursor: pointer;
            position: relative;
        }

        .user-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 15px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #27ae60;
            border: 2px solid white;
            overflow: hidden;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 2px;
        }

        .user-code {
            font-size: 12px;
            opacity: 0.9;
        }

        .profile-btn {
            background: white;
            color: #27ae60;
            border: none;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        /* Dashboard Container */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar - Desktop Only */
        .sidebar {
            display: none;
        }

        @media (min-width: 769px) {
            .sidebar {
                display: block;
                width: 260px;
                background: linear-gradient(180deg, #2c3e50, #34495e);
                color: white;
                overflow-y: auto;
                box-shadow: 2px 0 10px rgba(0,0,0,0.1);
                flex-shrink: 0;
            }

            .sidebar.collapsed {
                width: 70px;
            }

            .sidebar-header {
                padding: 20px;
                text-align: center;
                border-bottom: 1px solid rgba(255,255,255,0.1);
                background: rgba(0,0,0,0.1);
            }

            .sidebar-header img {
                width: 60px;
                height: 60px;
                border-radius: 50%;
                margin-bottom: 10px;
                border: 3px solid #fff;
                object-fit: cover;
            }

            .sidebar.collapsed .sidebar-header h4,
            .sidebar.collapsed .sidebar-header p {
                display: none;
            }

            .sidebar-menu {
                padding: 15px 0;
            }

            .menu-item {
                padding: 12px 20px;
                display: flex;
                align-items: center;
                cursor: pointer;
                border-left: 3px solid transparent;
                position: relative;
                white-space: nowrap;
                overflow: hidden;
            }

            .menu-item:hover {
                background: rgba(255,255,255,0.1);
                border-left-color: #27ae60;
            }

            .menu-item.active {
                background: rgba(255,255,255,0.15);
                border-left-color: #2ecc71;
            }

            .menu-item i {
                width: 25px;
                margin-right: 10px;
                text-align: center;
                flex-shrink: 0;
            }

            .sidebar.collapsed .menu-item span:not(.menu-badge) {
                display: none;
            }

            .menu-badge {
                margin-left: auto;
                background: #e74c3c;
                color: white;
                padding: 2px 6px;
                border-radius: 10px;
                font-size: 11px;
                position: absolute;
                right: 10px;
                top: 50%;
                transform: translateY(-50%);
            }

            .sidebar.collapsed .menu-badge {
                right: 5px;
                position: relative;
                margin-left: 0;
            }
        }

        /* Main Content */
        .main-content {
            flex: 1;
            overflow-y: auto;
            background: #f5f6fa;
            padding-bottom: 80px;
        }

        @media (min-width: 769px) {
            .main-content {
                padding-bottom: 0;
            }
        }

        /* Top Bar - Desktop Only */
        .top-bar {
            display: none;
        }

        @media (min-width: 769px) {
            .top-bar {
                display: flex;
                background: white;
                padding: 15px 30px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.05);
                justify-content: space-between;
                align-items: center;
                position: sticky;
                top: 0;
                z-index: 100;
            }

            .top-bar-left {
                display: flex;
                align-items: center;
            }

            .menu-toggle {
                font-size: 24px;
                margin-right: 20px;
                cursor: pointer;
                color: #2c3e50;
            }

            .search-box {
                position: relative;
            }

            .search-box input {
                padding: 8px 35px 8px 15px;
                border: 1px solid #ddd;
                border-radius: 20px;
                width: 300px;
                outline: none;
            }

            .search-box input:focus {
                border-color: #27ae60;
                box-shadow: 0 0 5px rgba(39, 174, 96, 0.3);
            }

            .search-box i {
                position: absolute;
                right: 12px;
                top: 50%;
                transform: translateY(-50%);
                color: #999;
            }

            .top-bar-right {
                display: flex;
                align-items: center;
                gap: 20px;
            }

            .notification-icon {
                position: relative;
                cursor: pointer;
                font-size: 20px;
                color: #555;
            }

            .notification-icon:hover {
                color: #27ae60;
            }

            .notification-icon .badge {
                position: absolute;
                top: -5px;
                right: -5px;
                background: #e74c3c;
                color: white;
                border-radius: 50%;
                width: 18px;
                height: 18px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
            }

            .user-menu {
                display: flex;
                align-items: center;
                gap: 10px;
                cursor: pointer;
                padding: 5px 10px;
                border-radius: 5px;
            }

            .user-menu:hover {
                background: #f0f0f0;
            }

            .user-menu img {
                width: 35px;
                height: 35px;
                border-radius: 50%;
                object-fit: cover;
            }
        }

        /* Content Area */
        .content {
            padding: 20px;
            background: white;
            min-height: calc(100vh - 200px);
            margin-top: -20px;
            border-radius: 20px 20px 0 0;
        }

        @media (min-width: 769px) {
            .content {
                margin-top: 0;
                border-radius: 0;
                padding: 30px;
            }
        }

        /* Content Sections - FIXED ANIMATION ISSUE */
        .content-section {
            display: none;
        }

        .content-section.active {
            display: block;
        }

        .page-title {
            font-size: 24px;
            margin-bottom: 10px;
            color: #2c3e50;
        }

        .breadcrumb {
            margin-bottom: 30px;
            color: #7f8c8d;
        }

        .breadcrumb a {
            color: #27ae60;
            text-decoration: none;
        }

        /* Mobile Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        @media (min-width: 769px) {
            .menu-grid {
                display: none;
            }
        }

        .menu-item-card {
            background: white;
            border-radius: 12px;
            padding: 15px 10px;
            text-align: center;
            cursor: pointer;
            border: 1px solid #f0f0f0;
        }

        .menu-item-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .menu-icon {
            width: 50px;
            height: 50px;
            margin: 0 auto 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 22px;
        }

        .menu-icon.blue { background: #e8f4ff; color: #3498db; }
        .menu-icon.orange { background: #fff4e8; color: #f39c12; }
        .menu-icon.green { background: #e8fff0; color: #27ae60; }
        .menu-icon.red { background: #ffe8e8; color: #e74c3c; }
        .menu-icon.purple { background: #f4e8ff; color: #9b59b6; }
        .menu-icon.teal { background: #e8fffa; color: #16a085; }
        .menu-icon.yellow { background: #fffce8; color: #f1c40f; }
        .menu-icon.pink { background: #ffe8f4; color: #e91e63; }

        .menu-label {
            font-size: 11px;
            color: #333;
            font-weight: 500;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 30px;
        }

        @media (min-width: 769px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                gap: 20px;
            }
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-right: 15px;
        }

        .stat-icon.blue { background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #2ecc71, #27ae60); color: white; }
        .stat-icon.orange { background: linear-gradient(135deg, #ff9f43, #ee5a6f); color: white; }
        .stat-icon.red { background: linear-gradient(135deg, #ea5455, #f08182); color: white; }

        .stat-details h3 {
            font-size: 24px;
            margin-bottom: 5px;
            color: #2c3e50;
        }

        .stat-details p {
            color: #7f8c8d;
            font-size: 14px;
        }

        /* Bottom Navigation */
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            border-top: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-around;
            padding: 10px 0;
            z-index: 100;
        }

        @media (min-width: 769px) {
            .bottom-nav {
                display: none;
            }
        }

        .nav-item {
            flex: 1;
            text-align: center;
            padding: 5px;
            cursor: pointer;
        }

        .nav-item i {
            font-size: 20px;
            color: #95a5a6;
            margin-bottom: 3px;
            display: block;
        }

        .nav-item span {
            display: block;
            font-size: 10px;
            color: #95a5a6;
        }

        .nav-item.active i,
        .nav-item.active span {
            color: #27ae60;
        }

        /* Loading Overlay - FIXED */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            display: none !important;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }

        .loading-overlay.active {
            display: flex !important;
        }

        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #27ae60;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <!-- Mobile Header -->
    <div class="mobile-header">
        <div class="header-top">
            <div class="header-title">
                <i class="fas fa-graduation-cap"></i>
                <h1>Santri Dashboard</h1>
            </div>
            <div class="header-icons">
                <i class="fas fa-bell" onclick="showSection('pengumuman')">
                    <?php if($pengumuman_result->num_rows > 0): ?>
                    <span style="position: absolute; top: -5px; right: -5px; background: #e74c3c; width: 8px; height: 8px; border-radius: 50%;"></span>
                    <?php endif; ?>
                </i>
                <i class="fas fa-sign-out-alt" onclick="if(confirm('Yakin ingin keluar?')) window.location='logout.php'"></i>
            </div>
        </div>
        
        <div class="user-card">
            <div class="user-avatar">
                <?php if(!empty($santri['file_foto'])): ?>
                    <img src="uploads/santri/foto/<?php echo htmlspecialchars($santri['file_foto']); ?>" 
                         onerror="this.src='assets/img/user-default.png'" alt="Foto">
                <?php else: ?>
                    <i class="fas fa-user"></i>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <div class="user-name" id="mobile-user-name"><?php echo htmlspecialchars($santri['nama_lengkap']); ?></div>
                <div class="user-code"><?php echo htmlspecialchars($santri['kode_pendaftaran']); ?> / <?php echo getJenjangName($santri['jenjang']); ?></div>
            </div>
            <button class="profile-btn" onclick="showSection('profile')">Profil</button>
        </div>
    </div>

    <div class="dashboard-container">
        <!-- Sidebar - Desktop Only -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="uploads/santri/foto/<?php echo htmlspecialchars($santri['file_foto'] ?: 'default.png'); ?>" 
                     onerror="this.src='assets/img/user-default.png'" alt="Foto" id="sidebar-profile-photo">
                <h4 id="sidebar-profile-name"><?php echo htmlspecialchars($santri['nama_lengkap']); ?></h4>
                <p style="font-size: 12px; opacity: 0.8;">
                    <span id="sidebar-kode-pendaftaran"><?php echo htmlspecialchars($santri['kode_pendaftaran']); ?></span><br>
                    <span id="sidebar-jenjang"><?php echo getJenjangName($santri['jenjang']); ?></span>
                </p>
            </div>
            
            <div class="sidebar-menu">
                <div class="menu-item active" onclick="showSection('dashboard')">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </div>
                
                <div class="menu-item" onclick="showSection('profile')">
                    <i class="fas fa-user"></i>
                    <span>Profil Saya</span>
                </div>
                
                <div class="menu-item" onclick="showSection('dokumen')">
                    <i class="fas fa-file-alt"></i>
                    <span>Dokumen</span>
                </div>
                
                <div class="menu-item" onclick="showSection('pembayaran')">
                    <i class="fas fa-credit-card"></i>
                    <span>Pembayaran</span>
                </div>
                
                <div class="menu-item" onclick="showSection('chat')">
                    <i class="fas fa-comments"></i>
                    <span>Chat Panitia</span>
                    <?php if($unread_count > 0): ?>
                    <span class="menu-badge" id="chat-unread-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="menu-item" onclick="showSection('pengumuman')">
                    <i class="fas fa-bullhorn"></i>
                    <span>Pengumuman</span>
                    <?php if($pengumuman_result->num_rows > 0): ?>
                    <span class="menu-badge" id="pengumuman-badge"><?php echo $pengumuman_result->num_rows; ?></span>
                    <?php endif; ?>
                </div>
                
                <div class="menu-item" onclick="showSection('matsalim')">
                    <i class="fas fa-calendar-alt"></i>
                    <span>MATSALIM</span>
                </div>
                
                <div class="menu-item" onclick="showSection('brosur')">
                    <i class="fas fa-book"></i>
                    <span>Brosur</span>
                </div>
                
                <div class="menu-item" onclick="showSection('settings')">
                    <i class="fas fa-cog"></i>
                    <span>Pengaturan</span>
                </div>
                
                <div class="menu-item" onclick="if(confirm('Yakin ingin keluar?')) window.location='logout.php'">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar - Desktop Only -->
            <div class="top-bar">
                <div class="top-bar-left">
                    <i class="fas fa-bars menu-toggle" onclick="toggleSidebar()"></i>
                    <div class="search-box">
                        <input type="text" placeholder="Cari..." id="searchInput">
                        <i class="fas fa-search"></i>
                    </div>
                </div>
                
                <div class="top-bar-right">
                    <div class="notification-icon" onclick="showSection('pengumuman')">
                        <i class="fas fa-bell"></i>
                        <?php if($pengumuman_result->num_rows > 0): ?>
                        <span class="badge" id="topbar-pengumuman-badge"><?php echo $pengumuman_result->num_rows; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="user-menu" onclick="showSection('profile')">
                        <img src="uploads/santri/foto/<?php echo htmlspecialchars($santri['file_foto'] ?: 'default.png'); ?>" 
                             onerror="this.src='assets/img/user-default.png'" alt="User" id="topbar-profile-photo">
                        <span id="topbar-profile-name"><?php echo htmlspecialchars($santri['nama_lengkap']); ?></span>
                        <i class="fas fa-chevron-down" style="font-size: 12px; margin-left: 5px;"></i>
                    </div>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content">
                <!-- Dashboard Section -->
                <div id="dashboard-section" class="content-section active">
                    <h1 class="page-title">Dashboard</h1>
                    <div class="breadcrumb">
                        <a href="#" onclick="showSection('dashboard')">Home</a> / Dashboard
                    </div>

                    <!-- Mobile Menu Grid -->
                    <div class="menu-grid">
                        <div class="menu-item-card" onclick="showSection('profile')">
                            <div class="menu-icon blue">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="menu-label">Profil</div>
                        </div>
                        
                        <div class="menu-item-card" onclick="showSection('dokumen')">
                            <div class="menu-icon orange">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="menu-label">Dokumen</div>
                        </div>
                        
                        <div class="menu-item-card" onclick="showSection('pembayaran')">
                            <div class="menu-icon green">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <div class="menu-label">Bayar</div>
                        </div>
                        
                        <div class="menu-item-card" onclick="showSection('chat')">
                            <div class="menu-icon red">
                                <i class="fas fa-comments"></i>
                            </div>
                            <div class="menu-label">Chat</div>
                        </div>
                        
                        <div class="menu-item-card" onclick="showSection('pengumuman')">
                            <div class="menu-icon purple">
                                <i class="fas fa-bullhorn"></i>
                            </div>
                            <div class="menu-label">Info</div>
                        </div>
                        
                        <div class="menu-item-card" onclick="showSection('matsalim')">
                            <div class="menu-icon teal">
                                <i class="fas fa-calendar"></i>
                            </div>
                            <div class="menu-label">Jadwal</div>
                        </div>
                        
                        <div class="menu-item-card" onclick="showSection('brosur')">
                            <div class="menu-icon yellow">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="menu-label">Brosur</div>
                        </div>
                        
                        <div class="menu-item-card" onclick="showSection('settings')">
                            <div class="menu-icon pink">
                                <i class="fas fa-cog"></i>
                            </div>
                            <div class="menu-label">Settings</div>
                        </div>
                    </div>

                    <!-- Statistics Cards -->
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon blue">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-details">
                                <h3 id="dashboard-status-verifikasi"><?php echo getStatusBadge($santri['status_verifikasi']); ?></h3>
                                <p>Status Verifikasi</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon green">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-details">
                                <h3 id="dashboard-total-pembayaran"><?php echo formatRupiah($payment_summary['total_bayar'] ?: 0); ?></h3>
                                <p>Total Pembayaran</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon orange">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-details">
                                <h3 id="dashboard-pending-verifikasi"><?php echo formatRupiah($payment_summary['total_pending'] ?: 0); ?></h3>
                                <p>Menunggu Verifikasi</p>
                            </div>
                        </div>

                        <div class="stat-card">
                            <div class="stat-icon red">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="stat-details">
                                <?php
                                $doc_count = 0;
                                if(!empty($santri['file_ijazah'])) $doc_count++;
                                if(!empty($santri['file_kk'])) $doc_count++;
                                if(!empty($santri['file_akta'])) $doc_count++;
                                if(!empty($santri['file_foto'])) $doc_count++;
                                if(!empty($santri['file_ktp_ortu'])) $doc_count++;
                                ?>
                                <h3 id="dashboard-dokumen-terupload"><?php echo $doc_count; ?>/5</h3>
                                <p>Dokumen Terupload</p>
                            </div>
                        </div>
                    </div>

                    <!-- Timeline Status -->
                    <div style="background: white; padding: 25px; border-radius: 10px; margin-top: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                        <h3 style="margin-bottom: 25px; color: #2c3e50;">
                            <i class="fas fa-tasks"></i> Status Pendaftaran
                        </h3>
                        
                        <!-- Progress Bar -->
                        <?php
                        $progress = 0;
                        $total_steps = 6;
                        $completed_steps = 0;

                        $completed_steps++;
                        if ($doc_count == 5) $completed_steps++;
                        if ($santri['status_verifikasi'] == 'verified') $completed_steps++;
                        if ($santri['status_pembayaran_daftar'] == 'lunas') $completed_steps++;
                        if (in_array($santri['status_pembayaran_daftar_ulang'], ['lunas_50','lunas_75','lunas_100'])) $completed_steps++;
                        if ($completed_steps == 5) $completed_steps++;

                        $progress = ($total_steps > 0) ? round(($completed_steps / $total_steps) * 100) : 0;
                        ?>
                        
                        <style>
                            /* Additional Timeline Styles */
                            .progress {
                                height: 25px;
                                background: #f0f0f0;
                                border-radius: 15px;
                                overflow: hidden;
                                margin: 20px 0;
                            }

                            .progress-bar {
                                height: 100%;
                                background: linear-gradient(135deg, #2ecc71, #27ae60);
                                color: white;
                                display: flex;
                                align-items: center;
                                justify-content: center;
                                font-size: 12px;
                                font-weight: 600;
                                width: <?php echo $progress; ?>%;
                            }

                            .timeline {
                                position: relative;
                                padding-left: 40px;
                                margin-top: 20px;
                            }

                            .timeline::before {
                                content: '';
                                position: absolute;
                                left: 15px;
                                top: 0;
                                bottom: 0;
                                width: 2px;
                                background: #dee2e6;
                            }

                            .timeline-item {
                                position: relative;
                                padding-bottom: 30px;
                            }

                            .timeline-item::before {
                                content: '';
                                position: absolute;
                                left: -29px;
                                top: 5px;
                                width: 14px;
                                height: 14px;
                                border-radius: 50%;
                                background: #fff;
                                border: 3px solid #e0e0e0;
                            }

                            .timeline-item.completed::before {
                                border-color: #27ae60;
                                background: #27ae60;
                            }

                            .timeline-item.active::before {
                                border-color: #f39c12;
                                background: #f39c12;
                            }

                            .timeline-content {
                                background: #f8f9fa;
                                padding: 15px;
                                border-radius: 5px;
                            }

                            .timeline-title {
                                font-weight: 600;
                                color: #2c3e50;
                                margin-bottom: 5px;
                            }

                            .timeline-date {
                                font-size: 12px;
                                color: #7f8c8d;
                            }
                        </style>
                        
                        <div class="progress">
                            <div class="progress-bar">
                                <?php echo $progress; ?>% Complete
                            </div>
                        </div>
                        
                        <div class="timeline">
                            <div class="timeline-item completed">
                                <div class="timeline-content">
                                    <div class="timeline-title">1. Pendaftaran Online</div>
                                    <div class="timeline-date">
                                        <i class="fas fa-check"></i> Selesai
                                    </div>
                                </div>
                            </div>

                            <div class="timeline-item <?php echo $doc_count == 5 ? 'completed' : 'active'; ?>">
                                <div class="timeline-content">
                                    <div class="timeline-title">2. Upload Dokumen</div>
                                    <div class="timeline-date">
                                        <?php if($doc_count == 5): ?>
                                            <i class="fas fa-check"></i> Semua dokumen lengkap
                                        <?php else: ?>
                                            <i class="fas fa-spinner"></i> <?php echo $doc_count; ?>/5 dokumen
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="timeline-item <?php echo $santri['status_verifikasi'] == 'verified' ? 'completed' : ($santri['status_verifikasi'] == 'pending' ? 'active' : ''); ?>">
                                <div class="timeline-content">
                                    <div class="timeline-title">3. Verifikasi Data</div>
                                    <div class="timeline-date">
                                        <?php if($santri['status_verifikasi'] == 'verified'): ?>
                                            <i class="fas fa-check"></i> Terverifikasi
                                        <?php elseif($santri['status_verifikasi'] == 'pending'): ?>
                                            <i class="fas fa-clock"></i> Menunggu verifikasi
                                        <?php else: ?>
                                            <i class="fas fa-times"></i> Ditolak
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Profile Section -->
                <div id="profile-section" class="content-section">
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">Data Profil Santri</h2>

                    <?php if($santri['status_verifikasi'] == 'rejected'): ?>
                    <div style="padding: 15px; background: #f8d7da; color: #721c24; border-radius: 5px; margin-bottom: 20px;">
                        <i class="fas fa-exclamation-triangle"></i> 
                        Data Anda ditolak. Silakan perbaiki data yang diperlukan.
                    </div>
                    <?php endif; ?>

                    <form id="profileForm" method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <h4 style="color: #2c3e50; margin-bottom: 20px;">
                            <i class="fas fa-user"></i> Data Pribadi
                        </h4>
                        
                        <style>
                            .form-grid {
                                display: grid;
                                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
                                gap: 20px;
                            }
                            .form-group {
                                margin-bottom: 20px;
                            }
                            .form-group label {
                                display: block;
                                margin-bottom: 8px;
                                color: #555;
                                font-weight: 500;
                            }
                            .form-group input,
                            .form-group select,
                            .form-group textarea {
                                width: 100%;
                                padding: 10px 15px;
                                border: 1px solid #ddd;
                                border-radius: 5px;
                                font-size: 14px;
                            }
                            .form-group input:focus,
                            .form-group select:focus,
                            .form-group textarea:focus {
                                outline: none;
                                border-color: #27ae60;
                                box-shadow: 0 0 5px rgba(39, 174, 96, 0.3);
                            }
                            .btn {
                                padding: 10px 20px;
                                border: none;
                                border-radius: 5px;
                                cursor: pointer;
                                font-size: 14px;
                                display: inline-flex;
                                align-items: center;
                                gap: 8px;
                            }
                            .btn-primary {
                                background: linear-gradient(135deg, #2ecc71, #27ae60);
                                color: white;
                            }
                            .btn:hover {
                                transform: translateY(-2px);
                                box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                            }
                            .required {
                                color: #e74c3c;
                            }
                        </style>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Nama Lengkap <span class="required">*</span></label>
                                <input type="text" name="nama_lengkap" value="<?php echo htmlspecialchars($santri['nama_lengkap']); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label>NISN</label>
                                <input type="text" name="nisn" value="<?php echo htmlspecialchars($santri['nisn']); ?>" maxlength="10">
                            </div>
                            
                            <div class="form-group">
                                <label>NIK</label>
                                <input type="text" name="nik" value="<?php echo htmlspecialchars($santri['nik']); ?>" maxlength="16">
                            </div>
                            
                            <div class="form-group">
                                <label>Jenis Kelamin</label>
                                <select name="jenis_kelamin">
                                    <option value="">-- Pilih --</option>
                                    <option value="L" <?php echo $santri['jenis_kelamin'] == 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                                    <option value="P" <?php echo $santri['jenis_kelamin'] == 'P' ? 'selected' : ''; ?>>Perempuan</option>
                                </select>
                            </div>
                        </div>

                        <div style="margin-top: 30px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Dokumen Section -->
                <div id="dokumen-section" class="content-section">
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">Kelola Dokumen</h2>

                    <div style="padding: 15px; background: #d1ecf1; color: #0c5460; border-radius: 5px; margin-bottom: 20px;">
                        <i class="fas fa-info-circle"></i> 
                        Upload dokumen dalam format JPG, PNG, atau PDF dengan ukuran maksimal 2MB.
                    </div>

                    <form id="uploadForm" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="upload_dokumen">
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Jenis Dokumen <span class="required">*</span></label>
                                <select name="dokumen_type" id="dokumen_type" required>
                                    <option value="">-- Pilih Dokumen --</option>
                                    <option value="ijazah">Ijazah/SKHUN</option>
                                    <option value="kk">Kartu Keluarga</option>
                                    <option value="akta">Akta Kelahiran</option>
                                    <option value="foto">Pas Foto 3x4</option>
                                    <option value="ktp_ortu">KTP Orang Tua</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>File <span class="required">*</span></label>
                                <input type="file" name="file" id="file_upload" required accept=".jpg,.jpeg,.png,.pdf">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-upload"></i> Upload Dokumen
                        </button>
                    </form>

                    <h3 style="margin: 30px 0 20px; color: #2c3e50;">
                        <i class="fas fa-folder-open"></i> Dokumen Terupload
                    </h3>
                    
                    <style>
                        .document-grid {
                            display: grid;
                            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                            gap: 20px;
                            margin-top: 20px;
                        }
                        .document-card {
                            background: white;
                            border: 1px solid #dee2e6;
                            border-radius: 8px;
                            padding: 15px;
                            text-align: center;
                        }
                        .document-card:hover {
                            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
                            transform: translateY(-2px);
                        }
                        .document-icon {
                            font-size: 48px;
                            color: #27ae60;
                            margin-bottom: 10px;
                        }
                        .badge {
                            padding: 5px 10px;
                            border-radius: 15px;
                            font-size: 12px;
                            font-weight: 600;
                            display: inline-block;
                        }
                        .badge-success {
                            background: #d4edda;
                            color: #155724;
                        }
                        .badge-warning {
                            background: #fff3cd;
                            color: #856404;
                        }
                        .btn-info {
                            background: #3498db;
                            color: white;
                        }
                        .btn-sm {
                            padding: 6px 12px;
                            font-size: 12px;
                        }
                    </style>
                    
                    <div class="document-grid">
                        <?php
                        $dokumen_list = [
                            'ijazah' => ['label' => 'Ijazah/SKHUN', 'icon' => 'fa-graduation-cap'],
                            'kk' => ['label' => 'Kartu Keluarga', 'icon' => 'fa-users'],
                            'akta' => ['label' => 'Akta Kelahiran', 'icon' => 'fa-certificate'],
                            'foto' => ['label' => 'Pas Foto', 'icon' => 'fa-portrait'],
                            'ktp_ortu' => ['label' => 'KTP Orang Tua', 'icon' => 'fa-id-card']
                        ];
                        
                        foreach($dokumen_list as $key => $doc):
                            $field = 'file_' . $key;
                            $has_file = !empty($santri[$field]);
                        ?>
                        <div class="document-card">
                            <div class="document-icon">
                                <i class="fas <?php echo $doc['icon']; ?>"></i>
                            </div>
                            <div style="font-size: 14px; font-weight: 600; color: #2c3e50; margin-bottom: 10px;">
                                <?php echo $doc['label']; ?>
                            </div>
                            <div style="margin-bottom: 10px;">
                                <?php if($has_file): ?>
                                    <span class="badge badge-success">Terupload</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Belum Upload</span>
                                <?php endif; ?>
                            </div>
                            <?php if($has_file): ?>
                                <a href="uploads/santri/dokumen/<?php echo htmlspecialchars($santri[$field]); ?>" 
                                   target="_blank" class="btn btn-info btn-sm">
                                    <i class="fas fa-eye"></i> Lihat
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Pembayaran Section -->
                <div id="pembayaran-section" class="content-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2 style="color: #2c3e50;">Pembayaran</h2>
                        <button class="btn btn-primary" onclick="showPaymentModal()">
                            <i class="fas fa-plus"></i> Bayar Sekarang
                        </button>
                    </div>

                    <!-- Payment Summary -->
                    <div class="stats-grid" style="margin-bottom: 30px;">
                        <div class="stat-card">
                            <div class="stat-icon green">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="stat-details">
                                <h3><?php echo formatRupiah($payment_summary['total_bayar'] ?: 0); ?></h3>
                                <p>Total Dibayar</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon orange">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-details">
                                <h3><?php echo formatRupiah($payment_summary['total_pending'] ?: 0); ?></h3>
                                <p>Menunggu Verifikasi</p>
                            </div>
                        </div>
                    </div>

                    <!-- Payment History -->
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-history"></i> Riwayat Pembayaran
                    </h3>
                    
                    <style>
                        .payment-card {
                            background: white;
                            border: 1px solid #dee2e6;
                            border-radius: 8px;
                            padding: 20px;
                            margin-bottom: 15px;
                        }
                        .payment-header {
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            margin-bottom: 15px;
                        }
                        .payment-amount {
                            font-size: 20px;
                            font-weight: 700;
                            color: #27ae60;
                        }
                        .empty-state {
                            text-align: center;
                            padding: 60px 20px;
                        }
                        .empty-state-icon {
                            font-size: 64px;
                            color: #dee2e6;
                            margin-bottom: 20px;
                        }
                    </style>
                    
                    <?php
                    $pembayaran_result->data_seek(0);
                    if($pembayaran_result->num_rows > 0):
                        while($payment = $pembayaran_result->fetch_assoc()):
                    ?>
                    <div class="payment-card">
                        <div class="payment-header">
                            <div style="font-weight: 600; color: #2c3e50;">
                                <?php echo ucfirst(str_replace('_', ' ', $payment['jenis_pembayaran'])); ?>
                            </div>
                            <div class="payment-amount">
                                <?php echo formatRupiah($payment['jumlah']); ?>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 10px;">
                            <div>
                                <small style="color: #7f8c8d;">Status:</small><br>
                                <?php echo getStatusBadge($payment['status']); ?>
                            </div>
                            <div>
                                <small style="color: #7f8c8d;">Tanggal:</small><br>
                                <?php echo formatTanggal($payment['created_at']); ?>
                            </div>
                        </div>
                    </div>
                    <?php
                        endwhile;
                    else:
                    ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <div style="font-size: 20px; color: #2c3e50; margin-bottom: 10px;">
                            Belum Ada Pembayaran
                        </div>
                        <button class="btn btn-primary" onclick="showPaymentModal()">
                            <i class="fas fa-money-bill"></i> Bayar Sekarang
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Chat Section -->
                <div id="chat-section" class="content-section">
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">Chat dengan Panitia</h2>
                    
                    <style>
                        .chat-container {
                            height: 500px;
                            display: flex;
                            flex-direction: column;
                            border: 1px solid #eee;
                            border-radius: 10px;
                            overflow: hidden;
                        }
                        .chat-messages {
                            flex: 1;
                            overflow-y: auto;
                            padding: 20px;
                            background: #f8f9fa;
                        }
                        .message {
                            margin-bottom: 20px;
                            display: flex;
                        }
                        .message.sent {
                            justify-content: flex-end;
                        }
                        .message-bubble {
                            max-width: 70%;
                            padding: 12px 15px;
                            border-radius: 15px;
                            position: relative;
                        }
                        .message.received .message-bubble {
                            background: white;
                            border: 1px solid #dee2e6;
                        }
                        .message.sent .message-bubble {
                            background: linear-gradient(135deg, #2ecc71, #27ae60);
                            color: white;
                        }
                        .message-time {
                            font-size: 11px;
                            margin-top: 5px;
                            opacity: 0.7;
                        }
                        .chat-input {
                            display: flex;
                            gap: 10px;
                            padding: 15px;
                            border-top: 1px solid #eee;
                            background: white;
                        }
                        .chat-input input {
                            flex: 1;
                            padding: 12px;
                            border: 1px solid #dee2e6;
                            border-radius: 25px;
                            outline: none;
                        }
                    </style>
                    
                    <div class="chat-container">
                        <div class="chat-messages" id="chatMessages">
                            <?php
                            if($chats_initial_load->count() > 0):
                                foreach($chats_initial_load as $chat):
                            ?>
                            <div class="message <?php echo $chat['pengirim'] == 'santri' ? 'sent' : 'received'; ?>">
                                <div class="message-bubble">
                                    <?php echo nl2br(htmlspecialchars($chat['pesan'])); ?>
                                    <div class="message-time">
                                        <?php echo formatTanggal($chat['created_at'], 'd/m H:i'); ?>
                                    </div>
                                </div>
                            </div>
                            <?php
                                endforeach;
                            else:
                            ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <i class="fas fa-comments"></i>
                                </div>
                                <div style="font-size: 20px; color: #2c3e50;">Belum Ada Pesan</div>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <form id="chatForm" method="POST" class="chat-input">
                            <input type="hidden" name="action" value="send_chat">
                            <input type="text" name="pesan" placeholder="Tulis pesan..." required>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                </div>
                <!-- Pengumuman Section -->
                <div id="pengumuman-section" class="content-section">
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">Pengumuman</h2>
                    
                    <?php
                    $pengumuman_result->data_seek(0);
                    if($pengumuman_result->num_rows > 0):
                        while($announce = $pengumuman_result->fetch_assoc()):
                    ?>
                    <div style="padding: 15px; background: #d1ecf1; color: #0c5460; border-radius: 5px; margin-bottom: 15px;">
                        <h4 style="margin-bottom: 10px;"><?php echo htmlspecialchars($announce['judul']); ?></h4>
                        <p><?php echo nl2br(htmlspecialchars($announce['isi'])); ?></p>
                        <small><?php echo formatTanggal($announce['created_at']); ?></small>
                    </div>
                    <?php
                        endwhile;
                    else:
                    ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div style="font-size: 20px; color: #2c3e50;">Tidak Ada Pengumuman</div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- MATSALIM Section -->
                <div id="matsalim-section" class="content-section">
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">MATSALIM</h2>
                    <div style="padding: 15px; background: #d1ecf1; color: #0c5460; border-radius: 5px;">
                        <i class="fas fa-info-circle"></i> 
                        Informasi MATSALIM akan diumumkan setelah proses pendaftaran selesai.
                    </div>
                </div>

                <!-- Brosur Section -->
                <div id="brosur-section" class="content-section">
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">Brosur & Informasi</h2>
                    
                    <div class="document-grid">
                        <?php
                        if($brosur_list->num_rows > 0):
                            while($brosur = $brosur_list->fetch_assoc()):
                        ?>
                        <div class="document-card">
                            <div class="document-icon">
                                <i class="fas fa-file-pdf"></i>
                            </div>
                            <div style="font-size: 14px; font-weight: 600; color: #2c3e50; margin-bottom: 10px;">
                                <?php echo htmlspecialchars($brosur['judul']); ?>
                            </div>
                            <a href="uploads/brosur/<?php echo htmlspecialchars($brosur['file_path']); ?>" 
                               target="_blank" class="btn btn-primary btn-sm">
                                <i class="fas fa-download"></i> Download
                            </a>
                        </div>
                        <?php endwhile; else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-file-pdf"></i>
                            </div>
                            <div style="font-size: 20px; color: #2c3e50;">Tidak Ada Brosur</div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Settings Section -->
                <div id="settings-section" class="content-section">
                    <h2 style="margin-bottom: 20px; color: #2c3e50;">Pengaturan Akun</h2>
                    
                    <form id="passwordForm" method="POST">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label>Password Lama <span class="required">*</span></label>
                            <input type="password" name="old_password" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Password Baru <span class="required">*</span></label>
                            <input type="password" name="new_password" required minlength="6">
                        </div>
                        
                        <div class="form-group">
                            <label>Konfirmasi Password Baru <span class="required">*</span></label>
                            <input type="password" name="confirm_password" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Ubah Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <div class="nav-item active" onclick="showSection('dashboard')">
            <i class="fas fa-home"></i>
            <span>Beranda</span>
        </div>
        <div class="nav-item" onclick="showSection('pengumuman')">
            <i class="fas fa-bullhorn"></i>
            <span>Info</span>
        </div>
        <div class="nav-item" onclick="showSection('chat')">
            <i class="fas fa-comments"></i>
            <span>Chat</span>
        </div>
        <div class="nav-item" onclick="showSection('profile')">
            <i class="fas fa-user"></i>
            <span>Profil</span>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal" id="paymentModal" style="display: none;">
        <div class="modal-content" style="background: white; padding: 30px; border-radius: 10px; width: 90%; max-width: 600px; margin: 50px auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="color: #2c3e50;">Upload Bukti Pembayaran</h3>
                <span style="font-size: 24px; cursor: pointer; color: #999;" onclick="closePaymentModal()">&times;</span>
            </div>
            
            <?php if($santri['status_verifikasi'] != 'verified'): ?>
            <div style="padding: 15px; background: #fff3cd; color: #856404; border-radius: 5px;">
                Data Anda belum diverifikasi. Silakan tunggu verifikasi dari panitia.
            </div>
            <?php else: ?>
            <form id="paymentForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_pembayaran">
                
                <div class="form-group">
                    <label>Jenis Pembayaran <span class="required">*</span></label>
                    <select name="jenis_pembayaran" required>
                        <option value="">-- Pilih --</option>
                        <option value="pendaftaran">Biaya Pendaftaran</option>
                        <option value="daftar_ulang">Daftar Ulang</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Jumlah Pembayaran <span class="required">*</span></label>
                    <input type="number" name="jumlah" required min="1">
                </div>
                
                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <select name="metode_pembayaran">
                        <option value="transfer_manual">Transfer Bank</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Bukti Transfer <span class="required">*</span></label>
                    <input type="file" name="bukti" required accept="image/*,.pdf">
                </div>
                
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="keterangan" rows="3"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Upload
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <style>
        .modal {
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            overflow-y: auto;
        }
        .modal.active {
            display: flex !important;
            align-items: center;
            justify-content: center;
        }
    </style>

    <!-- JavaScript (Revised to fix loading issues) -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        // Global variables
        let currentSantriData = <?php echo json_encode($santri); ?>;
        let lastChatId = <?php echo $last_chat_id; ?>;
        let chatFetchInterval;
        let isInitialized = false;

        // Force hide loading on page load
        window.addEventListener('load', function() {
            setTimeout(function() {
                const overlay = document.getElementById('loadingOverlay');
                if(overlay) {
                    overlay.classList.remove('active');
                    overlay.style.display = 'none';
                }
            }, 500);
        });

        // Show/hide sections - FIXED
        function showSection(section) {
            // Clear all animations first
            document.querySelectorAll('.content-section').forEach(el => {
                el.style.display = 'none';
                el.classList.remove('active');
            });
            
            // Show target section
            const sectionEl = document.getElementById(section + '-section');
            if(sectionEl) {
                sectionEl.style.display = 'block';
                setTimeout(() => {
                    sectionEl.classList.add('active');
                }, 10);
            }
            
            // Update menu active state
            document.querySelectorAll('.menu-item').forEach(el => {
                el.classList.remove('active');
                if(el.onclick && el.onclick.toString().includes(`showSection('${section}')`)) {
                    el.classList.add('active');
                }
            });
            
            // Update bottom nav
            document.querySelectorAll('.nav-item').forEach(el => {
                el.classList.remove('active');
            });
            
            const navMap = {
                'dashboard': 0,
                'pengumuman': 1, 
                'chat': 2,
                'profile': 3
            };
            
            if(navMap[section] !== undefined) {
                const navItems = document.querySelectorAll('.nav-item');
                if(navItems[navMap[section]]) {
                    navItems[navMap[section]].classList.add('active');
                }
            }
            
            window.scrollTo(0, 0);
            
            // Manage chat interval
            clearInterval(chatFetchInterval);
            if (section === 'chat') {
                const chatMessages = document.getElementById('chatMessages');
                if (chatMessages) {
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                }
                // Reduced frequency for chat fetching
                chatFetchInterval = setInterval(fetchNewChatMessages, 10000);
            }
        }

        // Toggle sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if(sidebar) {
                sidebar.classList.toggle('collapsed');
            }
        }

        // Show payment modal
        function showPaymentModal() {
            const modal = document.getElementById('paymentModal');
            if(modal) {
                modal.style.display = 'flex';
                modal.classList.add('active');
            }
        }

        // Close payment modal
        function closePaymentModal() {
            const modal = document.getElementById('paymentModal');
            if(modal) {
                modal.style.display = 'none';
                modal.classList.remove('active');
            }
        }

        // Show/hide loading - FIXED
        function showLoading() {
            const overlay = document.getElementById('loadingOverlay');
            if(overlay) {
                overlay.style.display = 'flex';
                overlay.classList.add('active');
            }
        }

        function hideLoading() {
            const overlay = document.getElementById('loadingOverlay');
            if(overlay) {
                overlay.classList.remove('active');
                setTimeout(() => {
                    overlay.style.display = 'none';
                }, 100);
            }
        }

        // Fetch new chat messages
        function fetchNewChatMessages() {
            // Implementation for fetching new messages
            // This would normally use AJAX to get new messages
        }

        // Handle forms with AJAX
        document.getElementById('profileForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            showLoading();
            
            const formData = new FormData(this);
            
            fetch('dashboard-santri.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    Swal.fire('Berhasil', data.message, 'success');
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
            });
        });

        document.getElementById('uploadForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            showLoading();
            
            const formData = new FormData(this);
            
            fetch('dashboard-santri.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    Swal.fire('Berhasil', data.message, 'success').then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
            });
        });

        document.getElementById('paymentForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            showLoading();
            
            const formData = new FormData(this);
            
            fetch('dashboard-santri.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    Swal.fire('Berhasil', data.message, 'success').then(() => {
                        closePaymentModal();
                        window.location.reload();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
            });
        });

        document.getElementById('passwordForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const newPass = this.elements['new_password'].value;
            const confirmPass = this.elements['confirm_password'].value;
            
            if(newPass !== confirmPass) {
                Swal.fire('Error', 'Konfirmasi password tidak cocok', 'error');
                return;
            }
            
            showLoading();
            
            const formData = new FormData(this);
            
            fetch('dashboard-santri.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if(data.success) {
                    Swal.fire('Berhasil', data.message, 'success').then(() => {
                        this.reset();
                    });
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
            });
        });

        document.getElementById('chatForm')?.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('dashboard-santri.php', {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if(data.success) {
                    location.reload();
                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire('Error', 'Terjadi kesalahan sistem', 'error');
            });
        });

        // Close modal when clicking outside
        window.onclick = function(event) {
            const paymentModal = document.getElementById('paymentModal');
            if (event.target == paymentModal) {
                closePaymentModal();
            }
        }

        // Initialize - FIXED
        document.addEventListener('DOMContentLoaded', function() {
            if(!isInitialized) {
                isInitialized = true;
                hideLoading();
                showSection('dashboard');
            }
        });
    </script>
</body>
</html>