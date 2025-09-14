<?php
session_start();

// ✅ Restore session from cookie if needed
if (!isset($_SESSION['userType']) && isset($_COOKIE['userType']) && $_COOKIE['userType'] === 'admin') {
    $_SESSION['userType'] = $_COOKIE['userType'];
    $_SESSION['username'] = $_COOKIE['username'];
    $_SESSION['user_id']  = $_COOKIE['user_id'];
}

// Redirect if not logged in as admin
if (!isset($_SESSION['userType']) || $_SESSION['userType'] !== 'admin') {
    header("Location: logins.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "farmdb"); // updated database name
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";
$success = "";

// Handle add user
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['addUser'])) {
    $username = trim($_POST['username']);
    $role = trim($_POST['role']);
    $password = password_hash("default123", PASSWORD_DEFAULT); // default password

    if (empty($username) || empty($role)) {
        $error = "All fields are required!";
    } else {
        $table = ($role === "farmer") ? "farmers" : "consumers";

        $stmt = $conn->prepare("SELECT id FROM $table WHERE username=?");
        if (!$stmt) die("Prepare failed: " . $conn->error);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Username already exists!";
        } else {
            $stmtInsert = $conn->prepare("INSERT INTO $table (username, email, password) VALUES (?, ?, ?)");
            if (!$stmtInsert) die("Prepare failed: " . $conn->error);
            $email = $username . "@example.com"; // placeholder email
            $stmtInsert->bind_param("sss", $username, $email, $password);
            if ($stmtInsert->execute()) {
                $success = ucfirst($role) . " added successfully!";
            } else {
                $error = "Error: " . $conn->error;
            }
            $stmtInsert->close();
        }
        $stmt->close();
    }
}

// Handle delete user
if (isset($_GET['deleteUser']) && isset($_GET['role'])) {
    $id = intval($_GET['deleteUser']);
    $role = $_GET['role'];
    $table = ($role === "farmer") ? "farmers" : "consumers";

    $stmt = $conn->prepare("DELETE FROM $table WHERE id=?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: admindashboard.php");
    exit();
}

// Fetch users
$farmers = $conn->query("SELECT id, username FROM farmers");
$consumers = $conn->query("SELECT id, username FROM consumers");

// Fetch products
$products = $conn->query("SELECT name, qty, price, photo FROM crops");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="../css/admindashboard.css">
</head>
<body>
<div class="sidebar">
  <h2>Admin</h2>
  <a href="#" onclick="showSection('users')">Manage Users</a>
  <a href="#" onclick="showSection('products')">View Products</a>
  <a href="logins.php">Logout</a>
</div>

<div class="main">
  <header>
    <h1 id="pageTitle">Manage Users</h1>
    <a href="logins.php"><button>Logout</button></a>
  </header>

  <section id="users" class="card">
    <h2>Add User</h2>
    <form method="POST" action="">
      <input type="text" name="username" placeholder="Username" required>
      <select name="role" required>
        <option value="">Select Role</option>
        <option value="farmer">Farmer</option>
        <option value="consumer">Consumer</option>
      </select>
      <button type="submit" name="addUser">Add User</button>
    </form>
    <p class="msg error"><?= $error ?></p>
    <p class="msg success"><?= $success ?></p>

    <h3>All Users</h3>
    <div class="user-list">
      <?php while($f = $farmers->fetch_assoc()): ?>
        <div class="user-item">
          <span><?= htmlspecialchars($f['username']) ?> (Farmer)</span>
          <a href="?deleteUser=<?= $f['id'] ?>&role=farmer" class="delete-btn">Delete</a>
        </div>
      <?php endwhile; ?>

      <?php while($c = $consumers->fetch_assoc()): ?>
        <div class="user-item">
          <span><?= htmlspecialchars($c['username']) ?> (Consumer)</span>
          <a href="?deleteUser=<?= $c['id'] ?>&role=consumer" class="delete-btn">Delete</a>
        </div>
      <?php endwhile; ?>
    </div>
  </section>

  <section id="products" class="card" style="display:none;">
    <h2>All Products</h2>
    <div class="product-list">
      <?php while($p = $products->fetch_assoc()): ?>
        <div class="product-item">
          <img src="<?= htmlspecialchars($p['photo']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
          <span><?= htmlspecialchars($p['name']) ?> - <?= $p['qty'] ?>kg @ BDT <?= $p['price'] ?>/kg</span>
        </div>
      <?php endwhile; ?>
    </div>
  </section>
</div>

<script>
function showSection(id){
  document.querySelectorAll('section').forEach(s=>s.style.display='none');
  document.getElementById(id).style.display='block';
  document.getElementById('pageTitle').innerText=id==='users'?'Manage Users':'View Products';
}
showSection('users');
</script>
</body>
</html>
