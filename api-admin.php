<?php
// api-admin.php - API untuk dashboard admin
session_start();
require_once 'config.php';

// Check admin authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$admin_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? $_POST['action'] ?? '';

header('Content-Type: application/json');

switch($action) {
    case 'get_santri_detail':
        $id = intval($_GET['id']);
        $sql = "SELECT s.*, 
                p.nama_lengkap as panitia_verifikator,
                (SELECT GROUP_CONCAT(CONCAT(jenis_pembayaran, ':', status) SEPARATOR ',') 
                 FROM pembayaran WHERE santri_id = s.id) as payment_history
                FROM santri s
                LEFT JOIN panitia p ON s.verified_by = p.id
                WHERE s.id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($santri = $result->fetch_assoc()) {
            // Generate HTML for detail view
            $html = '<div class="santri-detail">';
            $html .= '<h3>Data Santri</h3>';
            $html .= '<table style="width: 100%;">';
            $html .= '<tr><td><strong>Kode Pendaftaran:</strong></td><td>' . $santri['kode_pendaftaran'] . '</td></tr>';
            $html .= '<tr><td><strong>Nama Lengkap:</strong></td><td>' . $santri['nama_lengkap'] . '</td></tr>';
            $html .= '<tr><td><strong>NISN:</strong></td><td>' . ($santri['nisn'] ?: '-') . '</td></tr>';
            $html .= '<tr><td><strong>NIK:</strong></td><td>' . ($santri['nik'] ?: '-') . '</td></tr>';
            $html .= '<tr><td><strong>Jenjang:</strong></td><td>' . $santri['jenjang'] . '</td></tr>';
            $html .= '<tr><td><strong>TTL:</strong></td><td>' . $santri['tempat_lahir'] . ', ' . date('d M Y', strtotime($santri['tanggal_lahir'])) . '</td></tr>';
            $html .= '<tr><td><strong>Jenis Kelamin:</strong></td><td>' . ($santri['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan') . '</td></tr>';
            $html .= '<tr><td><strong>Alamat:</strong></td><td>' . $santri['alamat'] . '</td></tr>';
            $html .= '<tr><td><strong>Nama Ayah:</strong></td><td>' . $santri['nama_ayah'] . '</td></tr>';
            $html .= '<tr><td><strong>Nama Ibu:</strong></td><td>' . $santri['nama_ibu'] . '</td></tr>';
            $html .= '<tr><td><strong>No. HP:</strong></td><td>' . $santri['no_hp'] . '</td></tr>';
            $html .= '<tr><td><strong>Email:</strong></td><td>' . ($santri['email'] ?: '-') . '</td></tr>';
            $html .= '<tr><td><strong>Status Verifikasi:</strong></td><td>' . ucfirst($santri['status_verifikasi']) . '</td></tr>';
            
            if($santri['verified_by']) {
                $html .= '<tr><td><strong>Diverifikasi oleh:</strong></td><td>' . $santri['panitia_verifikator'] . '</td></tr>';
                $html .= '<tr><td><strong>Tanggal Verifikasi:</strong></td><td>' . date('d M Y H:i', strtotime($santri['verified_at'])) . '</td></tr>';
            }
            
            $html .= '</table>';
            $html .= '</div>';
            
            echo json_encode(['success' => true, 'html' => $html]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Data tidak ditemukan']);
        }
        break;

    case 'export_santri':
        $filter = [];
        if(isset($_GET['jenjang'])) $filter[] = "jenjang = '" . $conn->real_escape_string($_GET['jenjang']) . "'";
        if(isset($_GET['status'])) $filter[] = "status_verifikasi = '" . $conn->real_escape_string($_GET['status']) . "'";
        
        $where = count($filter) > 0 ? 'WHERE ' . implode(' AND ', $filter) : '';
        
        $sql = "SELECT * FROM santri $where ORDER BY created_at DESC";
        $result = $conn->query($sql);
        
        $data = [];
        while($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        echo json_encode(['success' => true, 'data' => $data]);
        break;

    case 'export_pembayaran':
        $filter = [];
        if(isset($_GET['status'])) $filter[] = "p.status = '" . $conn->real_escape_string($_GET['status']) . "'";
        if(isset($_GET['jenis'])) $filter[] = "p.jenis_pembayaran = '" . $conn->real_escape_string($_GET['jenis']) . "'";
        if(isset($_GET['date'])) $filter[] = "DATE(p.created_at) = '" . $conn->real_escape_string($_GET['date']) . "'";
        
        $where = count($filter) > 0 ? 'WHERE ' . implode(' AND ', $filter) : '';
        
        $sql = "SELECT p.*, s.nama_lengkap, s.kode_pendaftaran 
                FROM pembayaran p 
                JOIN santri s ON p.santri_id = s.id 
                $where ORDER BY p.created_at DESC";
        $result = $conn->query($sql);
        
        $data = [];
        while($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        echo json_encode(['success' => true, 'data' => $data]);
        break;

    case 'generate_santri_report':
        $from = $_GET['from'] ?? date('Y-m-01');
        $to = $_GET['to'] ?? date('Y-m-d');
        $jenjang = $_GET['jenjang'] ?? '';
        
        $filter = ["DATE(created_at) BETWEEN '$from' AND '$to'"];
        if($jenjang) $filter[] = "jenjang = '$jenjang'";
        
        $where = 'WHERE ' . implode(' AND ', $filter);
        
        $sql = "SELECT jenjang, status_verifikasi, COUNT(*) as total 
                FROM santri $where 
                GROUP BY jenjang, status_verifikasi";
        $result = $conn->query($sql);
        
        $data = [];
        while($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        
        echo json_encode(['success' => true, 'data' => $data]);
        break;

    case 'generate_finance_report':
        $period = $_GET['period'] ?? 'monthly';
        $month = $_GET['month'] ?? date('Y-m');
        
        if($period == 'daily') {
            $sql = "SELECT DATE(created_at) as tanggal, 
                    SUM(CASE WHEN status = 'verified' THEN jumlah ELSE 0 END) as total_verified,
                    SUM(CASE WHEN status = 'pending' THEN jumlah ELSE 0 END) as total_pending,
                    COUNT(*) as total_transaksi
                    FROM pembayaran 
                    WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'
                    GROUP BY DATE(created_at)";
        } else {
            $sql = "SELECT 
                    SUM(CASE WHEN status = 'verified' THEN jumlah ELSE 0 END) as total_verified,
                    SUM(CASE WHEN status = 'pending' THEN jumlah ELSE 0 END) as total_pending,
                    COUNT(*) as total_transaksi,
                    COUNT(DISTINCT santri_id) as total_santri
                    FROM pembayaran 
                    WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'";
        }
        
        $result = $conn->query($sql);
        $data = $result->fetch_all(MYSQLI_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $data]);
        break;

    case 'edit_panitia':
        $id = intval($_GET['id']);
        $sql = "SELECT * FROM panitia WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        echo json_encode(['success' => true, 'data' => $result->fetch_assoc()]);
        break;

    case 'update_panitia':
        $id = intval($_POST['id']);
        $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
        $email = $conn->real_escape_string($_POST['email']);
        $no_hp = $conn->real_escape_string($_POST['no_hp']);
        $jabatan = $conn->real_escape_string($_POST['jabatan']);
        
        $sql = "UPDATE panitia SET nama_lengkap = ?, email = ?, no_hp = ?, jabatan = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $nama_lengkap, $email, $no_hp, $jabatan, $id);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Data panitia berhasil diupdate']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal update data']);
        }
        break;

    case 'view_affiliate':
        $id = intval($_GET['id']);
        $sql = "SELECT a.*, 
                (SELECT COUNT(*) FROM santri WHERE kode_referral = a.kode_referral) as total_santri,
                (SELECT SUM(jumlah_komisi) FROM komisi WHERE affiliate_id = a.id AND status = 'paid') as total_paid
                FROM affiliate a WHERE a.id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        echo json_encode(['success' => true, 'data' => $result->fetch_assoc()]);
        break;

    case 'add_biaya':
        $jenjang = $conn->real_escape_string($_POST['jenjang']);
        $jenis_biaya = $conn->real_escape_string($_POST['jenis_biaya']);
        $nominal = floatval($_POST['nominal']);
        $keterangan = $conn->real_escape_string($_POST['keterangan']);
        
        $sql = "INSERT INTO biaya_pendidikan (jenjang, jenis_biaya, nominal, keterangan) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssds", $jenjang, $jenis_biaya, $nominal, $keterangan);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Biaya berhasil ditambahkan']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal menambah biaya']);
        }
        break;

    case 'edit_biaya':
        $id = intval($_GET['id']);
        $sql = "SELECT * FROM biaya_pendidikan WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        echo json_encode(['success' => true, 'data' => $result->fetch_assoc()]);
        break;

    case 'update_biaya':
        $id = intval($_POST['id']);
        $jenjang = $conn->real_escape_string($_POST['jenjang']);
        $jenis_biaya = $conn->real_escape_string($_POST['jenis_biaya']);
        $nominal = floatval($_POST['nominal']);
        $keterangan = $conn->real_escape_string($_POST['keterangan']);
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql = "UPDATE biaya_pendidikan SET jenjang = ?, jenis_biaya = ?, nominal = ?, keterangan = ?, status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdssi", $jenjang, $jenis_biaya, $nominal, $keterangan, $status, $id);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Biaya berhasil diupdate']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal update biaya']);
        }
        break;

    case 'delete_biaya':
        $id = intval($_POST['id']);
        
        $sql = "DELETE FROM biaya_pendidikan WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Biaya berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal hapus biaya']);
        }
        break;

    case 'edit_pengumuman':
        $id = intval($_GET['id']);
        $sql = "SELECT * FROM pengumuman WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        echo json_encode(['success' => true, 'data' => $result->fetch_assoc()]);
        break;

    case 'update_pengumuman':
        $id = intval($_POST['id']);
        $judul = $conn->real_escape_string($_POST['judul']);
        $isi = $conn->real_escape_string($_POST['isi']);
        $target = $conn->real_escape_string($_POST['target']);
        $tanggal_mulai = $_POST['tanggal_mulai'] ?: null;
        $tanggal_selesai = $_POST['tanggal_selesai'] ?: null;
        $status = $conn->real_escape_string($_POST['status']);
        
        $sql = "UPDATE pengumuman SET judul = ?, isi = ?, target = ?, tanggal_mulai = ?, tanggal_selesai = ?, status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi", $judul, $isi, $target, $tanggal_mulai, $tanggal_selesai, $status, $id);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Pengumuman berhasil diupdate']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal update pengumuman']);
        }
        break;

    case 'delete_pengumuman':
        $id = intval($_POST['id']);
        
        $sql = "DELETE FROM pengumuman WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        
        if($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Pengumuman berhasil dihapus']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Gagal hapus pengumuman']);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}
?>