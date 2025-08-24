<?php
session_start();
include("../db.php");

$appointment_id = intval($_GET['id'] ?? 0);
$data = [];

if ($appointment_id > 0) {
    $sql = "SELECT s.service_name 
            FROM appointment_services aps
            JOIN services s ON aps.service_id = s.service_id
            WHERE aps.appointment_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();
}
$conn->close();

header('Content-Type: application/json');
echo json_encode($data);
