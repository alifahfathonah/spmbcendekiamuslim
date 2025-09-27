<?php
// dashboard-admin.php - Dashboard untuk Admin (Revisi Lengkap dengan Semua Fitur)
session_start();
require_once 'config.php';

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin = $conn->query("SELECT * FROM admin WHERE id = $admin_id")->fetch_assoc();

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    
    $action = $_GET['ajax'];
    
    if ($action == 'get_santri') {
        $filter = [];
        if(isset($_GET['search']) && $_GET['search']) {
            $search = $conn->real_escape_string($_GET['search']);
            $filter[] = "(s.nama_lengkap LIKE '%$search%' OR s.kode_pendaftaran LIKE '%$search%')";
        }
        if(isset($_GET['jenjang']) && $_GET['jenjang']) {
            $filter[] = "s.jenjang = '" . $conn->real_escape_string($_GET['jenjang']) . "'";
        }
        if(isset($_GET['status']) && $_GET['status']) {
            $filter[] = "s.status_verifikasi = '" . $conn->real_escape_string($_GET['status']) . "'";
        }
        
        $where = count($filter) > 0 ? 'WHERE ' . implode(' AND ', $filter) : '';
        
        $sql = "SELECT s.*, 
            CASE 
                WHEN s.status_pembayaran_daftar = 'lunas' AND s.status_pembayaran_daftar_ulang IN ('lunas_50','lunas_75','lunas_100') THEN 'Aktif'
                WHEN s.status_pembayaran_daftar = 'lunas' THEN 'Daftar Ulang'
                WHEN s.status_pembayaran_daftar = 'pending' THEN 'Menunggu Verifikasi'
                ELSE 'Belum Bayar'
            END as status_santri
            FROM santri s $where ORDER BY s.created_at DESC";
        
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }
    
    if ($action == 'get_panitia') {
        $result = $conn->query("SELECT * FROM panitia ORDER BY created_at DESC");
        $data = [];
        while ($row = $result->fetch_assoc()) {
            unset($row['password']);
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }
    
    if ($action == 'get_affiliate') {
        $result = $conn->query("SELECT a.*, 
            (SELECT COUNT(*) FROM santri WHERE kode_referral = a.kode_referral) as total_referral,
            (SELECT SUM(jumlah_komisi) FROM komisi WHERE affiliate_id = a.id) as total_komisi_all,
            (SELECT SUM(jumlah_komisi) FROM komisi WHERE affiliate_id = a.id AND status = 'paid') as total_paid
            FROM affiliate a ORDER BY a.created_at DESC");
        $data = [];
        while ($row = $result->fetch_assoc()) {
            unset($row['password']);
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }
    
    if ($action == 'get_pembayaran') {
        $filter = [];
        if(isset($_GET['status']) && $_GET['status']) {
            $filter[] = "p.status = '" . $conn->real_escape_string($_GET['status']) . "'";
        }
        if(isset($_GET['jenis']) && $_GET['jenis']) {
            $filter[] = "p.jenis_pembayaran = '" . $conn->real_escape_string($_GET['jenis']) . "'";
        }
        if(isset($_GET['date']) && $_GET['date']) {
            $filter[] = "DATE(p.created_at) = '" . $conn->real_escape_string($_GET['date']) . "'";
        }
        
        $where = count($filter) > 0 ? 'WHERE ' . implode(' AND ', $filter) : '';
        
        $sql = "SELECT p.*, s.nama_lengkap, s.kode_pendaftaran 
                FROM pembayaran p 
                JOIN santri s ON p.santri_id = s.id 
                $where ORDER BY p.created_at DESC";
        
        $result = $conn->query($sql);
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        echo json_encode(['success' => true, 'data' => $data]);
        exit();
    }
}

// Handle Export requests
if (isset($_GET['export'])) {
    $type = $_GET['export'];
    $format = $_GET['format'] ?? 'excel';
    
    if ($type == 'santri') {
        $filter = [];
        if(isset($_GET['jenjang']) && $_GET['jenjang']) $filter[] = "jenjang = '" . $conn->real_escape_string($_GET['jenjang']) . "'";
        if(isset($_GET['status']) && $_GET['status']) $filter[] = "status_verifikasi = '" . $conn->real_escape_string($_GET['status']) . "'";
        
        $where = count($filter) > 0 ? 'WHERE ' . implode(' AND ', $filter) : '';
        $sql = "SELECT * FROM santri $where ORDER BY created_at DESC";
        $result = $conn->query($sql);
        
        if ($format == 'excel') {
            header("Content-Type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=data_santri_" . date('YmdHis') . ".xls");
            
            echo "<table border='1'>";
            echo "<tr>
                <th>No</th>
                <th>Kode Pendaftaran</th>
                <th>Nama Lengkap</th>
                <th>Jenjang</th>
                <th>NISN</th>
                <th>NIK</th>
                <th>Tempat Lahir</th>
                <th>Tanggal Lahir</th>
                <th>Jenis Kelamin</th>
                <th>Alamat</th>
                <th>Nama Ayah</th>
                <th>Nama Ibu</th>
                <th>No HP</th>
                <th>Email</th>
                <th>Asal Sekolah</th>
                <th>Status Verifikasi</th>
                <th>Status Pembayaran</th>
                <th>Kode Referral</th>
                <th>Tanggal Daftar</th>
            </tr>";
            
            $no = 1;
            while($row = $result->fetch_assoc()) {
                echo "<tr>
                    <td>$no</td>
                    <td>{$row['kode_pendaftaran']}</td>
                    <td>{$row['nama_lengkap']}</td>
                    <td>{$row['jenjang']}</td>
                    <td>{$row['nisn']}</td>
                    <td>{$row['nik']}</td>
                    <td>{$row['tempat_lahir']}</td>
                    <td>{$row['tanggal_lahir']}</td>
                    <td>{$row['jenis_kelamin']}</td>
                    <td>{$row['alamat']}</td>
                    <td>{$row['nama_ayah']}</td>
                    <td>{$row['nama_ibu']}</td>
                    <td>{$row['no_hp']}</td>
                    <td>{$row['email']}</td>
                    <td>{$row['asal_sekolah']}</td>
                    <td>{$row['status_verifikasi']}</td>
                    <td>{$row['status_pembayaran_daftar']}</td>
                    <td>{$row['kode_referral']}</td>
                    <td>{$row['created_at']}</td>
                </tr>";
                $no++;
            }
            echo "</table>";
            exit();
        }
    }
    
    if ($type == 'pembayaran') {
        $filter = [];
        if(isset($_GET['status']) && $_GET['status']) $filter[] = "p.status = '" . $conn->real_escape_string($_GET['status']) . "'";
        if(isset($_GET['jenis']) && $_GET['jenis']) $filter[] = "p.jenis_pembayaran = '" . $conn->real_escape_string($_GET['jenis']) . "'";
        if(isset($_GET['date']) && $_GET['date']) $filter[] = "DATE(p.created_at) = '" . $conn->real_escape_string($_GET['date']) . "'";
        
        $where = count($filter) > 0 ? 'WHERE ' . implode(' AND ', $filter) : '';
        
        $sql = "SELECT p.*, s.nama_lengkap, s.kode_pendaftaran, s.jenjang
                FROM pembayaran p 
                JOIN santri s ON p.santri_id = s.id 
                $where ORDER BY p.created_at DESC";
        $result = $conn->query($sql);
        
        if ($format == 'excel') {
            header("Content-Type: application/vnd.ms-excel");
            header("Content-Disposition: attachment; filename=data_pembayaran_" . date('YmdHis') . ".xls");
            
            echo "<table border='1'>";
            echo "<tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Kode Santri</th>
                <th>Nama Santri</th>
                <th>Jenjang</th>
                <th>Jenis Pembayaran</th>
                <th>Jumlah</th>
                <th>Metode</th>
                <th>Status</th>
                <th>Keterangan</th>
            </tr>";
            
            $no = 1;
            $total = 0;
            while($row = $result->fetch_assoc()) {
                echo "<tr>
                    <td>$no</td>
                    <td>{$row['created_at']}</td>
                    <td>{$row['kode_pendaftaran']}</td>
                    <td>{$row['nama_lengkap']}</td>
                    <td>{$row['jenjang']}</td>
                    <td>{$row['jenis_pembayaran']}</td>
                    <td>" . number_format($row['jumlah']) . "</td>
                    <td>{$row['metode_pembayaran']}</td>
                    <td>{$row['status']}</td>
                    <td>{$row['keterangan']}</td>
                </tr>";
                if($row['status'] == 'verified') $total += $row['jumlah'];
                $no++;
            }
            echo "<tr><td colspan='6'><b>Total Verified</b></td><td><b>" . number_format($total) . "</b></td><td colspan='3'></td></tr>";
            echo "</table>";
            exit();
        }
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        
        // Verify Santri
        if ($action == 'verify_santri') {
            $santri_id = intval($_POST['santri_id']);
            $status = $conn->real_escape_string($_POST['status']);
            $catatan = $conn->real_escape_string($_POST['catatan'] ?? '');
            
            $conn->begin_transaction();
            try {
                // Update santri status
                $sql = "UPDATE santri SET status_verifikasi = ?, verified_by = ?, verified_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sii", $status, $admin_id, $santri_id);
                $stmt->execute();
                
                // Add to log
                $sql_log = "INSERT INTO log_verifikasi (santri_id, panitia_id, status, catatan) VALUES (?, ?, ?, ?)";
                $stmt_log = $conn->prepare($sql_log);
                $stmt_log->bind_param("iiss", $santri_id, $admin_id, $status, $catatan);
                $stmt_log->execute();
                
                $conn->commit();
                $response = ['success' => true, 'message' => 'Status verifikasi berhasil diupdate'];
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Gagal update verifikasi: ' . $e->getMessage();
            }
        }
        
        // Verify Payment
        if ($action == 'verify_payment') {
            $payment_id = intval($_POST['payment_id']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $conn->begin_transaction();
            try {
                $sql = "UPDATE pembayaran SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sii", $status, $admin_id, $payment_id);
                $stmt->execute();
                
                // Update santri payment status
                $payment = $conn->query("SELECT * FROM pembayaran WHERE id = $payment_id")->fetch_assoc();
                if ($status == 'verified') {
                    if ($payment['jenis_pembayaran'] == 'pendaftaran') {
                        $conn->query("UPDATE santri SET status_pembayaran_daftar = 'lunas' WHERE id = " . $payment['santri_id']);
                    } else {
                        $conn->query("UPDATE santri SET status_pembayaran_daftar_ulang = 'lunas_100' WHERE id = " . $payment['santri_id']);
                    }
                    
                    // Check for affiliate commission
                    $santri = $conn->query("SELECT * FROM santri WHERE id = " . $payment['santri_id'])->fetch_assoc();
                    if (!empty($santri['kode_referral'])) {
                        $affiliate = $conn->query("SELECT * FROM affiliate WHERE kode_referral = '" . $santri['kode_referral'] . "'")->fetch_assoc();
                        if ($affiliate) {
                            $komisi_persen = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'komisi_referral'")->fetch_assoc()['setting_value'] ?? 10;
                            $komisi = $payment['jumlah'] * ($komisi_persen / 100);
                            
                            $sql = "INSERT INTO komisi (affiliate_id, santri_id, jumlah_komisi, status, keterangan) VALUES (?, ?, ?, 'pending', ?)";
                            $stmt = $conn->prepare($sql);
                            $keterangan = "Komisi dari pembayaran " . $payment['jenis_pembayaran'] . " santri " . $santri['nama_lengkap'];
                            $stmt->bind_param("iids", $affiliate['id'], $santri['id'], $komisi, $keterangan);
                            $stmt->execute();
                            
                            $conn->query("UPDATE affiliate SET total_komisi = total_komisi + $komisi, saldo_komisi = saldo_komisi + $komisi WHERE id = " . $affiliate['id']);
                        }
                    }
                }
                
                $conn->commit();
                $response = ['success' => true, 'message' => 'Status pembayaran berhasil diupdate'];
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Gagal update pembayaran: ' . $e->getMessage();
            }
        }
        
        // Add Panitia
        if ($action == 'add_panitia') {
            $username = $conn->real_escape_string($_POST['username']);
            
            $check = $conn->query("SELECT id FROM panitia WHERE username = '$username'");
            if ($check->num_rows > 0) {
                $response['message'] = 'Username sudah digunakan';
            } else {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
                $email = $conn->real_escape_string($_POST['email']);
                $no_hp = $conn->real_escape_string($_POST['no_hp']);
                $jabatan = $conn->real_escape_string($_POST['jabatan']);
                
                $sql = "INSERT INTO panitia (username, password, nama_lengkap, email, no_hp, jabatan, status) VALUES (?, ?, ?, ?, ?, ?, 'aktif')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssss", $username, $password, $nama_lengkap, $email, $no_hp, $jabatan);
                
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Panitia berhasil ditambahkan'];
                } else {
                    $response['message'] = 'Gagal menambah panitia';
                }
            }
        }
        
        // Add Affiliate
        if ($action == 'add_affiliate') {
            $username = $conn->real_escape_string($_POST['username']);
            $email = $conn->real_escape_string($_POST['email']);
            
            $check = $conn->query("SELECT id FROM affiliate WHERE username = '$username' OR email = '$email'");
            if ($check->num_rows > 0) {
                $response['message'] = 'Username atau email sudah digunakan';
            } else {
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
                $no_hp = $conn->real_escape_string($_POST['no_hp']);
                $alamat = $conn->real_escape_string($_POST['alamat'] ?? '');
                $bank = $conn->real_escape_string($_POST['bank'] ?? '');
                $no_rekening = $conn->real_escape_string($_POST['no_rekening'] ?? '');
                $nama_rekening = $conn->real_escape_string($_POST['nama_rekening'] ?? '');
                
                // Generate unique referral code
                do {
                    $kode_referral = 'REF' . strtoupper(substr(md5(time() . rand()), 0, 6));
                    $check_ref = $conn->query("SELECT id FROM affiliate WHERE kode_referral = '$kode_referral'");
                } while ($check_ref->num_rows > 0);
                
                $sql = "INSERT INTO affiliate (username, password, nama_lengkap, email, no_hp, alamat, bank, no_rekening, nama_rekening, kode_referral, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktif')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("ssssssssss", $username, $password, $nama_lengkap, $email, $no_hp, $alamat, $bank, $no_rekening, $nama_rekening, $kode_referral);
                
                if ($stmt->execute()) {
                    $response = ['success' => true, 'message' => 'Affiliate berhasil ditambahkan dengan kode referral: ' . $kode_referral];
                } else {
                    $response['message'] = 'Gagal menambah affiliate';
                }
            }
        }
        
        // Update Panitia
        if ($action == 'update_panitia') {
            $id = intval($_POST['id']);
            $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
            $email = $conn->real_escape_string($_POST['email']);
            $no_hp = $conn->real_escape_string($_POST['no_hp']);
            $jabatan = $conn->real_escape_string($_POST['jabatan']);
            
            $sql = "UPDATE panitia SET nama_lengkap = ?, email = ?, no_hp = ?, jabatan = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $nama_lengkap, $email, $no_hp, $jabatan, $id);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Data panitia berhasil diupdate'];
            } else {
                $response['message'] = 'Gagal update data';
            }
        }
        
        // Update Affiliate
        if ($action == 'update_affiliate') {
            $id = intval($_POST['id']);
            $nama_lengkap = $conn->real_escape_string($_POST['nama_lengkap']);
            $email = $conn->real_escape_string($_POST['email']);
            $no_hp = $conn->real_escape_string($_POST['no_hp']);
            $alamat = $conn->real_escape_string($_POST['alamat']);
            $bank = $conn->real_escape_string($_POST['bank']);
            $no_rekening = $conn->real_escape_string($_POST['no_rekening']);
            $nama_rekening = $conn->real_escape_string($_POST['nama_rekening']);
            
            $sql = "UPDATE affiliate SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?, bank = ?, no_rekening = ?, nama_rekening = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssssi", $nama_lengkap, $email, $no_hp, $alamat, $bank, $no_rekening, $nama_rekening, $id);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Data affiliate berhasil diupdate'];
            } else {
                $response['message'] = 'Gagal update data';
            }
        }
        
        // Update Panitia Status
        if ($action == 'update_panitia_status') {
            $panitia_id = intval($_POST['panitia_id']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $sql = "UPDATE panitia SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $status, $panitia_id);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Status panitia berhasil diupdate'];
            } else {
                $response['message'] = 'Gagal update status';
            }
        }
        
        // Update Affiliate Status
        if ($action == 'update_affiliate_status') {
            $affiliate_id = intval($_POST['affiliate_id']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $sql = "UPDATE affiliate SET status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $status, $affiliate_id);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Status affiliate berhasil diupdate'];
            } else {
                $response['message'] = 'Gagal update status';
            }
        }
        
        // Delete Panitia
        if ($action == 'delete_panitia') {
            $panitia_id = intval($_POST['panitia_id']);
            
            $check = $conn->query("SELECT id FROM santri WHERE verified_by = $panitia_id LIMIT 1");
            if ($check->num_rows > 0) {
                $response['message'] = 'Tidak dapat menghapus panitia yang sudah memverifikasi santri';
            } else {
                if ($conn->query("DELETE FROM panitia WHERE id = $panitia_id")) {
                    $response = ['success' => true, 'message' => 'Panitia berhasil dihapus'];
                } else {
                    $response['message'] = 'Gagal hapus panitia';
                }
            }
        }
        
        // Delete Affiliate  
        if ($action == 'delete_affiliate') {
            $affiliate_id = intval($_POST['affiliate_id']);
            
            $affiliate = $conn->query("SELECT kode_referral FROM affiliate WHERE id = $affiliate_id")->fetch_assoc();
            $check = $conn->query("SELECT id FROM santri WHERE kode_referral = '{$affiliate['kode_referral']}' LIMIT 1");
            
            if ($check->num_rows > 0) {
                $response['message'] = 'Tidak dapat menghapus affiliate yang sudah memiliki referral santri';
            } else {
                if ($conn->query("DELETE FROM affiliate WHERE id = $affiliate_id")) {
                    $response = ['success' => true, 'message' => 'Affiliate berhasil dihapus'];
                } else {
                    $response['message'] = 'Gagal hapus affiliate';
                }
            }
        }
        
        // Add Pengumuman
        if ($action == 'add_pengumuman') {
            $judul = $conn->real_escape_string($_POST['judul']);
            $isi = $conn->real_escape_string($_POST['isi']);
            $target = $conn->real_escape_string($_POST['target']);
            $tanggal_mulai = $_POST['tanggal_mulai'] ?: null;
            $tanggal_selesai = $_POST['tanggal_selesai'] ?: null;
            
            $sql = "INSERT INTO pengumuman (judul, isi, target, tanggal_mulai, tanggal_selesai, status, created_by) VALUES (?, ?, ?, ?, ?, 'aktif', ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssi", $judul, $isi, $target, $tanggal_mulai, $tanggal_selesai, $admin_id);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Pengumuman berhasil ditambahkan'];
            } else {
                $response['message'] = 'Gagal menambah pengumuman';
            }
        }
        
        // Update Pengumuman
        if ($action == 'update_pengumuman') {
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
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Pengumuman berhasil diupdate'];
            } else {
                $response['message'] = 'Gagal update pengumuman';
            }
        }
        
        // Delete Pengumuman
        if ($action == 'delete_pengumuman') {
            $id = intval($_POST['id']);
            
            if ($conn->query("DELETE FROM pengumuman WHERE id = $id")) {
                $response = ['success' => true, 'message' => 'Pengumuman berhasil dihapus'];
            } else {
                $response['message'] = 'Gagal hapus pengumuman';
            }
        }
        
        // Add Biaya
        if ($action == 'add_biaya') {
            $jenjang = $conn->real_escape_string($_POST['jenjang']);
            $jenis_biaya = $conn->real_escape_string($_POST['jenis_biaya']);
            $nominal = floatval($_POST['nominal']);
            $keterangan = $conn->real_escape_string($_POST['keterangan']);
            
            $sql = "INSERT INTO biaya_pendidikan (jenjang, jenis_biaya, nominal, keterangan, status) VALUES (?, ?, ?, ?, 'aktif')";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssds", $jenjang, $jenis_biaya, $nominal, $keterangan);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Biaya berhasil ditambahkan'];
            } else {
                $response['message'] = 'Gagal menambah biaya';
            }
        }
        
        // Update Biaya
        if ($action == 'update_biaya') {
            $id = intval($_POST['id']);
            $jenjang = $conn->real_escape_string($_POST['jenjang']);
            $jenis_biaya = $conn->real_escape_string($_POST['jenis_biaya']);
            $nominal = floatval($_POST['nominal']);
            $keterangan = $conn->real_escape_string($_POST['keterangan']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $sql = "UPDATE biaya_pendidikan SET jenjang = ?, jenis_biaya = ?, nominal = ?, keterangan = ?, status = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssdssi", $jenjang, $jenis_biaya, $nominal, $keterangan, $status, $id);
            
            if ($stmt->execute()) {
                $response = ['success' => true, 'message' => 'Biaya berhasil diupdate'];
            } else {
                $response['message'] = 'Gagal update biaya';
            }
        }
        
        // Delete Biaya
        if ($action == 'delete_biaya') {
            $id = intval($_POST['id']);
            
            if ($conn->query("DELETE FROM biaya_pendidikan WHERE id = $id")) {
                $response = ['success' => true, 'message' => 'Biaya berhasil dihapus'];
            } else {
                $response['message'] = 'Gagal hapus biaya';
            }
        }
        
        // Update Settings
        if ($action == 'update_settings') {
            $success = true;
            foreach ($_POST as $key => $value) {
                if ($key != 'action' && $key != 'submit') {
                    $key = $conn->real_escape_string($key);
                    $value = $conn->real_escape_string($value);
                    
                    $check = $conn->query("SELECT id FROM settings WHERE setting_key = '$key'");
                    if ($check->num_rows > 0) {
                        $sql = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
                    } else {
                        $sql = "INSERT INTO settings (setting_value, setting_key) VALUES (?, ?)";
                    }
                    
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("ss", $value, $key);
                    if (!$stmt->execute()) {
                        $success = false;
                    }
                }
            }
            
            if ($success) {
                $response = ['success' => true, 'message' => 'Settings berhasil diupdate'];
            } else {
                $response['message'] = 'Gagal update settings';
            }
        }
        
        // Approve Commission Withdrawal
        if ($action == 'approve_withdrawal') {
            $withdrawal_id = intval($_POST['withdrawal_id']);
            $status = $conn->real_escape_string($_POST['status']);
            
            $conn->begin_transaction();
            try {
                $sql = "UPDATE pencairan_komisi SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("sii", $status, $admin_id, $withdrawal_id);
                $stmt->execute();
                
                if ($status == 'approved' || $status == 'paid') {
                    $withdrawal = $conn->query("SELECT * FROM pencairan_komisi WHERE id = $withdrawal_id")->fetch_assoc();
                    $conn->query("UPDATE affiliate SET komisi_dicairkan = komisi_dicairkan + " . $withdrawal['jumlah'] . ", 
                                saldo_komisi = saldo_komisi - " . $withdrawal['jumlah'] . " 
                                WHERE id = " . $withdrawal['affiliate_id']);
                }
                
                $conn->commit();
                $response = ['success' => true, 'message' => 'Status pencairan berhasil diupdate'];
            } catch (Exception $e) {
                $conn->rollback();
                $response['message'] = 'Gagal update pencairan: ' . $e->getMessage();
            }
        }
    }
    
    // Return JSON for AJAX requests
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode($response);
        exit();
    }
}

// Get statistics
$stats = [];

// Total santri
$result = $conn->query("SELECT COUNT(*) as total FROM santri");
$stats['total_santri'] = $result->fetch_assoc()['total'];

// Santri verified
$result = $conn->query("SELECT COUNT(*) as total FROM santri WHERE status_verifikasi = 'verified'");
$stats['santri_verified'] = $result->fetch_assoc()['total'];

// Santri pending
$result = $conn->query("SELECT COUNT(*) as total FROM santri WHERE status_verifikasi = 'pending'");
$stats['santri_pending'] = $result->fetch_assoc()['total'];

// Total panitia
$result = $conn->query("SELECT COUNT(*) as total FROM panitia WHERE status = 'aktif'");
$stats['total_panitia'] = $result->fetch_assoc()['total'];

// Total affiliate
$result = $conn->query("SELECT COUNT(*) as total FROM affiliate WHERE status = 'aktif'");
$stats['total_affiliate'] = $result->fetch_assoc()['total'];

// Total pembayaran
$result = $conn->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pembayaran WHERE status = 'verified'");
$stats['total_pembayaran'] = $result->fetch_assoc()['total'];

// Pending payments
$result = $conn->query("SELECT COUNT(*) as total FROM pembayaran WHERE status = 'pending'");
$stats['pending_pembayaran'] = $result->fetch_assoc()['total'];

// Total commission
$result = $conn->query("SELECT COALESCE(SUM(jumlah_komisi), 0) as total FROM komisi");
$stats['total_komisi'] = $result->fetch_assoc()['total'];

// Get santri by jenjang
$santri_jenjang = [];
$result = $conn->query("SELECT jenjang, COUNT(*) as total FROM santri GROUP BY jenjang");
while ($row = $result->fetch_assoc()) {
    $santri_jenjang[$row['jenjang']] = $row['total'];
}

// Get recent data
$recent_santri = $conn->query("SELECT s.*, 
    CASE 
        WHEN s.status_pembayaran_daftar = 'lunas' AND s.status_pembayaran_daftar_ulang IN ('lunas_50','lunas_75','lunas_100') THEN 'Aktif'
        WHEN s.status_pembayaran_daftar = 'lunas' THEN 'Daftar Ulang'
        WHEN s.status_pembayaran_daftar = 'pending' THEN 'Menunggu Verifikasi'
        ELSE 'Belum Bayar'
    END as status_santri
    FROM santri s ORDER BY s.created_at DESC LIMIT 10");

$recent_pembayaran = $conn->query("SELECT p.*, s.nama_lengkap, s.kode_pendaftaran 
    FROM pembayaran p 
    JOIN santri s ON p.santri_id = s.id 
    WHERE p.status = 'pending' 
    ORDER BY p.created_at DESC LIMIT 10");

$recent_pengumuman = $conn->query("SELECT * FROM pengumuman WHERE status = 'aktif' ORDER BY created_at DESC LIMIT 5");

// Get settings
$settings = [];
$result = $conn->query("SELECT * FROM settings");
while ($row = $result->fetch_assoc()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

// Get panitia list
$panitia_list = $conn->query("SELECT * FROM panitia ORDER BY nama_lengkap");

// Get affiliate list
$affiliate_list = $conn->query("SELECT a.*, 
    (SELECT COUNT(*) FROM santri WHERE kode_referral = a.kode_referral) as total_referral
    FROM affiliate a ORDER BY a.created_at DESC");

// Get pending withdrawals
$pending_withdrawals = $conn->query("SELECT pc.*, a.nama_lengkap 
    FROM pencairan_komisi pc 
    JOIN affiliate a ON pc.affiliate_id = a.id 
    WHERE pc.status = 'pending' 
    ORDER BY pc.created_at DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - SPMB Cendekia Muslim</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }

        /* Layout */
        .wrapper {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: linear-gradient(135deg, #2E7D32, #4CAF50);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s;
        }

        .sidebar.collapsed {
            width: 70px;
        }

        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-header img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: 3px solid #FFC107;
            margin-bottom: 10px;
        }

        .sidebar.collapsed .sidebar-header img {
            width: 40px;
            height: 40px;
        }

        .sidebar-header h3 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .sidebar.collapsed .sidebar-header h3,
        .sidebar.collapsed .sidebar-header p {
            display: none;
        }

        .sidebar-header p {
            font-size: 12px;
            opacity: 0.8;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            color: white;
            text-decoration: none;
            padding: 15px 20px;
            transition: all 0.3s;
            position: relative;
        }

        .sidebar-menu a:hover {
            background: rgba(255,255,255,0.1);
        }

        .sidebar-menu a.active {
            background: rgba(255,255,255,0.2);
        }

        .sidebar-menu a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: #FFC107;
        }

        .sidebar-menu a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .sidebar.collapsed .sidebar-menu a span {
            display: none;
        }

        .sidebar.collapsed .sidebar-menu a i {
            margin-right: 0;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            transition: all 0.3s;
        }

        .main-content.expanded {
            margin-left: 70px;
        }

        /* Header */
        .header {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 999;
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
            color: #333;
        }

        .header h1 {
            color: #2E7D32;
            font-size: 24px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .notification-bell {
            position: relative;
            cursor: pointer;
        }

        .notification-bell .badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #f44336;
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

        .user-menu {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
        }

        .user-menu img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
        }

        /* Content Area */
        .content {
            padding: 30px;
        }

        /* Stats Cards */
        .stats-container {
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
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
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

        .stat-icon.blue { background: linear-gradient(135deg, #2196F3, #03A9F4); color: white; }
        .stat-icon.green { background: linear-gradient(135deg, #4CAF50, #8BC34A); color: white; }
        .stat-icon.orange { background: linear-gradient(135deg, #FF9800, #FFC107); color: white; }
        .stat-icon.red { background: linear-gradient(135deg, #F44336, #E91E63); color: white; }
        .stat-icon.purple { background: linear-gradient(135deg, #9C27B0, #673AB7); color: white; }
        .stat-icon.teal { background: linear-gradient(135deg, #009688, #00BCD4); color: white; }

        .stat-details h3 {
            font-size: 28px;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-details p {
            color: #666;
            font-size: 14px;
        }

        /* Content Sections */
        .content-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-title {
            color: #2E7D32;
            font-size: 20px;
            font-weight: 600;
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
        }

        tr:hover {
            background: #f8f9fa;
        }

        /* Buttons */
        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 13px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76,175,80,0.3);
        }

        .btn-info {
            background: linear-gradient(135deg, #2196F3, #1976D2);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #4CAF50, #388E3C);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #FF9800, #F57C00);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #F44336, #D32F2F);
            color: white;
        }

        .btn-group {
            display: flex;
            gap: 5px;
        }

        /* Badge */
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-primary { background: #cce5ff; color: #004085; }

        /* Forms */
        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #333;
            font-weight: 500;
            margin-bottom: 8px;
        }

        input, select, textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #4CAF50;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        /* Tabs */
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #dee2e6;
        }

        .tab {
            padding: 10px 20px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
            color: #666;
            transition: all 0.3s;
            position: relative;
        }

        .tab.active {
            color: #4CAF50;
        }

        .tab.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 3px;
            background: #4CAF50;
        }

        .tab-content {
            display: none;
            animation: fadeIn 0.3s;
        }

        .tab-content.active {
            display: block;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Modal */
        .modal {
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

        .modal.active {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideIn 0.3s;
        }

        @keyframes slideIn {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .modal-title {
            font-size: 20px;
            color: #333;
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }

        /* Alert Messages */
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        /* Loading Spinner */
        .spinner {
            border: 3px solid #f3f3f3;
            border-top: 3px solid #4CAF50;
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

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
            }
            
            .sidebar-header h3,
            .sidebar-header p,
            .sidebar-menu a span {
                display: none;
            }
            
            .sidebar-header img {
                width: 40px;
                height: 40px;
            }
            
            .sidebar-menu a i {
                margin-right: 0;
            }
            
            .main-content {
                margin-left: 70px;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
            }
        }

        /* Print Styles */
        @media print {
            .sidebar, .header, .btn, .modal {
                display: none !important;
            }
            
            .main-content {
                margin-left: 0 !important;
            }
            
            .content-section {
                box-shadow: none !important;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <img src="assets/images/<?php echo $settings['logo'] ?? 'ypcm.png'; ?>" alt="Logo">
                <h3><?php echo $admin['nama_lengkap'] ?? 'Administrator'; ?></h3>
                <p>Administrator</p>
            </div>
            <div class="sidebar-menu">
                <a href="#dashboard" class="menu-link active" data-target="dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
                <a href="#santri" class="menu-link" data-target="santri">
                    <i class="fas fa-user-graduate"></i>
                    <span>Data Santri</span>
                </a>
                <a href="#panitia" class="menu-link" data-target="panitia">
                    <i class="fas fa-users-cog"></i>
                    <span>Data Panitia</span>
                </a>
                <a href="#affiliate" class="menu-link" data-target="affiliate">
                    <i class="fas fa-handshake"></i>
                    <span>Data Affiliate</span>
                </a>
                <a href="#pembayaran" class="menu-link" data-target="pembayaran">
                    <i class="fas fa-money-bill"></i>
                    <span>Pembayaran</span>
                </a>
                <a href="#pengumuman" class="menu-link" data-target="pengumuman">
                    <i class="fas fa-bullhorn"></i>
                    <span>Pengumuman</span>
                </a>
                <a href="#laporan" class="menu-link" data-target="laporan">
                    <i class="fas fa-chart-bar"></i>
                    <span>Laporan</span>
                </a>
                <a href="#settings" class="menu-link" data-target="settings">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </a>
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content" id="mainContent">
            <!-- Header -->
            <div class="header">
                <div class="header-left">
                    <button class="toggle-sidebar" onclick="toggleSidebar()">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1>Dashboard Administrator</h1>
                </div>
                <div class="header-right">
                    <div class="notification-bell">
                        <i class="fas fa-bell"></i>
                        <?php if($stats['pending_pembayaran'] > 0): ?>
                        <span class="badge"><?php echo $stats['pending_pembayaran']; ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="user-menu">
                        <img src="assets/images/<?php echo $admin['foto'] ?? 'default-avatar.png'; ?>" alt="User">
                        <span><?php echo $admin['nama_lengkap'] ?? 'Admin'; ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                </div>
            </div>

            <!-- Content Area -->
            <div class="content">
                <!-- Dashboard Section -->
                <div id="dashboard-section" class="page-section active">
                    <!-- Statistics -->
                    <div class="stats-container">
                        <div class="stat-card">
                            <div class="stat-icon blue">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div class="stat-details">
                                <h3><?php echo number_format($stats['total_santri']); ?></h3>
                                <p>Total Santri</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon green">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-details">
                                <h3><?php echo number_format($stats['santri_verified']); ?></h3>
                                <p>Santri Terverifikasi</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon orange">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-details">
                                <h3><?php echo number_format($stats['santri_pending']); ?></h3>
                                <p>Menunggu Verifikasi</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon red">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-details">
                                <h3><?php echo number_format($stats['total_panitia']); ?></h3>
                                <p>Total Panitia</p>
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
                            <div class="stat-icon teal">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="stat-details">
                                <h3>Rp <?php echo number_format($stats['total_pembayaran']); ?></h3>
                                <p>Total Pembayaran</p>
                            </div>
                        </div>
                    </div>

                    <!-- Santri by Jenjang -->
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Statistik Santri per Jenjang</h2>
                            </div>
                        <div class="stats-container">
                            <?php 
                            $jenjang_names = [
                                'TK' => 'TK Akhlak',
                                'SD' => 'SD Akhlak',
                                'SMP' => 'SMP Akhlak',
                                'PKBM_A' => 'PKBM Paket A',
                                'PKBM_B' => 'PKBM Paket B',
                                'PKBM_C' => 'PKBM Paket C',
                                'LPQ' => 'LPQ'
                            ];
                            
                            foreach ($jenjang_names as $key => $name): 
                                $count = $santri_jenjang[$key] ?? 0;
                            ?>
                            <div class="stat-card">
                                <div class="stat-icon green">
                                    <i class="fas fa-school"></i>
                                </div>
                                <div class="stat-details">
                                    <h3><?php echo number_format($count); ?></h3>
                                    <p><?php echo $name; ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Recent Registrations -->
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Pendaftaran Terbaru</h2>
                            <button class="btn btn-primary btn-sm" onclick="showSection('santri')">
                                <i class="fas fa-list"></i> Lihat Semua
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama</th>
                                        <th>Jenjang</th>
                                        <th>Status Verifikasi</th>
                                        <th>Status Santri</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($row = $recent_santri->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['kode_pendaftaran']; ?></td>
                                        <td><?php echo $row['nama_lengkap']; ?></td>
                                        <td><span class="badge badge-info"><?php echo $row['jenjang']; ?></span></td>
                                        <td>
                                            <?php if($row['status_verifikasi'] == 'verified'): ?>
                                                <span class="badge badge-success">Terverifikasi</span>
                                            <?php elseif($row['status_verifikasi'] == 'pending'): ?>
                                                <span class="badge badge-warning">Pending</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Ditolak</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $status_class = 'badge-warning';
                                            if($row['status_santri'] == 'Aktif') $status_class = 'badge-success';
                                            elseif($row['status_santri'] == 'Belum Bayar') $status_class = 'badge-danger';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>"><?php echo $row['status_santri']; ?></span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-info btn-sm" onclick="viewSantri(<?php echo $row['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if($row['status_verifikasi'] == 'pending'): ?>
                                                <button class="btn btn-success btn-sm" onclick="verifySantri(<?php echo $row['id']; ?>, 'verified')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Pending Payments -->
                    <?php if($recent_pembayaran->num_rows > 0): ?>
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Pembayaran Menunggu Verifikasi</h2>
                            <button class="btn btn-primary btn-sm" onclick="showSection('pembayaran')">
                                <i class="fas fa-list"></i> Lihat Semua
                            </button>
                        </div>
                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Kode Santri</th>
                                        <th>Nama</th>
                                        <th>Jenis</th>
                                        <th>Jumlah</th>
                                        <th>Metode</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($row = $recent_pembayaran->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                        <td><?php echo $row['kode_pendaftaran']; ?></td>
                                        <td><?php echo $row['nama_lengkap']; ?></td>
                                        <td>
                                            <?php echo $row['jenis_pembayaran'] == 'pendaftaran' ? 'Pendaftaran' : 'Daftar Ulang'; ?>
                                        </td>
                                        <td>Rp <?php echo number_format($row['jumlah']); ?></td>
                                        <td><?php echo $row['metode_pembayaran'] == 'transfer_manual' ? 'Transfer Manual' : 'Payment Gateway'; ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <?php if($row['bukti_pembayaran']): ?>
                                                <button class="btn btn-info btn-sm" onclick="viewPaymentProof('<?php echo $row['bukti_pembayaran']; ?>')">
                                                    <i class="fas fa-image"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-success btn-sm" onclick="verifyPayment(<?php echo $row['id']; ?>, 'verified')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button class="btn btn-danger btn-sm" onclick="verifyPayment(<?php echo $row['id']; ?>, 'rejected')">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Santri Section -->
                <div id="santri-section" class="page-section" style="display: none;">
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Data Santri</h2>
                            <div>
                                <button class="btn btn-success btn-sm" onclick="exportSantri()">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </button>
                                <button class="btn btn-primary btn-sm" onclick="printSantri()">
                                    <i class="fas fa-print"></i> Print
                                </button>
                            </div>
                        </div>

                        <!-- Filter -->
                        <div class="form-row" style="margin-bottom: 20px;">
                            <div class="form-group">
                                <input type="text" id="searchSantri" placeholder="Cari nama atau kode..." onkeyup="filterSantri()">
                            </div>
                            <div class="form-group">
                                <select id="filterJenjang" onchange="filterSantri()">
                                    <option value="">Semua Jenjang</option>
                                    <?php foreach($jenjang_names as $key => $name): ?>
                                    <option value="<?php echo $key; ?>"><?php echo $name; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <select id="filterStatus" onchange="filterSantri()">
                                    <option value="">Semua Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="verified">Terverifikasi</option>
                                    <option value="rejected">Ditolak</option>
                                </select>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="santriTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kode</th>
                                        <th>Nama Lengkap</th>
                                        <th>Jenjang</th>
                                        <th>L/P</th>
                                        <th>Asal Sekolah</th>
                                        <th>Status Verifikasi</th>
                                        <th>Pembayaran</th>
                                        <th>Referral</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="santriTableBody">
                                    <!-- Data will be loaded via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Panitia Section -->
                <div id="panitia-section" class="page-section" style="display: none;">
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Data Panitia SPMB</h2>
                            <button class="btn btn-primary" onclick="showAddPanitiaModal()">
                                <i class="fas fa-plus"></i> Tambah Panitia
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table id="panitiaTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Username</th>
                                        <th>Nama Lengkap</th>
                                        <th>Email</th>
                                        <th>No. HP</th>
                                        <th>Jabatan</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="panitiaTableBody">
                                    <!-- Data will be loaded via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Affiliate Section -->
                <div id="affiliate-section" class="page-section" style="display: none;">
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Data Affiliate</h2>
                            <button class="btn btn-primary" onclick="showAddAffiliateModal()">
                                <i class="fas fa-plus"></i> Tambah Affiliate
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table id="affiliateTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama</th>
                                        <th>Email</th>
                                        <th>No. HP</th>
                                        <th>Kode Referral</th>
                                        <th>Total Referral</th>
                                        <th>Total Komisi</th>
                                        <th>Saldo</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="affiliateTableBody">
                                    <!-- Data will be loaded via AJAX -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Pending Withdrawals -->
                        <?php if($pending_withdrawals->num_rows > 0): ?>
                        <div style="margin-top: 30px;">
                            <h3 class="section-title">Pencairan Menunggu Persetujuan</h3>
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Affiliate</th>
                                            <th>Jumlah</th>
                                            <th>Bank</th>
                                            <th>No. Rekening</th>
                                            <th>Atas Nama</th>
                                            <th>Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($row = $pending_withdrawals->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                            <td><?php echo $row['nama_lengkap']; ?></td>
                                            <td>Rp <?php echo number_format($row['jumlah']); ?></td>
                                            <td><?php echo $row['bank']; ?></td>
                                            <td><?php echo $row['no_rekening']; ?></td>
                                            <td><?php echo $row['nama_rekening']; ?></td>
                                            <td>
                                                <div class="btn-group">
                                                    <button class="btn btn-success btn-sm" onclick="approveWithdrawal(<?php echo $row['id']; ?>, 'approved')">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" onclick="approveWithdrawal(<?php echo $row['id']; ?>, 'rejected')">
                                                        <i class="fas fa-times"></i> Reject
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Pembayaran Section -->
                <div id="pembayaran-section" class="page-section" style="display: none;">
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Data Pembayaran</h2>
                            <button class="btn btn-success btn-sm" onclick="exportPembayaran()">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </button>
                        </div>

                        <!-- Filter -->
                        <div class="form-row" style="margin-bottom: 20px;">
                            <div class="form-group">
                                <select id="filterPaymentStatus" onchange="filterPembayaran()">
                                    <option value="">Semua Status</option>
                                    <option value="pending">Pending</option>
                                    <option value="verified">Verified</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <select id="filterPaymentType" onchange="filterPembayaran()">
                                    <option value="">Semua Jenis</option>
                                    <option value="pendaftaran">Pendaftaran</option>
                                    <option value="daftar_ulang">Daftar Ulang</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <input type="date" id="filterPaymentDate" onchange="filterPembayaran()">
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="pembayaranTable">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Tanggal</th>
                                        <th>Kode Santri</th>
                                        <th>Nama</th>
                                        <th>Jenis</th>
                                        <th>Jumlah</th>
                                        <th>Metode</th>
                                        <th>Status</th>
                                        <th>Verifikator</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="pembayaranTableBody">
                                    <!-- Data will be loaded via AJAX -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pengumuman Section -->
                <div id="pengumuman-section" class="page-section" style="display: none;">
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Kelola Pengumuman</h2>
                            <button class="btn btn-primary" onclick="showAddPengumumanModal()">
                                <i class="fas fa-plus"></i> Tambah Pengumuman
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table>
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Judul</th>
                                        <th>Isi</th>
                                        <th>Target</th>
                                        <th>Periode</th>
                                        <th>Status</th>
                                        <th>Dibuat Oleh</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $pengumuman_all = $conn->query("SELECT p.*, a.nama_lengkap as created_by_name 
                                        FROM pengumuman p 
                                        LEFT JOIN admin a ON p.created_by = a.id 
                                        ORDER BY p.created_at DESC");
                                    $no = 1;
                                    while($row = $pengumuman_all->fetch_assoc()): 
                                    ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo $row['judul']; ?></td>
                                        <td><?php echo substr($row['isi'], 0, 100) . '...'; ?></td>
                                        <td><span class="badge badge-info"><?php echo ucfirst($row['target']); ?></span></td>
                                        <td>
                                            <?php 
                                            if($row['tanggal_mulai'] && $row['tanggal_selesai']) {
                                                echo date('d/m/Y', strtotime($row['tanggal_mulai'])) . ' - ' . date('d/m/Y', strtotime($row['tanggal_selesai']));
                                            } else {
                                                echo 'Tidak dibatasi';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php if($row['status'] == 'aktif'): ?>
                                                <span class="badge badge-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $row['created_by_name'] ?? 'System'; ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-info btn-sm" onclick="editPengumuman(<?php echo $row['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-danger btn-sm" onclick="deletePengumuman(<?php echo $row['id']; ?>)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Laporan Section -->
                <div id="laporan-section" class="page-section" style="display: none;">
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Laporan</h2>
                        </div>

                        <div class="tabs">
                            <button class="tab active" onclick="showReportTab('summary')">Ringkasan</button>
                            <button class="tab" onclick="showReportTab('santri')">Laporan Santri</button>
                            <button class="tab" onclick="showReportTab('keuangan')">Laporan Keuangan</button>
                            <button class="tab" onclick="showReportTab('affiliate')">Laporan Affiliate</button>
                        </div>

                        <!-- Summary Report -->
                        <div id="summary-report" class="tab-content active">
                            <h3>Ringkasan Periode <?php echo date('Y'); ?></h3>
                            
                            <?php
                            // Get monthly statistics
                            $monthly_stats = [];
                            for($i = 1; $i <= 12; $i++) {
                                $month = str_pad($i, 2, '0', STR_PAD_LEFT);
                                $year = date('Y');
                                
                                // Santri registrations
                                $result = $conn->query("SELECT COUNT(*) as total FROM santri 
                                    WHERE MONTH(created_at) = $i AND YEAR(created_at) = $year");
                                $monthly_stats[$i]['santri'] = $result->fetch_assoc()['total'];
                                
                                // Payments
                                $result = $conn->query("SELECT COALESCE(SUM(jumlah), 0) as total FROM pembayaran 
                                    WHERE status = 'verified' AND MONTH(created_at) = $i AND YEAR(created_at) = $year");
                                $monthly_stats[$i]['payment'] = $result->fetch_assoc()['total'];
                            }
                            ?>
                            
                            <div class="stats-container">
                                <div class="stat-card">
                                    <div class="stat-icon blue">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div class="stat-details">
                                        <h3><?php echo number_format($stats['total_santri']); ?></h3>
                                        <p>Total Santri Tahun Ini</p>
                                    </div>
                                </div>
                                
                                <div class="stat-card">
                                    <div class="stat-icon green">
                                        <i class="fas fa-money-bill"></i>
                                    </div>
                                    <div class="stat-details">
                                        <h3>Rp <?php echo number_format($stats['total_pembayaran']); ?></h3>
                                        <p>Total Pembayaran</p>
                                    </div>
                                </div>
                                
                                <div class="stat-card">
                                    <div class="stat-icon orange">
                                        <i class="fas fa-percentage"></i>
                                    </div>
                                    <div class="stat-details">
                                        <h3>Rp <?php echo number_format($stats['total_komisi']); ?></h3>
                                        <p>Total Komisi Affiliate</p>
                                    </div>
                                </div>
                            </div>
                            
                            <h4 style="margin-top: 30px;">Grafik Pendaftaran Bulanan</h4>
                            <canvas id="registrationChart" style="max-height: 400px;"></canvas>
                        </div>

                        <!-- Santri Report -->
                        <div id="santri-report" class="tab-content">
                            <h3>Laporan Data Santri</h3>
                            
                            <div class="form-row" style="margin-bottom: 20px;">
                                <div class="form-group">
                                    <label>Dari Tanggal</label>
                                    <input type="date" id="santriReportFrom">
                                </div>
                                <div class="form-group">
                                    <label>Sampai Tanggal</label>
                                    <input type="date" id="santriReportTo">
                                </div>
                                <div class="form-group">
                                    <label>Jenjang</label>
                                    <select id="santriReportJenjang">
                                        <option value="">Semua Jenjang</option>
                                        <?php foreach($jenjang_names as $key => $name): ?>
                                        <option value="<?php echo $key; ?>"><?php echo $name; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button class="btn btn-primary" onclick="generateSantriReport()">
                                        <i class="fas fa-search"></i> Generate
                                    </button>
                                    <button class="btn btn-success" onclick="exportSantriReport()">
                                        <i class="fas fa-file-excel"></i> Export
                                    </button>
                                </div>
                            </div>
                            
                            <div id="santriReportResult"></div>
                        </div>

                        <!-- Financial Report -->
                        <div id="keuangan-report" class="tab-content">
                            <h3>Laporan Keuangan</h3>
                            
                            <div class="form-row" style="margin-bottom: 20px;">
                                <div class="form-group">
                                    <label>Periode</label>
                                    <select id="financeReportPeriod">
                                        <option value="daily">Harian</option>
                                        <option value="weekly">Mingguan</option>
                                        <option value="monthly" selected>Bulanan</option>
                                        <option value="yearly">Tahunan</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Bulan</label>
                                    <input type="month" id="financeReportMonth" value="<?php echo date('Y-m'); ?>">
                                </div>
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button class="btn btn-primary" onclick="generateFinanceReport()">
                                        <i class="fas fa-search"></i> Generate
                                    </button>
                                    <button class="btn btn-success" onclick="exportFinanceReport()">
                                        <i class="fas fa-file-excel"></i> Export
                                    </button>
                                </div>
                            </div>
                            
                            <div id="financeReportResult"></div>
                        </div>

                        <!-- Affiliate Report -->
                        <div id="affiliate-report" class="tab-content">
                            <h3>Laporan Affiliate</h3>
                            
                            <div class="table-responsive">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Affiliate</th>
                                            <th>Kode Referral</th>
                                            <th>Total Referral</th>
                                            <th>Total Komisi</th>
                                            <th>Sudah Dicairkan</th>
                                            <th>Saldo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $affiliate_report = $conn->query("SELECT a.*, 
                                            (SELECT COUNT(*) FROM santri WHERE kode_referral = a.kode_referral) as total_referral
                                            FROM affiliate a ORDER BY a.total_komisi DESC");
                                        $no = 1;
                                        while($row = $affiliate_report->fetch_assoc()): 
                                        ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo $row['nama_lengkap']; ?></td>
                                            <td><?php echo $row['kode_referral']; ?></td>
                                            <td><?php echo number_format($row['total_referral']); ?></td>
                                            <td>Rp <?php echo number_format($row['total_komisi']); ?></td>
                                            <td>Rp <?php echo number_format($row['komisi_dicairkan']); ?></td>
                                            <td>Rp <?php echo number_format($row['saldo_komisi']); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Settings Section -->
                <div id="settings-section" class="page-section" style="display: none;">
                    <div class="content-section">
                        <div class="section-header">
                            <h2 class="section-title">Pengaturan Sistem</h2>
                        </div>
                        
                        <div class="tabs">
                            <button class="tab active" onclick="showSettingTab('general')">Umum</button>
                            <button class="tab" onclick="showSettingTab('payment')">Pembayaran</button>
                            <button class="tab" onclick="showSettingTab('notification')">Notifikasi</button>
                            <button class="tab" onclick="showSettingTab('biaya')">Biaya Pendidikan</button>
                        </div>

                        <form id="settingsForm" method="POST">
                            <input type="hidden" name="action" value="update_settings">
                            
                            <!-- General Settings -->
                            <div id="general-settings" class="tab-content active">
                                <div class="form-group">
                                    <label>Nama Lembaga</label>
                                    <input type="text" name="nama_lembaga" value="<?php echo $settings['nama_lembaga'] ?? ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Alamat</label>
                                    <textarea name="alamat" rows="3" required><?php echo $settings['alamat'] ?? ''; ?></textarea>
                                </div>
                                <div class="form-group">
                                    <label>Telepon</label>
                                    <input type="text" name="telepon" value="<?php echo $settings['telepon'] ?? ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" value="<?php echo $settings['email'] ?? ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Website</label>
                                    <input type="text" name="website" value="<?php echo $settings['website'] ?? ''; ?>">
                                </div>
                            </div>

                            <!-- Payment Settings -->
                            <div id="payment-settings" class="tab-content">
                                <div class="form-group">
                                    <label>Nama Bank</label>
                                    <input type="text" name="bank_nama" value="<?php echo $settings['bank_nama'] ?? ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>No. Rekening</label>
                                    <input type="text" name="bank_rekening" value="<?php echo $settings['bank_rekening'] ?? ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Atas Nama</label>
                                    <input type="text" name="bank_atas_nama" value="<?php echo $settings['bank_atas_nama'] ?? ''; ?>" required>
                                </div>
                                <div class="form-group">
                                    <label>Komisi Referral (%)</label>
                                    <input type="number" name="komisi_referral" value="<?php echo $settings['komisi_referral'] ?? '10'; ?>" min="0" max="100" required>
                                </div>
                                <div class="form-group">
                                    <label>Payment Gateway</label>
                                    <select name="payment_gateway">
                                        <option value="manual" <?php echo ($settings['payment_gateway'] ?? '') == 'manual' ? 'selected' : ''; ?>>Manual Transfer</option>
                                        <option value="midtrans" <?php echo ($settings['payment_gateway'] ?? '') == 'midtrans' ? 'selected' : ''; ?>>Midtrans</option>
                                        <option value="xendit" <?php echo ($settings['payment_gateway'] ?? '') == 'xendit' ? 'selected' : ''; ?>>Xendit</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Payment API Key</label>
                                    <input type="text" name="payment_key" value="<?php echo $settings['payment_key'] ?? ''; ?>" placeholder="Optional untuk payment gateway">
                                </div>
                            </div>

                            <!-- Notification Settings -->
                            <div id="notification-settings" class="tab-content">
                                <div class="form-group">
                                    <label>WhatsApp API Key</label>
                                    <input type="text" name="wa_api_key" value="<?php echo $settings['wa_api_key'] ?? ''; ?>" placeholder="API Key untuk WhatsApp Gateway">
                                </div>
                                <div class="form-group">
                                    <label>WhatsApp Sender</label>
                                    <input type="text" name="wa_sender" value="<?php echo $settings['wa_sender'] ?? ''; ?>" placeholder="Nomor pengirim WhatsApp">
                                </div>
                                <div class="form-group">
                                    <label>SMTP Host</label>
                                    <input type="text" name="smtp_host" value="<?php echo $settings['smtp_host'] ?? ''; ?>" placeholder="smtp.gmail.com">
                                </div>
                                <div class="form-group">
                                    <label>SMTP Port</label>
                                    <input type="text" name="smtp_port" value="<?php echo $settings['smtp_port'] ?? '587'; ?>">
                                </div>
                                <div class="form-group">
                                    <label>SMTP Username</label>
                                    <input type="text" name="smtp_user" value="<?php echo $settings['smtp_user'] ?? ''; ?>" placeholder="Email untuk SMTP">
                                </div>
                                <div class="form-group">
                                    <label>SMTP Password</label>
                                    <input type="password" name="smtp_pass" value="<?php echo $settings['smtp_pass'] ?? ''; ?>" placeholder="Password SMTP">
                                </div>
                            </div>

                            <!-- Biaya Pendidikan Settings -->
                            <div id="biaya-settings" class="tab-content">
                                <button type="button" class="btn btn-primary btn-sm" onclick="showAddBiayaModal()">
                                    <i class="fas fa-plus"></i> Tambah Biaya
                                </button>
                                
                                <div class="table-responsive" style="margin-top: 20px;">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Jenjang</th>
                                                <th>Jenis Biaya</th>
                                                <th>Nominal</th>
                                                <th>Keterangan</th>
                                                <th>Status</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $biaya_result = $conn->query("SELECT * FROM biaya_pendidikan ORDER BY jenjang, jenis_biaya");
                                            while($biaya = $biaya_result->fetch_assoc()):
                                            ?>
                                            <tr>
                                                <td><?php echo $biaya['jenjang']; ?></td>
                                                <td><?php echo $biaya['jenis_biaya']; ?></td>
                                                <td>Rp <?php echo number_format($biaya['nominal']); ?></td>
                                                <td><?php echo $biaya['keterangan']; ?></td>
                                                <td>
                                                    <?php if($biaya['status'] == 'aktif'): ?>
                                                        <span class="badge badge-success">Aktif</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-danger">Nonaktif</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <button class="btn btn-info btn-sm" onclick="editBiaya(<?php echo $biaya['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-danger btn-sm" onclick="deleteBiaya(<?php echo $biaya['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Simpan Pengaturan
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modals -->
    <!-- [Semua modal yang diperlukan akan saya tambahkan di bagian selanjutnya] -->
    <!-- Modals -->
    <!-- Add Panitia Modal -->
    <div class="modal" id="addPanitiaModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Panitia</h2>
                <button class="modal-close" onclick="closeModal('addPanitiaModal')">&times;</button>
            </div>
            <form id="addPanitiaForm">
                <input type="hidden" name="action" value="add_panitia">
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>No. HP *</label>
                    <input type="text" name="no_hp" required>
                </div>
                <div class="form-group">
                    <label>Jabatan *</label>
                    <input type="text" name="jabatan" required>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Panitia Modal -->
    <div class="modal" id="editPanitiaModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Edit Panitia</h2>
                <button class="modal-close" onclick="closeModal('editPanitiaModal')">&times;</button>
            </div>
            <form id="editPanitiaForm">
                <input type="hidden" name="action" value="update_panitia">
                <input type="hidden" name="id" id="editPanitiaId">
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" id="editPanitiaNama" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="editPanitiaEmail" required>
                </div>
                <div class="form-group">
                    <label>No. HP *</label>
                    <input type="text" name="no_hp" id="editPanitiaHp" required>
                </div>
                <div class="form-group">
                    <label>Jabatan *</label>
                    <input type="text" name="jabatan" id="editPanitiaJabatan" required>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update
                </button>
            </form>
        </div>
    </div>

    <!-- Add Affiliate Modal -->
    <div class="modal" id="addAffiliateModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Affiliate</h2>
                <button class="modal-close" onclick="closeModal('addAffiliateModal')">&times;</button>
            </div>
            <form id="addAffiliateForm">
                <input type="hidden" name="action" value="add_affiliate">
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" required>
                </div>
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>No. HP *</label>
                    <input type="text" name="no_hp" required>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Bank</label>
                    <input type="text" name="bank" placeholder="Nama Bank">
                </div>
                <div class="form-group">
                    <label>No. Rekening</label>
                    <input type="text" name="no_rekening">
                </div>
                <div class="form-group">
                    <label>Nama Rekening</label>
                    <input type="text" name="nama_rekening">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Affiliate Modal -->
    <div class="modal" id="editAffiliateModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Edit Affiliate</h2>
                <button class="modal-close" onclick="closeModal('editAffiliateModal')">&times;</button>
            </div>
            <form id="editAffiliateForm">
                <input type="hidden" name="action" value="update_affiliate">
                <input type="hidden" name="id" id="editAffiliateId">
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" id="editAffiliateNama" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="editAffiliateEmail" required>
                </div>
                <div class="form-group">
                    <label>No. HP *</label>
                    <input type="text" name="no_hp" id="editAffiliateHp" required>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" id="editAffiliateAlamat" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Bank</label>
                    <input type="text" name="bank" id="editAffiliateBank">
                </div>
                <div class="form-group">
                    <label>No. Rekening</label>
                    <input type="text" name="no_rekening" id="editAffiliateRekening">
                </div>
                <div class="form-group">
                    <label>Nama Rekening</label>
                    <input type="text" name="nama_rekening" id="editAffiliateNamaRekening">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update
                </button>
            </form>
        </div>
    </div>

    <!-- Add Pengumuman Modal -->
    <div class="modal" id="addPengumumanModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Pengumuman</h2>
                <button class="modal-close" onclick="closeModal('addPengumumanModal')">&times;</button>
            </div>
            <form id="addPengumumanForm">
                <input type="hidden" name="action" value="add_pengumuman">
                <div class="form-group">
                    <label>Judul *</label>
                    <input type="text" name="judul" required>
                </div>
                <div class="form-group">
                    <label>Isi Pengumuman *</label>
                    <textarea name="isi" rows="5" required></textarea>
                </div>
                <div class="form-group">
                    <label>Target *</label>
                    <select name="target" required>
                        <option value="semua">Semua</option>
                        <option value="santri">Santri</option>
                        <option value="affiliate">Affiliate</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai">
                </div>
                <div class="form-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai">
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Pengumuman Modal -->
    <div class="modal" id="editPengumumanModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Edit Pengumuman</h2>
                <button class="modal-close" onclick="closeModal('editPengumumanModal')">&times;</button>
            </div>
            <form id="editPengumumanForm">
                <input type="hidden" name="action" value="update_pengumuman">
                <input type="hidden" name="id" id="editPengumumanId">
                <div class="form-group">
                    <label>Judul *</label>
                    <input type="text" name="judul" id="editPengumumanJudul" required>
                </div>
                <div class="form-group">
                    <label>Isi Pengumuman *</label>
                    <textarea name="isi" id="editPengumumanIsi" rows="5" required></textarea>
                </div>
                <div class="form-group">
                    <label>Target *</label>
                    <select name="target" id="editPengumumanTarget" required>
                        <option value="semua">Semua</option>
                        <option value="santri">Santri</option>
                        <option value="affiliate">Affiliate</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tanggal Mulai</label>
                    <input type="date" name="tanggal_mulai" id="editPengumumanMulai">
                </div>
                <div class="form-group">
                    <label>Tanggal Selesai</label>
                    <input type="date" name="tanggal_selesai" id="editPengumumanSelesai">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="editPengumumanStatus">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update
                </button>
            </form>
        </div>
    </div>

    <!-- Add Biaya Modal -->
    <div class="modal" id="addBiayaModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Tambah Biaya Pendidikan</h2>
                <button class="modal-close" onclick="closeModal('addBiayaModal')">&times;</button>
            </div>
            <form id="addBiayaForm">
                <input type="hidden" name="action" value="add_biaya">
                <div class="form-group">
                    <label>Jenjang *</label>
                    <select name="jenjang" required>
                        <option value="TK">TK</option>
                        <option value="SD">SD</option>
                        <option value="SMP">SMP</option>
                        <option value="PKBM_A">PKBM Paket A</option>
                        <option value="PKBM_B">PKBM Paket B</option>
                        <option value="PKBM_C">PKBM Paket C</option>
                        <option value="LPQ">LPQ</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jenis Biaya *</label>
                    <input type="text" name="jenis_biaya" required placeholder="Contoh: SPP Bulanan">
                </div>
                <div class="form-group">
                    <label>Nominal *</label>
                    <input type="number" name="nominal" required min="0">
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="keterangan" rows="3"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Biaya Modal -->
    <div class="modal" id="editBiayaModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Edit Biaya Pendidikan</h2>
                <button class="modal-close" onclick="closeModal('editBiayaModal')">&times;</button>
            </div>
            <form id="editBiayaForm">
                <input type="hidden" name="action" value="update_biaya">
                <input type="hidden" name="id" id="editBiayaId">
                <div class="form-group">
                    <label>Jenjang *</label>
                    <select name="jenjang" id="editBiayaJenjang" required>
                        <option value="TK">TK</option>
                        <option value="SD">SD</option>
                        <option value="SMP">SMP</option>
                        <option value="PKBM_A">PKBM Paket A</option>
                        <option value="PKBM_B">PKBM Paket B</option>
                        <option value="PKBM_C">PKBM Paket C</option>
                        <option value="LPQ">LPQ</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jenis Biaya *</label>
                    <input type="text" name="jenis_biaya" id="editBiayaJenis" required>
                </div>
                <div class="form-group">
                    <label>Nominal *</label>
                    <input type="number" name="nominal" id="editBiayaNominal" required min="0">
                </div>
                <div class="form-group">
                    <label>Keterangan</label>
                    <textarea name="keterangan" id="editBiayaKeterangan" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="editBiayaStatus">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Update
                </button>
            </form>
        </div>
    </div>

    <!-- View Santri Modal -->
    <div class="modal" id="viewSantriModal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h2 class="modal-title">Detail Santri</h2>
                <button class="modal-close" onclick="closeModal('viewSantriModal')">&times;</button>
            </div>
            <div id="santriDetailContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- View Affiliate Modal -->
    <div class="modal" id="viewAffiliateModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title">Detail Affiliate</h2>
                <button class="modal-close" onclick="closeModal('viewAffiliateModal')">&times;</button>
            </div>
            <div id="affiliateDetailContent">
                <!-- Content will be loaded dynamically -->
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Toggle Sidebar
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        }

        // Menu Navigation
        document.querySelectorAll('.menu-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const target = this.getAttribute('data-target');
                showSection(target);
                
                // Update active menu
                document.querySelectorAll('.menu-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Show Section
        function showSection(section) {
            document.querySelectorAll('.page-section').forEach(s => s.style.display = 'none');
            const targetSection = document.getElementById(section + '-section');
            if(targetSection) {
                targetSection.style.display = 'block';
                
                // Load data for specific sections
                if(section === 'santri') loadSantriData();
                else if(section === 'panitia') loadPanitiaData();
                else if(section === 'affiliate') loadAffiliateData();
                else if(section === 'pembayaran') loadPembayaranData();
            }
        }

        // Tab Navigation
        function showSettingTab(tab) {
            document.querySelectorAll('#settings-section .tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('#settings-section .tab').forEach(t => t.classList.remove('active'));
            document.getElementById(tab + '-settings').classList.add('active');
            event.target.classList.add('active');
        }

        function showReportTab(tab) {
            document.querySelectorAll('#laporan-section .tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('#laporan-section .tab').forEach(t => t.classList.remove('active'));
            document.getElementById(tab + '-report').classList.add('active');
            event.target.classList.add('active');
        }

        // Modal Functions
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function showAddPanitiaModal() {
            document.getElementById('addPanitiaForm').reset();
            showModal('addPanitiaModal');
        }

        function showAddAffiliateModal() {
            document.getElementById('addAffiliateForm').reset();
            showModal('addAffiliateModal');
        }

        function showAddPengumumanModal() {
            document.getElementById('addPengumumanForm').reset();
            showModal('addPengumumanModal');
        }

        function showAddBiayaModal() {
            document.getElementById('addBiayaForm').reset();
            showModal('addBiayaModal');
        }

        // Load Data Functions
        function loadSantriData() {
            const search = document.getElementById('searchSantri')?.value || '';
            const jenjang = document.getElementById('filterJenjang')?.value || '';
            const status = document.getElementById('filterStatus')?.value || '';
            
            fetch(`dashboard-admin.php?ajax=get_santri&search=${search}&jenjang=${jenjang}&status=${status}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        const tbody = document.getElementById('santriTableBody');
                        tbody.innerHTML = '';
                        
                        data.data.forEach((santri, index) => {
                            const statusBadge = santri.status_verifikasi === 'verified' ? 
                                '<span class="badge badge-success">Terverifikasi</span>' :
                                santri.status_verifikasi === 'pending' ?
                                '<span class="badge badge-warning">Pending</span>' :
                                '<span class="badge badge-danger">Ditolak</span>';
                            
                            const paymentStatus = santri.status_santri;
                            let paymentBadge = '<span class="badge badge-warning">' + paymentStatus + '</span>';
                            if(paymentStatus === 'Aktif') paymentBadge = '<span class="badge badge-success">' + paymentStatus + '</span>';
                            else if(paymentStatus === 'Belum Bayar') paymentBadge = '<span class="badge badge-danger">' + paymentStatus + '</span>';
                            
                            tbody.innerHTML += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${santri.kode_pendaftaran}</td>
                                    <td>${santri.nama_lengkap}</td>
                                    <td><span class="badge badge-info">${santri.jenjang}</span></td>
                                    <td>${santri.jenis_kelamin || '-'}</td>
                                    <td>${santri.asal_sekolah || '-'}</td>
                                    <td>${statusBadge}</td>
                                    <td>${paymentBadge}</td>
                                    <td>${santri.kode_referral || '-'}</td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-info btn-sm" onclick="viewSantri(${santri.id})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            ${santri.status_verifikasi === 'pending' ? `
                                                <button class="btn btn-success btn-sm" onclick="verifySantri(${santri.id}, 'verified')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button class="btn btn-danger btn-sm" onclick="verifySantri(${santri.id}, 'rejected')">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            ` : ''}
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                })
                .catch(error => console.error('Error loading santri:', error));
        }

        function loadPanitiaData() {
            fetch('dashboard-admin.php?ajax=get_panitia')
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        const tbody = document.getElementById('panitiaTableBody');
                        tbody.innerHTML = '';
                        
                        data.data.forEach((panitia, index) => {
                            const statusBadge = panitia.status === 'aktif' ? 
                                '<span class="badge badge-success">Aktif</span>' :
                                '<span class="badge badge-danger">Nonaktif</span>';
                            
                            tbody.innerHTML += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${panitia.username}</td>
                                    <td>${panitia.nama_lengkap || '-'}</td>
                                    <td>${panitia.email || '-'}</td>
                                    <td>${panitia.no_hp || '-'}</td>
                                    <td>${panitia.jabatan || '-'}</td>
                                    <td>${statusBadge}</td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-info btn-sm" onclick="editPanitia(${panitia.id})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-warning btn-sm" onclick="togglePanitiaStatus(${panitia.id}, '${panitia.status === 'aktif' ? 'nonaktif' : 'aktif'}')">
                                                <i class="fas fa-toggle-${panitia.status === 'aktif' ? 'on' : 'off'}"></i>
                                            </button>
                                            <button class="btn btn-danger btn-sm" onclick="deletePanitia(${panitia.id})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                })
                .catch(error => console.error('Error loading panitia:', error));
        }

        function loadAffiliateData() {
            fetch('dashboard-admin.php?ajax=get_affiliate')
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        const tbody = document.getElementById('affiliateTableBody');
                        tbody.innerHTML = '';
                        
                        data.data.forEach((affiliate, index) => {
                            const statusBadge = affiliate.status === 'aktif' ? 
                                '<span class="badge badge-success">Aktif</span>' :
                                '<span class="badge badge-danger">Nonaktif</span>';
                            
                            tbody.innerHTML += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${affiliate.nama_lengkap}</td>
                                    <td>${affiliate.email}</td>
                                    <td>${affiliate.no_hp}</td>
                                    <td>${affiliate.kode_referral}</td>
                                    <td>${affiliate.total_referral || 0}</td>
                                    <td>Rp ${formatNumber(affiliate.total_komisi || 0)}</td>
                                    <td>Rp ${formatNumber(affiliate.saldo_komisi || 0)}</td>
                                    <td>${statusBadge}</td>
                                    <td>
                                        <div class="btn-group">
                                            <button class="btn btn-info btn-sm" onclick="viewAffiliate(${affiliate.id})">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <button class="btn btn-warning btn-sm" onclick="editAffiliate(${affiliate.id})">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <button class="btn btn-warning btn-sm" onclick="toggleAffiliateStatus(${affiliate.id}, '${affiliate.status === 'aktif' ? 'nonaktif' : 'aktif'}')">
                                                <i class="fas fa-toggle-${affiliate.status === 'aktif' ? 'on' : 'off'}"></i>
                                            </button>
                                            <button class="btn btn-danger btn-sm" onclick="deleteAffiliate(${affiliate.id})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                })
                .catch(error => console.error('Error loading affiliate:', error));
        }

        function loadPembayaranData() {
            const status = document.getElementById('filterPaymentStatus')?.value || '';
            const jenis = document.getElementById('filterPaymentType')?.value || '';
            const date = document.getElementById('filterPaymentDate')?.value || '';
            
            fetch(`dashboard-admin.php?ajax=get_pembayaran&status=${status}&jenis=${jenis}&date=${date}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        const tbody = document.getElementById('pembayaranTableBody');
                        tbody.innerHTML = '';
                        
                        data.data.forEach((payment, index) => {
                            let statusBadge = '';
                            if(payment.status === 'verified') statusBadge = '<span class="badge badge-success">Verified</span>';
                            else if(payment.status === 'pending') statusBadge = '<span class="badge badge-warning">Pending</span>';
                            else statusBadge = '<span class="badge badge-danger">Rejected</span>';
                            
                            tbody.innerHTML += `
                                <tr>
                                    <td>${index + 1}</td>
                                    <td>${formatDate(payment.created_at)}</td>
                                    <td>${payment.kode_pendaftaran}</td>
                                    <td>${payment.nama_lengkap}</td>
                                    <td>${payment.jenis_pembayaran === 'pendaftaran' ? 'Pendaftaran' : 'Daftar Ulang'}</td>
                                    <td>Rp ${formatNumber(payment.jumlah)}</td>
                                    <td>${payment.metode_pembayaran === 'transfer_manual' ? 'Transfer Manual' : 'Payment Gateway'}</td>
                                    <td>${statusBadge}</td>
                                    <td>${payment.verified_by ? 'Admin' : '-'}</td>
                                    <td>
                                        <div class="btn-group">
                                            ${payment.bukti_pembayaran ? `
                                                <button class="btn btn-info btn-sm" onclick="viewPaymentProof('${payment.bukti_pembayaran}')">
                                                    <i class="fas fa-image"></i>
                                                </button>
                                            ` : ''}
                                            ${payment.status === 'pending' ? `
                                                <button class="btn btn-success btn-sm" onclick="verifyPayment(${payment.id}, 'verified')">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                                <button class="btn btn-danger btn-sm" onclick="verifyPayment(${payment.id}, 'rejected')">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            ` : ''}
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });
                    }
                })
                .catch(error => console.error('Error loading pembayaran:', error));
        }

        // Action Functions
        function verifySantri(id, status) {
            if(confirm(`Yakin ingin ${status === 'verified' ? 'verifikasi' : 'tolak'} santri ini?`)) {
                const formData = new FormData();
                formData.append('action', 'verify_santri');
                formData.append('santri_id', id);
                formData.append('status', status);
                
                fetch('dashboard-admin.php', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if(data.success) {
                        loadSantriData();
                        location.reload();
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function verifyPayment(id, status) {
            if(confirm(`Yakin ingin ${status === 'verified' ? 'verifikasi' : 'tolak'} pembayaran ini?`)) {
                const formData = new FormData();
                formData.append('action', 'verify_payment');
                formData.append('payment_id', id);
                formData.append('status', status);
                
                fetch('dashboard-admin.php', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if(data.success) {
                        loadPembayaranData();
                        location.reload();
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function viewSantri(id) {
            fetch(`api-admin.php?action=get_santri_detail&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('santriDetailContent').innerHTML = data.html;
                        showModal('viewSantriModal');
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function viewPaymentProof(file) {
            window.open('uploads/pembayaran/' + file, '_blank');
        }

        function editPanitia(id) {
            fetch(`api-admin.php?action=edit_panitia&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('editPanitiaId').value = data.data.id;
                        document.getElementById('editPanitiaNama').value = data.data.nama_lengkap || '';
                        document.getElementById('editPanitiaEmail').value = data.data.email || '';
                        document.getElementById('editPanitiaHp').value = data.data.no_hp || '';
                        document.getElementById('editPanitiaJabatan').value = data.data.jabatan || '';
                        showModal('editPanitiaModal');
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function togglePanitiaStatus(id, status) {
            const formData = new FormData();
            formData.append('action', 'update_panitia_status');
            formData.append('panitia_id', id);
            formData.append('status', status);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) loadPanitiaData();
            })
            .catch(error => console.error('Error:', error));
        }

        function deletePanitia(id) {
            if(confirm('Yakin ingin menghapus panitia ini?')) {
                const formData = new FormData();
                formData.append('action', 'delete_panitia');
                formData.append('panitia_id', id);
                
                fetch('dashboard-admin.php', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if(data.success) loadPanitiaData();
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function viewAffiliate(id) {
            fetch(`api-admin.php?action=view_affiliate&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        const html = `
                            <table style="width: 100%;">
                                <tr><td><strong>Nama:</strong></td><td>${data.data.nama_lengkap}</td></tr>
                                <tr><td><strong>Email:</strong></td><td>${data.data.email}</td></tr>
                                <tr><td><strong>No HP:</strong></td><td>${data.data.no_hp}</td></tr>
                                <tr><td><strong>Alamat:</strong></td><td>${data.data.alamat || '-'}</td></tr>
                                <tr><td><strong>Kode Referral:</strong></td><td>${data.data.kode_referral}</td></tr>
                                <tr><td><strong>Total Santri Referral:</strong></td><td>${data.data.total_santri || 0}</td></tr>
                                <tr><td><strong>Total Komisi:</strong></td><td>Rp ${formatNumber(data.data.total_komisi || 0)}</td></tr>
                                <tr><td><strong>Komisi Dicairkan:</strong></td><td>Rp ${formatNumber(data.data.komisi_dicairkan || 0)}</td></tr>
                                <tr><td><strong>Saldo Komisi:</strong></td><td>Rp ${formatNumber(data.data.saldo_komisi || 0)}</td></tr>
                                <tr><td><strong>Bank:</strong></td><td>${data.data.bank || '-'}</td></tr>
                                <tr><td><strong>No Rekening:</strong></td><td>${data.data.no_rekening || '-'}</td></tr>
                                <tr><td><strong>Nama Rekening:</strong></td><td>${data.data.nama_rekening || '-'}</td></tr>
                            </table>
                        `;
                        document.getElementById('affiliateDetailContent').innerHTML = html;
                        showModal('viewAffiliateModal');
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function editAffiliate(id) {
            fetch(`api-admin.php?action=view_affiliate&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('editAffiliateId').value = data.data.id;
                        document.getElementById('editAffiliateNama').value = data.data.nama_lengkap;
                        document.getElementById('editAffiliateEmail').value = data.data.email;
                        document.getElementById('editAffiliateHp').value = data.data.no_hp;
                        document.getElementById('editAffiliateAlamat').value = data.data.alamat || '';
                        document.getElementById('editAffiliateBank').value = data.data.bank || '';
                        document.getElementById('editAffiliateRekening').value = data.data.no_rekening || '';
                        document.getElementById('editAffiliateNamaRekening').value = data.data.nama_rekening || '';
                        showModal('editAffiliateModal');
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function toggleAffiliateStatus(id, status) {
            const formData = new FormData();
            formData.append('action', 'update_affiliate_status');
            formData.append('affiliate_id', id);
            formData.append('status', status);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) loadAffiliateData();
            })
            .catch(error => console.error('Error:', error));
        }

        function deleteAffiliate(id) {
            if(confirm('Yakin ingin menghapus affiliate ini?')) {
                const formData = new FormData();
                formData.append('action', 'delete_affiliate');
                formData.append('affiliate_id', id);
                
                fetch('dashboard-admin.php', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if(data.success) loadAffiliateData();
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function editPengumuman(id) {
            fetch(`api-admin.php?action=edit_pengumuman&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('editPengumumanId').value = data.data.id;
                        document.getElementById('editPengumumanJudul').value = data.data.judul;
                        document.getElementById('editPengumumanIsi').value = data.data.isi;
                        document.getElementById('editPengumumanTarget').value = data.data.target;
                        document.getElementById('editPengumumanMulai').value = data.data.tanggal_mulai || '';
                        document.getElementById('editPengumumanSelesai').value = data.data.tanggal_selesai || '';
                        document.getElementById('editPengumumanStatus').value = data.data.status;
                        showModal('editPengumumanModal');
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function deletePengumuman(id) {
            if(confirm('Yakin ingin menghapus pengumuman ini?')) {
                const formData = new FormData();
                formData.append('action', 'delete_pengumuman');
                formData.append('id', id);
                
                fetch('dashboard-admin.php', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if(data.success) location.reload();
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function editBiaya(id) {
            fetch(`api-admin.php?action=edit_biaya&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        document.getElementById('editBiayaId').value = data.data.id;
                        document.getElementById('editBiayaJenjang').value = data.data.jenjang;
                        document.getElementById('editBiayaJenis').value = data.data.jenis_biaya;
                        document.getElementById('editBiayaNominal').value = data.data.nominal;
                        document.getElementById('editBiayaKeterangan').value = data.data.keterangan || '';
                        document.getElementById('editBiayaStatus').value = data.data.status;
                        showModal('editBiayaModal');
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function deleteBiaya(id) {
            if(confirm('Yakin ingin menghapus biaya ini?')) {
                const formData = new FormData();
                formData.append('action', 'delete_biaya');
                formData.append('id', id);
                
                fetch('dashboard-admin.php', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if(data.success) location.reload();
                })
                .catch(error => console.error('Error:', error));
            }
        }

        function approveWithdrawal(id, status) {
            if(confirm(`Yakin ingin ${status === 'approved' ? 'approve' : 'reject'} pencairan ini?`)) {
                const formData = new FormData();
                formData.append('action', 'approve_withdrawal');
                formData.append('withdrawal_id', id);
                formData.append('status', status);
                
                fetch('dashboard-admin.php', {
                    method: 'POST',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    alert(data.message);
                    if(data.success) location.reload();
                })
                .catch(error => console.error('Error:', error));
            }
        }

        // Export Functions
        function exportSantri() {
            const jenjang = document.getElementById('filterJenjang')?.value || '';
            const status = document.getElementById('filterStatus')?.value || '';
            window.open(`dashboard-admin.php?export=santri&format=excel&jenjang=${jenjang}&status=${status}`, '_blank');
        }

        function printSantri() {
            window.print();
        }

        function exportPembayaran() {
            const status = document.getElementById('filterPaymentStatus')?.value || '';
            const jenis = document.getElementById('filterPaymentType')?.value || '';
            const date = document.getElementById('filterPaymentDate')?.value || '';
            window.open(`dashboard-admin.php?export=pembayaran&format=excel&status=${status}&jenis=${jenis}&date=${date}`, '_blank');
        }

        // Filter Functions
        function filterSantri() {
            loadSantriData();
        }

        function filterPembayaran() {
            loadPembayaranData();
        }

        // Report Functions
        function generateSantriReport() {
            const from = document.getElementById('santriReportFrom').value;
            const to = document.getElementById('santriReportTo').value;
            const jenjang = document.getElementById('santriReportJenjang').value;
            
            fetch(`api-admin.php?action=generate_santri_report&from=${from}&to=${to}&jenjang=${jenjang}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        let html = '<table><thead><tr><th>Jenjang</th><th>Status</th><th>Jumlah</th></tr></thead><tbody>';
                        data.data.forEach(row => {
                            html += `<tr><td>${row.jenjang}</td><td>${row.status_verifikasi}</td><td>${row.total}</td></tr>`;
                        });
                        html += '</tbody></table>';
                        document.getElementById('santriReportResult').innerHTML = html;
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function exportSantriReport() {
            const from = document.getElementById('santriReportFrom').value;
            const to = document.getElementById('santriReportTo').value;
            const jenjang = document.getElementById('santriReportJenjang').value;
            window.open(`dashboard-admin.php?export=santri&format=excel&from=${from}&to=${to}&jenjang=${jenjang}`, '_blank');
        }

        function generateFinanceReport() {
            const period = document.getElementById('financeReportPeriod').value;
            const month = document.getElementById('financeReportMonth').value;
            
            fetch(`api-admin.php?action=generate_finance_report&period=${period}&month=${month}`)
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        let html = '<h4>Laporan Keuangan ' + month + '</h4>';
                        if(period === 'daily') {
                            html += '<table><thead><tr><th>Tanggal</th><th>Total Verified</th><th>Total Pending</th><th>Jumlah Transaksi</th></tr></thead><tbody>';
                            data.data.forEach(row => {
                                html += `<tr><td>${row.tanggal}</td><td>Rp ${formatNumber(row.total_verified)}</td><td>Rp ${formatNumber(row.total_pending)}</td><td>${row.total_transaksi}</td></tr>`;
                            });
                        } else {
                            const row = data.data[0];
                            html += '<table><tr><th>Total Verified</th><td>Rp ' + formatNumber(row.total_verified) + '</td></tr>';
                            html += '<tr><th>Total Pending</th><td>Rp ' + formatNumber(row.total_pending) + '</td></tr>';
                            html += '<tr><th>Total Transaksi</th><td>' + row.total_transaksi + '</td></tr>';
                            html += '<tr><th>Total Santri</th><td>' + row.total_santri + '</td></tr>';
                        }
                        html += '</tbody></table>';
                        document.getElementById('financeReportResult').innerHTML = html;
                    }
                })
                .catch(error => console.error('Error:', error));
        }

        function exportFinanceReport() {
            const period = document.getElementById('financeReportPeriod').value;
            const month = document.getElementById('financeReportMonth').value;
            window.open(`dashboard-admin.php?export=pembayaran&format=excel&period=${period}&month=${month}`, '_blank');
        }

        // Form Submissions
        document.getElementById('addPanitiaForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    closeModal('addPanitiaModal');
                    loadPanitiaData();
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.getElementById('editPanitiaForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    closeModal('editPanitiaModal');
                    loadPanitiaData();
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.getElementById('addAffiliateForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    closeModal('addAffiliateModal');
                    loadAffiliateData();
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.getElementById('editAffiliateForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    closeModal('editAffiliateModal');
                    loadAffiliateData();
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.getElementById('addPengumumanForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    closeModal('addPengumumanModal');
                    location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.getElementById('editPengumumanForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    closeModal('editPengumumanModal');
                    location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.getElementById('addBiayaForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    closeModal('addBiayaModal');
                    location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.getElementById('editBiayaForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) {
                    closeModal('editBiayaModal');
                    location.reload();
                }
            })
            .catch(error => console.error('Error:', error));
        });

        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            
            fetch('dashboard-admin.php', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                if(data.success) location.reload();
            })
            .catch(error => console.error('Error:', error));
        });

        // Utility Functions
        function formatNumber(num) {
            return new Intl.NumberFormat('id-ID').format(num);
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('id-ID') + ' ' + date.toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit'});
        }

        // Chart for Dashboard
        <?php if(isset($monthly_stats)): ?>
        const ctx = document.getElementById('registrationChart');
        if(ctx) {
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                    datasets: [{
                        label: 'Pendaftaran Santri',
                        data: <?php echo json_encode(array_column($monthly_stats, 'santri')); ?>,
                        borderColor: 'rgb(75, 192, 192)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        tension: 0.1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
        <?php endif; ?>
    </script>
</body>
</html>