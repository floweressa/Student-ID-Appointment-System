<?php
session_start();
include 'database.php';
include 'function.php';
redirectIfNotLoggedIn();

$studentID = $_SESSION['student_id'];

// Get appointmentID from URL
$selectedAppointmentID = $_GET['appointmentID'] ?? null;
if (!$selectedAppointmentID) {
    echo "<p style='color:red;'>No appointment selected.</p>";
    echo "<a href='view_appointment.php'>Back to Appointments</a>";
    exit;
}

// Get the selected appointment details
$stmt = $pdo->prepare("
    SELECT a.AppointmentID, a.TimeslotID, t.SlotDate, t.SlotPeriod
    FROM appointment a
    JOIN timeslot t ON a.TimeslotID = t.TimeslotID
    WHERE a.AppointmentID = ? AND a.StudentID = ?
");
$stmt->execute([$selectedAppointmentID, $studentID]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    echo "<p style='color:red;'>Appointment not found.</p>";
    echo "<a href='view_appointment.php'>Back to Appointments</a>";
    exit;
}


// Get submitted values
$selectedDate = $_POST['SlotDate'] ?? null;
$selectedTimeslot = $_POST['TimeslotID'] ?? null; // fixed key (was lowercase)
$rescheduleReason = $_POST['reason'] ?? '';

// Fetch available dates
$availableDatesStmt = $pdo->query("SELECT DISTINCT SlotDate FROM timeslot WHERE AvailableSlots > 0 ORDER BY SlotDate");
$availableDates = $availableDatesStmt->fetchAll(PDO::FETCH_COLUMN);

// Fetch available AM/PM slots for selected date
$availableTimes = [];
if ($selectedDate) {
    $timeStmt = $pdo->prepare("SELECT * FROM timeslot WHERE SlotDate = ? AND AvailableSlots > 0 ORDER BY SlotPeriod");
    $timeStmt->execute([$selectedDate]);
    $availableTimes = $timeStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle reschedule
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selectedTimeslot) {
    $oldTimeslotID = $appointment['TimeslotID'];

    // Update appointment to new slot
    $update = $pdo->prepare("UPDATE appointment SET TimeslotID = ? WHERE AppointmentID = ?");
    $update->execute([$selectedTimeslot, $selectedAppointmentID]);

    // Free the old slot
    $pdo->prepare("UPDATE timeslot SET AvailableSlots = AvailableSlots + 1 WHERE TimeslotID = ?")
        ->execute([$oldTimeslotID]);

    // Occupy the new slot
    $pdo->prepare("UPDATE timeslot SET AvailableSlots = AvailableSlots - 1 WHERE TimeslotID = ?")
        ->execute([$selectedTimeslot]);

    // Log the reschedule
    $log = $pdo->prepare("
        INSERT INTO appointment_log (AppointmentID, ActionType, ActionDate, OldTimeSlot, NewTimeSlot, Remarks)
        VALUES (?, 'Reschedule', NOW(), ?, ?, ?)
    ");
    $log->execute([$selectedAppointmentID, $oldTimeslotID, $selectedTimeslot, $rescheduleReason ?: 'Appointment rescheduled by student']);

    echo "<script>
        alert('Appointment rescheduled successfully!');
        window.location.href = 'view_appointment.php';
    </script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Reschedule Appointment</title>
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

input[type="date"], select, textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d6dbe4;
    border-radius: 10px;
    font-size: 14px;
    box-sizing: border-box;
    margin-bottom: 15px;
}

input[type="date"]:focus, select:focus, textarea:focus {
    border-color: var(--accent);
}

textarea {
    resize: vertical;
    min-height: 80px;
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
<script>
function confirmReschedule() {
    return confirm("Are you sure you want to reschedule this appointment?");
}
</script>
</head>
<body>

<div class="card">
    <h2 style="color: #B22222;">Reschedule Appointment</h2>
    <p class="subtitle"><strong>Current Appointment:</strong><br>
        <?= date('F j, Y', strtotime($appointment['SlotDate'])) ?> - 
        <?= ($appointment['SlotPeriod'] == 'AM') ? '08:00 AM to 12:00 PM' : '01:00 PM to 05:00 PM'; ?>
    </p>

    <form method="POST" onsubmit="return confirmReschedule();">
        <label>Select Date <span style="color:red">*</span></label>
        <input type="date" name="SlotDate" required 
               value="<?= htmlspecialchars($selectedDate ?? '') ?>"
               min="<?= date('Y-m-d'); ?>"
               max="<?= date('Y-m-d', strtotime('+5 months')); ?>"
               onchange="this.form.submit()">

        <label>Select Time <span style="color:red">*</span></label>
        <select name="TimeslotID" required>
            <option value="" disabled selected>Select Time</option>
            <?php foreach ($availableTimes as $slot): ?>
                <option value="<?= $slot['TimeslotID']; ?>" 
                    <?= ($selectedTimeslot == $slot['TimeslotID']) ? 'selected' : ''; ?>>
                    <?= ($slot['SlotPeriod'] == 'AM') 
                        ? "AM 08:00 to 12:00 - Available: {$slot['AvailableSlots']}"
                        : "PM 01:00 to 05:00 - Available: {$slot['AvailableSlots']}"; ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="reason">Reason for Rescheduling (optional)</label>
        <textarea name="reason" id="reason" placeholder="Enter your reason here..."><?= htmlspecialchars($rescheduleReason ?? '') ?></textarea>

        <button type="submit">Reschedule</button>
    </form>

    <a href="view_appointment.php" class="back-link">Back to Appointments</a>
</div>

</body>
</html>
