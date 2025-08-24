<?php
include 'db.php'; // Make sure this file is in the same folder as register.php

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $gmail = trim($_POST['gmail'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $age = intval($_POST['age'] ?? 0);
    $birthdate = $_POST['birthdate'] ?? '';

    // Basic validation
    if (empty($full_name) || empty($gmail) || empty($username) || empty($password) || empty($age) || empty($birthdate)) {
        $error = "Please fill in all fields.";
    } else {
        // Check if username or email already exists
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? OR gmail = ?");
        $check->bind_param("ss", $username, $gmail);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = "Username or Gmail already taken.";
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert new user
            $stmt = $conn->prepare("INSERT INTO users (full_name, gmail, username, password, age, birthdate) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssis", $full_name, $gmail, $username, $hashed_password, $age, $birthdate);

            if ($stmt->execute()) {
                $success = "Registration successful. You can now <a href='login.php'>Login</a>.";
            } else {
                $error = "Registration failed. Please try again.";
            }
            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <style>
        body { font-family: Arial; background: #f4f4f4; padding: 50px; }
        form { background: #fff; padding: 20px; border-radius: 8px; max-width: 500px; margin: auto; }
        input[type="text"], input[type="email"], input[type="password"], input[type="number"], input[type="date"] {
            width: 100%; padding: 10px; margin-bottom: 15px;
        }
        input[type="submit"] { padding: 10px 20px; background: #333; color: white; border: none; cursor: pointer; }
        .error { color: red; margin-bottom: 15px; }
        .success { color: green; margin-bottom: 15px; }
        .login-link { margin-top: 10px; display: block; text-align: center; }
    </style>
</head>
<body>

<h2 style="text-align:center;">Register</h2>

<form method="POST" action="">
    <?php if (isset($error)) echo "<div class='error'>$error</div>"; ?>
    <?php if (isset($success)) echo "<div class='success'>$success</div>"; ?>

    <label>Full Name:</label>
    <input type="text" name="full_name" required>

    <label>Gmail:</label>
    <input type="email" name="gmail" required>

    <label>Username:</label>
    <input type="text" name="username" required>

    <label>Password:</label>
    <input type="password" name="password" required>

    <label>Age:</label>
    <input type="number" name="age" required>

    <label>Birthdate:</label>
    <input type="date" name="birthdate" required>

    <input type="submit" value="Register">

    <a class="login-link" href="login.php">Already have an account? Login here</a>
</form>

</body>
</html>
