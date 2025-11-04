<?php
session_start();
include 'database.php';
include 'function.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $studentNumber = sanitizeInput($_POST['studentNumber']);
    $password = sanitizeInput($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM student WHERE studentNumber = ?");
    $stmt->execute([$studentNumber]);
    $student = $stmt->fetch();

    if ($student && password_verify($password, $student['Password'])) {
        $_SESSION['student_id'] = $student['StudentID'];
        $_SESSION['firstName'] = $student['FirstName'];
        $_SESSION['middleInitial'] = $student['MiddleInitial'];
        $_SESSION['lastName'] = $student['LastName'];
        $_SESSION['suffixes'] = $student['Suffix'];

        $_SESSION['student_name'] = trim(
            $student['FirstName'] . ' ' .
            (!empty($student['MiddleInitial']) ? strtoupper(substr($student['MiddleInitial'],0,1)) . '. ' : '') .
            $student['LastName'] . 
            (!empty($student['Suffix']) ? ' ' . $student['Suffix'] : '')
        );

        $stmtProfile = $pdo->prepare("SELECT * FROM student_profile WHERE StudentID = ?");
        $stmtProfile->execute([$student['StudentID']]);
        $profileExists = $stmtProfile->fetch();

        if ($profileExists) {
            header("Location: dashboard.php");
        } else {
            header("Location: profile.php");
        }
        exit;
    } else {
        $error = "Invalid Student Number or Password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Login</title>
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

        .login-card {
            background: var(--card);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            padding: 40px 35px;
            width: 100%;
            max-width: 420px;
            box-sizing: border-box;
            text-align: center;
        }

        h2 {
            margin-bottom: 6px;
            font-size: 22px;
            color: var(--text);
        }

        p.subtitle {
            color: var(--muted);
            font-size: 14px;
            margin-bottom: 22px;
        }

        .form-group {
            margin-bottom: 15px;
            text-align: left;
        }

        label {
            font-weight: 600;
            color: var(--muted);
            font-size: 13px;
            display: block;
            margin-bottom: 6px;
        }

        /* === Centered Placeholder Styling === */
        input[type="text"], input[type="password"] {
            width: 100%;
            height: 45px; /* fixed height for centering */
            padding: 0 14px;
            border: 1px solid #d6dbe4;
            border-radius: 10px;
            font-size: 15px;
            outline: none;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        input::placeholder {
            color: #999;
            line-height: 45px; /* centers placeholder text vertically */
        }

        input[type="text"]:focus, input[type="password"]:focus {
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
        }

        button:hover {
            background: var(--accent-dark);
            transform: translateY(-1px);
        }

        .error {
            color: #B22222;
            background: #fdecea;
            padding: 10px;
            border-radius: 8px;
            margin-top: 12px;
            font-size: 14px;
        }

        .register {
            margin-top: 18px;
            color: var(--muted);
            font-size: 14px;
        }

        .register a {
            color: var(--accent);
            font-weight: 600;
            text-decoration: none;
        }

        .register a:hover {
            text-decoration: underline;
        }

        @media (max-width: 450px) {
            .login-card {
                padding: 30px 22px;
            }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h2 style="color: #B22222;">Student Login</h2>
        <p class="subtitle">Sign in to your account</p>

        <form method="POST">
            <div class="form-group">
                <label>Student Number <span style="color: red;">* (XXXX-XXXXX)</span></label>
                <input type="text" name="studentNumber" required placeholder="Enter your student number">
            </div>
            <div class="form-group">
                <label>Password <span style="color: red;">*</span></label>
                <input type="password" name="password" required placeholder="Enter your password">
            </div>
            <button type="submit">Login</button>

            <?php if (isset($error)): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
        </form>

        <p class="register">Don’t have an account? <a href="register.php">Register</a></p>
    </div>
</body>
</html>
