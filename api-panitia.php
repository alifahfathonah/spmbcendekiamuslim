<?php
// api-panitia.php - API Lengkap untuk Dashboard Panitia SPMB (COMPLETE VERSION)
session_start();
require_once 'config.php';

// Headers
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'panitia') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error' => 'Unauthorized access',
        'code' => 403
    ]);
    exit();
}

$panitia_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// Response handler
function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit();
}

// Error handler
function handleError($message, $code = 500) {
    sendResponse([
        'success' => false,
        'error' => $message,
        'code' => $code
    ], $code);
}

// Main API Router
try {
    switch($action) {
        // ==================== SANTRI FUNCTIONS ====================
        case 'get_santri_detail':
            $santri_id = intval($_GET['id'] ?? 0);
            if (!$santri_id) {
                handleError('Santri ID is required', 400);
            }
            $santri = getSantriDetail($conn, $santri_id);
            if ($santri) {
                // Also fetch documents for the santri
                $santri['documents'] = getSantriDocuments($conn, $santri_id);
                sendResponse(['success' => true, 'data' => $santri]);
            } else {
                handleError('Santri not found', 404);
            }
            break;
        
        case 'update_santri': // Added for editing santri
            if ($method !== 'POST') {
                handleError('Method not allowed', 405);
            }
            $santri_id = intval($_POST['santri_id'] ?? 0);
            if (!$santri_id) {
                handleError('Santri ID is required', 400);
            }
            $result = updateSantri($conn, $santri_id, $_POST);
            if ($result['success']) {
                sendResponse($result);
            } else {
                handleError($result['message'], 500);
            }
            break;

        // ==================== PEMBAYARAN FUNCTIONS ====================
        case 'get_pembayaran':
            $filters = [
                'status' => $_GET['status'] ?? null,
                'jenis' => $_GET['jenis'] ?? null,
                'metode' => $_GET['metode'] ?? null,
                'dari_tanggal' => $_GET['dari_tanggal'] ?? null,
                'sampai_tanggal' => $_GET['sampai_tanggal'] ?? null,
                'santri_id' => intval($_GET['santri_id'] ?? 0),
                'page' => intval($_GET['page'] ?? 1),
                'limit' => intval($_GET['limit'] ?? 10)
            ];
            
            $result = getPembayaranList($conn, $filters);
            sendResponse(['success' => true] + $result);
            break;
            
        // ==================== AFFILIATE FUNCTIONS ====================
        case 'get_affiliate_detail':
            $affiliate_id = intval($_GET['id'] ?? 0);
            if (!$affiliate_id) {
                handleError('Affiliate ID is required', 400);
            }
            $affiliate = getAffiliateDetail($conn, $affiliate_id);
            if ($affiliate) {
                sendResponse(['success' => true, 'data' => $affiliate]);
            } else {
                handleError('Affiliate not found', 404);
            }
            break;

        // ==================== PENGUMUMAN FUNCTIONS ====================
        case 'get_pengumuman_detail':
            $pengumuman_id = intval($_GET['id'] ?? 0);
            if (!$pengumuman_id) {
                handleError('Pengumuman ID is required', 400);
            }
            $pengumuman = getPengumumanDetail($conn, $pengumuman_id);
            if ($pengumuman) {
                sendResponse(['success' => true, 'data' => $pengumuman]);
            } else {
                handleError('Pengumuman not found', 404);
            }
            break;
        
        case 'update_pengumuman': // Added for updating pengumuman
            if ($method !== 'POST') {
                handleError('Method not allowed', 405);
            }
            $pengumuman_id = intval($_POST['pengumuman_id'] ?? 0);
            if (!$pengumuman_id) {
                handleError('Pengumuman ID is required', 400);
            }
            $result = updatePengumuman($conn, $pengumuman_id, $_POST);
            if ($result['success']) {
                sendResponse($result);
            } else {
                handleError($result['message'], 500);
            }
            break;

        // ==================== CHAT FUNCTIONS ====================
        case 'get_chat_messages':
            $santri_id = intval($_GET['santri_id'] ?? 0);
            if (!$santri_id) {
                handleError('Santri ID is required', 400);
            }
            $messages = getChatMessages($conn, $santri_id);
            sendResponse(['success' => true, 'data' => $messages]);
            break;

        case 'mark_chat_as_read':
            $santri_id = intval($_POST['santri_id'] ?? 0);
            if (!$santri_id) {
                handleError('Santri ID is required', 400);
            }
            markChatAsRead($conn, $santri_id);
            sendResponse(['success' => true, 'message' => 'Chat marked as read']);
            break;

        // ==================== NOTIFICATION FUNCTIONS ====================
        case 'get_notifications':
            $notifications = getNotifications($conn);
            sendResponse(['success' => true, 'notifications' => $notifications]);
            break;

        // ==================== SETTINGS FUNCTIONS ====================
        case 'get_settings':
            $settings = getSettings($conn);
            sendResponse(['success' => true, 'data' => $settings]);
            break;
            
        case 'update_settings': // Added for updating settings
            if ($method !== 'POST') {
                handleError('Method not allowed', 405);
            }
            $result = updateSettings($conn, $_POST);
            if ($result['success']) {
                sendResponse($result);
            } else {
                handleError($result['message'], 500);
            }
            break;
            
        default:
            handleError('Invalid action: ' . $action, 400);
    }
} catch (Exception $e) {
    handleError($e->getMessage(), 500);
}

// ==================== SANTRI MANAGEMENT FUNCTIONS ====================
function getSantriDetail($conn, $santri_id) {
    $sql = "SELECT * FROM santri WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $santri_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function updateSantri($conn, $santri_id, $data) {
    $fields = [];
    $values = [];
    $types = "";

    $allowed_fields = [
        'jenjang', 'nama_lengkap', 'nik', 'nisn', 'tempat_lahir', 'tanggal_lahir', 
        'jenis_kelamin', 'alamat', 'kelurahan', 'kecamatan', 'kabupaten', 'provinsi',
        'nama_ayah', 'nama_ibu', 'no_hp', 'email', 'kode_referral'
    ];

    foreach ($allowed_fields as $field) {
        if (isset($data[$field])) {
            $fields[] = "$field = ?";
            $values[] = $data[$field];
            $types .= "s";
        }
    }

    if (count($fields) > 0) {
        $sql = "UPDATE santri SET " . implode(", ", $fields) . " WHERE id = ?";
        $values[] = $santri_id;
        $types .= "i";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$values);

        if ($stmt->execute()) {
            logActivity($conn, 'update_santri', $santri_id, $_SESSION['user_id'], 'panitia', 'Updated santri data');
            return ['success' => true, 'message' => 'Data santri berhasil diupdate'];
        } else {
            return ['success' => false, 'message' => 'Error: ' . $stmt->error];
        }
    } else {
        return ['success' => false, 'message' => 'Tidak ada data yang diupdate.'];
    }
}


// ==================== PEMBAYARAN MANAGEMENT FUNCTIONS ====================
function getPembayaranList($conn, $filters) {
    $where = ["1=1"];
    $params = [];
    $types = "";
    
    if ($filters['status']) {
        $where[] = "p.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }
    
    if ($filters['jenis']) {
        $where[] = "p.jenis_pembayaran = ?";
        $params[] = $filters['jenis'];
        $types .= "s";
    }
    
    if ($filters['metode']) {
        $where[] = "p.metode_pembayaran = ?";
        $params[] = $filters['metode'];
        $types .= "s";
    }
    
    if ($filters['santri_id']) {
        $where[] = "p.santri_id = ?";
        $params[] = $filters['santri_id'];
        $types .= "i";
    }
    
    if ($filters['dari_tanggal']) {
        $where[] = "DATE(p.created_at) >= ?";
        $params[] = $filters['dari_tanggal'];
        $types .= "s";
    }
    
    if ($filters['sampai_tanggal']) {
        $where[] = "DATE(p.created_at) <= ?";
        $params[] = $filters['sampai_tanggal'];
        $types .= "s";
    }
    
    $whereClause = implode(" AND ", $where);
    
    // Get total
    $countSql = "SELECT COUNT(*) as total FROM pembayaran p WHERE $whereClause";
    $stmt = $conn->prepare($countSql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    
    // Get data
    $offset = ($filters['page'] - 1) * $filters['limit'];
    $sql = "SELECT p.*, s.nama_lengkap, s.kode_pendaftaran, s.jenjang, 
            pa.nama_lengkap as verified_by_name
            FROM pembayaran p
            JOIN santri s ON p.santri_id = s.id
            LEFT JOIN panitia pa ON p.verified_by = pa.id
            WHERE $whereClause
            ORDER BY p.created_at DESC
            LIMIT {$filters['limit']} OFFSET $offset";
    
    $stmt = $conn->prepare($sql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $data = [];
    while($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return [
        'data' => $data,
        'pagination' => [
            'total' => $total,
            'page' => $filters['page'],
            'limit' => $filters['limit'],
            'pages' => ceil($total / $filters['limit'])
        ]
    ];
}

function getPembayaranDetail($conn, $payment_id) {
    $sql = "SELECT p.*, s.nama_lengkap, s.kode_pendaftaran, s.jenjang, 
            s.no_hp, s.email, pa.nama_lengkap as verified_by_name
            FROM pembayaran p
            JOIN santri s ON p.santri_id = s.id
            LEFT JOIN panitia pa ON p.verified_by = pa.id
            WHERE p.id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $payment_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function verifyPayment($conn, $payment_id, $status, $notes, $payment_percentage, $panitia_id) {
    $conn->begin_transaction();
    
    try {
        // Update payment status
        $sql = "UPDATE pembayaran SET status = ?, keterangan = ?, 
                verified_by = ?, verified_at = NOW() WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssii", $status, $notes, $panitia_id, $payment_id);
        $stmt->execute();
        
        // Get payment details
        $payment = getPembayaranDetail($conn, $payment_id);
        
        if ($status == 'verified') {
            // Update santri payment status
            if ($payment['jenis_pembayaran'] == 'pendaftaran') {
                $sql = "UPDATE santri SET status_pembayaran_daftar = 'lunas' WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $payment['santri_id']);
                $stmt->execute();
            } else {
                $status_du = 'lunas_' . $payment_percentage;
                $sql = "UPDATE santri SET status_pembayaran_daftar_ulang = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $status_du, $payment['santri_id']);
                $stmt->execute();
            }
            
            // Process affiliate commission
            processAffiliateCommission($conn, $payment['santri_id'], $payment['jumlah']);
        }
        
        // Send notification
        $notif_message = $status == 'verified' ? 
            "Pembayaran Anda telah diverifikasi" : 
            "Pembayaran Anda ditolak. Alasan: $notes";
        
        $sql = "INSERT INTO chat (santri_id, panitia_id, pengirim, pesan) 
                VALUES (?, ?, 'panitia', ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $payment['santri_id'], $panitia_id, $notif_message);
        $stmt->execute();
        
        logActivity($conn, 'verify_payment', $payment_id, $panitia_id, 'panitia', $status);
        
        $conn->commit();
        return ['success' => true, 'message' => 'Pembayaran berhasil diverifikasi'];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function addManualPayment($conn, $santri_id, $jenis, $jumlah, $metode, $keterangan, $panitia_id) {
    $conn->begin_transaction();
    
    try {
        $sql = "INSERT INTO pembayaran (santri_id, jenis_pembayaran, jumlah, 
                metode_pembayaran, status, keterangan, verified_by, verified_at) 
                VALUES (?, ?, ?, ?, 'verified', ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isdssi", $santri_id, $jenis, $jumlah, $metode, $keterangan, $panitia_id);
        $stmt->execute();
        
        $payment_id = $conn->insert_id;
        
        // Update santri status
        if ($jenis == 'pendaftaran') {
            $sql = "UPDATE santri SET status_pembayaran_daftar = 'lunas' WHERE id = ?";
        } else {
            $sql = "UPDATE santri SET status_pembayaran_daftar_ulang = 'lunas_100' WHERE id = ?";
        }
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $santri_id);
        $stmt->execute();
        
        // Process affiliate commission
        processAffiliateCommission($conn, $santri_id, $jumlah);
        
        logActivity($conn, 'manual_payment', $payment_id, $panitia_id, 'panitia', "Amount: $jumlah");
        
        $conn->commit();
        return ['success' => true, 'message' => 'Pembayaran manual berhasil ditambahkan'];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getPaymentSummary($conn) {
    $summary = [];
    
    // Total by status
    $sql = "SELECT status, COUNT(*) as count, SUM(jumlah) as total 
            FROM pembayaran GROUP BY status";
    $result = $conn->query($sql);
    $summary['by_status'] = [];
    while($row = $result->fetch_assoc()) {
        $summary['by_status'][$row['status']] = [
            'count' => $row['count'],
            'total' => $row['total']
        ];
    }
    
    // Total by type
    $sql = "SELECT jenis_pembayaran, COUNT(*) as count, SUM(jumlah) as total 
            FROM pembayaran WHERE status = 'verified' GROUP BY jenis_pembayaran";
    $result = $conn->query($sql);
    $summary['by_type'] = [];
    while($row = $result->fetch_assoc()) {
        $summary['by_type'][$row['jenis_pembayaran']] = [
            'count' => $row['count'],
            'total' => $row['total']
        ];
    }
    
    // Monthly summary
    $sql = "SELECT DATE_FORMAT(created_at, '%Y-%m') as month, 
            COUNT(*) as count, SUM(jumlah) as total 
            FROM pembayaran WHERE status = 'verified' 
            GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
            ORDER BY month DESC LIMIT 12";
    $result = $conn->query($sql);
    $summary['monthly'] = [];
    while($row = $result->fetch_assoc()) {
        $summary['monthly'][] = $row;
    }
    
    return $summary;
}

// ==================== AFFILIATE MANAGEMENT FUNCTIONS ====================
function getAffiliateList($conn, $filters) {
    $where = ["1=1"];
    $params = [];
    $types = "";
    
    if ($filters['status']) {
        $where[] = "a.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }
    
    if ($filters['search']) {
        $search = '%' . $filters['search'] . '%';
        $where[] = "(a.nama_lengkap LIKE ? OR a.kode_referral LIKE ? OR a.no_hp LIKE ?)";
        $params[] = $search;
        $params[] = $search;
        $params[] = $search;
        $types .= "sss";
    }
    
    $whereClause = implode(" AND ", $where);
    
    // Get total
    $countSql = "SELECT COUNT(*) as total FROM affiliate a WHERE $whereClause";
    $stmt = $conn->prepare($countSql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    
    // Get data
    $offset = ($filters['page'] - 1) * $filters['limit'];
    $sql = "SELECT a.*, 
            (SELECT COUNT(*) FROM santri WHERE kode_referral = a.kode_referral) as total_referrals,
            (SELECT COUNT(*) FROM santri WHERE kode_referral = a.kode_referral 
             AND status_pembayaran_daftar = 'lunas') as successful_referrals
            FROM affiliate a 
            WHERE $whereClause
            ORDER BY a.total_komisi DESC
            LIMIT {$filters['limit']} OFFSET $offset";
    
    $stmt = $conn->prepare($sql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $data = [];
    while($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return [
        'data' => $data,
        'pagination' => [
            'total' => $total,
            'page' => $filters['page'],
            'limit' => $filters['limit'],
            'pages' => ceil($total / $filters['limit'])
        ]
    ];
}

function getAffiliateDetail($conn, $affiliate_id) {
    $sql = "SELECT a.* FROM affiliate a WHERE a.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $affiliate_id);
    $stmt->execute();
    $affiliate = $stmt->get_result()->fetch_assoc();
    
    if (!$affiliate) return null;
    
    // Get referred santri
    $sql = "SELECT s.*
            FROM santri s
            WHERE s.kode_referral = ?
            ORDER BY s.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $affiliate['kode_referral']);
    $stmt->execute();
    $referrals = [];
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $referrals[] = $row;
    }
    $affiliate['referrals'] = $referrals;
    
    // Get commission history
    $sql = "SELECT k.*, s.nama_lengkap as santri_name, s.kode_pendaftaran
            FROM komisi k
            JOIN santri s ON k.santri_id = s.id
            WHERE k.affiliate_id = ?
            ORDER BY k.created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $affiliate_id);
    $stmt->execute();
    $commissions = [];
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $commissions[] = $row;
    }
    $affiliate['commissions'] = $commissions;
    
    // Get withdrawal history
    $sql = "SELECT * FROM pencairan_komisi 
            WHERE affiliate_id = ? 
            ORDER BY created_at DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $affiliate_id);
    $stmt->execute();
    $withdrawals = [];
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $withdrawals[] = $row;
    }
    $affiliate['withdrawals'] = $withdrawals;
    
    return $affiliate;
}

function updateAffiliateStatus($conn, $affiliate_id, $status) {
    $sql = "UPDATE affiliate SET status = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $status, $affiliate_id);
    
    if ($stmt->execute()) {
        logActivity($conn, 'update_affiliate_status', $affiliate_id, $_SESSION['user_id'], 'panitia', $status);
        return ['success' => true, 'message' => 'Status affiliate berhasil diupdate'];
    }
    
    return ['success' => false, 'message' => 'Gagal update status'];
}

function processAffiliateCommission($conn, $santri_id, $payment_amount) {
    // Get santri referral code
    $sql = "SELECT kode_referral FROM santri WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $santri_id);
    $stmt->execute();
    $santri = $stmt->get_result()->fetch_assoc();
    
    if (!$santri || !$santri['kode_referral'] || $santri['kode_referral'] == 'UMUM') {
        return false;
    }
    
    // Get affiliate
    $sql = "SELECT id FROM affiliate WHERE kode_referral = ? AND status = 'aktif'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $santri['kode_referral']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        return false;
    }
    
    $affiliate = $result->fetch_assoc();
    
    // Get commission rate from settings
    $sql = "SELECT setting_value FROM settings WHERE setting_key = 'komisi_referral'";
    $result = $conn->query($sql);
    $komisi_persen = $result->num_rows > 0 ? 
        intval($result->fetch_assoc()['setting_value']) : 50;
    
    $komisi = ($payment_amount * $komisi_persen) / 100;
    
    // Check if commission already exists
    $sql = "SELECT id FROM komisi WHERE affiliate_id = ? AND santri_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $affiliate['id'], $santri_id);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows == 0) {
        // Insert new commission
        $sql = "INSERT INTO komisi (affiliate_id, santri_id, jumlah_komisi, status) 
                VALUES (?, ?, ?, 'pending')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iid", $affiliate['id'], $santri_id, $komisi);
        $stmt->execute();
        
        // Update affiliate balance
        $sql = "UPDATE affiliate SET 
                total_komisi = total_komisi + ?, 
                saldo_komisi = saldo_komisi + ?, 
                jumlah_santri = jumlah_santri + 1 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ddi", $komisi, $komisi, $affiliate['id']);
        $stmt->execute();
        
        return true;
    }
    
    return false;
}

function getKomisiList($conn, $filters) {
    $where = ["1=1"];
    $params = [];
    $types = "";
    
    if ($filters['affiliate_id']) {
        $where[] = "k.affiliate_id = ?";
        $params[] = $filters['affiliate_id'];
        $types .= "i";
    }
    
    if ($filters['status']) {
        $where[] = "k.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }
    
    $whereClause = implode(" AND ", $where);
    
    // Get total
    $countSql = "SELECT COUNT(*) as total FROM komisi k WHERE $whereClause";
    $stmt = $conn->prepare($countSql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    
    // Get data
    $offset = ($filters['page'] - 1) * $filters['limit'];
    $sql = "SELECT k.*, a.nama_lengkap as affiliate_name, s.nama_lengkap as santri_name,
            s.kode_pendaftaran
            FROM komisi k
            JOIN affiliate a ON k.affiliate_id = a.id
            JOIN santri s ON k.santri_id = s.id
            WHERE $whereClause
            ORDER BY k.created_at DESC
            LIMIT {$filters['limit']} OFFSET $offset";
    
    $stmt = $conn->prepare($sql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $data = [];
    while($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return [
        'data' => $data,
        'pagination' => [
            'total' => $total,
            'page' => $filters['page'],
            'limit' => $filters['limit'],
            'pages' => ceil($total / $filters['limit'])
        ]
    ];
}

function processWithdrawal($conn, $withdrawal_id, $status, $bukti_transfer, $keterangan, $panitia_id) {
    $conn->begin_transaction();
    
    try {
        // Update withdrawal status
        $sql = "UPDATE pencairan_komisi SET status = ?, bukti_transfer = ?, 
                keterangan = ?, approved_by = ?, approved_at = NOW() 
                WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssii", $status, $bukti_transfer, $keterangan, $panitia_id, $withdrawal_id);
        $stmt->execute();
        
        if ($status == 'paid') {
            // Get withdrawal details
            $sql = "SELECT * FROM pencairan_komisi WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $withdrawal_id);
            $stmt->execute();
            $withdrawal = $stmt->get_result()->fetch_assoc();
            
            // Update affiliate balance
            $sql = "UPDATE affiliate SET 
                    komisi_dicairkan = komisi_dicairkan + ?, 
                    saldo_komisi = saldo_komisi - ? 
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ddi", $withdrawal['jumlah'], $withdrawal['jumlah'], 
                            $withdrawal['affiliate_id']);
            $stmt->execute();
            
            // Update related commission records
            // This logic might need refinement based on how commissions are linked to withdrawals
            // For simplicity, assuming all pending commissions for this affiliate are now paid
            $sql = "UPDATE komisi SET status = 'paid' 
                    WHERE affiliate_id = ? AND status = 'pending'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $withdrawal['affiliate_id']);
            $stmt->execute();
        }
        
        logActivity($conn, 'process_withdrawal', $withdrawal_id, $panitia_id, 'panitia', $status);
        
        $conn->commit();
        return ['success' => true, 'message' => 'Pencairan berhasil diproses'];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function getAffiliatePerformance($conn, $affiliate_id = 0) {
    $performance = [];
    
    if ($affiliate_id > 0) {
        $where = "WHERE a.id = $affiliate_id";
    } else {
        $where = "";
    }
    
    // Performance metrics
    $sql = "SELECT 
            a.id, a.nama_lengkap, a.kode_referral,
            COUNT(DISTINCT s.id) as total_referrals,
            SUM(CASE WHEN s.status_pembayaran_daftar = 'lunas' THEN 1 ELSE 0 END) as successful_referrals,
            SUM(CASE WHEN s.status_pembayaran_daftar = 'lunas' THEN 1 ELSE 0 END) * 100.0 / 
                NULLIF(COUNT(DISTINCT s.id), 0) as conversion_rate,
            a.total_komisi, a.saldo_komisi, a.komisi_dicairkan
            FROM affiliate a
            LEFT JOIN santri s ON s.kode_referral = a.kode_referral
            $where
            GROUP BY a.id
            ORDER BY a.total_komisi DESC";
    
    $result = $conn->query($sql);
    while($row = $result->fetch_assoc()) {
        $performance[] = $row;
    }
    
    return $performance;
}

// ==================== CHAT MANAGEMENT FUNCTIONS ====================
function getChatList($conn) {
    $sql = "SELECT 
            s.id as santri_id, s.nama_lengkap, s.kode_pendaftaran,
            MAX(c.created_at) as last_message_time,
            SUM(CASE WHEN c.is_read = 0 AND c.pengirim = 'santri' THEN 1 ELSE 0 END) as unread_count,
            (SELECT pesan FROM chat WHERE santri_id = s.id ORDER BY created_at DESC LIMIT 1) as last_message
            FROM santri s
            JOIN chat c ON s.id = c.santri_id
            GROUP BY s.id, s.nama_lengkap, s.kode_pendaftaran
            ORDER BY MAX(c.created_at) DESC";
    
    $result = $conn->query($sql);
    $chats = [];
    while($row = $result->fetch_assoc()) {
        $chats[] = $row;
    }
    
    return $chats;
}

function getChatMessages($conn, $santri_id) {
    $sql = "SELECT c.*, p.nama_lengkap as panitia_name 
            FROM chat c
            LEFT JOIN panitia p ON c.panitia_id = p.id
            WHERE c.santri_id = ?
            ORDER BY c.created_at ASC";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $santri_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $messages = [];
    while($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
    
    return $messages;
}

function sendChatMessage($conn, $santri_id, $panitia_id, $pesan) {
    $sql = "INSERT INTO chat (santri_id, panitia_id, pengirim, pesan) 
            VALUES (?, ?, 'panitia', ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iis", $santri_id, $panitia_id, $pesan);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Pesan terkirim'];
    }
    
    return ['success' => false, 'message' => 'Gagal mengirim pesan'];
}

function markChatAsRead($conn, $santri_id) {
    $sql = "UPDATE chat SET is_read = 1 
            WHERE santri_id = ? AND pengirim = 'santri' AND is_read = 0";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $santri_id);
    $stmt->execute();
}

// ==================== PENGUMUMAN MANAGEMENT FUNCTIONS ====================
function getPengumumanList($conn, $filters) {
    $where = ["1=1"];
    $params = [];
    $types = "";
    
    if ($filters['target']) {
        $where[] = "(p.target = ? OR p.target = 'semua')";
        $params[] = $filters['target'];
        $types .= "s";
    }
    
    if ($filters['status']) {
        $where[] = "p.status = ?";
        $params[] = $filters['status'];
        $types .= "s";
    }
    
    $whereClause = implode(" AND ", $where);
    
    // Get total
    $countSql = "SELECT COUNT(*) as total FROM pengumuman p WHERE $whereClause";
    $stmt = $conn->prepare($countSql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $total = $stmt->get_result()->fetch_assoc()['total'];
    
    // Get data
    $offset = ($filters['page'] - 1) * $filters['limit'];
    $sql = "SELECT p.*, pa.nama_lengkap as created_by_name
            FROM pengumuman p
            LEFT JOIN panitia pa ON p.created_by = pa.id
            WHERE $whereClause
            ORDER BY p.created_at DESC
            LIMIT {$filters['limit']} OFFSET $offset";
    
    $stmt = $conn->prepare($sql);
    if ($types) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    $data = [];
    while($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return [
        'data' => $data,
        'pagination' => [
            'total' => $total,
            'page' => $filters['page'],
            'limit' => $filters['limit'],
            'pages' => ceil($total / $filters['limit'])
        ]
    ];
}

function getPengumumanDetail($conn, $pengumuman_id) {
    $sql = "SELECT p.*, pa.nama_lengkap as created_by_name 
            FROM pengumuman p 
            LEFT JOIN panitia pa ON p.created_by = pa.id
            WHERE p.id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $pengumuman_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function createPengumuman($conn, $data, $panitia_id) {
    $sql = "INSERT INTO pengumuman (judul, isi, target, tanggal_mulai, tanggal_selesai, status, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $data['judul'], $data['isi'], $data['target'], 
                     $data['tanggal_mulai'], $data['tanggal_selesai'], 
                     $data['status'], $panitia_id);
    
    if ($stmt->execute()) {
        logActivity($conn, 'create_pengumuman', $conn->insert_id, $panitia_id, 'panitia');
        return ['success' => true, 'message' => 'Pengumuman berhasil ditambahkan'];
    }
    
    return ['success' => false, 'message' => 'Gagal menambahkan pengumuman'];
}

function updatePengumuman($conn, $pengumuman_id, $data) {
    $sql = "UPDATE pengumuman SET judul = ?, isi = ?, target = ?, status = ?, tanggal_mulai = ?, tanggal_selesai = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssssssi", $data['judul'], $data['isi'], $data['target'], 
                     $data['status'], $data['tanggal_mulai'], $data['tanggal_selesai'], $pengumuman_id);
    
    if ($stmt->execute()) {
        logActivity($conn, 'update_pengumuman', $pengumuman_id, $_SESSION['user_id'], 'panitia');
        return ['success' => true, 'message' => 'Pengumuman berhasil diupdate'];
    }
    
    return ['success' => false, 'message' => 'Gagal update pengumuman'];
}

function deletePengumuman($conn, $pengumuman_id) {
    $sql = "DELETE FROM pengumuman WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $pengumuman_id);
    
    if ($stmt->execute()) {
        logActivity($conn, 'delete_pengumuman', $pengumuman_id, $_SESSION['user_id'], 'panitia');
        return ['success' => true, 'message' => 'Pengumuman berhasil dihapus'];
    }
    
    return ['success' => false, 'message' => 'Gagal hapus pengumuman'];
}

// ==================== SETTINGS MANAGEMENT FUNCTIONS ====================
function getSettings($conn) {
    $sql = "SELECT * FROM settings ORDER BY setting_key";
    $result = $conn->query($sql);
    
    $settings = [];
    while($row = $result->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    return $settings;
}

function updateSettings($conn, $settings_data) {
    $conn->begin_transaction();
    
    try {
        foreach($settings_data as $key => $value) {
            if ($key == 'action') continue; // Skip the action field

            // Check if setting_key exists
            $check_sql = "SELECT COUNT(*) FROM settings WHERE setting_key = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $key);
            $check_stmt->execute();
            $exists = $check_stmt->get_result()->fetch_row()[0];

            if ($exists) {
                $sql = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $value, $key);
                $stmt->execute();
            } else {
                $sql = "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ss", $key, $value);
                $stmt->execute();
            }
        }
        
        logActivity($conn, 'update_settings', 0, $_SESSION['user_id'], 'panitia');
        
        $conn->commit();
        return ['success' => true, 'message' => 'Pengaturan berhasil disimpan'];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

// ==================== BROSUR MANAGEMENT FUNCTIONS ====================
function getBrosurList($conn) {
    $sql = "SELECT * FROM brosur ORDER BY created_at DESC";
    $result = $conn->query($sql);
    
    $data = [];
    while($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return $data;
}

function uploadBrosur($conn, $file, $data) {
    $uploadDir = 'uploads/brosur/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileName = time() . '_' . basename($file['name']);
    $uploadPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        $sql = "INSERT INTO brosur (judul, file_path, deskripsi, status) 
                VALUES (?, ?, ?, 'aktif')";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $data['judul'], $fileName, $data['deskripsi']);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Brosur berhasil diupload'];
        }
    }
    
    return ['success' => false, 'message' => 'Gagal upload brosur'];
}

function deleteBrosur($conn, $brosur_id) {
    // Get file path first
    $sql = "SELECT file_path FROM brosur WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $brosur_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $brosur = $result->fetch_assoc();
        $filePath = 'uploads/brosur/' . $brosur['file_path'];
        
        // Delete file
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete from database
        $sql = "DELETE FROM brosur WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $brosur_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Brosur berhasil dihapus'];
        }
    }
    
    return ['success' => false, 'message' => 'Gagal hapus brosur'];
}

// ==================== DOCUMENT VERIFICATION FUNCTIONS ====================
function getSantriDocuments($conn, $santri_id) {
    $sql = "SELECT file_ijazah, file_kk, file_akta, file_foto, file_ktp_ortu 
            FROM santri WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $santri_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) return [];
    
    $santri = $result->fetch_assoc();
    $documents = [];
    
    $doc_types = [
        'file_ijazah' => 'Ijazah',
        'file_kk' => 'Kartu Keluarga',
        'file_akta' => 'Akta Lahir',
        'file_foto' => 'Pas Foto',
        'file_ktp_ortu' => 'KTP Orang Tua'
    ];
    
    foreach($doc_types as $field => $label) {
        if (!empty($santri[$field])) { // Check if the file path is not empty
            $documents[] = [
                'type' => $field,
                'label' => $label,
                'file' => $santri[$field],
                'url' => 'uploads/documents/' . $santri[$field], // Assuming documents are in uploads/documents/
                'status' => 'verified' // Can be enhanced with document status tracking
            ];
        }
    }
    
    return $documents;
}

function verifyDocument($conn, $santri_id, $doc_type, $status, $panitia_id) {
    // This can be enhanced with a separate document_verification table
    logActivity($conn, 'verify_document', $santri_id, $panitia_id, 'panitia', 
               "$doc_type: $status");
    
    return ['success' => true, 'message' => 'Dokumen berhasil diverifikasi'];
}

// ==================== NOTIFICATION FUNCTIONS ====================
function getNotifications($conn) {
    $notifications = [];
    
    // Pending verifications
    $sql = "SELECT COUNT(*) as count FROM santri WHERE status_verifikasi = 'pending'";
    $result = $conn->query($sql);
    $pending_santri = $result->fetch_assoc()['count'];
    
    if ($pending_santri > 0) {
        $notifications[] = [
            'id' => 'pending_santri',
            'type' => 'warning',
            'icon' => 'fa-user-clock',
            'title' => 'Santri',
            'message' => "menunggu verifikasi",
            'link' => '?page=verifikasi',
            'count' => $pending_santri,
            'time' => date('Y-m-d H:i:s')
        ];
    }
    
    // Pending payments
    $sql = "SELECT COUNT(*) as count FROM pembayaran WHERE status = 'pending'";
    $result = $conn->query($sql);
    $pending_payment = $result->fetch_assoc()['count'];
    
    if ($pending_payment > 0) {
        $notifications[] = [
            'id' => 'pending_payment',
            'type' => 'info',
            'icon' => 'fa-money-check',
            'title' => 'Pembayaran',
            'message' => "perlu diverifikasi",
            'link' => '?page=pembayaran',
            'count' => $pending_payment,
            'time' => date('Y-m-d H:i:s')
        ];
    }
    
    // Unread messages
    $sql = "SELECT COUNT(*) as count FROM chat WHERE is_read = 0 AND pengirim = 'santri'";
    $result = $conn->query($sql);
    $unread_messages = $result->fetch_assoc()['count'];
    
    if ($unread_messages > 0) {
        $notifications[] = [
            'id' => 'unread_messages',
            'type' => 'message',
            'icon' => 'fa-envelope',
            'title' => 'Pesan',
            'message' => "belum dibaca",
            'link' => '?page=chat',
            'count' => $unread_messages,
            'time' => date('Y-m-d H:i:s')
        ];
    }
    
    // Withdrawal requests
    $sql = "SELECT COUNT(*) as count FROM pencairan_komisi WHERE status = 'pending'";
    $result = $conn->query($sql);
    $pending_withdrawal = $result->fetch_assoc()['count'];
    
    if ($pending_withdrawal > 0) {
        $notifications[] = [
            'id' => 'pending_withdrawal',
            'type' => 'warning',
            'icon' => 'fa-hand-holding-usd',
            'title' => 'Pencairan Komisi',
            'message' => "permintaan pencairan",
            'link' => '?page=affiliate',
            'count' => $pending_withdrawal,
            'time' => date('Y-m-d H:i:s')
        ];
    }
    
    return $notifications;
}

// ==================== EXPORT FUNCTIONS ====================
function exportData($conn, $type, $filters = []) {
    $data = [];
    
    switch($type) {
        case 'santri':
            $sql = "SELECT * FROM santri ORDER BY created_at DESC";
            $result = $conn->query($sql);
            while($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
            
        case 'pembayaran':
            $sql = "SELECT p.*, s.nama_lengkap, s.kode_pendaftaran 
                    FROM pembayaran p 
                    JOIN santri s ON p.santri_id = s.id 
                    ORDER BY p.created_at DESC";
            $result = $conn->query($sql);
            while($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
            
        case 'affiliate':
            $sql = "SELECT * FROM affiliate ORDER BY total_komisi DESC";
            $result = $conn->query($sql);
            while($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
    }
    
    return $data;
}

function generateReport($conn, $report_type, $params) {
    $report = [];
    
    switch($report_type) {
        case 'summary':
            $report = getDashboardStatistics($conn);
            break;
            
        case 'financial':
            $report = getPaymentSummary($conn);
            break;
            
        case 'affiliate_performance':
            $report = getAffiliatePerformance($conn);
            break;
            
        case 'custom':
            // Custom report generation based on params
            break;
    }
    
    return $report;
}

// ==================== SEARCH FUNCTIONS ====================
function globalSearch($conn, $query) {
    $results = [];
    $search = '%' . $query . '%';
    
    // Search santri
    $sql = "SELECT 'santri' as type, id, nama_lengkap as title, 
            kode_pendaftaran as subtitle 
            FROM santri 
            WHERE nama_lengkap LIKE ? OR kode_pendaftaran LIKE ? 
            OR no_hp LIKE ? OR email LIKE ?
            LIMIT 10";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $search, $search, $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
    
    // Search affiliate
    $sql = "SELECT 'affiliate' as type, id, nama_lengkap as title, 
            kode_referral as subtitle 
            FROM affiliate 
            WHERE nama_lengkap LIKE ? OR kode_referral LIKE ? 
            OR no_hp LIKE ? OR email LIKE ?
            LIMIT 10";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $search, $search, $search, $search);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()) {
        $results[] = $row;
    }
    
    return $results;
}

// ==================== ACTIVITY LOG FUNCTIONS ====================
function getActivityLogs($conn, $filters) {
    $where = ["1=1"];
    $params = [];
    $types = "";
    
    if ($filters['user_type']) {
        $where[] = "user_type = ?";
        $params[] = $filters['user_type'];
        $types .= "s";
    }
    
    if ($filters['user_id']) {
        $where[] = "user_id = ?";
        $params[] = $filters['user_id'];
        $types .= "i";
    }
    
    if ($filters['action_type']) {
        $where[] = "action = ?";
        $params[] = $filters['action_type'];
        $types .= "s";
    }
    
    if ($filters['date_from']) {
        $where[] = "DATE(created_at) >= ?";
        $params[] = $filters['date_from'];
        $types .= "s";
    }
    
    if ($filters['date_to']) {
        $where[] = "DATE(created_at) <= ?";
        $params[] = $filters['date_to'];
        $types .= "s";
    }
    
    $whereClause = implode(" AND ", $where);
    
    // Get total
    $countSql = "SELECT COUNT(*) as total FROM activity_logs WHERE $whereClause";
    if ($types) {
        $stmt = $conn->prepare($countSql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $total = $stmt->get_result()->fetch_assoc()['total'];
    } else {
        $total = $conn->query($countSql)->fetch_assoc()['total'];
    }
    
    // Get data
    $offset = ($filters['page'] - 1) * $filters['limit'];
    $sql = "SELECT * FROM activity_logs 
            WHERE $whereClause 
            ORDER BY created_at DESC 
            LIMIT {$filters['limit']} OFFSET $offset";
    
    if ($types) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
    } else {
        $result = $conn->query($sql);
    }
    
    $data = [];
    while($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    
    return [
        'data' => $data,
        'pagination' => [
            'total' => $total,
            'page' => $filters['page'],
            'limit' => $filters['limit'],
            'pages' => ceil($total / $filters['limit'])
        ]
    ];
}

function logActivity($conn, $action, $target_id, $user_id, $user_type, $details = '') {
    // Check if activity_logs table exists, if not create it
    $sql = "CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        action VARCHAR(100),
        target_id INT,
        user_id INT,
        user_type VARCHAR(50),
        details TEXT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )";
    $conn->query($sql);
    
    $sql = "INSERT INTO activity_logs (action, target_id, user_id, user_type, details, ip_address, user_agent) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("siissss", $action, $target_id, $user_id, $user_type, $details, $ip, $user_agent);
    $stmt->execute();
}

// ==================== STATISTICS FUNCTIONS ====================
function getDashboardStatistics($conn) {
    $stats = [];
    
    // Basic statistics
    $queries = [
        'total_santri' => "SELECT COUNT(*) as val FROM santri",
        'verified_santri' => "SELECT COUNT(*) as val FROM santri WHERE status_verifikasi = 'verified'",
        'pending_santri' => "SELECT COUNT(*) as val FROM santri WHERE status_verifikasi = 'pending'",
        'rejected_santri' => "SELECT COUNT(*) as val FROM santri WHERE status_verifikasi = 'rejected'",
        'total_pembayaran' => "SELECT SUM(jumlah) as val FROM pembayaran WHERE status = 'verified'",
        'pending_pembayaran' => "SELECT COUNT(*) as val FROM pembayaran WHERE status = 'pending'",
        'total_affiliate' => "SELECT COUNT(*) as val FROM affiliate WHERE status = 'aktif'",
        'total_komisi' => "SELECT SUM(total_komisi) as val FROM affiliate",
        'unread_messages' => "SELECT COUNT(*) as val FROM chat WHERE is_read = 0 AND pengirim = 'santri'"
    ];
    
    foreach($queries as $key => $sql) {
        $result = $conn->query($sql);
        $stats[$key] = $result->fetch_assoc()['val'] ?? 0;
    }
    
    // Statistics by jenjang
    $sql = "SELECT jenjang, COUNT(*) as total FROM santri GROUP BY jenjang";
    $result = $conn->query($sql);
    $stats['by_jenjang'] = [];
    while($row = $result->fetch_assoc()) {
        $stats['by_jenjang'][$row['jenjang']] = $row['total'];
    }
    
    // Today's statistics
    $today = date('Y-m-d');
    $sql = "SELECT COUNT(*) as val FROM santri WHERE DATE(created_at) = '$today'";
    $result = $conn->query($sql);
    $stats['today_santri'] = $result->fetch_assoc()['val'];
    
    $sql = "SELECT SUM(jumlah) as val FROM pembayaran WHERE DATE(created_at) = '$today' AND status = 'verified'";
    $result = $conn->query($sql);
    $stats['today_payment'] = $result->fetch_assoc()['val'] ?? 0;
    
    return $stats;
}

function getStatistics($conn, $type, $period) {
    $stats = [];
    
    switch($type) {
        case 'general':
            $stats = getDashboardStatistics($conn);
            break;
            
        case 'trend':
            $days = $period == 'week' ? 7 : ($period == 'month' ? 30 : 365);
            for($i = $days - 1; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i days"));
                $sql = "SELECT COUNT(*) as santri, 
                        (SELECT COUNT(*) FROM pembayaran WHERE DATE(created_at) = '$date') as pembayaran
                        FROM santri WHERE DATE(created_at) = '$date'";
                $result = $conn->query($sql);
                $stats[] = array_merge(['date' => $date], $result->fetch_assoc());
            }
            break;
            
        case 'comparison':
            // Comparison statistics
            break;
    }
    
    return $stats;
}

// ==================== HELPER FUNCTIONS ====================
function sanitizeInput($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePhone($phone) {
    return preg_match('/^[0-9]{10,15}$/', $phone);
}

function generateRandomString($length = 10) {
    return substr(str_shuffle(str_repeat('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length/62))), 0, $length);
}

function formatCurrency($amount) {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}

function formatDate($date, $format = 'd/m/Y') {
    return date($format, strtotime($date));
}

// ==================== END OF API ====================
?>