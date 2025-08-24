<?php
session_start();
include("../db.php");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name  = trim($_POST['last_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = trim($_POST['password'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');

    if ($first_name && $last_name && $email && $password && $phone) {
        // Check if email already exists
        $stmt = $conn->prepare("SELECT employee_id FROM employees WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Email is already registered.";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new employee
            $stmt = $conn->prepare("INSERT INTO employees (first_name, last_name, email, password, phone, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssss", $first_name, $last_name, $email, $hashed_password, $phone);

            if ($stmt->execute()) {
                $success = "Employee registered successfully! You can now log in.";
            } else {
                $error = "Error: " . $stmt->error;
            }
        }
        $stmt->close();
    } else {
        $error = "All fields are required.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Staff Registration</title>
    <style>
        body { font-family: Arial; background-color: #f8f9fa; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .register-box { background: white; padding: 25px; border-radius: 8px; box-shadow: 0px 2px 10px rgba(0,0,0,0.1); width: 350px; }
        h2 { text-align: center; margin-bottom: 20px; }
        input { width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ccc; border-radius: 5px; }
        button { width: 100%; padding: 10px; background: #2a9d8f; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #21867a; }
        .message { text-align: center; margin-top: 10px; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>
<div class="register-box">
    <h2>Staff Register</h2>
    <?php if (!empty($error)) echo "<p class='message error'>$error</p>"; ?>
    <?php if (!empty($success)) echo "<p class='message success'>$success</p>"; ?>
    <form method="POST">
        <input type="text" name="first_name" placeholder="First Name" required>
        <input type="text" name="last_name" placeholder="Last Name" required>
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <input type="text" name="phone" placeholder="Phone" required>
        <button type="submit">Register</button>
    </form>
</div>
</body>
</html>
