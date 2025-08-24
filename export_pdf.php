<?php
session_start();
include("../db.php");

if (!isset($_SESSION['employee_id'])) {
    header("Location: login.php");
    exit;
}

require_once('../tcpdf/tcpdf.php'); // Adjust path if needed

$employee_id = $_SESSION['employee_id'];

$filter_name = trim($_GET['name'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_date = trim($_GET['date'] ?? '');

// Build SQL with filters
$sql = "
    SELECT a.appointment_id, a.appointment_date, a.start_time, a.total_price, a.status,
           c.first_name AS cust_first, c.last_name AS cust_last
    FROM appointments a
    JOIN customers c ON a.customer_id = c.customer_id
    WHERE a.employee_id = ? 
";

$params = [$employee_id];
$types = "i";

if ($filter_name !== '') {
    $sql .= " AND (c.first_name LIKE ? OR c.last_name LIKE ?)";
    $name_like = "%$filter_name%";
    $params[] = $name_like;
    $params[] = $name_like;
    $types .= "ss";
}

if ($filter_status !== '' && $filter_status !== 'all') {
    $sql .= " AND a.status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if ($filter_date !== '') {
    $sql .= " AND a.appointment_date = ?";
    $params[] = $filter_date;
    $types .= "s";
}

$sql .= " ORDER BY a.appointment_date DESC, a.start_time DESC";

$stmt = $conn->prepare($sql);
if ($stmt === false) {
    die("Prepare failed: " . htmlspecialchars($conn->error));
}

$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();


// Create new PDF document
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Set document info
$pdf->SetCreator('Barbershop System');
$pdf->SetAuthor('Barbershop');
$pdf->SetTitle('Appointments Report');
$pdf->SetSubject('Appointments');
$pdf->SetKeywords('Appointments, Report');

// Set default header data
$pdf->SetHeaderData('', 0, 'Appointments Report', '', [42, 157, 143], [42, 157, 143]);
$pdf->setFooterData([42, 157, 143], [42, 157, 143]);

// Set header and footer fonts
$pdf->setHeaderFont(['helvetica', '', 12]);
$pdf->setFooterFont(['helvetica', '', 8]);

// Set margins
$pdf->SetMargins(15, 27, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, 25);

// Set font
$pdf->SetFont('helvetica', '', 10);

// Add a page
$pdf->AddPage();

// Title
$pdf->Cell(0, 10, 'Appointments Report', 0, 1, 'C');
$pdf->Ln(5);

// Table header
$tbl_header = '<table border="1" cellpadding="5">
<tr style="background-color:#2a9d8f; color:#ffffff;">
    <th><b>Customer</b></th>
    <th><b>Date</b></th>
    <th><b>Time</b></th>
    <th><b>Total Price</b></th>
    <th><b>Status</b></th>
</tr>';

$tbl_body = '';
if ($result->num_rows === 0) {
    $tbl_body .= '<tr><td colspan="5" style="text-align:center;">No appointments found.</td></tr>';
} else {
    while ($row = $result->fetch_assoc()) {
        // Color code status text
        $status_text = ucfirst(htmlspecialchars($row['status']));
        switch ($row['status']) {
            case 'pending':
                $status_color = '#e76f51';
                break;
            case 'confirmed':
                $status_color = '#2a9d8f';
                break;
            case 'cancelled':
                $status_color = '#888888';
                break;
            default:
                $status_color = '#000000';
        }

        $tbl_body .= '<tr>
            <td>' . htmlspecialchars($row['cust_first'] . ' ' . $row['cust_last']) . '</td>
            <td>' . htmlspecialchars($row['appointment_date']) . '</td>
            <td>' . htmlspecialchars(substr($row['start_time'], 0, 5)) . '</td>
            <td>$' . number_format($row['total_price'], 2) . '</td>
            <td style="color:' . $status_color . ';">' . $status_text . '</td>
        </tr>';
    }
}

$tbl_footer = '</table>';

$pdf->writeHTML($tbl_header . $tbl_body . $tbl_footer, true, false, false, false, '');

// Output PDF
$pdf->Output('appointments_report.pdf', 'I');

$stmt->close();
$conn->close();
exit;
?>
