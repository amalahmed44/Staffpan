<?php
session_start();
include("../db.php");
include("header.php");
include("sidebar.php");

if (!isset($_SESSION['employee_id'])) {
    header("Location: login.php");
    exit;
}

$employee_id = $_SESSION['employee_id'];

$filter_name = trim($_GET['name'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$filter_date = trim($_GET['date'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $appointment_id = intval($_POST['appointment_id']);
    $new_status = $_POST['status'] ?? '';

    $allowed_status = ['pending', 'confirmed', 'cancelled'];
    if (in_array($new_status, $allowed_status)) {
        $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE appointment_id = ? AND employee_id = ?");
        $stmt->bind_param("sii", $new_status, $appointment_id, $employee_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['msg'] = "Appointment status updated successfully.";
        header("Location: appointments.php?" . http_build_query([
            'name' => $filter_name,
            'status' => $filter_status,
            'date' => $filter_date
        ]));
        exit;
    }
}

$sql = "
    SELECT a.appointment_id, a.appointment_date, a.start_time, a.total_price, a.status,
           c.first_name AS cust_first, c.last_name AS cust_last,
           GROUP_CONCAT(s.name SEPARATOR ', ') AS services
    FROM appointments a
    JOIN customers c ON a.customer_id = c.customer_id
    LEFT JOIN appointment_services aps ON a.appointment_id = aps.appointment_id
    LEFT JOIN services s ON aps.service_id = s.service_id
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

$sql .= " GROUP BY a.appointment_id
          ORDER BY a.appointment_date DESC, a.start_time DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$query_params = http_build_query([
    'name' => $filter_name,
    'status' => $filter_status,
    'date' => $filter_date
]);
?>

<style>
 body {
    font-family: Arial, sans-serif;
    background: #f3f6f9;
}
h1 {
    color: #264653;
    margin-top: 20px;
    text-align: center;
}
.filters {
    background: #fff;
    padding: 15px 20px;
    border-radius: 12px;
    margin: 20px auto;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    max-width: 900px;
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    justify-content: center;
}
.filters label {
    font-weight: 600;
    color: #264653;
}
.filters input[type="text"],
.filters input[type="date"],
.filters select {
    padding: 8px 10px;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 1em;
    min-width: 180px;
}
.filters button {
    background: #2a9d8f;
    border: none;
    color: white;
    padding: 10px 25px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.3s;
}
.filters button:hover {
    background: #21867a;
}
table {
    width: 90%;
    margin: 0 auto 30px auto;
    border-collapse: collapse;
    background: white;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}
th, td {
    padding: 14px 18px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}
th {
    background: #2a9d8f;
    color: green;
}
tbody tr:hover {
    background-color: #f1f9f8;
}
.status-pending {
    color: #e46f51;
    font-weight: 600;
}
.status-confirmed {
    color: #2a9d8f;
    font-weight: 600;
}
.status-cancelled {
    color: #888;
    font-weight: 600;
    text-decoration: line-through;
}
.actions button {
    padding: 6px 12px;
    background: #264653;
    color: white;
    border-radius: 6px;
    font-size: 0.9em;
    border: none;
    cursor: pointer;
    margin-right: 6px;
    transition: background 0.3s;
}
.actions button:hover {
    background: #1b2a36;
}
.message {
    text-align: center;
    margin-bottom: 20px;
    color: green;
    font-weight: 600;
}

/* Modal styling */
.modal-bg {
    position: fixed;
    top: 0; left: 0; right:0; bottom:0;
    background: rgba(0,0,0,0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}
.modal {
    background: white;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
    padding: 20px 30px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.3);
    position: relative;
}
.modal h2 {
    margin-top: 0;
    color: #264653;
}
.modal .close-btn {
    position: absolute;
    top: 12px;
    right: 15px;
    background: none;
    border: none;
    font-size: 22px;
    cursor: pointer;
    color: #888;
    transition: color 0.3s;
}
.modal .close-btn:hover {
    color: #264653;
}
.modal label {
    font-weight: 600;
    display: block;
    margin: 12px 0 6px 0;
}
.modal input[type="text"],
.modal select,
.modal textarea {
    width: 100%;
    padding: 8px 10px;
    border-radius: 6px;
    border: 1px solid #ccc;
    font-size: 1em;
}
.modal textarea {
    resize: vertical;
}
.modal form button {
    margin-top: 15px;
    background: #2a9d8f;
    border: none;
    color: white;
    padding: 10px 25px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.3s;
}
.modal form button:hover {
    background: #21867a;
}

/* Responsive */
@media (max-width: 700px) {
    .filters {
        flex-direction: column;
        align-items: center;
    }
    .filters input[type="text"],
    .filters input[type="date"],
    .filters select {
        width: 100%;
        max-width: 300px;
    }
    table, th, td {
        font-size: 0.9em;
    }
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}
th, td {
    border: 1px solid #ddd;
    padding: 10px;
    text-align: left;
}
th {
    background: #f5f5f5;
}
.actions button {
    padding: 6px 10px;
    margin-right: 5px;
}
.status-pending { color: orange; }
.status-confirmed { color: green; }
.status-cancelled { color: red; }
.filters {
    display: flex;
    gap: 15px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}
.filters input, .filters select {
    padding: 5px;
}
.modal-bg {
    display: none;
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(0,0,0,0.6);
    justify-content: center;
    align-items: center;
}
.modal {
    background: white;
    padding: 20px;
    border-radius: 8px;
    max-width: 400px;
    width: 100%;
}
.close-btn {
    float: right;
    cursor: pointer;
    background: none;
    border: none;
    font-size: 18px;
}

</style>

<div style="max-width: 900px; margin: 0 auto;">
    <h1>Appointments</h1>

    <?php if (!empty($_SESSION['msg'])): ?>
        <p style="color: green;"><?= htmlspecialchars($_SESSION['msg']) ?></p>
        <?php unset($_SESSION['msg']); ?>
    <?php endif; ?>

    <form class="filters" method="GET" action="appointments.php">
        <div>
            <label>Customer Name:</label><br>
            <input type="text" name="name" value="<?= htmlspecialchars($filter_name) ?>" placeholder="Search by name">
        </div>
        <div>
            <label>Status:</label><br>
            <select name="status">
                <option value="all" <?= ($filter_status === '' || $filter_status === 'all') ? 'selected' : '' ?>>All</option>
                <option value="pending" <?= $filter_status === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="confirmed" <?= $filter_status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div>
            <label>Date:</label><br>
            <input type="date" name="date" value="<?= htmlspecialchars($filter_date) ?>">
        </div>
        <div style="display: flex; align-items: flex-end;">
            <button type="submit">Filter</button>
        </div>
    </form>

    <!-- PDF Download Button -->
    <button id="downloadPDF" style="margin-top: 10px; padding: 8px 12px; background: #1b2a36; color: white; border: none; border-radius: 4px;">Download PDF</button>

    <table id="appointmentsTable">
        <thead>
            <tr>
                <th>Customer</th>
                <th>Date</th>
                <th>Time</th>
                <th>Total Price</th>
                <th>Status</th>
                <th>Services</th>
                <th class="exclude-pdf">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result->num_rows === 0): ?>
            <tr><td colspan="7" style="text-align:center;">No appointments found.</td></tr>
        <?php else: ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['cust_first'] . ' ' . $row['cust_last']) ?></td>
                    <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                    <td><?= htmlspecialchars(date("g:i A", strtotime($row['start_time']))) ?></td>
                    <td>$<?= number_format($row['total_price'], 2) ?></td>
                    <td class="status-<?= htmlspecialchars($row['status']) ?>"><?= ucfirst(htmlspecialchars($row['status'])) ?></td>
                    <td><?= htmlspecialchars($row['services'] ?? 'N/A') ?></td>
                    <td class="actions exclude-pdf">
                        <button class="view-btn" 
                            data-customer="<?= htmlspecialchars($row['cust_first'] . ' ' . $row['cust_last']) ?>"
                            data-date="<?= htmlspecialchars($row['appointment_date']) ?>"
                            data-time="<?= htmlspecialchars(date("g:i A", strtotime($row['start_time']))) ?>"
                            data-price="<?= number_format($row['total_price'], 2) ?>"
                            data-status="<?= htmlspecialchars($row['status']) ?>"
                            data-services="<?= htmlspecialchars($row['services'] ?? 'N/A') ?>"
                        >View</button>
                        <button class="edit-btn" 
                            data-id="<?= $row['appointment_id'] ?>"
                            data-status="<?= htmlspecialchars($row['status']) ?>"
                        >Edit</button>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- View Modal -->
<div class="modal-bg" id="viewModalBg">
    <div class="modal">
        <button class="close-btn" id="viewCloseBtn">&times;</button>
        <h2>Appointment Details</h2>
        <p><strong>Customer:</strong> <span id="viewCustomer"></span></p>
        <p><strong>Date:</strong> <span id="viewDate"></span></p>
        <p><strong>Time:</strong> <span id="viewTime"></span></p>
        <p><strong>Total Price:</strong> $<span id="viewPrice"></span></p>
        <p><strong>Status:</strong> <span id="viewStatus"></span></p>
        <p><strong>Services:</strong> <span id="viewServices"></span></p>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal-bg" id="editModalBg">
    <div class="modal">
        <button class="close-btn" id="editCloseBtn">&times;</button>
        <h2>Edit Appointment Status</h2>
        <form method="POST" action="appointments.php?<?= $query_params ?>">
            <input type="hidden" name="appointment_id" id="editAppointmentId">
            <label>Status</label>
            <select name="status" id="statusSelect" required>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <button type="submit" name="update_status">Update</button>
        </form>
    </div>
</div>

<!-- Scripts -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>
<script>
function openModal(m){ m.style.display='flex'; }
function closeModal(m){ m.style.display='none'; }

const viewModalBg=document.getElementById('viewModalBg');
const viewCloseBtn=document.getElementById('viewCloseBtn');
const viewCustomer=document.getElementById('viewCustomer');
const viewDate=document.getElementById('viewDate');
const viewTime=document.getElementById('viewTime');
const viewPrice=document.getElementById('viewPrice');
const viewStatus=document.getElementById('viewStatus');
const viewServices=document.getElementById('viewServices');

const editModalBg=document.getElementById('editModalBg');
const editCloseBtn=document.getElementById('editCloseBtn');
const editAppointmentId=document.getElementById('editAppointmentId');
const statusSelect=document.getElementById('statusSelect');

document.querySelectorAll('.view-btn').forEach(btn=>{
    btn.addEventListener('click',()=>{
        viewCustomer.textContent=btn.dataset.customer;
        viewDate.textContent=btn.dataset.date;
        viewTime.textContent=btn.dataset.time;
        viewPrice.textContent=btn.dataset.price;
        viewStatus.textContent=btn.dataset.status;
        viewServices.textContent=btn.dataset.services;
        openModal(viewModalBg);
    });
});

document.querySelectorAll('.edit-btn').forEach(btn=>{
    btn.addEventListener('click',()=>{
        editAppointmentId.value=btn.dataset.id;
        statusSelect.value=btn.dataset.status;
        openModal(editModalBg);
    });
});

viewCloseBtn.addEventListener('click',()=>closeModal(viewModalBg));
editCloseBtn.addEventListener('click',()=>closeModal(editModalBg));
window.addEventListener('click',e=>{
    if(e.target===viewModalBg) closeModal(viewModalBg);
    if(e.target===editModalBg) closeModal(editModalBg);
});

// PDF Export
document.getElementById('downloadPDF').addEventListener('click', function () {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();

    doc.text("Appointments Report", 14, 15);
    doc.autoTable({
        html: '#appointmentsTable',
        startY: 20,
        headStyles: { fillColor: [0, 123, 255] },
        columnStyles: {
            [6]: { cellWidth: 0, halign: 'center' } // Hide 'Actions' column
        },
        didParseCell: function (data) {
            if (data.column.index === 6) {
                data.cell.styles.cellWidth = 0;
                data.cell.text = '';
            }
        }
    });

    doc.save('appointments.pdf');
});
</script>

<?php
$stmt->close();
$conn->close();
?>
