<?php
session_start();
$error = "";
$success = "";

// Check if redirected after registration
if (isset($_GET['registered']) && $_GET['registered'] == 1) {
    $success = "Registration successful! Please login.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $type = $_POST['userType'];
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($type) || empty($username) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $conn = new mysqli("localhost", "root", "", "farmdb");
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        if ($type == "admin") $table = "admins";
        elseif ($type == "farmer") $table = "farmers";
        elseif ($type == "consumer") $table = "consumers";
        else $table = "";

        if ($table) {
            $stmt = $conn->prepare("SELECT id, password FROM $table WHERE username=?");
            if (!$stmt) die("Prepare failed: " . $conn->error);

            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows == 1) {
                $row = $result->fetch_assoc();
                if (password_verify($password, $row['password'])) {
                    $_SESSION['userType'] = $type;
                    $_SESSION['username'] = $username;
                    $_SESSION['user_id'] = $row['id'];
                    if ($type === "consumer") $_SESSION['consumer_id'] = $row['id'];

                    setcookie("userType", $type, time() + (86400 * 7), "/");
                    setcookie("username", $username, time() + (86400 * 7), "/");
                    setcookie("user_id", $row['id'], time() + (86400 * 7), "/");

                    if ($type == "admin") header("Location: admindashboard.php");
                    elseif ($type == "farmer") header("Location: farmerdashboard.php");
                    elseif ($type == "consumer") header("Location: consumerdashboard.php");
                    exit();
                } else {
                    $error = "Invalid password for this user type!";
                }
            } else {
                $error = "User not found!";
            }
            $stmt->close();
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login</title>
<link rel="stylesheet" href="../css/adminregister.css">
</head>
<body>

<div class="container">
  <form method="POST" action="">
    <h2>Login</h2>
    <select name="userType" required>
      <option value="">Select User Type</option>
      <option value="admin">Admin</option>
      <option value="farmer">Farmer</option>
      <option value="consumer">Consumer</option>
    </select>
    <input name="username" type="text" placeholder="Username" required>
    <input name="password" type="password" placeholder="Password" required>

    <?php if($success): ?>
      <p class="success"><?= $success ?></p>
    <?php endif; ?>
    <?php if($error): ?>
      <p class="error"><?= $error ?></p>
    <?php endif; ?>

    <button type="submit">Login</button>
    
    <div class="link">
        <p>Register as: 
           <a href="adminregister.php">Admin</a> | 
           <a href="farmerregister.php">Farmer</a> | 
           <a href="consumerregister.php">Consumer</a>
        </p>
    </div>
  </form>
</div>

</body>
</html>
