<?php
session_start();
include 'database.php';
include 'function.php';

// Handle actions (Approve, Cancel, Mark as Done, Reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['AppointmentID'] ?? '';
    $action = $_POST['action'] ?? '';
    $reason = $_POST['reason'] ?? null;

    if ($id && $action) {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE appointment SET Status = 'Approved', PaymentStatus = 'Verified' WHERE AppointmentID = ?");
            $stmt->execute([$id]);
            echo "<script>alert('Appointment approved and payment verified.'); window.location.href='admin_dashboard.php';</script>";
            exit;
        } elseif ($action === 'reject') {
            $stmt = $pdo->prepare("UPDATE appointment SET Status = 'Rejected', PaymentStatus = 'Unverified', RejectReason = ? WHERE AppointmentID = ?");
            $stmt->execute([$reason, $id]);
            echo "<script>alert('Appointment rejected. Reason: " . addslashes($reason) . "'); window.location.href='admin_dashboard.php';</script>";
            exit;
        } elseif ($action === 'cancel') {
            $stmt = $pdo->prepare("UPDATE appointment SET Status = 'Cancelled' WHERE AppointmentID = ?");
            $stmt->execute([$id]);
            echo "<script>alert('Appointment cancelled.'); window.location.href='admin_dashboard.php';</script>";
            exit;
        } elseif ($action === 'done') {
            $stmt = $pdo->prepare("UPDATE appointment SET Status = 'Completed' WHERE AppointmentID = ?");
            $stmt->execute([$id]);
            echo "<script>alert('Appointment marked as done.'); window.location.href='admin_dashboard.php';</script>";
            exit;
        }
    }
}

// Handle search, filter, and date
$search = $_GET['search'] ?? '';
$filter = $_GET['filter'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Base query
$query = "
    SELECT a.AppointmentID, a.ReferenceNumber, a.Status, a.PaymentMethod, a.PaymentAmount,
           a.PaymentStatus, a.OfficialReceipt, a.RejectReason, t.SlotDate, t.SlotPeriod,
           s.StudentID, s.StudentNumber, s.FirstName, s.LastName
    FROM appointment a
    JOIN timeslot t ON a.TimeslotID = t.TimeslotID
    JOIN student s ON a.StudentID = s.StudentID
    WHERE 1
";

$params = [];

// Apply search
if ($search) {
    $query .= " AND (s.FirstName LIKE ? OR s.LastName LIKE ? OR s.StudentNumber LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

// Apply status filter
if ($filter && in_array($filter, ['Pending','Approved','Completed','Cancelled','Rejected','For Verification'])) {
    if ($filter === 'For Verification') {
        $query .= " AND a.PaymentStatus = 'Pending Verification' AND a.Status NOT IN ('Cancelled', 'Completed', 'Approved')";
    } else {
        $query .= " AND a.Status = ?";
        $params[] = $filter;
    }
}

// Apply date filter
if ($start_date) {
    $query .= " AND t.SlotDate >= ?";
    $params[] = $start_date;
}
if ($end_date) {
    $query .= " AND t.SlotDate <= ?";
    $params[] = $end_date;
}

$query .= " ORDER BY t.SlotDate DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Dashboard stats
$totalAppointments = $pdo->query("SELECT COUNT(*) FROM appointment")->fetchColumn();
$pendingAppointments = $pdo->query("SELECT COUNT(*) FROM appointment WHERE Status = 'Pending'")->fetchColumn();
$approvedAppointments = $pdo->query("SELECT COUNT(*) FROM appointment WHERE Status = 'Approved'")->fetchColumn();
$completedAppointments = $pdo->query("SELECT COUNT(*) FROM appointment WHERE Status = 'Completed'")->fetchColumn();
$cancelledAppointments = $pdo->query("SELECT COUNT(*) FROM appointment WHERE Status = 'Cancelled'")->fetchColumn();
$rejectedAppointments = $pdo->query("SELECT COUNT(*) FROM appointment WHERE Status = 'Rejected'")->fetchColumn();
$forVerification = $pdo->query("
    SELECT COUNT(*) FROM appointment 
    WHERE PaymentStatus = 'Pending Verification'
    AND Status NOT IN ('Cancelled', 'Completed', 'Approved')
")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
    /* === THEME VARIABLES === */
    :root {
        --bg: #f4f6f9;
        --card: #ffffff;
        --accent: #B22222;
        --accent-dark: #990000;
        --muted: #777;
        --text: #333;
        --border: #e2e6ee;
    }

    html, body {
        margin: 0;
        font-family: "Poppins", sans-serif;
        background: var(--bg);
        color: var(--text);
    }

    /* === PAGE LAYOUT === */
    .header {
        background: var(--card);
        padding: 20px 40px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .header h2 {
        margin: 0;
        font-size: 24px;
        font-weight: 600;
        color: var(--text);
    }

    .logout {
        background: var(--accent-dark);
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 10px 16px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s ease, transform 0.2s ease;
    }
    .logout:hover {
        background: var(--accent);
        
    
    }


    .container {
        max-width: 1900px;
        margin: 30px auto;
        padding: 0 40px;
        box-sizing: border-box;
    }

    /* === STATS CARDS === */
    .stats {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-box {
        background: var(--card);
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.05);
        padding: 20px;
        flex: 1 1 200px;
        text-align: center;
        cursor: pointer;
        transition: transform .1s ease, box-shadow .2s ease;
    }

    .stat-box:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    }

    .stat-box h3 {
        margin: 0;
        font-size: 15px;
        color: var(--muted);
        font-weight: 600;
    }

    .stat-box p {
        margin: 6px 0 0;
        font-size: 26px;
        font-weight: 700;
        color: var(--accent-dark);
    }

    /* === FILTERS === */
    .search-filter {
        background: var(--card);
        padding: 16px 20px;
        border-radius: 10px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.05);
        margin-bottom: 25px;
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    .search-filter input[type=text],
    .search-filter input[type=date] {
        padding: 10px 12px;
        border: 1px solid var(--border);
        border-radius: 8px;
        font-size: 14px;
        outline: none;
        transition: border .2s ease;
    }

    .search-filter input[type=text]:focus,
    .search-filter input[type=date]:focus {
        border-color: var(--accent);
    }

    .search-filter button {
        background: var(--accent);
        color: #fff;
        border: none;
        border-radius: 8px;
        padding: 10px 16px;
        font-size: 14px;
        cursor: pointer;
        transition: background .2s ease;
    }

    .search-filter button:hover {
        background: var(--accent-dark);
    }

    /* === TABLE === */
    table {
        width: 100%;
        border-collapse: collapse;
        background: var(--card);
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.05);
        overflow: hidden;
    }

    th, td {
        padding: 12px 15px;
        text-align: left;
        border-bottom: 1px solid var(--border);
        font-size: 14px;
    }

    th {
        background: #f8f9fc;
        font-weight: 600;
        color: var(--text);
    }

    tr:hover {
        background-color: #f9fbff;
    }

    .verify-row {
        background-color: #fff6e5;
    }

    img {
        width: 80px;
        border-radius: 6px;
        border: 1px solid var(--border);
    }

    /* === BUTTONS === */
    .btn {
        border: none;
        border-radius: 6px;
        padding: 6px 10px;
        font-size: 13px;
        cursor: pointer;
        color: #fff;
        transition: background .2s ease, transform .05s ease;
    }

    .btn:hover { transform: translateY(-1px); }

    .approve { background: #28a745; }
    .reject { background: #e67e22; }
    .view { background: #9C27B0; }

    /* Responsive */
    @media (max-width: 900px) {
        .stats { flex-direction: column; }
        .search-filter { flex-direction: column; align-items: flex-start; }
        .search-filter input, .search-filter button { width: 100%; }
    }
</style>
<script>
    function rejectWithReason(id) {
        const reason = prompt("Enter reason for rejection:");
        if (!reason || reason.trim() === "") {
            alert("Rejection reason is required.");
            return;
        }
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        form.innerHTML = `
            <input type="hidden" name="AppointmentID" value="${id}">
            <input type="hidden" name="reason" value="${reason}">
            <input type="hidden" name="action" value="reject">
        `;
        document.body.appendChild(form);
        form.submit();
    }

    function applyFilter(filter) {
        const url = new URL(window.location.href);
        url.searchParams.set('filter', filter);
        window.location.href = url.toString();
    }
</script>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <h2 style="color: #B22222;">Admin Dashboard</h2>
    <form action="logout.php" method="POST">
        <button type="submit" class="logout">Logout</button>
    </form>
</div>

<!-- MAIN CONTAINER -->
<div class="container">

    <!-- STATS -->
    <div class="stats">
        <div class="stat-box" onclick="applyFilter('')"><h3>Total Appointments</h3><p><?= $totalAppointments ?></p></div>
        <div class="stat-box" onclick="applyFilter('Pending')"><h3>Pending</h3><p><?= $pendingAppointments ?></p></div>
        <div class="stat-box" onclick="applyFilter('For Verification')"><h3>For Verification</h3><p><?= $forVerification ?></p></div>
        <div class="stat-box" onclick="applyFilter('Approved')"><h3>Approved</h3><p><?= $approvedAppointments ?></p></div>
        <div class="stat-box" onclick="applyFilter('Completed')"><h3>Completed</h3><p><?= $completedAppointments ?></p></div>
        <div class="stat-box" onclick="applyFilter('Cancelled')"><h3>Cancelled</h3><p><?= $cancelledAppointments ?></p></div>
        <div class="stat-box" onclick="applyFilter('Rejected')"><h3>Rejected</h3><p><?= $rejectedAppointments ?></p></div>
    </div>

    <!-- FILTERS -->
    <div class="search-filter">
        <form method="GET">
            <input type="text" name="search" placeholder="Search by name or student number" value="<?= htmlspecialchars($search) ?>">
            <label>From:</label>
            <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
            <label>To:</label>
            <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
            <?php if($filter) echo '<input type="hidden" name="filter" value="'.htmlspecialchars($filter).'">'; ?>
            <button type="submit">Search / Filter</button>
        </form>
    </div>

    <!-- TABLE -->
    <table>
        <tr>
            <th>No.</th>
            <th>Student ID</th>
            <th>Name</th>
            <th>Date</th>
            <th>Time</th>
            <th>Reference #</th>
            <th>Payment Mode</th>
            <th>Amount</th>
            <th>Proof of Payment</th>
            <th>Payment Status</th>
            <th>Appointment Status</th>
            <th>Action</th>
        </tr>

        <?php $no = 1; foreach ($appointments as $appt): ?>
        <?php $highlight = ($appt['PaymentStatus'] === 'Pending Verification' && !in_array($appt['Status'], ['Cancelled', 'Completed', 'Approved'])); ?>
        <tr class="<?= $highlight ? 'verify-row' : '' ?>">
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($appt['StudentNumber']) ?></td>
            <td><?= htmlspecialchars($appt['FirstName'] . ' ' . $appt['LastName']) ?></td>
            <td><?= date('M j, Y', strtotime($appt['SlotDate'])) ?></td>
            <td><?= ($appt['SlotPeriod'] == 'AM') ? '08:00 AM - 12:00 PM' : '01:00 PM - 05:00 PM' ?></td>
            <td><?= htmlspecialchars($appt['ReferenceNumber']) ?></td>
            <td><?= htmlspecialchars($appt['PaymentMethod']) ?></td>
            <td>
                <?php 
                if ($appt['Status'] === 'Pending') {
                    $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM appointment WHERE StudentID = ? AND Status = 'Completed'");
                    $stmt2->execute([$appt['StudentID']]);
                    $completedCount = $stmt2->fetchColumn();
                    echo ($completedCount == 0) ? 'Free' : '';
                } else {
                    echo ($appt['PaymentAmount'] > 0) ? '₱' . $appt['PaymentAmount'] : 'Free';
                }
                ?>
            </td>
            <td>
                <?php if ($appt['OfficialReceipt']): ?>
                    <img src="<?= htmlspecialchars($appt['OfficialReceipt']) ?>" alt="Proof">
                <?php else: ?> N/A <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($appt['PaymentStatus']) ?></td>
            <td><?= htmlspecialchars($appt['Status']) ?></td>
            <td>
    <?php 
    if (in_array($appt['Status'], ['Completed','Approved','Rejected'])): ?>
        <a href="view_details.php?id=<?= $appt['AppointmentID'] ?>" class="btn view">View</a>
    <?php elseif ($appt['Status'] === 'Pending' || $highlight): ?>
        <form method="POST" style="display:inline;">
            <input type="hidden" name="AppointmentID" value="<?= $appt['AppointmentID'] ?>">
            <button type="submit" name="action" value="approve" class="btn approve">Approve</button>
            <button type="button" onclick="rejectWithReason('<?= $appt['AppointmentID'] ?>')" class="btn reject">Reject</button>
        </form>
    <?php else: ?>
        N/A
    <?php endif; ?>
</td>

        </tr>
        <?php endforeach; ?>
    </table>

</div>
</body>
</html>


