<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'u262409127_spmbcm25');
define('DB_PASSWORD', '$B/@WfsyCv8P');
define('DB_NAME', 'u262409127_spmbcm25');

// Koneksi Database
$conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
if ($conn->connect_error) {
    die('Koneksi gagal: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Base URL
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
define('BASE_URL', $protocol . '://' . $host . '/');
?>