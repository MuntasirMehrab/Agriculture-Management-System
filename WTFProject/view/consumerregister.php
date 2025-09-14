<?php
$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($email) || empty($password)) {
        $error = "All fields are required!";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } else {
        // Database connection
        $conn = new mysqli("localhost", "root", "", "farmdb"); // updated database name
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // Check if username already exists
        $stmt = $conn->prepare("SELECT id FROM consumers WHERE username=?");
        if (!$stmt) {
            die("Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Username already exists!";
        } else {
            // Hash password
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmtInsert = $conn->prepare("INSERT INTO consumers (username, email, password) VALUES (?, ?, ?)");
            if (!$stmtInsert) {
                die("Prepare failed: " . $conn->error);
            }
            $stmtInsert->bind_param("sss", $username, $email, $hashedPassword);

            if ($stmtInsert->execute()) {
                // Redirect to login page with success flag
                header("Location: logins.php?registered=1");
                exit();
            } else {
                $error = "Error: " . $conn->error;
            }
            $stmtInsert->close();
        }
        $stmt->close();
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Consumer Registration</title>
<link rel="stylesheet" href="../css/consumerregister.css">
</head>
<body>
<div class="container">
  <h2>Consumer Registration</h2>
  <form method="POST" action="">
    <input name="username" type="text" placeholder="Username" required>
    <input name="email" type="email" placeholder="Email" required>
    <input name="password" type="password" placeholder="Password" required>
    <p class="error"><?= $error ?></p>
    <p class="success"><?= $success ?></p>
    <button type="submit">Register Consumer</button>
  </form>
  <p style="text-align:center; margin-top:10px;">
    <a href="logins.php">Back to Login</a>
  </p>
</div>
</body>
</html>
