<?php
session_start();
include 'database.php';
include 'function.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitizeInput($_POST['username']);
    $password = sanitizeInput($_POST['password']);

    // Fetch admin record
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE Username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['Password'])) {
        // Successful login
        $_SESSION['admin_id'] = $admin['AdminID'];
        $_SESSION['admin_username'] = $admin['Username'];
        $_SESSION['is_admin'] = true;

        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = "Invalid Username or Password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
:root {
    --bg: #f4f6f9;
    --card: #fff;
    --accent: #B22222;
    --accent-dark: #990000;
    --muted: #777;
    --text: #B22222;
}

/* Base */
body {
    font-family: "Poppins", sans-serif;
    background: var(--bg);
    margin: 0;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

/* Card */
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

/* Header */
h2 {
    margin-bottom: 6px;
    font-size: 22px;
    color: var(--text);
}

/* Subtitle */
p.subtitle {
    color: var(--muted);
    font-size: 14px;
    margin-bottom: 22px;
}

/* Form */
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

/* Input Fields */
input[type="text"], input[type="password"] {
    width: 100%;
    height: 45px;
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
    line-height: 45px; /* vertically center placeholder */
}

input:focus {
    border-color: var(--accent);
}

/* Button */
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

/* Error Message */
.error {
    color: #B22222;
    background: #fdecea;
    padding: 10px;
    border-radius: 8px;
    margin-top: 12px;
    font-size: 14px;
}

/* Optional: Registration / Extra Links */
p.register {
    margin-top: 18px;
    color: var(--muted);
    font-size: 14px;
    text-align: center;
}

p.register a {
    color: var(--accent);
    font-weight: 600;
    text-decoration: none;
}

p.register a:hover {
    text-decoration: underline;
}

/* Responsive */
@media (max-width: 450px) {
    .login-card {
        padding: 30px 22px;
    }
}
</style>
</head>
<body>
<div class="login-card">
    <h2>Admin Login</h2>
    <p class="subtitle">Sign in to your admin account</p>

    <form method="POST">
        <div class="form-group">
            <label>Username <span style="color:red">*</span></label>
            <input type="text" name="username" placeholder="Enter your username" required>
        </div>

        <div class="form-group">
            <label>Password <span style="color:red">*</span></label>
            <input type="password" name="password" placeholder="Enter your password" required>
        </div>

        <button type="submit">Login</button>

        <?php if(isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
    </form>

    <!-- Optional extra link -->
    <!-- <p class="register"><a href="forgot_password.php">Forgot password?</a></p> -->
</div>
</body>
</html>
