<?php
// api-santri.php - API endpoints untuk dashboard santri
session_start();
require_once 'config.php';
require_once 'functions.php';

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'santri') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$santri_id = $_SESSION['user_id'];
$action = $_REQUEST['action'] ?? '';

// Get santri data (always needed for context)
$stmt = $conn->prepare("SELECT * FROM santri WHERE id = ?");
$stmt->bind_param("i", $santri_id);
$stmt->execute();
$santri = $stmt->get_result()->fetch_assoc();

// Set content type for JSON responses by default
header('Content-Type: application/json');

switch($action) {
    case 'delete_document':
        $type = $_POST['type'] ?? '';
        $allowed_types = ['ijazah', 'kk', 'akta', 'foto', 'ktp_ortu'];
        
        if(!in_array($type, $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Invalid document type']);
            exit();
        }
        
        $field = 'file_' . $type;
        $file = $santri[$field];
        
        if($file) {
            // Delete physical file
            $path = 'uploads/santri/dokumen/' . $file;
            if(file_exists($path)) {
                unlink($path);
            }
            
            // Update database
            $sql = "UPDATE santri SET $field = NULL WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $santri_id);
            
            if($stmt->execute()) {
                // Reset verification if document deleted after verification
                if($santri['status_verifikasi'] == 'verified') {
                    $conn->query("UPDATE santri SET status_verifikasi = 'pending' WHERE id = $santri_id");
                }
                // Fetch updated santri data to send back
                $stmt_updated = $conn->prepare("SELECT * FROM santri WHERE id = ?");
                $stmt_updated->bind_param("i", $santri_id);
                $stmt_updated->execute();
                $updated_santri = $stmt_updated->get_result()->fetch_assoc();

                echo json_encode(['success' => true, 'message' => 'Dokumen berhasil dihapus', 'updated_santri' => $updated_santri]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Gagal menghapus dokumen']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan']);
        }
        break;
        
    case 'get_payment_detail':
        $payment_id = intval($_GET['id'] ?? 0);
        
        $sql = "SELECT * FROM pembayaran WHERE id = ? AND santri_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $payment_id, $santri_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($payment = $result->fetch_assoc()) {
            echo json_encode(['success' => true, 'data' => $payment]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Payment not found']);
        }
        break;
        
    case 'get_chat_messages':
        $last_id = intval($_GET['last_id'] ?? 0);
        
        $sql = "SELECT c.*, p.nama_lengkap as panitia_name 
                FROM chat c 
                LEFT JOIN panitia p ON c.panitia_id = p.id 
                WHERE c.santri_id = ? AND c.id > ?
                ORDER BY c.created_at ASC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $santri_id, $last_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $messages = [];
        while($row = $result->fetch_assoc()) {
            $messages[] = $row;
        }
        
        // Mark as read (only messages from panitia)
        // This should ideally be done only for messages that are actually displayed to the user.
        // For now, we mark all fetched messages from panitia as read.
        if(count($messages) > 0) {
            $message_ids_to_mark_read = [];
            foreach ($messages as $msg) {
                if ($msg['pengirim'] == 'panitia' && $msg['is_read'] == 0) {
                    $message_ids_to_mark_read[] = $msg['id'];
                }
            }
            if (!empty($message_ids_to_mark_read)) {
                $ids_string = implode(',', $message_ids_to_mark_read);
                $sql_mark_read = "UPDATE chat SET is_read = 1 WHERE id IN ($ids_string) AND santri_id = ?";
                $stmt_mark_read = $conn->prepare($sql_mark_read);
                $stmt_mark_read->bind_param("i", $santri_id);
                $stmt_mark_read->execute();
            }
        }
        
        echo json_encode(['success' => true, 'messages' => $messages]);
        break;

    case 'get_unread_chat_count':
        $sql = "SELECT COUNT(*) as unread FROM chat WHERE santri_id = ? AND pengirim = 'panitia' AND is_read = 0";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $santri_id);
        $stmt->execute();
        $unread_count = $stmt->get_result()->fetch_assoc()['unread'];
        echo json_encode(['success' => true, 'unread_count' => $unread_count]);
        break;
        
    case 'download_invoice':
        $payment_id = intval($_GET['id'] ?? 0);
        
        $sql = "SELECT p.*, s.nama_lengkap, s.kode_pendaftaran, s.jenjang 
                FROM pembayaran p 
                JOIN santri s ON p.santri_id = s.id 
                WHERE p.id = ? AND p.santri_id = ? AND p.status = 'verified'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $payment_id, $santri_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($payment = $result->fetch_assoc()) {
            // Get settings
            $settings = [];
            $result_settings = $conn->query("SELECT * FROM settings");
            while($row = $result_settings->fetch_assoc()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            
            // Switch to HTML for invoice
            header('Content-Type: text/html; charset=utf-8');
            ?>
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <title>Invoice #<?php echo str_pad($payment_id, 6, '0', STR_PAD_LEFT); ?></title>
                <style>
                    @page { size: A4; margin: 0; }
                    body { 
                        font-family: Arial, sans-serif; 
                        margin: 0;
                        padding: 20px;
                    }
                    .invoice-header {
                        text-align: center;
                        padding: 20px;
                        background: linear-gradient(135deg, #667eea, #764ba2);
                        color: white;
                        margin: -20px -20px 30px -20px;
                    }
                    .invoice-header h2 {
                        margin: 10px 0;
                    }
                    .invoice-header p {
                        margin: 5px 0;
                    }
                    .invoice-header h3 {
                        margin-top: 20px;
                        font-size: 24px;
                    }
                    .invoice-details {
                        margin: 30px 0;
                        border: 1px solid #eee;
                        padding: 15px;
                        border-radius: 5px;
                    }
                    .detail-row {
                        display: flex;
                        padding: 8px 0;
                        border-bottom: 1px solid #f5f5f5;
                    }
                    .detail-row:last-child {
                        border-bottom: none;
                    }
                    .detail-label {
                        width: 180px;
                        font-weight: bold;
                        color: #555;
                    }
                    .detail-value {
                        flex: 1;
                        color: #333;
                    }
                    table {
                        width: 100%;
                        border-collapse: collapse;
                        margin: 30px 0;
                    }
                    th {
                        background: #f8f9fa;
                        padding: 12px;
                        text-align: left;
                        font-weight: 600;
                        color: #555;
                        border-bottom: 2px solid #dee2e6;
                    }
                    td {
                        padding: 12px;
                        border-bottom: 1px solid #dee2e6;
                        color: #333;
                    }
                    .total-row {
                        font-weight: bold;
                        font-size: 18px;
                        background: #f8f9fa;
                    }
                    .footer {
                        text-align: center;
                        margin-top: 50px;
                        padding: 20px;
                        background: #f8f9fa;
                        border-radius: 10px;
                    }
                    .status-paid {
                        display: inline-block;
                        padding: 10px 20px;
                        background: #28a745;
                        color: white;
                        border-radius: 5px;
                        font-weight: bold;
                        margin: 20px 0;
                        text-transform: uppercase;
                    }
                    .no-print {
                        text-align: center;
                        margin-top: 30px;
                    }
                    .no-print button {
                        padding: 10px 20px;
                        font-size: 16px;
                        cursor: pointer;
                        margin: 0 5px;
                        border: none;
                        border-radius: 5px;
                        background-color: #007bff;
                        color: white;
                    }
                    .no-print button:hover {
                        opacity: 0.9;
                    }
                    @media print {
                        .no-print { display: none !important; }
                        body {
                            -webkit-print-color-adjust: exact; /* For Chrome/Safari */
                            print-color-adjust: exact; /* Standard */
                        }
                        .invoice-header {
                            background: linear-gradient(135deg, #667eea, #764ba2) !important;
                            color: white !important;
                        }
                        .status-paid {
                            background: #28a745 !important;
                            color: white !important;
                        }
                    }
                </style>
            </head>
            <body>
                <div class="invoice-header">
                    <h2>YAYASAN PENDIDIKAN CENDEKIA MUSLIM</h2>
                    <p><?php echo htmlspecialchars($settings['alamat'] ?? 'Alamat Yayasan'); ?></p>
                    <p>Telp: <?php echo htmlspecialchars($settings['telepon'] ?? 'Nomor Telepon'); ?> | Email: <?php echo htmlspecialchars($settings['email'] ?? 'Email Yayasan'); ?></p>
                    <h3>INVOICE PEMBAYARAN</h3>
                </div>
                
                <div class="invoice-details">
                    <div class="detail-row">
                        <span class="detail-label">No. Invoice</span>
                        <span class="detail-value">: #<?php echo str_pad($payment_id, 6, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Tanggal</span>
                        <span class="detail-value">: <?php echo date('d F Y', strtotime($payment['created_at'])); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Kode Pendaftaran</span>
                        <span class="detail-value">: <?php echo htmlspecialchars($payment['kode_pendaftaran']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Nama Santri</span>
                        <span class="detail-value">: <?php echo htmlspecialchars($payment['nama_lengkap']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Jenjang Pendidikan</span>
                        <span class="detail-value">: <?php echo htmlspecialchars(getJenjangName($payment['jenjang'])); ?></span>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th style="width: 60%;">Keterangan</th>
                            <th style="text-align: center;">Qty</th>
                            <th style="text-align: right;">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <?php 
                                echo $payment['jenis_pembayaran'] == 'pendaftaran' ? 
                                     'Biaya Pendaftaran' : 'Biaya Daftar Ulang';
                                ?>
                            </td>
                            <td style="text-align: center;">1</td>
                            <td style="text-align: right;">
                                Rp <?php echo number_format($payment['jumlah'], 0, ',', '.'); ?>
                            </td>
                        </tr>
                        <tr class="total-row">
                            <td colspan="2">TOTAL</td>
                            <td style="text-align: right;">
                                Rp <?php echo number_format($payment['jumlah'], 0, ',', '.'); ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
                
                <div class="footer">
                    <div class="status-paid">LUNAS</div>
                    <p><strong>Terima kasih atas pembayaran Anda</strong></p>
                    <p>Invoice ini merupakan bukti pembayaran yang sah</p>
                </div>
                
                <div class="no-print">
                    <button onclick="window.print()">
                        <i class="fas fa-print"></i> Print Invoice
                    </button>
                    <button onclick="window.close()">
                        <i class="fas fa-times"></i> Tutup
                    </button>
                </div>
            </body>
            </html>
            <?php
        } else {
            // If not found or not verified, return JSON error
            echo json_encode(['success' => false, 'message' => 'Invoice not found or not verified.']);
        }
        exit(); // Ensure script stops after sending HTML or JSON
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>