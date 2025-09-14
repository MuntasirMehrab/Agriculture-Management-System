<?php
session_start();

// Check login & role
if (!isset($_SESSION['userType']) || $_SESSION['userType'] !== 'farmer') {
    header("Location: logins.php");
    exit();
}

$farmer_id = $_SESSION['user_id']; // farmer’s ID from login

$conn = new mysqli("localhost", "root", "", "farmdb"); // updated database name
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error = "";
$success = "";

// Handle add crop
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['addCrop'])) {
    $name = trim($_POST['cropName']);
    $qty = intval($_POST['quantity']);
    $price = floatval($_POST['price']);

    // handle photo upload
    $photoPath = "";
    if (!empty($_FILES['photo']['name'])) {
        $uploadDir = __DIR__ . "/uploads/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        $fileName = time() . "_" . basename($_FILES['photo']['name']);
        $photoPath = "uploads/" . $fileName;
        move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $fileName);
    }

    if (empty($name) || $qty <= 0 || $price <= 0 || empty($photoPath)) {
        $error = "All fields are required!";
    } else {
        $stmt = $conn->prepare("INSERT INTO crops (farmer_id, name, qty, price, photo) VALUES (?,?,?,?,?)");
        if (!$stmt) die("Prepare failed: " . $conn->error);
        $stmt->bind_param("isids", $farmer_id, $name, $qty, $price, $photoPath);
        if ($stmt->execute()) {
            $success = "Crop added successfully!";
        } else {
            $error = "Error: " . $conn->error;
        }
        $stmt->close();
    }
}

// Handle delete crop
if (isset($_GET['deleteCrop'])) {
    $id = intval($_GET['deleteCrop']);
    $stmt = $conn->prepare("DELETE FROM crops WHERE id=? AND farmer_id=?");
    if ($stmt) {
        $stmt->bind_param("ii", $id, $farmer_id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: farmerdashboard.php");
    exit();
}

// Fetch crops for this farmer
$crops = $conn->query("SELECT * FROM crops WHERE farmer_id=$farmer_id ORDER BY id DESC");

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Farmer Dashboard</title>
<link rel="stylesheet" href="../css/farmerdashboard.css">
</head>
<body>
<div class="sidebar">
  <h2>Farmer</h2>
  <a href="#" onclick="showSection('sell')">Sell Crops</a>
  <a href="#" onclick="showSection('products')">Manage Products</a>
  <a href="logins.php">Logout</a>
</div>

<div class="main">
  <header>
    <h1 id="pageTitle">Sell Crops</h1>
    <a href="logins.php"><button>Logout</button></a>
  </header>

  <section id="sell" class="card">
    <h2>Add New Crop</h2>
    <form method="POST" enctype="multipart/form-data">
      <input type="text" name="cropName" placeholder="Crop Name" required>
      <input type="number" name="quantity" placeholder="Quantity (kg)" required>
      <input type="number" name="price" placeholder="Price per kg (BDT)" required>
      <input type="file" name="photo" accept="image/*" required>
      <button type="submit" name="addCrop">Add Crop</button>
    </form>
    <p class="msg error"><?= $error ?></p>
    <p class="msg success"><?= $success ?></p>
  </section>

  <section id="products" class="card" style="display:none;">
    <h2>My Products</h2>
    <div class="product-list">
      <?php while($c = $crops->fetch_assoc()): ?>
        <div class="product-item">
          <img src="<?= htmlspecialchars($c['photo']) ?>" alt="<?= htmlspecialchars($c['name']) ?>">
          <div class="product-details">
            <h4><?= htmlspecialchars($c['name']) ?></h4>
            <p>Quantity: <?= $c['qty'] ?> kg</p>
            <p>Price: BDT <?= $c['price'] ?>/kg</p>
          </div>
          <a href="?deleteCrop=<?= $c['id'] ?>" class="delete-btn">Delete</a>
        </div>
      <?php endwhile; ?>
    </div>
  </section>
</div>

<script>
function showSection(id){
  document.querySelectorAll('section').forEach(s=>s.style.display='none');
  document.getElementById(id).style.display='block';
  document.getElementById('pageTitle').innerText = id==='sell'?'Sell Crops':'Manage Products';
}
showSection('sell');
</script>
</body>
</html>
