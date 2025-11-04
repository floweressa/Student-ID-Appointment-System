<?php
session_start();
include 'database.php';
include 'function.php';
redirectIfNotLoggedIn();

$StudentID = $_SESSION['student_id'];

// ✅ Fetch all appointments for this student
$stmt = $pdo->prepare("SELECT a.*, t.SlotDate, t.SlotPeriod 
                       FROM appointment a
                       JOIN timeslot t ON a.TimeslotID = t.TimeslotID
                       WHERE a.StudentID = ?
                       ORDER BY a.AppointmentID DESC");
$stmt->execute([$StudentID]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Appointments</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root {
    --bg: #f4f6f9;
    --card: #ffffff;
    --accent: #B22222;
    --accent-dark: #990000;
    --muted: #777;
    --text: #333;
    --border: #e2e6ee;
}

body {
    font-family: "Poppins", sans-serif;
    background: var(--bg);
    margin: 0;
    color: var(--text);
}

.header {
    text-align: center;
    margin: 40px 0 25px 0; /* 40px top, 25px bottom */
}

.header h2 {
    margin: 0;           /* no padding/margin inside the h2 */
    font-size: 24px;
    font-weight: 600;
    color: var(--accent);
}

.logout-btn {
    background: var(--accent-dark);
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 10px 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
}
.logout-btn:hover {
    background: var(--accent);
    transform: translateY(-2px);
}

.container {
    max-width: 1000px;
    margin: 30px auto;
    padding: 0 40px;
}

.card {
    background: var(--card);
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.05);
    padding: 20px;
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

th, td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid var(--border);
    font-size: 14px;
    vertical-align: top;
}

th {
    background: #B22222;
    font-weight: 600;
    color: white;
}

tr:hover {
    background-color: #f9fbff;
}

.status {
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 6px;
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

.actions a {
    display: inline-block;
    margin-right: 8px;
    color: var(--accent);
    text-decoration: none;
    font-weight: 600;
    padding: 6px 10px;
    border-radius: 8px;
    background: var(--card);
    box-shadow: 0 3px 8px rgba(0,0,0,0.05);
    transition: all 0.2s ease;
}

.actions a:hover {
    background: var(--accent);
    color: #fff;
    transform: translateY(-2px);
}

img.proof-img {
    max-width: 80px;
    border-radius: 6px;
    border: 1px solid var(--border);
    margin-top: 4px;
}

a.back-link {
    display: block;
    margin-top: 20px;
    text-align: left;
    color: var(--accent);
    font-weight: 600;
    text-decoration: none;
}

a.back-link:hover {
    text-decoration: underline;
}
</style>
</head>
<body>

<div class="header">
    <h2 style="color: #B22222;">My Appointments</h2>
    
</div>

<div class="container">
<div class="card">
<?php if (!$appointments): ?>
    <p style="text-align:center;">No appointments found.</p>
<?php else: ?>
<table>
    <thead>
        <tr>
            <th>No.</th>
            <th>Details</th>
            <th>Status</th>
            <th>Action</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($appointments as $i => $appt): 
    $status = $appt['Status'];
    $paymentStatus = $appt['PaymentStatus'] ?? '';
?>
<tr>

        <tr>
            <td><?= $i + 1 ?></td>
            <td>
                <strong>Reference #:</strong> <?= htmlspecialchars($appt['ReferenceNumber'] ?? 'N/A') ?><br>
                <strong>Payment Mode:</strong> <?= htmlspecialchars($appt['PaymentMethod'] ?? 'Not Selected') ?><br>
                <strong>Amount:</strong> <?= ($appt['PaymentAmount'] == 0) ? 'Free' : '₱' . number_format($appt['PaymentAmount'], 2) ?><br>
                <?php if (!empty($appt['OfficialReceipt'])): ?>
                    <strong>Proof of Payment:</strong><br>
                    <img src="<?= htmlspecialchars($appt['OfficialReceipt']) ?>" class="proof-img" alt="Proof"><br>
                <?php endif; ?>
                <?php if (!empty($appt['PaymentDate'])): ?>
                    <strong>Payment Date:</strong> <?= date('M d, Y', strtotime($appt['PaymentDate'])) ?><br>
                <?php endif; ?>
                <strong>Appointment Date:</strong> <?= date('M d, Y', strtotime($appt['SlotDate'])) ?> /
                <?= ($appt['SlotPeriod'] == 'AM') ? '8:00 AM - 12:00 PM' : '1:00 PM - 5:00 PM' ?><br>

                <?php if ($status === 'Rejected' && !empty($appt['RejectReason'])): ?>
                <strong>Rejection Reason:</strong> <?= htmlspecialchars($appt['RejectReason']) ?><br>
                <?php endif; ?>
            </td>
            <td>
                <?php
                $status = $appt['Status'];
                $paymentStatus = $appt['PaymentStatus'] ?? '';
                if ($status == 'Cancelled') echo '<span class="status Cancelled">Cancelled</span>';
                elseif ($status == 'Completed') echo '<span class="status Completed">Completed</span>';
                elseif ($status == 'Approved') echo '<span class="status Approved">Approved</span>';
                elseif ($status == 'Rejected') echo '<span class="status Rejected">Rejected</span>';
                elseif ($appt['PaymentAmount'] == 0) echo '<span class="status Free">Free</span>';
                elseif ($paymentStatus == 'Paid') echo '<span class="status Paid">Paid</span>';
                elseif ($paymentStatus == 'Pending Verification') echo '<span class="status PendingVerification">For Verification</span>';
                else echo '<span class="status Pending">Pending</span>';
                ?>
            </td>
            <td class="actions">
    <?php 
    // Show actions (Reschedule/Cancel) for all appointments that are not Completed, Cancelled, or Rejected
    if (!in_array($status, ['Completed','Cancelled','Rejected'])): ?>

        <!-- Show Pay only if status is Pending AND not paid yet -->
        <?php if ($status == 'Pending' && $appt['PaymentAmount'] > 0 && !in_array($paymentStatus, ['Paid','Pending Verification'])): ?>
            <a href="payment.php?appointmentID=<?= $appt['AppointmentID'] ?>">Pay</a>
        <?php endif; ?>

        <!-- Always allow Reschedule and Cancel -->
        <a href="reschedule_appointment.php?appointmentID=<?= $appt['AppointmentID'] ?>">Reschedule</a>
        <a href="cancel_appointment.php?appointmentID=<?= $appt['AppointmentID'] ?>">Cancel</a>

    <?php else: ?>
        N/A
    <?php endif; ?>
</td>


        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
</div>

<a href="dashboard.php" class="back-link">Back to Dashboard</a>
</div>

</body>
</html>

