<?php
// api-affiliate.php - API untuk dashboard affiliate
session_start();
require_once 'config.php';

// Check affiliate authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'affiliate') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$affiliate_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Get affiliate data
$stmt = $conn->prepare("SELECT * FROM affiliate WHERE id = ?");
$stmt->bind_param("i", $affiliate_id);
$stmt->execute();
$affiliate = $stmt->get_result()->fetch_assoc();

header('Content-Type: application/json');

switch($action) {
    case 'get_referrals':
        $sql = "SELECT s.*, p.status as payment_status, p.jumlah as payment_amount
                FROM santri s 
                LEFT JOIN pembayaran p ON s.id = p.santri_id AND p.jenis_pembayaran = 'pendaftaran'
                WHERE s.kode_referral = ? 
                ORDER BY s.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $affiliate['kode_referral']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $referrals = [];
        while($row = $result->fetch_assoc()) {
            $referrals[] = $row;
        }
        
        echo json_encode(['success' => true, 'data' => $referrals]);
        break;

    case 'get_komisi':
        $sql = "SELECT k.*, s.nama_lengkap, s.kode_pendaftaran 
                FROM komisi k 
                JOIN santri s ON k.santri_id = s.id 
                WHERE k.affiliate_id = ? 
                ORDER BY k.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $affiliate_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $komisi = [];
        while($row = $result->fetch_assoc()) {
            $komisi[] = $row;
        }
        
        echo json_encode(['success' => true, 'data' => $komisi]);
        break;

    case 'request_withdrawal':
        $jumlah = floatval($_POST['jumlah']);
        
        if($jumlah < 50000) {
            echo json_encode(['success' => false, 'message' => 'Minimal pencairan Rp 50.000']);
            exit;
        }
        
        if($jumlah > $affiliate['saldo_komisi']) {
            echo json_encode(['success' => false, 'message' => 'Saldo tidak mencukupi']);
            exit;
        }
        
        $sql = "INSERT INTO pencairan_komisi (affiliate_id, jumlah, bank, no_rekening, nama_rekening) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("idsss", $affiliate_id, $jumlah, $affiliate['bank'], 
                         $affiliate['no_rekening'], $affiliate['nama_rekening']);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Permintaan pencairan berhasil diajukan']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal mengajukan pencairan']);
        }
        break;

    case 'get_withdrawals':
        $sql = "SELECT * FROM pencairan_komisi WHERE affiliate_id = ? ORDER BY created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $affiliate_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $withdrawals = [];
        while($row = $result->fetch_assoc()) {
            $withdrawals[] = $row;
        }
        
        echo json_encode(['success' => true, 'data' => $withdrawals]);
        break;

    case 'generate_link':
        $custom = $conn->real_escape_string($_POST['custom_link']);
        
        // Check if custom link exists
        $check = $conn->query("SELECT id FROM affiliate WHERE custom_link = '$custom' AND id != $affiliate_id");
        if($check->num_rows > 0) {
            echo json_encode(['success' => false, 'message' => 'Link sudah digunakan']);
        } else {
            $sql = "UPDATE affiliate SET custom_link = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $custom, $affiliate_id);
            
            if($stmt->execute()) {
                $link = BASE_URL . "register.php?ref=" . $custom;
                echo json_encode(['success' => true, 'link' => $link]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal membuat link']);
            }
        }
        break;

    case 'get_statistics':
        // Total referrals
        $total_referrals = $conn->query("SELECT COUNT(*) as total FROM santri WHERE kode_referral = '{$affiliate['kode_referral']}'")->fetch_assoc()['total'];
        
        // Active referrals (paid)
        $active_referrals = $conn->query("SELECT COUNT(DISTINCT s.id) as total 
            FROM santri s 
            JOIN pembayaran p ON s.id = p.santri_id 
            WHERE s.kode_referral = '{$affiliate['kode_referral']}' 
            AND p.status = 'verified'")->fetch_assoc()['total'];
        
        // Monthly commission
        $monthly_komisi = $conn->query("SELECT COALESCE(SUM(jumlah_komisi), 0) as total 
            FROM komisi 
            WHERE affiliate_id = $affiliate_id 
            AND MONTH(created_at) = MONTH(CURRENT_DATE())")->fetch_assoc()['total'];
        
        // Pending withdrawal
        $pending_withdrawal = $conn->query("SELECT COALESCE(SUM(jumlah), 0) as total 
            FROM pencairan_komisi 
            WHERE affiliate_id = $affiliate_id 
            AND status = 'pending'")->fetch_assoc()['total'];
        
        echo json_encode([
            'success' => true,
            'data' => [
                'total_referrals' => $total_referrals,
                'active_referrals' => $active_referrals,
                'monthly_komisi' => $monthly_komisi,
                'pending_withdrawal' => $pending_withdrawal,
                'total_komisi' => $affiliate['total_komisi'],
                'saldo_komisi' => $affiliate['saldo_komisi']
            ]
        ]);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}
?>