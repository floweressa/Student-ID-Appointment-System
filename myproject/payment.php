<?php
session_start();
include 'database.php';
include 'function.php';
redirectIfNotLoggedIn();

$studentID = $_SESSION['student_id'];

// Fetch pending appointment
$stmt = $pdo->prepare("
    SELECT a.AppointmentID, a.ReferenceNumber, a.PaymentStatus, t.SlotDate, t.SlotPeriod
    FROM appointment a
    JOIN timeslot t ON a.TimeslotID = t.TimeslotID
    WHERE a.StudentID = ? AND a.PaymentStatus = 'Pending' AND a.Status != 'Cancelled'
    LIMIT 1
");
$stmt->execute([$studentID]);
$pendingAppointment = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle payment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $pendingAppointment) {
    $appointmentID = $pendingAppointment['AppointmentID'];
    $paymentMethod = $_POST['paymentMethod'];
    $amount = 150;
    $paymentDate = date('Y-m-d');
    $referenceNumber = "REF" . rand(100000, 999999);
    $proofPath = null;

    // Handle file upload for Online payment
    if ($paymentMethod === 'Online' && isset($_FILES['proofOfPayment']) && $_FILES['proofOfPayment']['error'] == 0) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);

        $fileName = basename($_FILES['proofOfPayment']['name']);
        $targetFile = $targetDir . time() . "_" . $fileName;

        if (move_uploaded_file($_FILES['proofOfPayment']['tmp_name'], $targetFile)) {
            $proofPath = $targetFile;
        }
    }

    // Determine payment status and remarks
    if ($paymentMethod === 'Cash') {
        $status = 'Pending Verification';
        $remarks = 'Student selected cash payment';
        $reason = 'Payment will be verified upon appointment day.';
    } else {
        $status = 'Pending Verification';
        $remarks = 'Student submitted online payment proof';
        $reason = 'Waiting for payment verification by admin.';
    }

    // Update appointment payment record
    $update = $pdo->prepare("
        UPDATE appointment 
        SET PaymentStatus = ?, 
            PaymentMethod = ?, 
            PaymentAmount = ?, 
            ReferenceNumber = ?, 
            PaymentDate = ?, 
            OfficialReceipt = ?, 
            Status = 'Scheduled'
        WHERE AppointmentID = ?
    ");
    $update->execute([$status, $paymentMethod, $amount, $referenceNumber, $paymentDate, $proofPath, $appointmentID]);

    // Log the action into appointment_log
    $log = $pdo->prepare("
        INSERT INTO appointment_log (AppointmentID, ActionType, ActionDate, Remarks, Reason)
        VALUES (?, 'Payment Submitted', NOW(), ?, ?)
    ");
    $log->execute([$appointmentID, $remarks, $reason]);

    echo "<script>
        alert('Payment recorded successfully!');
        window.location.href = 'view_appointment.php';
    </script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Submit Payment</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root {
    --bg: #f4f6f9;
    --card: #fff;
    --accent: #B22222;
    --accent-dark: #990000;
    --muted: #777;
    --text: #333;
    --border: #e2e6ee;
}

body {
    margin: 0;
    font-family: "Poppins", sans-serif;
    background: var(--bg);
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
    padding: 25px 30px;
    margin-bottom: 25px;
}

.card h4 {
    margin-top: 0;
    font-size: 18px;
    color: var(--accent-dark);
    margin-bottom: 15px;
}

.info p {
    margin: 8px 0;
    font-size: 14px;
}

.info span {
    font-weight: 600;
    display: inline-block;
    width: 180px;
}

label {
    font-weight: 600;
    font-size: 13px;
    color: var(--muted);
    display: block;
    margin-bottom: 6px;
}

select, input[type=file], button {
    font-family: inherit;
    font-size: 14px;
}

select, input[type=file] {
    padding: 10px;
    border-radius: 10px;
    border: 1px solid var(--border);
    width: 100%;
    margin-bottom: 15px;
    box-sizing: border-box;
    color: var(--text);
}

select option[disabled] {
    color: var(--muted);
}

button {
    background: var(--accent);
    color: #fff;
    border: none;
    border-radius: 12px;
    padding: 14px;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 6px 20px rgba(0,0,0,0.05);
    transition: all 0.2s ease;
}


.note {
    background-color: #fff3cd;
    border: 1px solid #ffeeba;
    color: #856404;
    padding: 12px;
    border-radius: 10px;
    margin-bottom: 15px;
    display: none; /* Hidden by default */
    font-size: 14px;
}

.qr-img {
    width: 200px;
    border-radius: 8px;
    margin-top: 10px;
}

a.back-link {
    display: inline-block;
    margin-top: 15px;
    text-decoration: none;
    color: var(--accent);
    font-weight: 600;
}

a.back-link:hover {
    text-decoration: underline;
}

</style>
<script>
function confirmPayment() {
    return confirm("Are you sure you have completed the payment?");
}

function togglePaymentInfo() {
    const method = document.getElementById('paymentMethod').value;
    const onlineSection = document.getElementById('onlineInfo');
    const cashNote = document.getElementById('cashNote');
    const proofInput = document.getElementById('proofOfPayment');
    const submitBtn = document.getElementById('submitBtn');

    if (method === 'Online') {
        onlineSection.style.display = 'block';
        cashNote.style.display = 'none';
        proofInput.setAttribute('required','required');
        submitBtn.textContent = 'Submit Payment';
    } else if (method === 'Cash') {
        onlineSection.style.display = 'none';
        cashNote.style.display = 'block';
        proofInput.removeAttribute('required');
        proofInput.value = '';
        submitBtn.textContent = 'Done';
    } else {
        onlineSection.style.display = 'none';
        cashNote.style.display = 'none';
        proofInput.removeAttribute('required');
        proofInput.value = '';
        submitBtn.textContent = 'Submit';
    }
}

// Initialize on page load
window.addEventListener('DOMContentLoaded', () => {
    togglePaymentInfo();
});
</script>
</head>
<body>

<div class="header">
    <h2 style="color: #B22222;">Payment</h2>
    
    </form>
</div>

<div class="container">
<?php if (!$pendingAppointment): ?>
    <div class="card"><p>No pending payments found. You have no unpaid appointments.</p></div>
<?php else: ?>
    <div class="card">
        <h4>Pending Payment</h4>
        <div class="info">
            <p><span>Reference #:</span> <?= htmlspecialchars($pendingAppointment['ReferenceNumber']) ?></p>
            <p><span>Appointment Date:</span> <?= date('F d, Y', strtotime($pendingAppointment['SlotDate'])) ?> 
            (<?= $pendingAppointment['SlotPeriod']=='AM'?'08:00 AM - 12:00 PM':'01:00 PM - 05:00 PM' ?>)</p>
            <p><span>Amount to Pay:</span> ₱150.00</p>
        </div>
    </div>

    <div class="card">
        <form method="POST" enctype="multipart/form-data" onsubmit="return confirmPayment();">
            <label for="paymentMethod">Payment Method <span style="color: red;">*</span></label>
            <select name="paymentMethod" id="paymentMethod" required onchange="togglePaymentInfo()">
                <option value="" disabled selected>Select Method</option>
                <option value="Cash">Cash</option>
                <option value="Online">Online Payment</option>
            </select>

            <section id="cashNote" class="note">
                <strong>Note:</strong> Please proceed to the school cashier to pay ₱150.00. Bring your <b>Official Receipt</b> on your appointment day for verification.
            </section>

            <section id="onlineInfo" style="display:none;">
                <h4>Bank Details</h4>
                <p><strong>Bank Name:</strong> BPI<br>
                <strong>Account Name:</strong> School Bank<br>
                <strong>Account Number:</strong> 1234-5678-90</p>

                <h4>GCash Option</h4>
                <p><strong>GCash Name:</strong> School GCash<br>
                <strong>GCash Number:</strong> 0912-345-6789</p>

                <h4>Or Scan QR Code</h4>
                <img src="images/gcash_qr.png" alt="GCash QR Code" class="qr-img">

                <label for="proofOfPayment">Upload Proof of Payment <span style="color: red;">*</span></label>
                <input type="file" id="proofOfPayment" name="proofOfPayment" accept="image/*,application/pdf" placeholder="Choose file...">
            </section>

            <button type="submit" id="submitBtn">Submit Payment</button>
        </form>
    </div>
<?php endif; ?>

<a href="view_appointment.php" class="back-link">Back to Appointments</a>

</div>
</body>
</html>
