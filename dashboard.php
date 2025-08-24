<?php
include 'header.php';
include 'sidebar.php';
include '../db.php';

session_start();

if (!isset($_SESSION['employee_id'])) {
    header("Location: login.php");
    exit;
}

$employee_id = $_SESSION['employee_id'];

// Fetch stats only for this staff
$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM appointments WHERE employee_id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$totalAppointments = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM appointments WHERE status = 'pending' AND employee_id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$pendingAppointments = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare("SELECT COUNT(*) AS total FROM appointments WHERE status = 'confirmed' AND employee_id = ?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$confirmedAppointments = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();
?>
<div class="main-content">
    <h2>Dashboard</h2>
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Total Appointments</h3>
            <p><?= $totalAppointments ?></p>
        </div>
        <div class="stat-card pending">
            <h3>Pending</h3>
            <p><?= $pendingAppointments ?></p>
        </div>
        <div class="stat-card confirmed">
            <h3>Confirmed</h3>
            <p><?= $confirmedAppointments ?></p>
        </div>
    </div>
</div>

<style>
.main-content {
    margin-left: 220px; /* sidebar width */
    padding: 20px;
    padding-top: 80px; /* header height */
    background: #f3f6f9;
    min-height: calc(100vh - 60px);
}

.main-content h2 {
    color: #264653;
    margin-bottom: 20px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.stat-card {
    background: white;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    animation: fadeIn 0.6s ease;
}

.stat-card h3 {
    font-size: 1.1em;
    color: #264653;
    margin-bottom: 10px;
}

.stat-card p {
    font-size: 2em;
    font-weight: bold;
    color: #264653;
}

.stat-card.pending { background: #f4a261; color: white; }
.stat-card.pending h3, .stat-card.pending p { color: white; }

.stat-card.confirmed { background: #2a9d8f; color: white; }
.stat-card.confirmed h3, .stat-card.confirmed p { color: white; }

.stat-card.customers { background: #e9c46a; color: white; }
.stat-card.customers h3, .stat-card.customers p { color: white; }

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-10px); }
    to { opacity: 1; transform: translateY(0); }
}
</style>
