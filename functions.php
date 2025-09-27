<?php
// functions.php - Helper functions

function uploadFile($file, $type, $prefix = '') {
    $response = ['success' => false, 'message' => '', 'filename' => ''];
    
    // Check file error
    if($file['error'] !== 0) {
        $response['message'] = 'Error uploading file. Code: ' . $file['error'];
        return $response;
    }
    
    // Check file size (max 2MB)
    if($file['size'] > 2097152) { // 2MB in bytes
        $response['message'] = 'Ukuran file melebihi 2MB';
        return $response;
    }
    
    // Get file extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
    
    if(!in_array($ext, $allowed_ext)) {
        $response['message'] = 'Tipe file tidak diizinkan. Hanya JPG, PNG, PDF.';
        return $response;
    }
    
    // Generate filename
    // Sanitize prefix to ensure it's safe for filenames
    $sanitized_prefix = preg_replace('/[^a-zA-Z0-9_.-]/', '', $prefix);
    $filename = $sanitized_prefix . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
    
    // Set upload path
    $upload_dir = '';
    switch($type) {
        case 'dokumen':
            $upload_dir = 'uploads/santri/dokumen/';
            break;
        case 'pembayaran':
            $upload_dir = 'uploads/pembayaran/';
            break;
        case 'foto':
            $upload_dir = 'uploads/santri/foto/';
            break;
        case 'brosur': // Added for completeness if brosur upload is implemented
            $upload_dir = 'uploads/brosur/';
            break;
        default:
            $upload_dir = 'uploads/';
    }
    
    // Create directory if not exists
    if(!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            $response['message'] = 'Gagal membuat direktori upload: ' . $upload_dir;
            return $response;
        }
    }
    
    // Upload file
    if(move_uploaded_file($file['tmp_name'], $upload_dir . $filename)) {
        $response['success'] = true;
        $response['message'] = 'File berhasil diupload';
        $response['filename'] = $filename;
    } else {
        $response['message'] = 'Gagal mengupload file ke server.';
    }
    
    return $response;
}

function generateKodePendaftaran($jenjang) {
    $year = date('Y');
    $month = date('m');
    
    // Get jenjang code
    $jenjang_code = '';
    switch($jenjang) {
        case 'TK': $jenjang_code = '01'; break;
        case 'SD': $jenjang_code = '02'; break;
        case 'SMP': $jenjang_code = '03'; break;
        case 'PKBM_A': $jenjang_code = '04'; break;
        case 'PKBM_B': $jenjang_code = '05'; break;
        case 'PKBM_C': $jenjang_code = '06'; break;
        case 'LPQ': $jenjang_code = '07'; break;
        default: $jenjang_code = '00'; // Default for unknown jenjang
    }
    
    // Generate random number
    $random = rand(1000, 9999);
    
    return "REG{$year}{$month}{$jenjang_code}{$random}";
}

function sendNotification($type, $recipient, $data) {
    // Implement notification system (email/SMS/WhatsApp)
    // This is placeholder for notification implementation
    // In a real application, you would integrate with a notification service
    error_log("Notification sent: Type=$type, Recipient=$recipient, Data=" . json_encode($data));
    return true;
}

function logActivity($user_id, $role, $activity, $description = '') {
    global $conn;
    
    // Check if activity_log table exists
    // This check should ideally be done once during installation or migration
    // For a live system, assume table exists to avoid performance overhead
    // $result = $conn->query("SHOW TABLES LIKE 'activity_log'");
    // if($result->num_rows == 0) {
    //     // Create activity_log table if not exists
    //     $create_table = "CREATE TABLE IF NOT EXISTS activity_log (
    //         id INT AUTO_INCREMENT PRIMARY KEY,
    //         user_id INT,
    //         role VARCHAR(50),
    //         activity VARCHAR(100),
    //         description TEXT,
    //         ip_address VARCHAR(50),
    //         created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    //     )";
    //     $conn->query($create_table);
    // }
    
    $sql = "INSERT INTO activity_log (user_id, role, activity, description, ip_address, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        error_log("Failed to prepare logActivity statement: " . $conn->error);
        return false;
    }
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt->bind_param("issss", $user_id, $role, $activity, $description, $ip);
    if (!$stmt->execute()) {
        error_log("Failed to execute logActivity statement: " . $stmt->error);
        return false;
    }
    return true;
}

function formatTanggal($date, $format = 'd M Y') {
    if(empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') return '-';
    // Ensure date is valid before formatting
    try {
        $dateTime = new DateTime($date);
        return $dateTime->format($format);
    } catch (Exception $e) {
        error_log("Invalid date format for formatTanggal: " . $date . " - " . $e->getMessage());
        return '-';
    }
}

function formatRupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'verified' => '<span class="badge badge-success">Verified</span>',
        'rejected' => '<span class="badge badge-danger">Rejected</span>',
        'lunas' => '<span class="badge badge-success">Lunas</span>',
        'belum' => '<span class="badge badge-secondary">Belum</span>',
        'lunas_50' => '<span class="badge badge-info">Lunas 50%</span>',
        'lunas_75' => '<span class="badge badge-info">Lunas 75%</span>',
        'lunas_100' => '<span class="badge badge-success">Lunas 100%</span>'
    ];
    
    return $badges[$status] ?? '<span class="badge badge-secondary">' . htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) . '</span>';
}

function validateNISN($nisn) {
    // NISN should be 10 digits and numeric
    return (strlen($nisn) == 10 && ctype_digit($nisn));
}

function validateNIK($nik) {
    // NIK should be 16 digits and numeric
    return (strlen($nik) == 16 && ctype_digit($nik));
}

function sanitizeInput($input) {
    if(is_array($input)) {
        foreach($input as $key => $value) {
            $input[$key] = sanitizeInput($value);
        }
    } else {
        $input = trim($input);
        $input = stripslashes($input);
        $input = htmlspecialchars($input, ENT_QUOTES, 'UTF-8'); // Use ENT_QUOTES for single and double quotes
    }
    return $input;
}

function generateRandomPassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()'; // Added special characters
    $password = '';
    $char_length = strlen($chars);
    for($i = 0; $i < $length; $i++) {
        $password .= $chars[rand(0, $char_length - 1)];
    }
    // Ensure password contains at least one letter and one number
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return generateRandomPassword($length); // Regenerate if criteria not met
    }
    return $password;
}

function checkSession() {
    if(!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header("Location: login.php");
        exit();
    }
}

function hasPermission($required_role) {
    if(!isset($_SESSION['role'])) return false;
    
    // Define role hierarchy
    $roles = [
        'admin' => 3,
        'panitia' => 2,
        'santri' => 1,
        'affiliate' => 1
    ];
    
    $user_level = $roles[$_SESSION['role']] ?? 0;
    $required_level = $roles[$required_role] ?? 0;
    
    return $user_level >= $required_level;
}

function calculateAge($birthDate) {
    if(empty($birthDate) || $birthDate == '0000-00-00') return 0;
    try {
        $birthDate = new DateTime($birthDate);
        $today = new DateTime('today');
        $age = $birthDate->diff($today);
        return $age->y;
    } catch (Exception $e) {
        error_log("Invalid birth date for calculateAge: " . $birthDate . " - " . $e->getMessage());
        return 0;
    }
}

function getJenjangName($code) {
    $jenjang_names = [
        'TK' => 'Taman Kanak-kanak',
        'SD' => 'Sekolah Dasar',
        'SMP' => 'Sekolah Menengah Pertama',
        'PKBM_A' => 'Paket A (Setara SD)',
        'PKBM_B' => 'Paket B (Setara SMP)',
        'PKBM_C' => 'Paket C (Setara SMA)',
        'LPQ' => 'Lembaga Pendidikan Qur\'an'
    ];
    
    return $jenjang_names[$code] ?? $code;
}

function getPaymentStatus($santri) {
    // This function seems to be for a summary status, not individual payment status
    // Re-evaluating based on common use cases
    if (empty($santri)) {
        return ['status' => 'unknown', 'text' => 'Data Santri Tidak Ditemukan', 'color' => 'secondary'];
    }

    if ($santri['status_pembayaran_daftar_ulang'] == 'lunas_100') {
        return ['status' => 'complete', 'text' => 'Pembayaran Lengkap', 'color' => 'success'];
    } elseif ($santri['status_pembayaran_daftar_ulang'] == 'lunas_75') {
        return ['status' => 'partial', 'text' => 'Pembayaran 75%', 'color' => 'info'];
    } elseif ($santri['status_pembayaran_daftar_ulang'] == 'lunas_50') {
        return ['status' => 'partial', 'text' => 'Pembayaran 50%', 'color' => 'info'];
    } elseif ($santri['status_pembayaran_daftar'] == 'lunas') {
        return ['status' => 'registration_paid', 'text' => 'Pendaftaran Lunas', 'color' => 'warning'];
    } else {
        return ['status' => 'pending', 'text' => 'Belum Bayar', 'color' => 'danger'];
    }
}

function cleanOldUploads($days = 30) {
    // This function is a placeholder. Actual implementation would involve:
    // 1. Scanning upload directories.
    // 2. Checking file modification dates.
    // 3. Cross-referencing with database records to ensure files are not in use.
    // 4. Deleting files older than $days that are not referenced.
    // This should be run as a scheduled task (e.g., cron job), not on every page load.
    error_log("cleanOldUploads function called (placeholder).");
    return true;
}

function createDefaultDirectories() {
    $directories = [
        'uploads',
        'uploads/santri',
        'uploads/santri/dokumen',
        'uploads/santri/foto',
        'uploads/pembayaran',
        'uploads/brosur',
        'assets',
        'assets/img'
    ];
    
    foreach($directories as $dir) {
        if(!file_exists($dir)) {
            if (!mkdir($dir, 0777, true)) {
                error_log("Failed to create directory: " . $dir);
            }
        }
    }
}

// Create default directories on load
createDefaultDirectories();
?>