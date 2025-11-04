<?php
session_start();
include 'database.php';
include 'function.php';
redirectIfNotLoggedIn();

$studentID = $_SESSION['student_id'];

// Load existing student name parts from session or DB
$firstName = $_SESSION['firstName'] ?? '';
$middleInitial = $_SESSION['middleInitial'] ?? '';
$lastName = $_SESSION['lastName'] ?? '';
$suffixes = $_SESSION['suffixes'] ?? '';
$course = $_SESSION['course'] ?? '';

// Fetch student profile
$stmt = $pdo->prepare("SELECT * FROM student_profile WHERE StudentID = ?");
$stmt->execute([$studentID]);
$profile = $stmt->fetch();

// Fetch student table info (for first-time flag)
$stmt2 = $pdo->prepare("SELECT FirstTimeID FROM student WHERE StudentID = ?");
$stmt2->execute([$studentID]);
$studentInfo = $stmt2->fetch();
$firstTimeDB = $studentInfo['FirstTimeID'] ?? 0;

// Check if student already used first-time free
$stmtFirstTimeUsed = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM appointment 
    WHERE StudentID = ? AND PaymentAmount = 0
");
$stmtFirstTimeUsed->execute([$studentID]);
$hasUsedFirstTimeFree = $stmtFirstTimeUsed->fetchColumn() > 0;

// Fetch course options from database
$courseQuery = $pdo->query("SELECT CourseCode, CourseName FROM course ORDER BY CourseCode ASC");
$courses = $courseQuery->fetchAll(PDO::FETCH_ASSOC);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Inputs to uppercase
    $firstNameInput = strtoupper(sanitizeInput($_POST['firstName']));
    $middleInitialInput = strtoupper(sanitizeInput($_POST['middleInitial']));
    $lastNameInput = strtoupper(sanitizeInput($_POST['lastName']));
    $suffixInput = strtoupper(sanitizeInput($_POST['suffixes']));
    $courseInput = strtoupper(sanitizeInput($_POST['course']));
    $emergencyPerson = strtoupper(sanitizeInput($_POST['emergencyPerson']));
    $emergencyAddress = strtoupper(sanitizeInput($_POST['emergencyAddress']));
    $emergencyContact = strtoupper(sanitizeInput($_POST['emergencyContact']));
    $firstTimeInput = isset($_POST['first_time_student']) ? 1 : 0;

    // Save course and name info to session
    $_SESSION['firstName'] = $firstNameInput;
    $_SESSION['middleInitial'] = $middleInitialInput;
    $_SESSION['lastName'] = $lastNameInput;
    $_SESSION['suffixes'] = $suffixInput;
    $_SESSION['student_name'] = trim("$firstNameInput $middleInitialInput $lastNameInput $suffixInput");
    $_SESSION['course'] = $courseInput;
    $_SESSION['first_time_student'] = $firstTimeInput;

    // Update student_profile
    if ($profile) {
        $update = $pdo->prepare("UPDATE student_profile 
                                 SET Course = ?, EmergencyPerson = ?, EmergencyAddress = ?, EmergencyContact = ? 
                                 WHERE StudentID = ?");
        $update->execute([$courseInput, $emergencyPerson, $emergencyAddress, $emergencyContact, $studentID]);
    } else {
        $insert = $pdo->prepare("INSERT INTO student_profile (StudentID, Course, EmergencyPerson, EmergencyAddress, EmergencyContact)
                                 VALUES (?, ?, ?, ?, ?)");
        $insert->execute([$studentID, $courseInput, $emergencyPerson, $emergencyAddress, $emergencyContact]);
    }

    // Update student table (name + first-time flag)
    $updateStudent = $pdo->prepare("UPDATE student 
                                    SET FirstName = ?, MiddleInitial = ?, LastName = ?, Suffix = ?, FirstTimeID = ? 
                                    WHERE StudentID = ?");
    $updateStudent->execute([$firstNameInput, $middleInitialInput, $lastNameInput, $suffixInput, $firstTimeInput, $studentID]);

    // Redirect to dashboard with confirmation
    echo "<script>
    alert('Profile has been successfully saved!');
    window.location.href = 'dashboard.php';
    </script>";
    exit;

}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Profile</title>
    <style>
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: #f7f9fc;
            margin: 0;
            padding: 0;
        }
        h2 {
            text-align: center;
            margin-top: 30px;
            color: #2c3e50;
        }
        form {
            background: #fff;
            width: 60%;
            max-width: 700px;
            margin: 30px auto;
            padding: 30px 40px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.08);
        }
        h4 {
            color: #34495e;
            margin-bottom: 10px;
            border-bottom: 2px solid #B22222;
            display: inline-block;
            padding-bottom: 3px;
        }
        label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-top: 12px;
        }
        input[type="text"],
        input[type="email"],
        input[list],
        textarea {
            width: 100%;
            padding: 10px;
            border-radius: 6px;
            border: 1px solid #ccc;
            margin-top: 5px;
            font-size: 14px;
            box-sizing: border-box;
        }
        textarea {
            height: 70px;
            resize: none;
        }
        input:focus,
        textarea:focus {
            border-color: #B22222;
            outline: none;
        }
        small {
            font-size: 12px;
        }
        button {
            background: #B22222;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            margin-top: 15px;
        }
        button:hover {
            background: #990000;
        }
        input[type="checkbox"] {
            transform: scale(1.2);
            margin-right: 6px;
        }
    </style>
    <script>
        function confirmProfile() {
            return confirm("Are you sure you want to submit your profile?");
        }
    </script>
</head>
<body>

<h2 style="color: #B22222;">Student Identification Profile</h2>

<form method="POST" onsubmit="return confirmProfile();">
    <h4>Student Information</h4>
    <label>First Name <span style="color: red;">*</span></label>
    <input type="text" name="firstName" placeholder="First Name" style="text-transform: uppercase;" 
           value="<?php echo htmlspecialchars($firstName); ?>" required>

    <label>Middle Initial</label>
    <input type="text" name="middleInitial" style="text-transform: uppercase;" 
           value="<?php echo htmlspecialchars($middleInitial); ?>">

    <label>Last Name <span style="color: red;">*</span></label>
    <input type="text" name="lastName" style="text-transform: uppercase;" 
           value="<?php echo htmlspecialchars($lastName); ?>" required>

    <label>Suffix (Optional) 
        <small style="color: red;">(Leave blank if not applicable.)</small>
    </label>
    <input list="suffix-options" name="suffixes" placeholder="Select or enter suffix"
           value="<?php echo htmlspecialchars($suffixes); ?>" oninput="this.value=this.value.toUpperCase();">
    <datalist id="suffix-options">
        <option value="SR">
        <option value="JR">
        <option value="I">
        <option value="II">
        <option value="III">
        <option value="IV">
    </datalist>

    <label>Course <span style="color: red;">*</span></label>
    <input list="course-options" name="course" placeholder="Select or enter course" 
           value="<?php echo htmlspecialchars($course); ?>" 
           oninput="this.value=this.value.toUpperCase();" required>
    <datalist id="course-options">
        <?php foreach ($courses as $row): ?>
            <option value="<?= htmlspecialchars($row['CourseCode']); ?>"><?= htmlspecialchars($row['CourseName']); ?></option>
        <?php endforeach; ?>
    </datalist>

    <br><br>
    <h4>Emergency Contact</h4>

    <label>Contact Person <span style="color: red;">*</span>
        <small>(First Name, Middle Initial, Last Name)</small>
    </label>
    <input type="text" name="emergencyPerson" style="text-transform: uppercase;" 
           value="<?php echo htmlspecialchars($profile['EmergencyPerson'] ?? ''); ?>" required>

    <label>Address <span style="color: red;">*</span>
        <small>(House No/Building/Street, Barangay, City/Municipality)</small>
    </label>
    <textarea name="emergencyAddress" style="text-transform: uppercase;" required><?php echo htmlspecialchars($profile['EmergencyAddress'] ?? ''); ?></textarea>

    <label>Contact Number <span style="color: red;">*</span></label>
    <input type="text" name="emergencyContact" style="text-transform: uppercase;" 
           value="<?php echo htmlspecialchars($profile['EmergencyContact'] ?? ''); ?>" required>

    <?php if (!$firstTimeDB && !$hasUsedFirstTimeFree): ?>
        <label style="margin-top:15px;">
            <input type="checkbox" name="first_time_student" value="1" 
                   <?php echo ($firstTimeDB) ? 'checked disabled' : ''; ?>>
            Please check if you are a first-time student to request a Student ID
        </label>
        <small style="color: red;">
            NOTE: This is a One-Time FREE student ID (Automatically disabled when availed.)
        </small>
    <?php endif; ?>

    <br><br>
    <button type="submit">Save Profile</button>
</form>

</body>
</html>
