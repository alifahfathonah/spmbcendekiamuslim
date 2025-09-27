<?php
// export-laporan.php
session_start();
require_once 'config.php'; // Your database connection

// Check login
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'panitia') {
    header("Location: login.php");
    exit();
}

$type = $_GET['type'] ?? 'santri';
$format = $_GET['format'] ?? 'excel';
$date_from = $_GET['date_from'] ?? null;
$date_to = $_GET['date_to'] ?? null;

// Function to fetch data (can be reused from api-panitia.php or defined here)
function fetchDataForReport($conn, $type, $date_from, $date_to) {
    $data = [];
    $where_clause = "1=1";
    $params = [];
    $types = "";

    if ($date_from) {
        $where_clause .= " AND DATE(created_at) >= ?";
        $params[] = $date_from;
        $types .= "s";
    }
    if ($date_to) {
        $where_clause .= " AND DATE(created_at) <= ?";
        $params[] = $date_to;
        $types .= "s";
    }

    switch ($type) {
        case 'santri':
        case 'santri_detail':
            $sql = "SELECT * FROM santri WHERE " . $where_clause . " ORDER BY created_at DESC";
            $stmt = $conn->prepare($sql);
            if ($params) $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
        case 'pembayaran':
        case 'pembayaran_summary':
            $sql = "SELECT p.*, s.nama_lengkap, s.kode_pendaftaran, s.jenjang 
                    FROM pembayaran p 
                    JOIN santri s ON p.santri_id = s.id 
                    WHERE " . $where_clause . " ORDER BY p.created_at DESC";
            $stmt = $conn->prepare($sql);
            if ($params) $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
        case 'affiliate':
            $sql = "SELECT * FROM affiliate WHERE " . $where_clause . " ORDER BY total_komisi DESC";
            $stmt = $conn->prepare($sql);
            if ($params) $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
        case 'aktivitas_log':
            $sql = "SELECT * FROM activity_logs WHERE " . $where_clause . " ORDER BY created_at DESC";
            $stmt = $conn->prepare($sql);
            if ($params) $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $data[] = $row;
            }
            break;
        default:
            // Handle unknown report type
            header("Location: dashboard-panitia.php?page=laporan&error=unknown_report_type");
            exit();
    }
    return $data;
}

$report_data = fetchDataForReport($conn, $type, $date_from, $date_to);

if (empty($report_data)) {
    $_SESSION['message'] = ['success' => false, 'message' => 'Tidak ada data untuk laporan ini.'];
    header("Location: dashboard-panitia.php?page=laporan");
    exit();
}

switch ($format) {
    case 'excel':
        // Basic CSV export for simplicity, for real Excel (.xlsx) you need PhpSpreadsheet
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Ymd') . '.csv"');

        $output = fopen('php://output', 'w');

        // Write header row
        if (!empty($report_data)) {
            fputcsv($output, array_keys($report_data[0]));
        }

        // Write data rows
        foreach ($report_data as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        break;

    case 'pdf':
        // This requires a PDF library like Dompdf or FPDF
        // For demonstration, we'll just output a simple HTML table
        echo "<html><head><title>Laporan " . ucfirst($type) . "</title>";
        echo "<style>table { width: 100%; border-collapse: collapse; } th, td { border: 1px solid black; padding: 8px; text-align: left; } th { background-color: #f2f2f2; }</style>";
        echo "</head><body>";
        echo "<h1>Laporan " . ucfirst($type) . "</h1>";
        if ($date_from || $date_to) {
            echo "<p>Periode: " . ($date_from ?? 'Awal') . " - " . ($date_to ?? 'Sekarang') . "</p>";
        }
        echo "<table><thead><tr>";
        if (!empty($report_data)) {
            foreach (array_keys($report_data[0]) as $header) {
                echo "<th>" . htmlspecialchars($header) . "</th>";
            }
        }
        echo "</tr></thead><tbody>";
        foreach ($report_data as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</tbody></table></body></html>";
        // To actually generate a PDF, you would buffer this HTML and pass it to Dompdf
        // require_once 'vendor/autoload.php'; // If using Composer
        // use Dompdf\Dompdf;
        // $dompdf = new Dompdf();
        // $dompdf->loadHtml(ob_get_clean());
        // $dompdf->setPaper('A4', 'landscape');
        // $dompdf->render();
        // $dompdf->stream($type . '_report_' . date('Ymd') . '.pdf', array("Attachment" => true));
        break;

    case 'csv':
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="' . $type . '_report_' . date('Ymd') . '.csv"');

        $output = fopen('php://output', 'w');

        if (!empty($report_data)) {
            fputcsv($output, array_keys($report_data[0]));
        }

        foreach ($report_data as $row) {
            fputcsv($output, $row);
        }

        fclose($output);
        break;

    default:
        $_SESSION['message'] = ['success' => false, 'message' => 'Format laporan tidak valid.'];
        header("Location: dashboard-panitia.php?page=laporan");
        exit();
}
exit();
?>