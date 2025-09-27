<?php
// dashboard-panitia.php - Dashboard Lengkap untuk Panitia SPMB
session_start();
require_once 'config.php';

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'panitia') {
    header("Location: login.php");
    exit();
}

$panitia_id = $_SESSION['user_id'];
$current_page = $_GET['page'] ?? 'dashboard';
$action = $_POST['action'] ?? '';

// Get panitia info
$stmt = $conn->prepare("SELECT * FROM panitia WHERE id = ?");
$stmt->bind_param("i", $panitia_id);
$stmt->execute();
$panitia_info = $stmt->get_result()->fetch_assoc();

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    switch($action) {
        case 'verify_santri':
            $santri_id = intval($_POST['santri_id']);
            $status = $_POST['status'];
            $catatan = $_POST['catatan'] ?? '';
            
            $conn->begin_transaction();
            try {
                // Update santri status
                $sql = "UPDATE santri SET status_verifikasi = ?, verified_by = ?, verified_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sii", $status, $panitia_id, $santri_id);
                $stmt->execute();
                
                // Log verifikasi
                $log_sql = "INSERT INTO log_verifikasi (santri_id, panitia_id, status, catatan) VALUES (?, ?, ?, ?)";
                $log_stmt = $conn->prepare($log_sql);
                $log_stmt->bind_param("iiss", $santri_id, $panitia_id, $status, $catatan);
                $log_stmt->execute();
                
                // Send notification to santri
                $santri = $conn->query("SELECT * FROM santri WHERE id = $santri_id")->fetch_assoc();
                $notif_msg = $status == 'verified' ? 
                    "Selamat! Data Anda telah diverifikasi." : 
                    "Data Anda ditolak. Alasan: $catatan";
                
                $notif_sql = "INSERT INTO chat (santri_id, panitia_id, pengirim, pesan) VALUES (?, ?, 'panitia', ?)";
                $notif_stmt = $conn->prepare($notif_sql);
                $notif_stmt->bind_param("iis", $santri_id, $panitia_id, $notif_msg);
                $notif_stmt->execute();
                
                $conn->commit();
                $response['success'] = true;
                $response['message'] = 'Verifikasi berhasil';
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Error: ' . $e->getMessage();
            }
            break;
            
        case 'verify_payment':
            $payment_id = intval($_POST['payment_id']);
            $status = $_POST['status'];
            $notes = $_POST['notes'] ?? '';
            $payment_percentage = $_POST['payment_percentage'] ?? '100'; // Added for daftar ulang
            
            $conn->begin_transaction();
            try {
                // Update payment status
                $sql = "UPDATE pembayaran SET status = ?, keterangan = ?, verified_by = ?, verified_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssii", $status, $notes, $panitia_id, $payment_id);
                $stmt->execute();
                
                // Get payment details
                $payment = $conn->query("SELECT * FROM pembayaran WHERE id = $payment_id")->fetch_assoc();
                
                if($status == 'verified') {
                    // Update santri payment status
                    if($payment['jenis_pembayaran'] == 'pendaftaran') {
                        $conn->query("UPDATE santri SET status_pembayaran_daftar = 'lunas' WHERE id = " . $payment['santri_id']);
                    } else {
                        // For daftar ulang, check percentage
                        $status_du = 'lunas_' . $percentage;
                        $conn->query("UPDATE santri SET status_pembayaran_daftar_ulang = '$status_du' WHERE id = " . $payment['santri_id']);
                    }
                    
                    // Process affiliate commission
                    processAffiliateCommission($conn, $payment['santri_id'], $payment['jumlah']);
                }
                
                $conn->commit();
                $response['success'] = true;
                $response['message'] = 'Pembayaran berhasil diverifikasi';
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Error: ' . $e->getMessage();
            }
            break;
            
        case 'add_santri':
            $conn->begin_transaction();
            try {
                $jenjang = $_POST['jenjang'];
                $nama_lengkap = $_POST['nama_lengkap'];
                $nik = $_POST['nik'] ?? '';
                $nisn = $_POST['nisn'] ?? '';
                $tempat_lahir = $_POST['tempat_lahir'] ?? '';
                $tanggal_lahir = $_POST['tanggal_lahir'] ?? null;
                $jenis_kelamin = $_POST['jenis_kelamin'] ?? 'L';
                $alamat = $_POST['alamat'] ?? '';
                $kelurahan = $_POST['kelurahan'] ?? '';
                $kecamatan = $_POST['kecamatan'] ?? '';
                $kabupaten = $_POST['kabupaten'] ?? '';
                $provinsi = $_POST['provinsi'] ?? '';
                $nama_ayah = $_POST['nama_ayah'] ?? '';
                $nama_ibu = $_POST['nama_ibu'] ?? '';
                $no_hp = $_POST['no_hp'];
                $email = $_POST['email'] ?? '';
                $kode_referral = $_POST['kode_referral'] ?? 'UMUM';
                
                // Generate kode pendaftaran
                $kode_pendaftaran = generateKodePendaftaran($conn, $jenjang);
                $username = $kode_pendaftaran;
                $password = password_hash($kode_pendaftaran, PASSWORD_DEFAULT);
                
                $sql = "INSERT INTO santri (
                    kode_pendaftaran, username, password, jenjang, nama_lengkap,
                    nik, nisn, tempat_lahir, tanggal_lahir, jenis_kelamin,
                    alamat, kelurahan, kecamatan, kabupaten, provinsi,
                    nama_ayah, nama_ibu, no_hp, email, kode_referral,
                    status_verifikasi, verified_by, verified_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'verified', ?, NOW())";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssssssssssssssi", 
                    $kode_pendaftaran, $username, $password, $jenjang, $nama_lengkap,
                    $nik, $nisn, $tempat_lahir, $tanggal_lahir, $jenis_kelamin,
                    $alamat, $kelurahan, $kecamatan, $kabupaten, $provinsi,
                    $nama_ayah, $nama_ibu, $no_hp, $email, $kode_referral, $panitia_id
                );
                
                if($stmt->execute()) {
                    $conn->commit();
                    $response['success'] = true;
                    $response['message'] = "Santri berhasil didaftarkan.<br>Username: $username<br>Password: $kode_pendaftaran";
                } else {
                    throw new Exception($stmt->error);
                }
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Error: ' . $e->getMessage();
            }
            break;
            
        case 'update_santri':
            $santri_id = intval($_POST['santri_id']);
            $fields = [];
            $values = [];
            $types = "";
            
            // Build dynamic update query
            $allowed_fields = [
                'jenjang', 'nama_lengkap', 'nik', 'nisn', 'tempat_lahir', 'tanggal_lahir', 
                'jenis_kelamin', 'alamat', 'kelurahan', 'kecamatan', 'kabupaten', 'provinsi',
                'nama_ayah', 'nama_ibu', 'no_hp', 'email', 'kode_referral'
            ];
            
            foreach($allowed_fields as $field) {
                if(isset($_POST[$field])) {
                    $fields[] = "$field = ?";
                    $values[] = $_POST[$field];
                    $types .= "s";
                }
            }
            
            if(count($fields) > 0) {
                $sql = "UPDATE santri SET " . implode(", ", $fields) . " WHERE id = ?";
                $values[] = $santri_id;
                $types .= "i";
                
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$values);
                
                if($stmt->execute()) {
                    $response['success'] = true;
                    $response['message'] = 'Data santri berhasil diupdate';
                } else {
                    $response['message'] = 'Error: ' . $stmt->error;
                }
            } else {
                $response['message'] = 'Tidak ada data yang diupdate.';
            }
            break;
            
        case 'delete_santri':
            $santri_id = intval($_POST['santri_id']);
            
            $conn->begin_transaction();
            try {
                // Delete related records first
                $conn->query("DELETE FROM pembayaran WHERE santri_id = $santri_id");
                $conn->query("DELETE FROM chat WHERE santri_id = $santri_id");
                $conn->query("DELETE FROM log_verifikasi WHERE santri_id = $santri_id");
                $conn->query("DELETE FROM komisi WHERE santri_id = $santri_id");
                
                // Delete santri
                $conn->query("DELETE FROM santri WHERE id = $santri_id");
                
                $conn->commit();
                $response['success'] = true;
                $response['message'] = 'Santri berhasil dihapus';
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Error: ' . $e->getMessage();
            }
            break;
            
        case 'add_pengumuman':
            $judul = $_POST['judul'];
            $isi = $_POST['isi'];
            $target = $_POST['target'];
            $tanggal_mulai = $_POST['tanggal_mulai'] ?? date('Y-m-d');
            $tanggal_selesai = $_POST['tanggal_selesai'] ?? null;
            $status = $_POST['status'] ?? 'aktif';
            
            $sql = "INSERT INTO pengumuman (judul, isi, target, tanggal_mulai, tanggal_selesai, status, created_by) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssi", $judul, $isi, $target, $tanggal_mulai, $tanggal_selesai, $status, $panitia_id);
            
            if($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Pengumuman berhasil ditambahkan';
            } else {
                $response['message'] = 'Error: ' . $stmt->error;
            }
            break;
            
        case 'update_pengumuman':
            $id = intval($_POST['pengumuman_id']);
            $judul = $_POST['judul'];
            $isi = $_POST['isi'];
            $target = $_POST['target'];
            $tanggal_mulai = $_POST['tanggal_mulai'] ?? null;
            $tanggal_selesai = $_POST['tanggal_selesai'] ?? null;
            $status = $_POST['status'];
            
            $sql = "UPDATE pengumuman SET judul = ?, isi = ?, target = ?, tanggal_mulai = ?, tanggal_selesai = ?, status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssi", $judul, $isi, $target, $tanggal_mulai, $tanggal_selesai, $status, $id);
            
            if($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Pengumuman berhasil diupdate';
            } else {
                $response['message'] = 'Error: ' . $stmt->error;
            }
            break;
            
        case 'delete_pengumuman':
            $id = intval($_POST['pengumuman_id']);
            
            if($conn->query("DELETE FROM pengumuman WHERE id = $id")) {
                $response['success'] = true;
                $response['message'] = 'Pengumuman berhasil dihapus';
            } else {
                $response['message'] = 'Error: ' . $conn->error;
            }
            break;
            
        case 'reply_chat':
            $santri_id = intval($_POST['santri_id']);
            $pesan = $_POST['pesan'];
            
            $sql = "INSERT INTO chat (santri_id, panitia_id, pengirim, pesan) VALUES (?, ?, 'panitia', ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iis", $santri_id, $panitia_id, $pesan);
            
            if($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Pesan terkirim';
            } else {
                $response['message'] = 'Error: ' . $stmt->error;
            }
            break;
            
        case 'approve_affiliate':
            $affiliate_id = intval($_POST['affiliate_id']);
            $status = $_POST['status'];
            
            $sql = "UPDATE affiliate SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $status, $affiliate_id);
            
            if($stmt->execute()) {
                $response['success'] = true;
                $response['message'] = 'Status affiliate berhasil diupdate';
            } else {
                $response['message'] = 'Error: ' . $stmt->error;
            }
            break;
            
        case 'process_withdrawal':
            $withdrawal_id = intval($_POST['withdrawal_id']);
            $status = $_POST['status'];
            $bukti = $_POST['bukti_transfer'] ?? '';
            
            $conn->begin_transaction();
            try {
                $sql = "UPDATE pencairan_komisi SET status = ?, approved_by = ?, approved_at = NOW(), bukti_transfer = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sisi", $status, $panitia_id, $bukti, $withdrawal_id);
                
                if($stmt->execute()) {
                    if ($status == 'paid') {
                        // Update affiliate balance
                        $withdrawal = $conn->query("SELECT * FROM pencairan_komisi WHERE id = $withdrawal_id")->fetch_assoc();
                        $conn->query("UPDATE affiliate SET komisi_dicairkan = komisi_dicairkan + " . $withdrawal['jumlah'] . ", 
                                    saldo_komisi = saldo_komisi - " . $withdrawal['jumlah'] . " 
                                    WHERE id = " . $withdrawal['affiliate_id']);
                    }
                    $conn->commit();
                    $response['success'] = true;
                    $response['message'] = 'Pencairan berhasil diproses';
                } else {
                    throw new Exception($stmt->error);
                }
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Error: ' . $e->getMessage();
            }
            break;
            
        case 'update_settings':
            $conn->begin_transaction();
            try {
                foreach($_POST as $key => $value) {
                    if($key != 'action') {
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
                }
                $conn->commit();
                $response['success'] = true;
                $response['message'] = 'Pengaturan berhasil disimpan';
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Error: ' . $e->getMessage();
            }
            break;
            
        case 'upload_brosur':
            if(isset($_FILES['file'])) {
                $uploadDir = 'uploads/brosur/';
                if(!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
                
                $fileName = time() . '_' . basename($_FILES['file']['name']);
                $uploadPath = $uploadDir . $fileName;
                
                if(move_uploaded_file($_FILES['file']['tmp_name'], $uploadPath)) {
                    $judul = $_POST['judul'];
                    $deskripsi = $_POST['deskripsi'] ?? '';
                    
                    $sql = "INSERT INTO brosur (judul, file_path, deskripsi) VALUES (?, ?, ?)";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("sss", $judul, $fileName, $deskripsi);
                    
                    if($stmt->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Brosur berhasil diupload';
                    } else {
                        // If DB insert fails, try to delete the uploaded file
                        unlink($uploadPath);
                        $response['message'] = 'Error: ' . $stmt->error;
                    }
                } else {
                    $response['message'] = 'Error: Gagal mengunggah file.';
                }
            } else {
                $response['message'] = 'Error: Tidak ada file yang diunggah.';
            }
            break;
        case 'delete_brosur':
            $id = intval($_POST['id']);
            $sql = "SELECT file_path FROM brosur WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $brosur = $result->fetch_assoc();
                $filePath = 'uploads/brosur/' . $brosur['file_path'];
                if (file_exists($filePath)) {
                    unlink($filePath); // Delete the file from server
                }
                if($conn->query("DELETE FROM brosur WHERE id = $id")) {
                    $response['success'] = true;
                    $response['message'] = 'Brosur berhasil dihapus';
                } else {
                    $response['message'] = 'Error: ' . $conn->error;
                }
            } else {
                $response['message'] = 'Brosur tidak ditemukan.';
            }
            break;
    }
    
    // Handle AJAX requests
    if(!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit;
    } else {
        // Store message in session for display
        $_SESSION['message'] = $response;
    }
}

// Helper Functions
function generateKodePendaftaran($conn, $jenjang) {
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

function processAffiliateCommission($conn, $santri_id, $jumlah_pembayaran) {
    $sql = "SELECT kode_referral FROM santri WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $santri_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $santri = $result->fetch_assoc();
    
    if ($santri && $santri['kode_referral'] && $santri['kode_referral'] != 'UMUM') {
        $sql = "SELECT id FROM affiliate WHERE kode_referral = ? AND status = 'aktif'";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $santri['kode_referral']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $affiliate = $result->fetch_assoc();
            
            // Get commission rate
            $komisi_persen = 50;
            $result = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'komisi_referral'");
            if($result->num_rows > 0) {
                $komisi_persen = intval($result->fetch_assoc()['setting_value']);
            }
            
            $komisi = ($jumlah_pembayaran * $komisi_persen) / 100;
            
            // Check if commission exists
            $sql = "SELECT id FROM komisi WHERE affiliate_id = ? AND santri_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ii", $affiliate['id'], $santri_id);
            $stmt->execute();
            
            if($stmt->get_result()->num_rows == 0) {
                // Insert commission
                $sql = "INSERT INTO komisi (affiliate_id, santri_id, jumlah_komisi, status) VALUES (?, ?, ?, 'pending')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iid", $affiliate['id'], $santri_id, $komisi);
                $stmt->execute();
                
                // Update affiliate balance
                $sql = "UPDATE affiliate SET total_komisi = total_komisi + ?, saldo_komisi = saldo_komisi + ?, jumlah_santri = jumlah_santri + 1 WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ddi", $komisi, $komisi, $affiliate['id']);
                $stmt->execute();
            }
        }
    }
}

// Get Statistics
function getStatistics($conn) {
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

$stats = getStatistics($conn);

// Get pending items for quick actions
$pending_santri_query = $conn->query("SELECT * FROM santri WHERE status_verifikasi = 'pending' ORDER BY created_at DESC LIMIT 5");
$pending_payments_query = $conn->query("SELECT p.*, s.nama_lengkap, s.kode_pendaftaran 
                                  FROM pembayaran p 
                                  JOIN santri s ON p.santri_id = s.id 
                                  WHERE p.status = 'pending' 
                                  ORDER BY p.created_at DESC LIMIT 5");
$recent_chats_query = $conn->query("SELECT c.*, s.nama_lengkap 
                              FROM chat c 
                              JOIN santri s ON c.santri_id = s.id 
                              WHERE c.is_read = 0 AND c.pengirim = 'santri' 
                              ORDER BY c.created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Panitia - SPMB Cendekia Muslim</title>
    
    <!-- CSS Libraries -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #2E7D32;
            --primary-dark: #1B5E20;
            --primary-light: #4CAF50;
            --secondary-color: #FFC107;
            --danger-color: #DC3545;
            --success-color: #28A745;
            --info-color: #17A2B8;
            --warning-color: #FFC107;
            --dark-color: #343A40;
            --light-color: #F8F9FA;
            --sidebar-width: 260px;
            --sidebar-collapsed-width: 70px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            overflow-x: hidden;
        }

        /* Scrollbar Styling */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Layout */
        .wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            transition: all 0.3s ease;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }

        .sidebar.collapsed {
            width: var(--sidebar-collapsed-width);
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            background: rgba(0,0,0,0.1);
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin-bottom: 10px;
            border: 3px solid var(--secondary-color);
            transition: all 0.3s;
        }

        .sidebar.collapsed .sidebar-header img {
            width: 40px;
            height: 40px;
        }

        .sidebar-header h3,
        .sidebar-header p {
            transition: opacity 0.3s;
            margin: 5px 0;
        }

        .sidebar.collapsed .sidebar-header h3,
        .sidebar.collapsed .sidebar-header p {
            display: none;
        }

        .sidebar-menu {
            padding: 10px 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            transition: all 0.3s;
            position: relative;
            border-left: 3px solid transparent;
        }

        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
            border-left-color: var(--secondary-color);
        }

        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
            border-left-color: var(--secondary-color);
        }

        .sidebar-menu a i {
            width: 20px;
            margin-right: 10px;
            font-size: 18px;
            text-align: center;
        }

        .sidebar-menu a span {
            flex: 1;
        }

        .sidebar.collapsed .sidebar-menu a {
            justify-content: center;
            padding: 15px;
        }

        .sidebar.collapsed .sidebar-menu a i {
            margin-right: 0;
        }

        .sidebar.collapsed .sidebar-menu a span,
        .sidebar.collapsed .badge-menu {
            display: none;
        }

        .badge-menu {
            background: var(--danger-color);
            color: white;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 11px;
            margin-left: auto;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: var(--sidebar-width);
            padding: 20px;
            transition: margin-left 0.3s ease;
            min-height: 100vh;
        }

        .main-content.expanded {
            margin-left: var(--sidebar-collapsed-width);
        }

        /* Header */
        .header {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .toggle-sidebar {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: var(--dark-color);
            transition: transform 0.3s;
        }

        .toggle-sidebar:hover {
            transform: scale(1.1);
        }

        .header-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--primary-color);
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification-dropdown {
            position: relative;
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
            font-size: 20px;
            color: var(--dark-color);
        }

        .notification-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
        }

        .notification-panel {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 10px;
            width: 350px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            z-index: 1000;
        }

        .notification-panel.show {
            display: block;
        }

        .notification-header {
            padding: 15px;
            border-bottom: 1px solid #e0e0e0;
            font-weight: 600;
        }

        .notification-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            transition: background 0.3s;
        }

        .notification-item:hover {
            background: #f8f9fa;
        }

        .notification-item.unread {
            background: #e8f5e9;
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
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary-color);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-right: 15px;
        }

        .stat-icon.blue { background: linear-gradient(135deg, #2196F3, #03A9F4); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #4CAF50, #8BC34A); color: white; }
        .stat-icon.orange { background: linear-gradient(135deg, #FF9800, #FFC107); color: white; }
        .stat-icon.red { background: linear-gradient(135deg, #F44336, #E91E63); color: white; }
        .stat-icon.purple { background: linear-gradient(135deg, #9C27B0, #BA68C8); color: white; }
        .stat-icon.cyan { background: linear-gradient(135deg, #00BCD4, #00ACC1); color: white; }

        .stat-details {
            flex: 1;
        }

        .stat-details h3 {
            font-size: 28px;
            margin-bottom: 5px;
            color: #333;
            font-weight: 700;
        }

        .stat-details p {
            color: #777;
            font-size: 14px;
            margin: 0;
        }

        .stat-trend {
            font-size: 12px;
            margin-top: 5px;
        }

        .stat-trend.up {
            color: var(--success-color);
        }

        .stat-trend.down {
            color: var(--danger-color);
        }

        /* Content Card */
        .content-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .card-header-custom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f2f5;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--primary-color);
            margin: 0;
        }

        .card-tools {
            display: flex;
            gap: 10px;
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }

        .table-custom {
            width: 100%;
            border-collapse: collapse;
        }

        .table-custom th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
            white-space: nowrap;
        }

        .table-custom td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }

        .table-custom tr:hover {
            background: #f8f9fa;
        }

        /* Buttons */
        .btn-custom {
            padding: 8px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 12px;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-light));
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #4CAF50, #66BB6A);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #F44336, #EF5350);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #FF9800, #FFA726);
            color: white;
        }

        .btn-info {
            background: linear-gradient(135deg, #03A9F4, #29B6F6);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #607D8B, #78909C);
            color: white;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        /* Badge */
        .badge-custom {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-primary { background: #cfe2ff; color: #084298; }

        /* Forms */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .form-control-custom {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.1);
        }

        /* Modal */
        .modal-custom {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }

        .modal-custom.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content-custom {
            background: white;
            padding: 0;
            width: 90%;
            max-width: 600px;
            border-radius: 10px;
            animation: slideUp 0.3s;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header-custom {
            padding: 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin: 0;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }

        .modal-body-custom {
            padding: 20px;
        }

        .modal-footer-custom {
            padding: 20px;
            border-top: 1px solid #dee2e6;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { transform: translateY(50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        /* Alert */
        .alert-custom {
            padding: 15px 20px;
            border-radius: 6px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.3s;
        }

        @keyframes slideDown {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        /* Tabs */
        .nav-tabs-custom {
            display: flex;
            gap: 5px;
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 20px;
        }

        .nav-tab {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
            color: #666;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .nav-tab:hover {
            color: var(--primary-color);
        }

        .nav-tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.5s;
        }

        .tab-content.active {
            display: block;
        }

        /* Charts Container */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        /* Loading Spinner */
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 20px auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Search Box */
        .search-box {
            position: relative;
            max-width: 300px;
        }

        .search-box input {
            width: 100%;
            padding: 10px 40px 10px 15px;
            border: 1px solid #dee2e6;
            border-radius: 25px;
            font-size: 14px;
        }

        .search-box button {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 5px 10px;
        }

        /* Responsive Adjustments */
        @media (max-width: 1200px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            }
            .charts-grid {
                grid-template-columns: 1fr; /* Stack charts on smaller desktops */
            }
        }

        @media (max-width: 992px) {
            .sidebar {
                width: var(--sidebar-collapsed-width); /* Collapse sidebar by default on tablets */
            }
            .sidebar.collapsed {
                width: var(--sidebar-collapsed-width);
            }
            .sidebar.mobile-show {
                width: var(--sidebar-width);
            }
            .main-content {
                margin-left: var(--sidebar-collapsed-width);
            }
            .main-content.expanded {
                margin-left: var(--sidebar-width); /* When expanded, push content */
            }
            .sidebar-header h3,
            .sidebar-header p,
            .sidebar-menu a span,
            .sidebar-menu .badge-menu {
                display: none;
            }
            .sidebar-menu a {
                justify-content: center;
                padding: 15px;
            }
            .sidebar-menu a i {
                margin-right: 0;
            }
            .header-left {
                flex-grow: 1; /* Allow header-left to take more space */
            }
            .header-title {
                font-size: 20px;
            }
            .header-right {
                gap: 10px;
            }
            .notification-panel {
                width: 300px;
            }
            .stat-card {
                flex-direction: column;
                text-align: center;
                padding: 15px;
            }
            .stat-card::before {
                height: 4px;
                width: 100%;
                top: 0;
                left: 0;
            }
            .stat-icon {
                margin-right: 0;
                margin-bottom: 10px;
            }
            .stat-details h3 {
                font-size: 24px;
            }
            .card-header-custom {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            .card-tools {
                width: 100%;
                justify-content: flex-start;
            }
            .btn-custom {
                width: auto; /* Allow buttons to size naturally */
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 0; /* Hide sidebar completely by default on mobile */
                left: -var(--sidebar-width); /* Position off-screen */
            }
            .sidebar.mobile-show {
                width: var(--sidebar-width);
                left: 0; /* Slide in */
            }
            .main-content {
                margin-left: 0; /* No margin when sidebar is hidden */
                padding: 15px;
            }
            .main-content.expanded {
                margin-left: 0; /* No margin even if sidebar is "expanded" (shown) */
            }
            .header {
                padding: 10px 15px;
                flex-direction: row; /* Keep header items in a row */
                justify-content: space-between;
                align-items: center;
            }
            .header-left {
                gap: 10px;
            }
            .header-title {
                font-size: 18px;
            }
            .toggle-sidebar {
                display: block; /* Ensure toggle button is visible */
            }
            .header-right {
                display: none; /* Hide some header elements on small screens */
            }
            .stats-grid {
                grid-template-columns: 1fr; /* Single column for stats */
            }
            .charts-grid {
                grid-template-columns: 1fr;
            }
            .modal-content-custom {
                width: 95%;
                margin: 10px auto;
            }
            .nav-tabs-custom {
                flex-wrap: wrap; /* Allow tabs to wrap */
            }
            .nav-tab {
                flex-grow: 1; /* Make tabs take equal width */
                text-align: center;
                padding: 8px 10px;
            }
            .row > .col-md-6 {
                width: 100%; /* Stack columns in forms */
            }
            .btn-custom {
                width: 100%; /* Full width buttons in quick actions */
                margin-bottom: 10px;
            }
        }

        @media (max-width: 576px) {
            .notification-panel {
                width: 90%; /* Adjust notification panel width */
                right: 5%;
            }
            .sidebar-header img {
                width: 50px;
                height: 50px;
            }
        }

        /* Overlay for mobile sidebar */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }
        .sidebar.mobile-show + .overlay {
            display: block;
        }

        /* General improvements */
        .wrapper {
            position: relative; /* Needed for overlay */
        }
        .sidebar {
            box-shadow: 3px 0 15px rgba(0,0,0,0.15); /* Stronger shadow for sidebar */
        }
        .main-content {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .header {
            position: sticky; /* Make header sticky */
            top: 0;
            z-index: 900;
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .content-card {
            flex-grow: 1; /* Allow content cards to grow */
        }
        .table-custom {
            min-width: 700px; /* Ensure tables don't get too squished */
        }
        .datatable-wrapper {
            overflow-x: auto; /* Ensure DataTables are scrollable */
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="overlay" id="sidebarOverlay"></div>
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="ypcm.png" alt="Logo" onerror="this.src='https://via.placeholder.com/60';">
                <h3><?php echo $panitia_info['nama_lengkap']; ?></h3>
                <p><?php echo $panitia_info['jabatan'] ?? 'Panitia SPMB'; ?></p>
            </div>
            <nav class="sidebar-menu">
                <a href="?page=dashboard" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="?page=verifikasi" class="<?php echo $current_page == 'verifikasi' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i>
                    <span>Verifikasi</span>
                    <?php if($stats['pending_santri'] > 0): ?>
                    <span class="badge-menu"><?php echo $stats['pending_santri']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="?page=santri" class="<?php echo $current_page == 'santri' ? 'active' : ''; ?>">
                    <i class="fas fa-user-graduate"></i>
                    <span>Data Santri</span>
                </a>
                <a href="?page=pembayaran" class="<?php echo $current_page == 'pembayaran' ? 'active' : ''; ?>">
                    <i class="fas fa-money-bill"></i>
                    <span>Pembayaran</span>
                    <?php if($stats['pending_pembayaran'] > 0): ?>
                    <span class="badge-menu"><?php echo $stats['pending_pembayaran']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="?page=affiliate" class="<?php echo $current_page == 'affiliate' ? 'active' : ''; ?>">
                    <i class="fas fa-handshake"></i>
                    <span>Affiliate</span>
                </a>
                <a href="?page=pengumuman" class="<?php echo $current_page == 'pengumuman' ? 'active' : ''; ?>">
                    <i class="fas fa-bullhorn"></i>
                    <span>Pengumuman</span>
                </a>
                <a href="?page=chat" class="<?php echo $current_page == 'chat' ? 'active' : ''; ?>">
                    <i class="fas fa-comments"></i>
                    <span>Chat</span>
                    <?php if($stats['unread_messages'] > 0): ?>
                    <span class="badge-menu"><?php echo $stats['unread_messages']; ?></span>
                    <?php endif; ?>
                </a>
                <a href="?page=laporan" class="<?php echo $current_page == 'laporan' ? 'active' : ''; ?>">
                    <i class="fas fa-file-pdf"></i>
                    <span>Laporan</span>
                </a>
                <a href="?page=brosur" class="<?php echo $current_page == 'brosur' ? 'active' : ''; ?>">
                    <i class="fas fa-file-image"></i>
                    <span>Brosur</span>
                </a>
                <a href="?page=pengaturan" class="<?php echo $current_page == 'pengaturan' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i>
                    <span>Pengaturan</span>
                </a>
                <a href="logout.php" onclick="return confirm('Yakin ingin logout?')">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content" id="mainContent">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="toggle-sidebar" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="header-title"><?php echo ucfirst($current_page); ?></h1>
                </div>
                <div class="header-right">
                    <div class="notification-dropdown">
                        <div class="notification-bell" onclick="toggleNotifications()">
                            <i class="fas fa-bell"></i>
                            <?php 
                            $total_notifications = $stats['pending_santri'] + $stats['pending_pembayaran'] + $stats['unread_messages'];
                            if($total_notifications > 0):
                            ?>
                            <span class="notification-count"><?php echo $total_notifications; ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="notification-panel" id="notificationPanel">
                            <div class="notification-header">Notifikasi</div>
                            <div class="notification-list">
                                <?php if($stats['pending_santri'] > 0): ?>
                                <div class="notification-item unread">
                                    <i class="fas fa-user-clock text-warning"></i>
                                    <strong><?php echo $stats['pending_santri']; ?> santri</strong> menunggu verifikasi
                                </div>
                                <?php endif; ?>
                                <?php if($stats['pending_pembayaran'] > 0): ?>
                                <div class="notification-item unread">
                                    <i class="fas fa-money-check text-info"></i>
                                    <strong><?php echo $stats['pending_pembayaran']; ?> pembayaran</strong> perlu diverifikasi
                                </div>
                                <?php endif; ?>
                                <?php if($stats['unread_messages'] > 0): ?>
                                <div class="notification-item unread">
                                    <i class="fas fa-envelope text-primary"></i>
                                    <strong><?php echo $stats['unread_messages']; ?> pesan</strong> belum dibaca
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <span class="d-none d-md-block"><?php echo date('d F Y'); ?></span>
                    <a href="logout.php" class="btn-custom btn-danger btn-sm d-none d-md-inline-flex">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </header>

            <!-- Show message if exists -->
            <?php if(isset($_SESSION['message'])): ?>
            <div class="alert-custom <?php echo $_SESSION['message']['success'] ? 'alert-success' : 'alert-danger'; ?>">
                <i class="fas <?php echo $_SESSION['message']['success'] ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
                <?php echo $_SESSION['message']['message']; ?>
            </div>
            <?php unset($_SESSION['message']); ?>
            <?php endif; ?>

            <!-- Page Content -->
            <?php
            // Page content based on current_page parameter
            switch($current_page) {
                case 'dashboard':
                    include_dashboard_content($conn, $stats, $pending_santri_query, $pending_payments_query, $recent_chats_query);
                    break;
                case 'verifikasi':
                    include_verifikasi_content($conn);
                    break;
                case 'santri':
                    include_santri_content($conn);
                    break;
                case 'pembayaran':
                    include_pembayaran_content($conn);
                    break;
                case 'affiliate':
                    include_affiliate_content($conn);
                    break;
                case 'pengumuman':
                    include_pengumuman_content($conn);
                    break;
                case 'chat':
                    include_chat_content($conn);
                    break;
                case 'laporan':
                    include_laporan_content($conn);
                    break;
                case 'brosur':
                    include_brosur_content($conn);
                    break;
                case 'pengaturan':
                    include_pengaturan_content($conn);
                    break;
                default:
                    include_dashboard_content($conn, $stats, $pending_santri_query, $pending_payments_query, $recent_chats_query);
            }
            ?>
        </main>
    </div>

    <!-- Modals akan ditambahkan di sini -->
    <!-- Modal Tambah Santri -->
    <div class="modal-custom" id="addSantriModal">
        <div class="modal-content-custom" style="max-width: 700px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Tambah Santri Baru</h5>
                <button class="modal-close" onclick="closeModal('addSantriModal')">&times;</button>
            </div>
            <div class="modal-body-custom">
                <form id="addSantriForm" method="POST" onsubmit="return submitForm('addSantriForm')">
                    <input type="hidden" name="action" value="add_santri">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Jenjang Pendidikan*</label>
                                <select name="jenjang" class="form-control-custom" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="TK">TK</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                    <option value="PKBM_A">PKBM Paket A</option>
                                    <option value="PKBM_B">PKBM Paket B</option>
                                    <option value="PKBM_C">PKBM Paket C</option>
                                    <option value="LPQ">LPQ</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Nama Lengkap*</label>
                                <input type="text" name="nama_lengkap" class="form-control-custom" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">NIK</label>
                                <input type="text" name="nik" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">NISN</label>
                                <input type="text" name="nisn" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="form-control-custom">
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">No. HP/WA*</label>
                                <input type="text" name="no_hp" class="form-control-custom" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" class="form-control-custom" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Nama Ayah</label>
                                <input type="text" name="nama_ayah" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Nama Ibu</label>
                                <input type="text" name="nama_ibu" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control-custom">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Kode Referral</label>
                        <input type="text" name="kode_referral" class="form-control-custom" placeholder="Kosongkan jika tidak ada">
                    </div>
                    
                    <div class="modal-footer-custom">
                        <button type="button" class="btn-custom btn-secondary" onclick="closeModal('addSantriModal')">Batal</button>
                        <button type="submit" class="btn-custom btn-primary">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Pengumuman -->
    <div class="modal-custom" id="addPengumumanModal">
        <div class="modal-content-custom" style="max-width: 700px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Buat Pengumuman Baru</h5>
                <button class="modal-close" onclick="closeModal('addPengumumanModal')">&times;</button>
            </div>
            <div class="modal-body-custom">
                <form id="addPengumumanForm" method="POST" onsubmit="return submitForm('addPengumumanForm')">
                    <input type="hidden" name="action" value="add_pengumuman">
                    
                    <div class="form-group">
                        <label class="form-label">Judul Pengumuman*</label>
                        <input type="text" name="judul" class="form-control-custom" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Isi Pengumuman*</label>
                        <textarea name="isi" class="form-control-custom" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Audiens*</label>
                        <select name="target" class="form-control-custom" required>
                            <option value="semua">Semua</option>
                            <option value="santri">Santri</option>
                            <option value="affiliate">Affiliate</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" class="form-control-custom" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control-custom">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    
                    <div class="modal-footer-custom">
                        <button type="button" class="btn-custom btn-secondary" onclick="closeModal('addPengumumanModal')">Batal</button>
                        <button type="submit" class="btn-custom btn-primary">
                            <i class="fas fa-save"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail Santri (for Verifikasi page and Santri page) -->
    <div class="modal-custom" id="detailSantriModal">
        <div class="modal-content-custom" style="max-width: 800px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Detail Data Santri</h5>
                <button class="modal-close" onclick="closeModal('detailSantriModal')">&times;</button>
            </div>
            <div class="modal-body-custom" id="santriDetailContent">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <!-- Modal Edit Santri -->
    <div class="modal-custom" id="editSantriModal">
        <div class="modal-content-custom" style="max-width: 700px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Edit Data Santri</h5>
                <button class="modal-close" onclick="closeModal('editSantriModal')">&times;</button>
            </div>
            <div class="modal-body-custom">
                <form id="editSantriForm" method="POST" onsubmit="return submitForm('editSantriForm')">
                    <input type="hidden" name="action" value="update_santri">
                    <input type="hidden" name="santri_id" id="editSantriId">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Jenjang Pendidikan*</label>
                                <select name="jenjang" id="editJenjang" class="form-control-custom" required>
                                    <option value="">-- Pilih --</option>
                                    <option value="TK">TK</option>
                                    <option value="SD">SD</option>
                                    <option value="SMP">SMP</option>
                                    <option value="PKBM_A">PKBM Paket A</option>
                                    <option value="PKBM_B">PKBM Paket B</option>
                                    <option value="PKBM_C">PKBM Paket C</option>
                                    <option value="LPQ">LPQ</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Nama Lengkap*</label>
                                <input type="text" name="nama_lengkap" id="editNamaLengkap" class="form-control-custom" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">NIK</label>
                                <input type="text" name="nik" id="editNik" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">NISN</label>
                                <input type="text" name="nisn" id="editNisn" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" id="editTempatLahir" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" id="editTanggalLahir" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Jenis Kelamin</label>
                                <select name="jenis_kelamin" id="editJenisKelamin" class="form-control-custom">
                                    <option value="L">Laki-laki</option>
                                    <option value="P">Perempuan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">No. HP/WA*</label>
                                <input type="text" name="no_hp" id="editNoHp" class="form-control-custom" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Alamat</label>
                        <textarea name="alamat" id="editAlamat" class="form-control-custom" rows="2"></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Kelurahan</label>
                                <input type="text" name="kelurahan" id="editKelurahan" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Kecamatan</label>
                                <input type="text" name="kecamatan" id="editKecamatan" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Kabupaten</label>
                                <input type="text" name="kabupaten" id="editKabupaten" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Provinsi</label>
                                <input type="text" name="provinsi" id="editProvinsi" class="form-control-custom">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Nama Ayah</label>
                                <input type="text" name="nama_ayah" id="editNamaAyah" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Nama Ibu</label>
                                <input type="text" name="nama_ibu" id="editNamaIbu" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editEmail" class="form-control-custom">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Kode Referral</label>
                        <input type="text" name="kode_referral" id="editKodeReferral" class="form-control-custom" placeholder="Kosongkan jika tidak ada">
                    </div>
                    
                    <div class="modal-footer-custom">
                        <button type="button" class="btn-custom btn-secondary" onclick="closeModal('editSantriModal')">Batal</button>
                        <button type="submit" class="btn-custom btn-primary">
                            <i class="fas fa-save"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Pengumuman -->
    <div class="modal-custom" id="editPengumumanModal">
        <div class="modal-content-custom" style="max-width: 700px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Edit Pengumuman</h5>
                <button class="modal-close" onclick="closeModal('editPengumumanModal')">&times;</button>
            </div>
            <div class="modal-body-custom">
                <form id="editPengumumanForm" method="POST" onsubmit="return submitForm('editPengumumanForm')">
                    <input type="hidden" name="action" value="update_pengumuman">
                    <input type="hidden" name="pengumuman_id" id="editPengumumanId">
                    
                    <div class="form-group">
                        <label class="form-label">Judul Pengumuman*</label>
                        <input type="text" name="judul" id="editJudul" class="form-control-custom" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Isi Pengumuman*</label>
                        <textarea name="isi" id="editIsi" class="form-control-custom" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Audiens*</label>
                        <select name="target" id="editTarget" class="form-control-custom" required>
                            <option value="semua">Semua</option>
                            <option value="santri">Santri</option>
                            <option value="affiliate">Affiliate</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" id="editTanggalMulai" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" id="editTanggalSelesai" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="editStatus" class="form-control-custom">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    
                    <div class="modal-footer-custom">
                        <button type="button" class="btn-custom btn-secondary" onclick="closeModal('editPengumumanModal')">Batal</button>
                        <button type="submit" class="btn-custom btn-primary">
                            <i class="fas fa-save"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Detail Affiliate -->
    <div class="modal-custom" id="detailAffiliateModal">
        <div class="modal-content-custom" style="max-width: 800px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Detail Affiliate</h5>
                <button class="modal-close" onclick="closeModal('detailAffiliateModal')">&times;</button>
            </div>
            <div class="modal-body-custom" id="affiliateDetailContent">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <!-- Modal Upload Brosur -->
    <div class="modal-custom" id="uploadBrosurModal">
        <div class="modal-content-custom" style="max-width: 600px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Upload Brosur Baru</h5>
                <button class="modal-close" onclick="closeModal('uploadBrosurModal')">&times;</button>
            </div>
            <div class="modal-body-custom">
                <form id="uploadBrosurForm" method="POST" enctype="multipart/form-data" onsubmit="return submitForm('uploadBrosurForm')">
                    <input type="hidden" name="action" value="upload_brosur">
                    
                    <div class="form-group">
                        <label class="form-label">Judul Brosur*</label>
                        <input type="text" name="judul" class="form-control-custom" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control-custom" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">File Brosur (PDF/Gambar)*</label>
                        <input type="file" name="file" class="form-control-custom" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    
                    <div class="modal-footer-custom">
                        <button type="button" class="btn-custom btn-secondary" onclick="closeModal('uploadBrosurModal')">Batal</button>
                        <button type="submit" class="btn-custom btn-primary">
                            <i class="fas fa-upload"></i> Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- JavaScript Libraries -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <script>
        let santriDataTable; // Declare DataTable variable globally

        // Toggle Sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const sidebarOverlay = document.getElementById('sidebarOverlay');

            // Check if it's a mobile view (based on CSS media query breakpoint)
            const isMobile = window.matchMedia("(max-width: 768px)").matches;

            if (isMobile) {
                sidebar.classList.toggle('mobile-show');
                sidebarOverlay.classList.toggle('show'); // Toggle overlay visibility
                document.body.style.overflow = sidebar.classList.contains('mobile-show') ? 'hidden' : 'auto';
            } else {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
                // Save state to localStorage only for desktop view
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            }
        }

        // Restore sidebar state on desktop, handle mobile initial state
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const isMobile = window.matchMedia("(max-width: 768px)").matches;

            if (!isMobile) {
                const sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
                if (sidebarCollapsed) {
                    sidebar.classList.add('collapsed');
                    mainContent.classList.add('expanded');
                }
            } else {
                // On mobile, ensure sidebar is hidden by default
                sidebar.classList.remove('collapsed');
                mainContent.classList.remove('expanded');
                sidebar.classList.remove('mobile-show'); // Ensure it's hidden
                document.getElementById('sidebarOverlay').classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        });

        // Toggle Notifications
        function toggleNotifications() {
            const panel = document.getElementById('notificationPanel');
            panel.classList.toggle('show');
        }

        // Close notification panel when clicking outside
        document.addEventListener('click', function(e) {
            const notifDropdown = document.querySelector('.notification-dropdown');
            const notificationPanel = document.getElementById('notificationPanel');
            if (notifDropdown && !notifDropdown.contains(e.target) && notificationPanel.classList.contains('show')) {
                notificationPanel.classList.remove('show');
            }
        });

        // Close mobile sidebar when clicking outside (on overlay)
        document.getElementById('sidebarOverlay').addEventListener('click', function() {
            toggleSidebar();
        });

        // Initialize DataTables
        $(document).ready(function() {
            // Initialize DataTables for santri_content
            if ($('.datatable').length) {
                santriDataTable = $('.datatable').DataTable({
                    "language": {
                        "url": "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                    },
                    "pageLength": 10,
                    "responsive": true
                });
            }

            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap-5'
            });
        });

        // Tab Navigation
        function switchTab(tabId, filterValue = null) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.nav-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabId).classList.add('active');
            
            // Add active class to selected tab
            event.target.classList.add('active');

            // For payment tabs, filter DataTable
            if (tabId.includes('-payments') && santriDataTable) { // Assuming santriDataTable is the payment table
                if (filterValue === 'all') {
                    santriDataTable.column(8).search('').draw(); // Clear filter on 'all' tab
                } else {
                    santriDataTable.column(8).search(filterValue).draw(); // Filter by status column (index 8)
                }
            }
        }

        // Modal Functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal-custom')) {
                event.target.classList.remove('show');
                document.body.style.overflow = 'auto';
            }
        }

        // AJAX Form Submit
        function submitForm(formId) {
            const form = document.getElementById(formId);
            const formData = new FormData(form);
            
            $.ajax({
                url: 'dashboard-panitia.php', // Always post to dashboard-panitia.php for actions
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: response.message,
                            timer: 2000
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal!',
                            text: response.message
                        });
                    }
                },
                error: function(xhr, status, error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: 'Terjadi kesalahan sistem: ' + error
                    });
                }
            });
            
            return false;
        }

        // Delete Confirmation
        function confirmDelete(id, type) {
            Swal.fire({
                title: 'Yakin ingin menghapus?',
                text: "Data yang dihapus tidak dapat dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit delete request
                    $.post('dashboard-panitia.php', { // Always post to dashboard-panitia.php for actions
                        action: 'delete_' + type,
                        id: id
                    }, function(response) {
                        if (response.success) {
                            Swal.fire('Terhapus!', response.message, 'success').then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire('Error!', response.message, 'error');
                        }
                    }).fail(function(xhr, status, error) {
                        Swal.fire('Error!', 'Terjadi kesalahan sistem: ' + error, 'error');
                    });
                }
            });
        }

        // Auto-refresh for real-time updates
        setInterval(function() {
            // Update notification count
            $.get('api-panitia.php?action=get_notifications', function(data) {
                if(data.success) {
                    updateNotifications(data.notifications);
                }
            });
        }, 30000); // Every 30 seconds

        function updateNotifications(notifications) {
            let total = 0;
            let notificationListHtml = '';

            notifications.forEach(notif => {
                total += parseInt(notif.count || 0);
                notificationListHtml += `
                    <div class="notification-item unread">
                        <i class="fas ${notif.icon} text-${notif.type === 'warning' ? 'warning' : (notif.type === 'info' ? 'info' : (notif.type === 'message' ? 'primary' : 'danger'))}"></i>
                        <strong>${notif.count} ${notif.title}</strong> ${notif.message}
                    </div>
                `;
            });
            
            if(total > 0) {
                $('.notification-count').text(total).show();
            } else {
                $('.notification-count').hide();
            }
            $('#notificationPanel .notification-list').html(notificationListHtml);
        }
    </script>
</body>
</html>

<?php
// Page Include Functions
function include_dashboard_content($conn, $stats, $pending_santri_query, $pending_payments_query, $recent_chats_query) {
    // Get trend data for charts
    $trend_data = [];
    $trend_labels = [];
    for($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $trend_labels[] = date('d/m', strtotime("-$i days"));
        $sql = "SELECT COUNT(*) as total FROM santri WHERE DATE(created_at) = '$date'";
        $result = $conn->query($sql);
        $trend_data[] = $result->fetch_assoc()['total'];
    }
    
    // Get recent activities
    $recent_activities = $conn->query("
        SELECT 'pendaftaran' as type, nama_lengkap as detail, created_at 
        FROM santri 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    ?>
    
    <!-- Dashboard Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo number_format($stats['total_santri']); ?></h3>
                <p>Total Pendaftar</p>
                <div class="stat-trend up">
                    <i class="fas fa-arrow-up"></i> +<?php echo $stats['today_santri']; ?> hari ini
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo number_format($stats['verified_santri']); ?></h3>
                <p>Terverifikasi</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo number_format($stats['pending_santri']); ?></h3>
                <p>Menunggu Verifikasi</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fas fa-money-bill"></i>
            </div>
            <div class="stat-details">
                <h3>Rp <?php echo number_format($stats['total_pembayaran'], 0, ',', '.'); ?></h3>
                <p>Total Pembayaran</p>
                <div class="stat-trend up">
                    <i class="fas fa-arrow-up"></i> Rp <?php echo number_format($stats['today_payment'], 0, ',', '.'); ?> hari ini
                </div>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-handshake"></i>
            </div>
            <div class="stat-details">
                <h3><?php echo number_format($stats['total_affiliate']); ?></h3>
                <p>Total Affiliate</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon cyan">
                <i class="fas fa-coins"></i>
            </div>
            <div class="stat-details">
                <h3>Rp <?php echo number_format($stats['total_komisi'], 0, ',', '.'); ?></h3>
                <p>Total Komisi</p>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="charts-grid">
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-title">Statistik Pendaftar per Jenjang</h3>
            </div>
            <canvas id="jenjangChart" width="400" height="200"></canvas>
        </div>
        
        <div class="content-card">
            <div class="card-header-custom">
                <h3 class="card-title">Trend Pendaftaran (7 Hari)</h3>
            </div>
            <canvas id="trendChart" width="400" height="200"></canvas>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Quick Actions</h3>
        </div>
        <div class="row">
            <div class="col-12 col-md-3">
                <button class="btn btn-primary w-100 mb-2" onclick="openModal('addSantriModal')">
                    <i class="fas fa-user-plus"></i> Tambah Santri
                </button>
            </div>
            <div class="col-12 col-md-3">
                <button class="btn btn-success w-100 mb-2" onclick="openModal('addPengumumanModal')">
                    <i class="fas fa-bullhorn"></i> Buat Pengumuman
                </button>
            </div>
            <div class="col-12 col-md-3">
                <a href="export-laporan.php?type=santri&format=excel" class="btn btn-info w-100 mb-2">
                    <i class="fas fa-file-excel"></i> Export Data
                </a>
            </div>
            <div class="col-12 col-md-3">
                <button class="btn btn-warning w-100 mb-2" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Laporan
                </button>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Aktivitas Terbaru</h3>
            <a href="?page=santri" class="btn-custom btn-primary btn-sm">Lihat Semua</a>
        </div>
        <div class="table-responsive datatable-wrapper">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktivitas</th>
                        <th>Detail</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($activity = $recent_activities->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('d/m H:i', strtotime($activity['created_at'])); ?></td>
                        <td>
                            <span class="badge-custom badge-info">
                                <?php echo ucfirst($activity['type']); ?>
                            </span>
                        </td>
                        <td><?php echo $activity['detail']; ?></td>
                        <td><span class="badge-custom badge-success">New</span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    // Chart untuk Statistik Jenjang
    const jenjangCtx = document.getElementById('jenjangChart').getContext('2d');
    new Chart(jenjangCtx, {
        type: 'doughnut',
        data: {
            labels: ['TK', 'SD', 'SMP', 'PKBM A', 'PKBM B', 'PKBM C', 'LPQ'],
            datasets: [{
                data: [
                    <?php echo $stats['by_jenjang']['TK'] ?? 0; ?>,
                    <?php echo $stats['by_jenjang']['SD'] ?? 0; ?>,
                    <?php echo $stats['by_jenjang']['SMP'] ?? 0; ?>,
                    <?php echo $stats['by_jenjang']['PKBM_A'] ?? 0; ?>,
                    <?php echo $stats['by_jenjang']['PKBM_B'] ?? 0; ?>,
                    <?php echo $stats['by_jenjang']['PKBM_C'] ?? 0; ?>,
                    <?php echo $stats['by_jenjang']['LPQ'] ?? 0; ?>
                ],
                backgroundColor: [
                    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', 
                    '#9966FF', '#FF9F40', '#FF6384'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });

    // Chart untuk Trend Pendaftaran
    const trendCtx = document.getElementById('trendChart').getContext('2d');
    new Chart(trendCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($trend_labels); ?>,
            datasets: [{
                label: 'Pendaftar',
                data: <?php echo json_encode($trend_data); ?>,
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.2)',
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false
        }
    });
    </script>
    <?php
}

function include_verifikasi_content($conn) {
    $pending_santri = $conn->query("SELECT * FROM santri WHERE status_verifikasi = 'pending' ORDER BY created_at DESC");
    ?>
    
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Verifikasi Data Santri</h3>
            <span class="badge-custom badge-warning">
                <?php echo $pending_santri->num_rows; ?> Pending
            </span>
        </div>
        
        <?php if ($pending_santri->num_rows > 0): ?>
        <div class="table-responsive datatable-wrapper">
            <table class="table-custom datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Jenjang</th>
                        <th>Tanggal Daftar</th>
                        <th>Dokumen</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while($row = $pending_santri->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['kode_pendaftaran']; ?></td>
                        <td><?php echo $row['nama_lengkap']; ?></td>
                        <td>
                            <span class="badge-custom badge-info"><?php echo $row['jenjang']; ?></span>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <button class="btn-custom btn-info btn-sm" onclick="viewSantriDetail(<?php echo $row['id']; ?>)">
                                <i class="fas fa-eye"></i> Detail
                            </button>
                        </td>
                        <td>
                            <button class="btn-custom btn-success btn-sm" onclick="verifySantri(<?php echo $row['id']; ?>, 'verified')">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn-custom btn-danger btn-sm" onclick="verifySantri(<?php echo $row['id']; ?>, 'rejected')">
                                <i class="fas fa-times"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
            <p>Tidak ada data santri yang perlu diverifikasi</p>
        </div>
        <?php endif; ?>
    </div>

    <script>
    function viewSantriDetail(id) {
        $.get('api-panitia.php?action=get_santri_detail&id=' + id, function(data) {
            if(data.success) {
                let content = generateSantriDetailHTML(data.data);
                $('#santriDetailContent').html(content);
                openModal('detailSantriModal');
            } else {
                Swal.fire('Error!', data.message, 'error');
            }
        }).fail(function() {
            Swal.fire('Error!', 'Terjadi kesalahan saat mengambil data santri.', 'error');
        });
    }

    function generateSantriDetailHTML(santri) {
        let docListHtml = '';
        if (santri.documents && santri.documents.length > 0) {
            docListHtml = '<ul class="list-group">';
            santri.documents.forEach(doc => {
                docListHtml += `<li class="list-group-item d-flex justify-content-between align-items-center">
                                    ${doc.label}
                                    <a href="${doc.url}" target="_blank" class="btn btn-sm btn-primary">Lihat <i class="fas fa-external-link-alt"></i></a>
                                </li>`;
            });
            docListHtml += '</ul>';
        } else {
            docListHtml = '<p>Tidak ada dokumen terunggah.</p>';
        }

        return `
            <div class="row">
                <div class="col-md-6">
                    <h6>Data Pribadi</h6>
                    <table class="table table-sm">
                        <tr><td>Nama:</td><td>${santri.nama_lengkap}</td></tr>
                        <tr><td>NIK:</td><td>${santri.nik || '-'}</td></tr>
                        <tr><td>NISN:</td><td>${santri.nisn || '-'}</td></tr>
                        <tr><td>TTL:</td><td>${santri.tempat_lahir}, ${santri.tanggal_lahir || '-'}</td></tr>
                        <tr><td>Jenis Kelamin:</td><td>${santri.jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan'}</td></tr>
                        <tr><td>Alamat:</td><td>${santri.alamat || '-'}</td></tr>
                        <tr><td>Kelurahan:</td><td>${santri.kelurahan || '-'}</td></tr>
                        <tr><td>Kecamatan:</td><td>${santri.kecamatan || '-'}</td></tr>
                        <tr><td>Kabupaten:</td><td>${santri.kabupaten || '-'}</td></tr>
                        <tr><td>Provinsi:</td><td>${santri.provinsi || '-'}</td></tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h6>Data Orang Tua</h6>
                    <table class="table table-sm">
                        <tr><td>Nama Ayah:</td><td>${santri.nama_ayah || '-'}</td></tr>
                        <tr><td>Nama Ibu:</td><td>${santri.nama_ibu || '-'}</td></tr>
                        <tr><td>No. HP:</td><td>${santri.no_hp || '-'}</td></tr>
                        <tr><td>Email:</td><td>${santri.email || '-'}</td></tr>
                        <tr><td>Kode Referral:</td><td>${santri.kode_referral || '-'}</td></tr>
                    </table>
                    <h6 class="mt-3">Dokumen</h6>
                    <div id="documentList">${docListHtml}</div>
                </div>
            </div>
        `;
    }

    function verifySantri(id, status) {
        let title = status == 'verified' ? 'Verifikasi Santri' : 'Tolak Verifikasi';
        let text = status == 'verified' ? 'Yakin ingin memverifikasi santri ini?' : 'Berikan alasan penolakan:';
        
        Swal.fire({
            title: title,
            text: text,
            input: status == 'rejected' ? 'textarea' : null,
            inputPlaceholder: status == 'rejected' ? 'Masukkan alasan penolakan...' : null,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('dashboard-panitia.php', { // Post to dashboard-panitia.php
                    action: 'verify_santri',
                    santri_id: id,
                    status: status,
                    catatan: result.value || ''
                }, function(response) {
                    if(response.success) {
                        Swal.fire('Berhasil!', response.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                }).fail(function(xhr, status, error) {
                    Swal.fire('Error!', 'Terjadi kesalahan sistem saat verifikasi: ' + error, 'error');
                });
            }
        });
    }
    </script>
    <?php
}

function include_santri_content($conn) {
    $santri_list = $conn->query("SELECT * FROM santri ORDER BY created_at DESC");
    ?>
    
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Data Santri</h3>
            <div class="card-tools">
                <button class="btn-custom btn-primary btn-sm" onclick="openModal('addSantriModal')">
                    <i class="fas fa-plus"></i> Tambah
                </button>
                <button class="btn-custom btn-success btn-sm" onclick="exportData('santri')">
                    <i class="fas fa-file-excel"></i> Export
                </button>
            </div>
        </div>
        
        <div class="table-responsive datatable-wrapper">
            <table class="table-custom datatable" id="santriTable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Jenjang</th>
                        <th>L/P</th>
                        <th>No. HP</th>
                        <th>Status</th>
                        <th>Pembayaran</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while($row = $santri_list->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['kode_pendaftaran']; ?></td>
                        <td><?php echo $row['nama_lengkap']; ?></td>
                        <td><span class="badge-custom badge-info"><?php echo $row['jenjang']; ?></span></td>
                        <td><?php echo $row['jenis_kelamin'] ?? '-'; ?></td>
                        <td><?php echo $row['no_hp']; ?></td>
                        <td>
                            <?php if($row['status_verifikasi'] == 'verified'): ?>
                                <span class="badge-custom badge-success">Verified</span>
                            <?php elseif($row['status_verifikasi'] == 'pending'): ?>
                                <span class="badge-custom badge-warning">Pending</span>
                            <?php else: ?>
                                <span class="badge-custom badge-danger">Rejected</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['status_pembayaran_daftar'] == 'lunas'): ?>
                                <span class="badge-custom badge-success">Lunas</span>
                            <?php else: ?>
                                <span class="badge-custom badge-warning">Belum</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn-custom btn-info btn-sm" onclick="viewSantri(<?php echo $row['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn-custom btn-warning btn-sm" onclick="editSantri(<?php echo $row['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-custom btn-danger btn-sm" onclick="confirmDelete(<?php echo $row['id']; ?>, 'santri')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function viewSantri(id) {
        $.get('api-panitia.php?action=get_santri_detail&id=' + id, function(data) {
            if(data.success) {
                let content = generateSantriDetailHTML(data.data); // Re-use function from verifikasi_content
                $('#santriDetailContent').html(content);
                openModal('detailSantriModal');
            } else {
                Swal.fire('Error!', data.message, 'error');
            }
        }).fail(function() {
            Swal.fire('Error!', 'Terjadi kesalahan saat mengambil data santri.', 'error');
        });
    }

    function editSantri(id) {
        $.get('api-panitia.php?action=get_santri_detail&id=' + id, function(data) {
            if(data.success) {
                const santri = data.data;
                $('#editSantriId').val(santri.id);
                $('#editJenjang').val(santri.jenjang);
                $('#editNamaLengkap').val(santri.nama_lengkap);
                $('#editNik').val(santri.nik);
                $('#editNisn').val(santri.nisn);
                $('#editTempatLahir').val(santri.tempat_lahir);
                $('#editTanggalLahir').val(santri.tanggal_lahir);
                $('#editJenisKelamin').val(santri.jenis_kelamin);
                $('#editAlamat').val(santri.alamat);
                $('#editKelurahan').val(santri.kelurahan);
                $('#editKecamatan').val(santri.kecamatan);
                $('#editKabupaten').val(santri.kabupaten);
                $('#editProvinsi').val(santri.provinsi);
                $('#editNamaAyah').val(santri.nama_ayah);
                $('#editNamaIbu').val(santri.nama_ibu);
                $('#editNoHp').val(santri.no_hp);
                $('#editEmail').val(santri.email);
                $('#editKodeReferral').val(santri.kode_referral);
                openModal('editSantriModal');
            } else {
                Swal.fire('Error!', data.message, 'error');
            }
        }).fail(function() {
            Swal.fire('Error!', 'Terjadi kesalahan saat mengambil data santri untuk diedit.', 'error');
        });
    }

    function exportData(type) {
        window.location.href = 'export-laporan.php?type=' + type + '&format=excel';
    }
    </script>
    <?php
}

function include_pembayaran_content($conn) {
    $payments_query = $conn->query("
        SELECT p.*, s.nama_lengkap, s.kode_pendaftaran, s.jenjang 
        FROM pembayaran p 
        JOIN santri s ON p.santri_id = s.id 
        ORDER BY p.created_at DESC
    ");
    $payments_data = [];
    while($row = $payments_query->fetch_assoc()) {
        $payments_data[] = $row;
    }

    $pending_count = 0;
    $verified_count = 0;
    foreach ($payments_data as $payment) {
        if ($payment['status'] == 'pending') {
            $pending_count++;
        } elseif ($payment['status'] == 'verified') {
            $verified_count++;
        }
    }
    ?>
    
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Data Pembayaran</h3>
            <div class="card-tools">
                <button class="btn-custom btn-success btn-sm" onclick="exportData('pembayaran')">
                    <i class="fas fa-file-excel"></i> Export
                </button>
            </div>
        </div>
        
        <div class="nav-tabs-custom">
            <button class="nav-tab active" onclick="filterPaymentTable('all', this)">
                Semua <span class="badge bg-secondary"><?php echo count($payments_data); ?></span>
            </button>
            <button class="nav-tab" onclick="filterPaymentTable('pending', this)">
                Pending <span class="badge bg-warning"><?php echo $pending_count; ?></span>
            </button>
            <button class="nav-tab" onclick="filterPaymentTable('verified', this)">
                Verified <span class="badge bg-success"><?php echo $verified_count; ?></span>
            </button>
        </div>
        
        <div id="all-payments" class="tab-content active">
            <div class="table-responsive datatable-wrapper">
                <table class="table-custom datatable" id="paymentTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Kode Santri</th>
                            <th>Nama</th>
                            <th>Jenjang</th>
                            <th>Jenis</th>
                            <th>Jumlah</th>
                            <th>Metode</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no = 1;
                        foreach($payments_data as $row): 
                        ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                            <td><?php echo $row['kode_pendaftaran']; ?></td>
                            <td><?php echo $row['nama_lengkap']; ?></td>
                            <td><span class="badge-custom badge-info"><?php echo $row['jenjang']; ?></span></td>
                            <td>
                                <?php if($row['jenis_pembayaran'] == 'pendaftaran'): ?>
                                    <span class="badge-custom badge-primary">Pendaftaran</span>
                                <?php else: ?>
                                    <span class="badge-custom badge-warning">Daftar Ulang</span>
                                <?php endif; ?>
                            </td>
                            <td>Rp <?php echo number_format($row['jumlah'], 0, ',', '.'); ?></td>
                            <td><?php echo ucfirst($row['metode_pembayaran']); ?></td>
                            <td>
                                <?php if($row['status'] == 'verified'): ?>
                                    <span class="badge-custom badge-success">Verified</span>
                                <?php elseif($row['status'] == 'pending'): ?>
                                    <span class="badge-custom badge-warning">Pending</span>
                                <?php else: ?>
                                    <span class="badge-custom badge-danger">Rejected</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($row['bukti_pembayaran']): ?>
                                <button class="btn-custom btn-info btn-sm" onclick="viewPaymentProof('<?php echo $row['bukti_pembayaran']; ?>')">
                                    <i class="fas fa-image"></i>
                                </button>
                                <?php endif; ?>
                                <?php if($row['status'] == 'pending'): ?>
                                <button class="btn-custom btn-success btn-sm" onclick="verifyPayment(<?php echo $row['id']; ?>)">
                                    <i class="fas fa-check"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
    let paymentDataTable; // Declare paymentDataTable globally

    $(document).ready(function() {
        // Initialize DataTables for paymentTable
        if ($('#paymentTable').length) {
            paymentDataTable = $('#paymentTable').DataTable({
                "language": {
                    "url": "//cdn.datatables.net/plug-ins/1.11.5/i18n/id.json"
                },
                "pageLength": 10,
                "responsive": true
            });
        }
    });

    function filterPaymentTable(status, element) {
        // Remove active class from all tabs
        document.querySelectorAll('.nav-tab').forEach(tab => {
            tab.classList.remove('active');
        });
        // Add active class to the clicked tab
        element.classList.add('active');

        if (paymentDataTable) {
            if (status === 'all') {
                paymentDataTable.column(8).search('').draw(); // Clear filter on 'all' tab
            } else {
                paymentDataTable.column(8).search(status, true, false).draw(); // Filter by status column (index 8)
            }
        }
    }

    function verifyPayment(id) {
        Swal.fire({
            title: 'Verifikasi Pembayaran',
            html: `
                <select id="paymentStatus" class="swal2-select form-control-custom mb-2">
                    <option value="verified">Verifikasi</option>
                    <option value="rejected">Tolak</option>
                </select>
                <textarea id="paymentNotes" class="swal2-textarea form-control-custom" placeholder="Catatan (opsional)"></textarea>
            `,
            showCancelButton: true,
            confirmButtonText: 'Proses',
            preConfirm: () => {
                return {
                    status: document.getElementById('paymentStatus').value,
                    notes: document.getElementById('paymentNotes').value
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('dashboard-panitia.php', { // Post to dashboard-panitia.php
                    action: 'verify_payment',
                    payment_id: id,
                    status: result.value.status,
                    notes: result.value.notes
                }, function(response) {
                    if(response.success) {
                        Swal.fire('Berhasil!', response.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                }).fail(function(xhr, status, error) {
                    Swal.fire('Error!', 'Terjadi kesalahan sistem saat verifikasi pembayaran: ' + error, 'error');
                });
            }
        });
    }

    function viewPaymentProof(file) {
        window.open('uploads/pembayaran/' + file, '_blank');
    }
    </script>
    <?php
}

function include_affiliate_content($conn) {
    // Fetch affiliate data
    $affiliate_list = $conn->query("SELECT * FROM affiliate ORDER BY created_at DESC");
    ?>
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Manajemen Affiliate</h3>
            <div class="card-tools">
                <button class="btn-custom btn-success btn-sm" onclick="exportData('affiliate')">
                    <i class="fas fa-file-excel"></i> Export
                </button>
            </div>
        </div>
        
        <div class="table-responsive datatable-wrapper">
            <table class="table-custom datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama</th>
                        <th>Kode Referral</th>
                        <th>No. HP</th>
                        <th>Total Komisi</th>
                        <th>Saldo Komisi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while($row = $affiliate_list->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['nama_lengkap']; ?></td>
                        <td><?php echo $row['kode_referral']; ?></td>
                        <td><?php echo $row['no_hp']; ?></td>
                        <td>Rp <?php echo number_format($row['total_komisi'], 0, ',', '.'); ?></td>
                        <td>Rp <?php echo number_format($row['saldo_komisi'], 0, ',', '.'); ?></td>
                        <td>
                            <?php if($row['status'] == 'aktif'): ?>
                                <span class="badge-custom badge-success">Aktif</span>
                            <?php elseif($row['status'] == 'pending'): ?>
                                <span class="badge-custom badge-warning">Pending</span>
                            <?php else: ?>
                                <span class="badge-custom badge-danger">Ditolak</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button class="btn-custom btn-info btn-sm" onclick="viewAffiliate(<?php echo $row['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <?php if($row['status'] == 'pending'): ?>
                            <button class="btn-custom btn-success btn-sm" onclick="approveAffiliate(<?php echo $row['id']; ?>, 'aktif')">
                                <i class="fas fa-check"></i>
                            </button>
                            <button class="btn-custom btn-danger btn-sm" onclick="approveAffiliate(<?php echo $row['id']; ?>, 'ditolak')">
                                <i class="fas fa-times"></i>
                            </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Detail Affiliate -->
    <div class="modal-custom" id="detailAffiliateModal">
        <div class="modal-content-custom" style="max-width: 800px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Detail Affiliate</h5>
                <button class="modal-close" onclick="closeModal('detailAffiliateModal')">&times;</button>
            </div>
            <div class="modal-body-custom" id="affiliateDetailContent">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <script>
    function viewAffiliate(id) {
        $.get('api-panitia.php?action=get_affiliate_detail&id=' + id, function(data) {
            if(data.success) {
                let affiliate = data.data;
                let referralsHtml = '<ul class="list-group">';
                if (affiliate.referrals && affiliate.referrals.length > 0) {
                    affiliate.referrals.forEach(ref => {
                        referralsHtml += `<li class="list-group-item">${ref.nama_lengkap} (${ref.kode_pendaftaran}) - Pembayaran: ${ref.status_pembayaran_daftar || 'Belum'}</li>`;
                    });
                } else {
                    referralsHtml += '<li class="list-group-item">Belum ada santri yang direferensikan.</li>';
                }
                referralsHtml += '</ul>';

                let commissionsHtml = '<ul class="list-group">';
                if (affiliate.commissions && affiliate.commissions.length > 0) {
                    affiliate.commissions.forEach(comm => {
                        commissionsHtml += `<li class="list-group-item">Rp ${comm.jumlah_komisi.toLocaleString('id-ID')} - Santri: ${comm.santri_name} (${comm.kode_pendaftaran}) - Status: ${comm.status}</li>`;
                    });
                } else {
                    commissionsHtml += '<li class="list-group-item">Belum ada komisi.</li>';
                }
                commissionsHtml += '</ul>';

                let withdrawalsHtml = '<ul class="list-group">';
                if (affiliate.withdrawals && affiliate.withdrawals.length > 0) {
                    affiliate.withdrawals.forEach(wd => {
                        withdrawalsHtml += `<li class="list-group-item">Rp ${wd.jumlah.toLocaleString('id-ID')} - Status: ${wd.status} - Tanggal: ${new Date(wd.created_at).toLocaleDateString('id-ID')}</li>`;
                    });
                } else {
                    withdrawalsHtml += '<li class="list-group-item">Belum ada riwayat pencairan.</li>';
                }
                withdrawalsHtml += '</ul>';

                let content = `
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Informasi Affiliate</h6>
                            <table class="table table-sm">
                                <tr><td>Nama:</td><td>${affiliate.nama_lengkap}</td></tr>
                                <tr><td>Kode Referral:</td><td>${affiliate.kode_referral}</td></tr>
                                <tr><td>No. HP:</td><td>${affiliate.no_hp}</td></tr>
                                <tr><td>Email:</td><td>${affiliate.email || '-'}</td></tr>
                                <tr><td>Status:</td><td>${affiliate.status}</td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Statistik Komisi</h6>
                            <table class="table table-sm">
                                <tr><td>Total Komisi:</td><td>Rp ${affiliate.total_komisi.toLocaleString('id-ID')}</td></tr>
                                <tr><td>Saldo Komisi:</td><td>Rp ${affiliate.saldo_komisi.toLocaleString('id-ID')}</td></tr>
                                <tr><td>Komisi Dicairkan:</td><td>Rp ${affiliate.komisi_dicairkan.toLocaleString('id-ID')}</td></tr>
                                <tr><td>Jumlah Santri Direferensikan:</td><td>${affiliate.jumlah_santri}</td></tr>
                            </table>
                        </div>
                    </div>
                    <h6 class="mt-3">Santri Direferensikan</h6>
                    ${referralsHtml}
                    <h6 class="mt-3">Riwayat Komisi</h6>
                    ${commissionsHtml}
                    <h6 class="mt-3">Riwayat Pencairan</h6>
                    ${withdrawalsHtml}
                `;
                $('#affiliateDetailContent').html(content);
                openModal('detailAffiliateModal');
            } else {
                Swal.fire('Error!', data.message, 'error');
            }
        }).fail(function() {
            Swal.fire('Error!', 'Terjadi kesalahan saat mengambil data affiliate.', 'error');
        });
    }

    function approveAffiliate(id, status) {
        let title = status == 'aktif' ? 'Aktifkan Affiliate' : 'Tolak Affiliate';
        let text = status == 'aktif' ? 'Yakin ingin mengaktifkan affiliate ini?' : 'Yakin ingin menolak affiliate ini?';
        
        Swal.fire({
            title: title,
            text: text,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                $.post('dashboard-panitia.php', { // Post to dashboard-panitia.php
                    action: 'approve_affiliate',
                    affiliate_id: id,
                    status: status
                }, function(response) {
                    if(response.success) {
                        Swal.fire('Berhasil!', response.message, 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Error!', response.message, 'error');
                    }
                }).fail(function(xhr, status, error) {
                    Swal.fire('Error!', 'Terjadi kesalahan sistem saat memperbarui status affiliate: ' + error, 'error');
                });
            }
        });
    }
    </script>
    <?php
}

function include_pengumuman_content($conn) {
    $pengumuman_list = $conn->query("SELECT p.*, pa.nama_lengkap as created_by_name FROM pengumuman p LEFT JOIN panitia pa ON p.created_by = pa.id ORDER BY p.created_at DESC");
    ?>
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Manajemen Pengumuman</h3>
            <div class="card-tools">
                <button class="btn-custom btn-primary btn-sm" onclick="openModal('addPengumumanModal')">
                    <i class="fas fa-plus"></i> Tambah Pengumuman
                </button>
            </div>
        </div>
        
        <div class="table-responsive datatable-wrapper">
            <table class="table-custom datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Target</th>
                        <th>Status</th>
                        <th>Tanggal Mulai</th>
                        <th>Dibuat Oleh</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while($row = $pengumuman_list->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['judul']; ?></td>
                        <td><span class="badge-custom badge-info"><?php echo ucfirst($row['target']); ?></span></td>
                        <td>
                            <?php if($row['status'] == 'aktif'): ?>
                                <span class="badge-custom badge-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge-custom badge-danger">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($row['tanggal_mulai'])); ?></td>
                        <td><?php echo $row['created_by_name'] ?? 'Admin'; ?></td>
                        <td>
                            <button class="btn-custom btn-info btn-sm" onclick="viewPengumuman(<?php echo $row['id']; ?>)">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button class="btn-custom btn-warning btn-sm" onclick="editPengumuman(<?php echo $row['id']; ?>)">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-custom btn-danger btn-sm" onclick="confirmDelete(<?php echo $row['id']; ?>, 'pengumuman')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Detail Pengumuman -->
    <div class="modal-custom" id="detailPengumumanModal">
        <div class="modal-content-custom" style="max-width: 700px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Detail Pengumuman</h5>
                <button class="modal-close" onclick="closeModal('detailPengumumanModal')">&times;</button>
            </div>
            <div class="modal-body-custom" id="pengumumanDetailContent">
                <!-- Content will be loaded via AJAX -->
            </div>
        </div>
    </div>

    <!-- Modal Edit Pengumuman -->
    <div class="modal-custom" id="editPengumumanModal">
        <div class="modal-content-custom" style="max-width: 700px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Edit Pengumuman</h5>
                <button class="modal-close" onclick="closeModal('editPengumumanModal')">&times;</button>
            </div>
            <div class="modal-body-custom">
                <form id="editPengumumanForm" method="POST" onsubmit="return submitForm('editPengumumanForm')">
                    <input type="hidden" name="action" value="update_pengumuman">
                    <input type="hidden" name="pengumuman_id" id="editPengumumanId">
                    
                    <div class="form-group">
                        <label class="form-label">Judul Pengumuman*</label>
                        <input type="text" name="judul" id="editJudul" class="form-control-custom" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Isi Pengumuman*</label>
                        <textarea name="isi" id="editIsi" class="form-control-custom" rows="5" required></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Target Audiens*</label>
                        <select name="target" id="editTarget" class="form-control-custom" required>
                            <option value="semua">Semua</option>
                            <option value="santri">Santri</option>
                            <option value="affiliate">Affiliate</option>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" name="tanggal_mulai" id="editTanggalMulai" class="form-control-custom">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" name="tanggal_selesai" id="editTanggalSelesai" class="form-control-custom">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="editStatus" class="form-control-custom">
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    
                    <div class="modal-footer-custom">
                        <button type="button" class="btn-custom btn-secondary" onclick="closeModal('editPengumumanModal')">Batal</button>
                        <button type="submit" class="btn-custom btn-primary">
                            <i class="fas fa-save"></i> Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    function viewPengumuman(id) {
        $.get('api-panitia.php?action=get_pengumuman_detail&id=' + id, function(data) {
            if(data.success) {
                let pengumuman = data.data;
                let content = `
                    <h6>Judul:</h6><p>${pengumuman.judul}</p>
                    <h6>Isi:</h6><p>${pengumuman.isi}</p>
                    <h6>Target:</h6><p>${pengumuman.target}</p>
                    <h6>Status:</h6><p>${pengumuman.status}</p>
                    <h6>Tanggal Mulai:</h6><p>${pengumuman.tanggal_mulai}</p>
                    <h6>Tanggal Selesai:</h6><p>${pengumuman.tanggal_selesai || '-'}</p>
                    <h6>Dibuat Oleh:</h6><p>${pengumuman.created_by_name || 'Admin'}</p>
                `;
                $('#pengumumanDetailContent').html(content);
                openModal('detailPengumumanModal');
            } else {
                Swal.fire('Error!', data.message, 'error');
            }
        }).fail(function() {
            Swal.fire('Error!', 'Terjadi kesalahan saat mengambil data pengumuman.', 'error');
        });
    }

    function editPengumuman(id) {
        $.get('api-panitia.php?action=get_pengumuman_detail&id=' + id, function(data) {
            if(data.success) {
                let pengumuman = data.data;
                $('#editPengumumanId').val(pengumuman.id);
                $('#editJudul').val(pengumuman.judul);
                $('#editIsi').val(pengumuman.isi);
                $('#editTarget').val(pengumuman.target);
                $('#editTanggalMulai').val(pengumuman.tanggal_mulai);
                $('#editTanggalSelesai').val(pengumuman.tanggal_selesai);
                $('#editStatus').val(pengumuman.status);
                openModal('editPengumumanModal');
            } else {
                Swal.fire('Error!', data.message, 'error');
            }
        }).fail(function() {
            Swal.fire('Error!', 'Terjadi kesalahan saat mengambil data pengumuman.', 'error');
        });
    }
    </script>
    <?php
}

function include_chat_content($conn) {
    $chat_list = $conn->query("
        SELECT 
            s.id as santri_id, s.nama_lengkap, s.kode_pendaftaran,
            MAX(c.created_at) as last_message_time,
            SUM(CASE WHEN c.is_read = 0 AND c.pengirim = 'santri' THEN 1 ELSE 0 END) as unread_count,
            (SELECT pesan FROM chat WHERE santri_id = s.id ORDER BY created_at DESC LIMIT 1) as last_message
        FROM santri s
        JOIN chat c ON s.id = c.santri_id
        GROUP BY s.id, s.nama_lengkap, s.kode_pendaftaran
        ORDER BY MAX(c.created_at) DESC
    ");
    ?>
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Sistem Chat</h3>
        </div>
        
        <div class="row">
            <div class="col-md-4">
                <div class="list-group" id="chatUserList">
                    <?php if ($chat_list->num_rows > 0): ?>
                        <?php while($chat_user = $chat_list->fetch_assoc()): ?>
                            <a href="#" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" 
                               onclick="loadChatMessages(<?php echo $chat_user['santri_id']; ?>, '<?php echo $chat_user['nama_lengkap']; ?>', this)">
                                <div>
                                    <strong><?php echo $chat_user['nama_lengkap']; ?></strong><br>
                                    <small class="text-muted"><?php echo substr($chat_user['last_message'], 0, 30); ?>...</small>
                                </div>
                                <?php if ($chat_user['unread_count'] > 0): ?>
                                    <span class="badge bg-danger rounded-pill unread-badge-<?php echo $chat_user['santri_id']; ?>"><?php echo $chat_user['unread_count']; ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-center text-muted">Tidak ada riwayat chat.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header" id="chatHeader">
                        Pilih Santri untuk Memulai Chat
                    </div>
                    <div class="card-body chat-box" id="chatBox" style="height: 400px; overflow-y: auto; background-color: #f8f9fa;">
                        <!-- Chat messages will be loaded here -->
                        <p class="text-center text-muted">Pilih salah satu santri dari daftar di samping untuk melihat riwayat chat.</p>
                    </div>
                    <div class="card-footer" id="chatInputArea" style="display: none;">
                        <form id="chatForm" onsubmit="return sendChatMessageForm()">
                            <div class="input-group">
                                <input type="hidden" name="santri_id" id="currentChatSantriId">
                                <input type="hidden" name="action" value="reply_chat">
                                <input type="text" name="pesan" id="chatMessageInput" class="form-control" placeholder="Ketik pesan..." required>
                                <button type="submit" class="btn btn-primary">Kirim</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    let currentSantriId = null;

    function loadChatMessages(santriId, santriName, element) {
        currentSantriId = santriId;
        $('#chatHeader').html(`Chat dengan <strong>${santriName}</strong>`);
        $('#currentChatSantriId').val(santriId);
        $('#chatInputArea').show();
        $('#chatBox').html('<div class="text-center"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>');

        // Remove active class from all chat list items
        $('#chatUserList .list-group-item').removeClass('active');
        // Add active class to the clicked item
        $(element).addClass('active');

        $.get('api-panitia.php?action=get_chat_messages&santri_id=' + santriId, function(data) {
            if(data.success) {
                let messagesHtml = '';
                data.data.forEach(msg => {
                    let senderClass = msg.pengirim === 'panitia' ? 'text-end' : 'text-start';
                    let bubbleClass = msg.pengirim === 'panitia' ? 'bg-primary text-white' : 'bg-light text-dark';
                    messagesHtml += `
                        <div class="${senderClass} mb-2">
                            <div class="d-inline-block p-2 rounded ${bubbleClass}" style="max-width: 75%;">
                                <strong>${msg.pengirim === 'panitia' ? 'Anda' : santriName}:</strong> ${msg.pesan}
                                <div class="text-muted" style="font-size: 0.75em;">${new Date(msg.created_at).toLocaleString('id-ID')}</div>
                            </div>
                        </div>
                    `;
                });
                $('#chatBox').html(messagesHtml);
                $('#chatBox').scrollTop($('#chatBox')[0].scrollHeight); // Scroll to bottom
                markChatAsRead(santriId); // Mark messages as read
                $('.unread-badge-' + santriId).remove(); // Remove unread badge
            } else {
                $('#chatBox').html('<p class="text-center text-danger">Gagal memuat pesan.</p>');
                Swal.fire('Error!', data.message, 'error');
            }
        }).fail(function(xhr, status, error) {
            $('#chatBox').html('<p class="text-center text-danger">Terjadi kesalahan sistem saat memuat pesan: ' + error + '</p>');
            Swal.fire('Error!', 'Terjadi kesalahan sistem saat memuat pesan.', 'error');
        });
    }

    function sendChatMessageForm() {
        const form = document.getElementById('chatForm');
        const formData = new FormData(form);
        
        $.ajax({
            url: 'dashboard-panitia.php', // Post to dashboard-panitia.php
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                if (response.success) {
                    $('#chatMessageInput').val(''); // Clear input
                    loadChatMessages(currentSantriId, $('#chatHeader strong').text(), $(`#chatUserList a[onclick*='loadChatMessages(${currentSantriId}']`)[0]); // Reload messages and keep active state
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal!',
                        text: response.message
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Terjadi kesalahan sistem saat mengirim pesan: ' + error
                });
            }
        });
        return false; // Prevent default form submission
    }

    function markChatAsRead(santriId) {
        $.post('api-panitia.php', {
            action: 'mark_chat_as_read',
            santri_id: santriId
        }, function(response) {
            if(response.success) {
                // Update notification count in sidebar if needed
                // This would require a separate API call to get updated counts
            }
        }).fail(function(xhr, status, error) {
            console.error('Error marking chat as read:', error);
        });
    }
    </script>
    <?php
}

function include_laporan_content($conn) {
    ?>
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Generator Laporan</h3>
        </div>
        <p>Pilih jenis laporan yang ingin Anda buat:</p>
        <div class="row">
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-user-graduate fa-3x text-primary mb-3"></i>
                        <h5 class="card-title">Laporan Data Santri</h5>
                        <p class="card-text">Mencakup semua data pendaftar, status verifikasi, dan informasi pribadi.</p>
                        <a href="export-laporan.php?type=santri&format=excel" class="btn btn-primary btn-sm">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        <a href="export-laporan.php?type=santri&format=pdf" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-money-bill-wave fa-3x text-success mb-3"></i>
                        <h5 class="card-title">Laporan Pembayaran</h5>
                        <p class="card-text">Detail transaksi pembayaran, status, dan jumlah.</p>
                        <a href="export-laporan.php?type=pembayaran&format=excel" class="btn btn-primary btn-sm">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        <a href="export-laporan.php?type=pembayaran&format=pdf" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-3">
                <div class="card h-100">
                    <div class="card-body text-center">
                        <i class="fas fa-handshake fa-3x text-purple mb-3"></i>
                        <h5 class="card-title">Laporan Affiliate</h5>
                        <p class="card-text">Informasi affiliate, komisi, dan pencairan.</p>
                        <a href="export-laporan.php?type=affiliate&format=excel" class="btn btn-primary btn-sm">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </a>
                        <a href="export-laporan.php?type=affiliate&format=pdf" class="btn btn-danger btn-sm">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <h4 class="mt-4">Laporan Kustom</h4>
        <div class="content-card">
            <form id="customReportForm">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="reportType" class="form-label">Jenis Laporan</label>
                            <select id="reportType" name="report_type" class="form-control-custom">
                                <option value="santri_detail">Detail Santri</option>
                                <option value="pembayaran_summary">Ringkasan Pembayaran</option>
                                <option value="aktivitas_log">Log Aktivitas</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="reportFormat" class="form-label">Format Output</label>
                            <select id="reportFormat" name="report_format" class="form-control-custom">
                                <option value="excel">Excel</option>
                                <option value="pdf">PDF</option>
                                <option value="csv">CSV</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="dateFrom" class="form-label">Dari Tanggal</label>
                            <input type="date" id="dateFrom" name="date_from" class="form-control-custom">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="dateTo" class="form-label">Sampai Tanggal</label>
                            <input type="date" id="dateTo" name="date_to" class="form-control-custom">
                        </div>
                    </div>
                </div>
                <button type="submit" class="btn-custom btn-primary">
                    <i class="fas fa-download"></i> Generate Laporan
                </button>
            </form>
        </div>
    </div>

    <script>
        $('#customReportForm').on('submit', function(e) {
            e.preventDefault();
            const reportType = $('#reportType').val();
            const reportFormat = $('#reportFormat').val();
            const dateFrom = $('#dateFrom').val();
            const dateTo = $('#dateTo').val();

            let url = `export-laporan.php?type=${reportType}&format=${reportFormat}`;
            if (dateFrom) url += `&date_from=${dateFrom}`;
            if (dateTo) url += `&date_to=${dateTo}`;

            window.location.href = url;
        });
    </script>
    <?php
}

function include_brosur_content($conn) {
    $brosur_list = $conn->query("SELECT * FROM brosur ORDER BY created_at DESC");
    ?>
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Manajemen Brosur</h3>
            <div class="card-tools">
                <button class="btn-custom btn-primary btn-sm" onclick="openModal('uploadBrosurModal')">
                    <i class="fas fa-upload"></i> Upload Brosur
                </button>
            </div>
        </div>
        
        <div class="table-responsive datatable-wrapper">
            <table class="table-custom datatable">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul</th>
                        <th>Deskripsi</th>
                        <th>File</th>
                        <th>Tanggal Upload</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    while($row = $brosur_list->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo $row['judul']; ?></td>
                        <td><?php echo substr($row['deskripsi'], 0, 50); ?>...</td>
                        <td><a href="uploads/brosur/<?php echo $row['file_path']; ?>" target="_blank"><?php echo $row['file_path']; ?></a></td>
                        <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <button class="btn-custom btn-danger btn-sm" onclick="confirmDelete(<?php echo $row['id']; ?>, 'brosur')">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Upload Brosur -->
    <div class="modal-custom" id="uploadBrosurModal">
        <div class="modal-content-custom" style="max-width: 600px;">
            <div class="modal-header-custom">
                <h5 class="modal-title">Upload Brosur Baru</h5>
                <button class="modal-close" onclick="closeModal('uploadBrosurModal')">&times;</button>
            </div>
            <div class="modal-body-custom">
                <form id="uploadBrosurForm" method="POST" enctype="multipart/form-data" onsubmit="return submitForm('uploadBrosurForm')">
                    <input type="hidden" name="action" value="upload_brosur">
                    
                    <div class="form-group">
                        <label class="form-label">Judul Brosur*</label>
                        <input type="text" name="judul" class="form-control-custom" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control-custom" rows="3"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label">File Brosur (PDF/Gambar)*</label>
                        <input type="file" name="file" class="form-control-custom" accept=".pdf,.jpg,.jpeg,.png" required>
                    </div>
                    
                    <div class="modal-footer-custom">
                        <button type="button" class="btn-custom btn-secondary" onclick="closeModal('uploadBrosurModal')">Batal</button>
                        <button type="submit" class="btn-custom btn-primary">
                            <i class="fas fa-upload"></i> Upload
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php
}

function include_pengaturan_content($conn) {
    // Fetch settings from API
    $settings_data = file_get_contents('api-panitia.php?action=get_settings');
    $settings_response = json_decode($settings_data, true);
    $settings = $settings_response['data'] ?? [];
    ?>
    <div class="content-card">
        <div class="card-header-custom">
            <h3 class="card-title">Pengaturan Sistem</h3>
        </div>
        
        <form id="settingsForm" method="POST" onsubmit="return submitForm('settingsForm')">
            <input type="hidden" name="action" value="update_settings">
            
            <div class="form-group">
                <label class="form-label">Nama Aplikasi</label>
                <input type="text" name="app_name" class="form-control-custom" value="<?php echo htmlspecialchars($settings['app_name'] ?? 'SPMB Cendekia Muslim'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Email Admin</label>
                <input type="email" name="admin_email" class="form-control-custom" value="<?php echo htmlspecialchars($settings['admin_email'] ?? 'admin@example.com'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Nomor Telepon Admin</label>
                <input type="text" name="admin_phone" class="form-control-custom" value="<?php echo htmlspecialchars($settings['admin_phone'] ?? '+628123456789'); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Persentase Komisi Referral (%)</label>
                <input type="number" name="komisi_referral" class="form-control-custom" value="<?php echo htmlspecialchars($settings['komisi_referral'] ?? '50'); ?>" min="0" max="100">
            </div>
            <div class="form-group">
                <label class="form-label">Biaya Pendaftaran (Rp)</label>
                <input type="number" name="biaya_pendaftaran" class="form-control-custom" value="<?php echo htmlspecialchars($settings['biaya_pendaftaran'] ?? '150000'); ?>" min="0">
            </div>
            <div class="form-group">
                <label class="form-label">Status Pendaftaran</label>
                <select name="registration_status" class="form-control-custom">
                    <option value="open" <?php echo (isset($settings['registration_status']) && $settings['registration_status'] == 'open') ? 'selected' : ''; ?>>Buka</option>
                    <option value="closed" <?php echo (isset($settings['registration_status']) && $settings['registration_status'] == 'closed') ? 'selected' : ''; ?>>Tutup</option>
                </select>
            </div>
            
            <button type="submit" class="btn-custom btn-primary">
                <i class="fas fa-save"></i> Simpan Pengaturan
            </button>
        </form>
    </div>
    <?php
}
?>