<?php
include 'database.php';
include 'function.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save'])) {
    $studentNumber = sanitizeInput($_POST['studentNumber']);
    $firstName = sanitizeInput($_POST['firstName']);
    $middleInitial = sanitizeInput($_POST['middleInitial']);
    $lastName = sanitizeInput($_POST['lastName']);
    $suffix = sanitizeInput($_POST['suffixes']);
    $email = sanitizeInput($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO student (StudentNumber, FirstName, MiddleInitial, LastName, Suffix, Email, Password)
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    try {
        $stmt->execute([$studentNumber, $firstName, $middleInitial, $lastName, $suffix, $email, $password]);
        // Redirect to login page after successful registration
        header("Location: login.php");
        exit;
    } catch (PDOException $e) {
        $error = "Registration failed: " . $e->getMessage();
    }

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
    <title>Student Registration</title>
    <style>
        /* === GLOBAL STYLES === */
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #ece9e6, #ffffff);
            height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* === CARD CONTAINER === */
        .register-container {
            background: #fff;
            padding: 40px 50px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            width: 450px;
            max-width: 90%;
            text-align: center;
        }

        h2 {
            margin-bottom: 25px;
            color: #333;
            font-size: 26px;
        }

        form {
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        label {
            margin-top: 12px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[list] {
            width: 100%;
            height: 45px;
            padding: 0 12px;
            margin-top: 6px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            outline: none;
            display: flex;
            align-items: center;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }

        /* === CENTER PLACEHOLDER === */
        input::placeholder {
            text-align: left;
            line-height: 45px; /* perfectly vertical center */
            color: #999;
        }

        input:focus {
            border-color: #B22222;
        }

        /* === BUTTON === */
        button {
            margin-top: 25px;
            background: #B22222;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            transition: 0.2s ease;
        }

        button:hover {
            background: #990000;
        }

        /* === TERMS === */
        label input[type="checkbox"] {
            margin-right: 8px;
        }

        a {
            color: #B22222;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        p.error {
            color: red;
            font-weight: 500;
            margin-bottom: 10px;
        }

        span[style*="color: red;"] {
            font-weight: bold;
        }
    </style>

    <script>
        function confirmRegister() {
            return confirm("Are you sure you want to register?");
        }
    </script>
</head>
<body>

    <div class="register-container">
        <h2 style="color: #B22222;">Student Registration</h2>
        <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

        <form method="POST" onsubmit="return confirmRegister();">
            <label>Student Number <span style="color: red;">* (XXXX-XXXXX)</span></label>
            <input type="text" name="studentNumber" placeholder="Student Number" required>

            <label>First Name <span style="color: red;">*</span></label>
            <input type="text" name="firstName" placeholder="First Name" required>

            <label>Middle Initial <span style="color: red;">*</span></label>
            <input type="text" name="middleInitial" placeholder="Middle Initial">

            <label>Last Name <span style="color: red;">*</span></label>
            <input type="text" name="lastName" placeholder="Last Name" required>

            <label>Suffix (Optional) <span style="color: red;">(Leave blank if not applicable.)</span></label>
            <input list="suffix-options" name="suffixes" id="suffixes" placeholder="Select or enter suffix">
            <datalist id="suffix-options">
                <option value="Sr">
                <option value="Jr">
                <option value="I">
                <option value="II">
                <option value="III">
                <option value="IV">
            </datalist>

            <label>Email Address <span style="color: red;">*</span></label>
            <input type="email" name="email" placeholder="Email Address" required>

            <label>Password <span style="color: red;">*</span></label>
            <input type="password" name="password" placeholder="Password" required>

            <label>
                <input type="checkbox" name="terms" value="1" required>
                I have read and agree to the <a href="terms.php" target="_blank">Terms & Conditions</a>
            </label>

            <button type="submit" name="save">Register</button>
        </form>
    </div>

</body>
</html>
