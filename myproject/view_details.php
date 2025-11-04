<?php
session_start();
include 'database.php';
include 'function.php';
redirectIfNotLoggedIn();

if (!isset($_GET['id'])) {
    echo "<script>alert('No appointment selected.'); window.location.href='admin_dashboard.php';</script>";
    exit;
}

$appointmentID = $_GET['id'];

// Fetch appointment details with student and timeslot info
$stmt = $pdo->prepare("
    SELECT a.*, s.StudentNumber, s.FirstName, s.LastName, s.Email,
           t.SlotDate, t.SlotPeriod
    FROM appointment a
    JOIN student s ON a.StudentID = s.StudentID
    JOIN timeslot t ON a.TimeslotID = t.TimeslotID
    WHERE a.AppointmentID = ?
");
$stmt->execute([$appointmentID]);
$appt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appt) {
    echo "<script>alert('Appointment not found.'); window.location.href='admin_dashboard.php';</script>";
    exit;
}

// Check if user is first-time (no completed appointments before)
$stmt2 = $pdo->prepare("SELECT COUNT(*) FROM appointment WHERE StudentID = ? AND Status = 'Completed'");
$stmt2->execute([$appt['StudentID']]);
$isFirstTimer = ($stmt2->fetchColumn() == 0);

?>
<!DOCTYPE html>
<html>
<head>
    <title>Appointment Details</title>
    <style>
        :root {
            --bg: #f4f6f9;
            --card: #fff;
            --accent: #B22222;
            --accent-dark: #990000;
            --muted: #777;
            --text: #333;
            --border: #ddd;
        }

        body {
            font-family: "Poppins", sans-serif;
            background: var(--bg);
            margin: 0;
            padding: 20px;
            color: var(--text);
        }

        h2, h3 {
            text-align: center;
            color: var(--text);
            margin-bottom: 25px;
        }

        .card, .container {
            background: var(--card);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            padding: 20px;
            max-width: 900px;
            margin: 20px auto;
        }

        .info {
            margin-bottom: 12px;
            font-size: 14px;
        }

        .info strong {
            width: 180px;
            display: inline-block;
            color: var(--text);
        }

        img {
            width: 180px;
            border-radius: 6px;
            border: 1px solid #ccc;
            margin-top: 8px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 14px;
        }

        th, td {
            border: 1px solid var(--border);
            padding: 10px 12px;
            text-align: left;
        }

        th {
            background: var(--accent);
            color: #fff;
        }

        .actions {
            margin-top: 25px;
            text-align: center;
        }

        .btn {
            display: inline-block;
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            color: #fff;
            font-size: 14px;
            margin: 5px;
            text-decoration: none;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .approve { background-color: #1a73e8; }
        .reject { background-color: #fbbc04; }
        .cancel { background-color: #ea4335; }
        .done { background-color: #34a853; }

        .status {
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 5px;
            font-size: 13px;
            display: inline-block;
            color: #fff;
        }
        .status.Cancelled { background-color: gray; }
        .status.Completed { background-color: green; }
        .status.Approved { background-color: blue; }
        .status.Rejected { background-color: red; }
        .status.Free { background-color: violet; }
        .status.Paid { background-color: green; }
        .status.PendingVerification { background-color: orange; }
        .status.Pending { background-color: gold; }

        a.back-link {
            display: block;       
            margin: 20px auto 0;  
            text-align: center;   
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
        }   

        a.back-link:hover {
        text-decoration: underline;
        }

    </style>

    <script>
        function rejectWithReason(id) {
            const reason = prompt("Enter reason for rejection:");
            if (!reason) {
                alert("Rejection reason is required.");
                return false;
            }
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'admin_dashboard.php';
            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'AppointmentID';
            idInput.value = id;
            const reasonInput = document.createElement('input');
            reasonInput.type = 'hidden';
            reasonInput.name = 'reason';
            reasonInput.value = reason;
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'reject';
            form.appendChild(idInput);
            form.appendChild(reasonInput);
            form.appendChild(actionInput);
            document.body.appendChild(form);
            form.submit();
        }
    </script>
</head>
<body>

<h2 style="color: #B22222;">Appointment Details</h2>

<div class="card">
    <div class="info"><strong>Student ID:</strong> <?= htmlspecialchars($appt['StudentNumber']) ?></div>
    <div class="info"><strong>Name:</strong> <?= htmlspecialchars($appt['FirstName'] . ' ' . $appt['LastName']) ?></div>
    <div class="info"><strong>Email:</strong> <?= htmlspecialchars($appt['Email']) ?></div>
    <div class="info"><strong>Date:</strong> <?= date('M j, Y', strtotime($appt['SlotDate'])) ?></div>
    <div class="info"><strong>Time:</strong> <?= ($appt['SlotPeriod']=='AM')?'08:00 AM - 12:00 PM':'01:00 PM - 05:00 PM' ?></div>
    <div class="info"><strong>Reference #:</strong> <?= htmlspecialchars($appt['ReferenceNumber']) ?></div>
    <div class="info"><strong>Payment Mode:</strong> <?= htmlspecialchars($appt['PaymentMethod']) ?></div>
    <div class="info"><strong>Payment Amount:</strong>
        <?php 
            if ($isFirstTimer) {
                echo "Free (First Time User)";
            } else {
                echo ($appt['PaymentAmount']>0)? '₱'.htmlspecialchars($appt['PaymentAmount']): 'Free';
            }
        ?>
    </div>
    <div class="info"><strong>Proof of Payment:</strong>
        <?php if (!empty($appt['OfficialReceipt'])): ?>
            <br><img src="<?= htmlspecialchars($appt['OfficialReceipt']) ?>" alt="Proof of Payment">
        <?php else: ?>
            N/A
        <?php endif; ?>
    </div>
    <div class="info"><strong>Payment Status:</strong> <?= htmlspecialchars($appt['PaymentStatus'] ?? 'N/A') ?></div>
    <div class="info"><strong>Appointment Status:</strong> <?= htmlspecialchars($appt['Status'] ?? 'N/A') ?></div>
    <div class="info"><strong>Reject Reason:</strong> <?= htmlspecialchars($appt['RejectReason'] ?? 'N/A') ?></div>

    <div class="actions">
        <?php if ($appt['Status'] === 'Pending'): ?>
            <form method="POST" action="admin_dashboard.php" style="display:inline;">
                <input type="hidden" name="AppointmentID" value="<?= $appt['AppointmentID'] ?>">
                <button type="submit" name="action" value="approve" class="btn approve">Approve</button>
                <button type="button" onclick="rejectWithReason('<?= $appt['AppointmentID'] ?>')" class="btn reject">Reject</button>
            </form>
        <?php elseif ($appt['Status'] === 'Approved'): ?>
            <form method="POST" action="admin_dashboard.php" style="display:inline;">
                <input type="hidden" name="AppointmentID" value="<?= $appt['AppointmentID'] ?>">
                <button type="submit" name="action" value="done" class="btn done">Mark as Done</button>
                <button type="submit" name="action" value="cancel" class="btn cancel">Cancel</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php
// Show appointment history if completed
if ($appt['Status']==='Completed') {
    $stmt3 = $pdo->prepare("
        SELECT a.AppointmentID, t.SlotDate, t.SlotPeriod, a.Status, a.PaymentMethod, a.PaymentAmount
        FROM appointment a
        JOIN timeslot t ON a.TimeslotID = t.TimeslotID
        WHERE a.StudentID=? AND a.Status='Completed'
        ORDER BY t.SlotDate DESC
    ");
    $stmt3->execute([$appt['StudentID']]);
    $history = $stmt3->fetchAll(PDO::FETCH_ASSOC);
    if ($history):
?>
<div class="card">
    <h3 style="color: #B22222;">Appointment History</h3>
    <table>
        <tr>
            <th>Date</th>
            <th>Time</th>
            <th>Payment Mode</th>
            <th>Amount</th>
            <th>Status</th>
        </tr>
        <?php foreach ($history as $row): ?>
        <tr>
            <td><?= date('M j, Y', strtotime($row['SlotDate'])) ?></td>
            <td><?= ($row['SlotPeriod']=='AM')?'08:00 AM - 12:00 PM':'01:00 PM - 05:00 PM' ?></td>
            <td><?= htmlspecialchars($row['PaymentMethod'] ?? 'N/A') ?></td>
            <td><?= ($row['PaymentAmount']>0)? '₱'.htmlspecialchars($row['PaymentAmount']): 'Free' ?></td>
            <td><?= htmlspecialchars($row['Status']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; } ?>

<a href="admin_dashboard.php" class="back-link">Back to Dashboard</a>

</body>
</html>