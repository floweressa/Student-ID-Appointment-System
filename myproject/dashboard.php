<?php
session_start();
include 'database.php';
include 'function.php';
redirectIfNotLoggedIn();

// Get student ID from session
$studentID = $_SESSION['student_id'];

// Fetch profile data
$stmt = $pdo->prepare("SELECT * FROM student_profile WHERE StudentID = ?");
$stmt->execute([$studentID]);
$profile = $stmt->fetch();

// Get student name from session
$studentName = strtoupper($_SESSION['student_name']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Dashboard</title>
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

    /* === HEADER === */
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

    .logout-btn {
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

    .logout-btn:hover {
        background: var(--accent);
        
    }

    /* === CONTAINER === */
    .container {
        max-width: 1200px;
        margin: 30px auto;
        padding: 0 40px;
        box-sizing: border-box;
    }

    /* === INFO SECTIONS === */
    .info-section {
        background: var(--card);
        border-radius: 12px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.05);
        padding: 20px 25px;
        margin-bottom: 25px;
    }

    .info-section h4 {
        margin-top: 0;
        font-size: 18px;
        color: var(--accent-dark);
        border-bottom: 2px solid var(--border);
        padding-bottom: 6px;
        margin-bottom: 15px;
    }

    .info-details p {
        margin: 8px 0;
        font-size: 14px;
    }

    .info-details span {
        font-weight: 600;
        color: var(--text);
        display: inline-block;
        width: 180px;
    }

    /* === DASHBOARD BUTTONS === */
    .dashboard-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        margin-bottom: 30px;
    }

    .dashboard-buttons a {
        flex: 1 1 200px;
        text-decoration: none;
    }

    .dashboard-buttons button {
        width: 100%;
        border: none;
        border-radius: 12px;
        padding: 16px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        color: #fff;
        box-shadow: 0 6px 20px rgba(0,0,0,0.05);
        transition: all 0.2s ease;
    }

    .dashboard-buttons button:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.08);
    }

    .dashboard-buttons .edit-profile { background: #B22222; }
    .dashboard-buttons .edit-profile:hover { background: #990000; }

    .dashboard-buttons .book-appointment { background: var(--accent); }
    .dashboard-buttons .book-appointment:hover { background: var(--accent-dark); }

    .dashboard-buttons .view-appointments { background: #B22222; }
    .dashboard-buttons .view-appointments:hover { background: #990000; }

    /* === RESPONSIVE === */
    @media (max-width: 900px) {
        .dashboard-buttons { flex-direction: column; }
        .info-details span { width: 140px; }
    }

</style>
<script>
function confirmLogout() {
    return confirm("Are you sure you want to log out?");
}
</script>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <h2 style="color: #B22222;">Student Dashboard</h2>
    <form action="logout.php" method="POST" onsubmit="return confirmLogout();">
        <button type="submit" class="logout-btn">Logout</button>
    </form>
</div>

<!-- MAIN CONTENT -->
<div class="container">

    <!-- STUDENT INFO -->
    <div class="info-section">
        <h4>Student Information</h4>
        <div class="info-details">
            <p><span>Name:</span> <?php echo strtoupper($profile['Name'] ?? $studentName); ?></p>
            <p><span>Course:</span> <?php echo strtoupper($profile['Course'] ?? 'N/A'); ?></p>
        </div>
    </div>

    <!-- EMERGENCY CONTACT -->
    <div class="info-section">
        <h4>Emergency Contact Information</h4>
        <div class="info-details">
            <p><span>Contact Person:</span> <?php echo strtoupper($profile['EmergencyPerson'] ?? 'N/A'); ?></p>
            <p><span>Address:</span> <?php echo strtoupper($profile['EmergencyAddress'] ?? 'N/A'); ?></p>
            <p><span>Contact Number:</span> <?php echo strtoupper($profile['EmergencyContact'] ?? 'N/A'); ?></p>
        </div>
    </div>

    <!-- DASHBOARD BUTTONS -->
    <div class="dashboard-buttons">
        <a href="profile.php"><button class="edit-profile">Edit Profile</button></a>
        <a href="book_appointment.php"><button class="book-appointment">Book Appointment</button></a>
        <a href="view_appointment.php"><button class="view-appointments">View Appointments</button></a>
    </div>

</div>

</body>
</html>
