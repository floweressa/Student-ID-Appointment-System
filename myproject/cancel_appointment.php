<?php
session_start();
include 'database.php';
include 'function.php';
redirectIfNotLoggedIn();

$studentID = $_SESSION['student_id'];

// get appointmentID from URL
$appointmentID = $_GET['appointmentID'] ?? null;
if (!$appointmentID) {
    echo "<p style='color:red;'>No appointment selected.</p>";
    echo "<a href='view_appointment.php'>Back to Appointments</a>";
    exit;
}

// get appointment details including TimeslotID
$stmt = $pdo->prepare("
    SELECT a.AppointmentID, a.TimeslotID, t.SlotDate, t.SlotPeriod
    FROM appointment a
    JOIN timeslot t ON a.TimeslotID = t.TimeslotID
    WHERE a.AppointmentID = ? AND a.StudentID = ? AND a.Status != 'Cancelled'
");
$stmt->execute([$appointmentID, $studentID]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    echo "<p style='color:red;'>Appointment not found or already cancelled.</p>";
    echo "<a href='view_appointment.php'>Back to Appointments</a>";
    exit;
}

// handle cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $timeslotID = $appointment['TimeslotID'];
    $reason = htmlspecialchars($_POST['reason'] ?? ''); // get reason

    // update appointment status
    $pdo->prepare("UPDATE appointment SET Status = 'Cancelled' WHERE AppointmentID = ?")
        ->execute([$appointmentID]);

    // free the slot
    $pdo->prepare("UPDATE timeslot SET AvailableSlots = AvailableSlots + 1 WHERE TimeslotID = ?")
        ->execute([$timeslotID]);

    // log the cancellation with reason
    $pdo->prepare("INSERT INTO appointment_log (AppointmentID, ActionType, ActionDate, OldTimeSlot, Remarks)
                  VALUES (?, 'Cancel', NOW(), ?, ?)")
        ->execute([$appointmentID, $timeslotID, $reason ?: 'Appointment cancelled by student']);

    echo "<script>
    alert('Appointment cancelled successfully!');
    window.location.href = 'view_appointment.php';
    </script>";
    exit;

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Cancel Appointment</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root {
    --bg: #f4f6f9;
    --card: #fff;
    --accent: #B22222;
    --accent-dark: #990000;
    --muted: #777;
    --text: #333;
}

body {
    font-family: "Poppins", sans-serif;
    background: var(--bg);
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}

.card {
    background: var(--card);
    border-radius: 12px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.08);
    padding: 40px 35px;
    width: 100%;
    max-width: 450px;
    box-sizing: border-box;
    text-align: center;
}

h2 {
    margin-bottom: 15px;
    color: var(--text);
}

p.subtitle {
    color: var(--muted);
    margin-bottom: 25px;
}

label {
    font-weight: 600;
    color: var(--muted);
    font-size: 13px;
    display: block;
    margin-bottom: 6px;
    text-align: left;
}

textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d6dbe4;
    border-radius: 10px;
    font-size: 14px;
    resize: vertical;
    min-height: 80px;
    box-sizing: border-box;
}

textarea:focus {
    border-color: var(--accent);
}

button {
    width: 100%;
    background: var(--accent);
    color: #fff;
    border: none;
    border-radius: 10px;
    padding: 12px 14px;
    font-size: 15px;
    cursor: pointer;
    font-weight: 600;
    transition: background 0.2s ease, transform 0.1s ease;
    margin-top: 15px;
}

button:hover {
    background: var(--accent-dark);
    transform: translateY(-1px);
}

a.back-link {
    display: block;
    margin-top: 20px;
    text-align: center;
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

<div class="card">
    <h2 style="color: #B22222;">Cancel Appointment</h2>
    <p class="subtitle"><strong>Current Appointment:</strong><br>
        <?= date('F j, Y', strtotime($appointment['SlotDate'])) ?> - 
        <?= ($appointment['SlotPeriod'] == 'AM') ? '08:00 AM to 12:00 PM' : '01:00 PM to 05:00 PM'; ?>
    </p>

    <form method="POST" onsubmit="return confirm('Are you sure you want to cancel this appointment?');">
        <label for="reason">Reason for Cancellation (optional)</label>
        <textarea name="reason" id="reason" placeholder="Enter your reason here..."></textarea>
        <button type="submit">Cancel Appointment</button>
    </form>

    <a href="view_appointment.php" class="back-link">Back to Appointments</a>
</div>

</body>
</html>

