<?php
session_start();
include 'database.php';
include 'function.php';
redirectIfNotLoggedIn();

$StudentID = $_SESSION['student_id'];

// Check if student has any ongoing (active) appointments
$stmtCheck = $pdo->prepare("
    SELECT COUNT(*) as activeCount 
    FROM appointment 
    WHERE StudentID = ? 
    AND Status NOT IN ('Completed', 'Cancelled', 'Rejected')
");
$stmtCheck->execute([$StudentID]);
$active = $stmtCheck->fetch();
$hasActiveAppointment = $active['activeCount'] > 0;

if ($hasActiveAppointment) {
    echo "<script>
        alert('You already have an active appointment. You must cancel it before booking another.');
        window.location.href = 'view_appointment.php';
    </script>";
    exit;
}

// Function to check weekends
function isWeekend($date) {
    $day = date('N', strtotime($date)); // 1=Mon ... 7=Sun
    return ($day == 6 || $day == 7);
}

$selectedDate = $_POST['SlotDate'] ?? '';

if ($selectedDate && isWeekend($selectedDate)) {
    echo "<script>
        alert('Weekends are not available. Please select a weekday.');
        window.history.back();
    </script>";
    exit();
}

// Generate valid weekdays for 5 months
$today = new DateTime();
$end = (new DateTime())->modify('+5 months +1 day');
$validDates = [];

while ($today <= $end) {
    $d = $today->format('Y-m-d');
    if (!isWeekend($d)) {
        $validDates[] = $d;
    }
    $today->modify('+1 day');
}

// Auto-generate missing timeslots
$periods = ['AM','PM'];
$capacity = 50;

foreach ($validDates as $date) {
    foreach ($periods as $period) {
        $stmt = $pdo->prepare("SELECT TimeslotID FROM timeslot WHERE SlotDate = ? AND SlotPeriod = ?");
        $stmt->execute([$date, $period]);
        if (!$stmt->fetch()) {
            $insert = $pdo->prepare("INSERT INTO timeslot (SlotDate, SlotPeriod, Capacity, AvailableSlots)
                                     VALUES (?, ?, ?, ?)");
            $insert->execute([$date, $period, $capacity, $capacity]);
        }
    }
}

$selectedDate = $_POST['SlotDate'] ?? null;
$selectedTimeslot = $_POST['TimeslotID'] ?? null;

// Fetch available timeslots for the selected date
$availableTimes = [];
if ($selectedDate) {
    $timeStmt = $pdo->prepare("SELECT * FROM timeslot WHERE SlotDate = ? AND AvailableSlots > 0 ORDER BY SlotPeriod");
    $timeStmt->execute([$selectedDate]);
    $availableTimes = $timeStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Handle booking submission
if ($selectedTimeslot) {
    $stmt = $pdo->prepare("SELECT AvailableSlots FROM timeslot WHERE TimeslotID = ?");
    $stmt->execute([$selectedTimeslot]);
    $slot = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($slot && $slot['AvailableSlots'] > 0) {

        // Fetch student info
        $stmtStudent = $pdo->prepare("SELECT FirstTimeID FROM student WHERE StudentID = ?");
        $stmtStudent->execute([$StudentID]);
        $student = $stmtStudent->fetch(PDO::FETCH_ASSOC);
        $firstTimeFlag = $student['FirstTimeID'] ?? 0;

        // Check if student already has a Completed appointment
        $stmtCompleted = $pdo->prepare("SELECT COUNT(*) FROM appointment WHERE StudentID = ? AND Status = 'Completed'");
        $stmtCompleted->execute([$StudentID]);
        $hasCompleted = $stmtCompleted->fetchColumn() > 0;

        // Determine payment logic
        if ($firstTimeFlag && !$hasCompleted) {
            // First-time free available
            $PaymentAmount = 0;
            $PaymentStatus = 'Free';
        } else {
            $PaymentAmount = 150;
            $PaymentStatus = 'Pending';
        }

        // Generate reference number
        $referenceNumber = 'REF' . rand(100000, 999999);

        // Insert new appointment
        $insert = $pdo->prepare("INSERT INTO appointment 
            (StudentID, TimeslotID, Status, PaymentStatus, PaymentAmount, ReferenceNumber)
            VALUES (?, ?, 'Pending', ?, ?, ?)");
        $insert->execute([$StudentID, $selectedTimeslot, $PaymentStatus, $PaymentAmount, $referenceNumber]);

        // Update available slots
        $update = $pdo->prepare("UPDATE timeslot SET AvailableSlots = AvailableSlots - 1 WHERE TimeslotID = ?");
        $update->execute([$selectedTimeslot]);

        // Disable first-time checkbox only after a completed free appointment
        if ($PaymentAmount == 0 && $hasCompleted) {
            $updateStudent = $pdo->prepare("UPDATE student SET FirstTimeID = 0 WHERE StudentID = ?");
            $updateStudent->execute([$StudentID]);
        }

        // Success message
        if ($PaymentAmount == 0) {
            echo "<script>
                alert('Appointment booked successfully! You availed your FIRST TIME FREE appointment.');
                window.location.href = 'view_appointment.php';
            </script>";
        } else {
            echo "<script>
                alert('Appointment booked successfully! Payment required (₱150).');
                window.location.href = 'view_appointment.php';
            </script>";
        }
        exit;
    } else {
        echo "<p style='color:red;'>This timeslot is full or no longer available.</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Book Appointment</title>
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
    height: 100vh;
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
    margin-bottom: 12px;
    color: var(--accent);
    font-size: 22px;
}

p.subtitle {
    color: var(--muted);
    font-size: 14px;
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

input[type="date"], select {
    width: 100%;
    height: 45px;
    padding: 0 14px;
    margin-bottom: 20px;
    border: 1px solid #d6dbe4;
    border-radius: 10px;
    font-size: 15px;
    outline: none;
    transition: all 0.2s ease;
    box-sizing: border-box;
}

input[type="date"]:focus, select:focus {
    border-color: var(--accent);
    box-shadow: 0 0 6px rgba(0,123,255,0.2);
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
}

button:hover {
    background: var(--accent-dark);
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

@media (max-width: 480px) {
    .card {
        padding: 30px 22px;
    }
}
</style>
</head>
<body>

<div class="card">
    <h2>Book Appointment</h2>
    <p class="subtitle">Choose your preferred date and time</p>

    <form method="POST" onsubmit="return confirm('Are you sure you want to book this appointment?');">
        <!-- Date Picker -->
        <label>Select Date <span style="color: red;">*</span></label>
        <input type="date" name="SlotDate" required 
               value="<?php echo $selectedDate ?? ''; ?>"
               min="<?php echo date('Y-m-d'); ?>"
               max="<?php echo date('Y-m-d', strtotime('+5 months')); ?>"
               onchange="this.form.submit()">

        <!-- AM/PM Dropdown -->
        <label>Select Time <span style="color: red;">*</span></label>
        <select name="TimeslotID" required>
            <option value="" disabled selected>Select Time</option>
            <?php foreach ($availableTimes as $slot): ?>
                <option value="<?php echo $slot['TimeslotID']; ?>" 
                    <?php if($selectedTimeslot==$slot['TimeslotID']) echo 'selected'; ?> >
                    <?php
                        echo ($slot['SlotPeriod']=='AM')
                            ? "AM 08:00 to 12:00 - Available: ".$slot['AvailableSlots']
                            : "PM 01:00 to 05:00 - Available: ".$slot['AvailableSlots'];
                    ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Book Appointment</button>
    </form>

    <a href="dashboard.php" class="back-link">Back to Dashboard</a>
</div>

</body>
</html>
