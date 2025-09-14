<?php
session_start();

// Restore from cookies if session is empty
if (!isset($_SESSION['userType']) && isset($_COOKIE['userType'])) {
    $_SESSION['userType'] = $_COOKIE['userType'];
    $_SESSION['username'] = $_COOKIE['username'];
    $_SESSION['user_id']  = $_COOKIE['user_id'];
}

// Redirect if not logged in as consumer
if (!isset($_SESSION['userType']) || $_SESSION['userType'] !== 'consumer') {
    header("Location: logins.php");
    exit();
}

// Fetch crops from database
$conn = new mysqli("localhost", "root", "", "farmdb"); // database name
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$crops = $conn->query("SELECT id, name, qty, price, photo FROM crops ORDER BY id DESC");
$cropArray = [];
while ($row = $crops->fetch_assoc()) {
    $cropArray[] = $row;
}
$conn->close();

// Store crops in JSON for JS
$cropJson = json_encode($cropArray);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Consumer Dashboard & Payment</title>
<link rel="stylesheet" href="../css/consumerdashboard.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head>
<body>

<div class="sidebar">
  <h2>Consumer</h2>
  <a href="#" onclick="showSection('buyProducts')">Buy Products</a>
  <a href="#" onclick="showSection('myPurchases')">My Purchases</a>
  <a href="#" onclick="showSection('payment')">Payment</a>
  <a href="logins.php">Logout</a>
</div>

<div class="main">
  <header>
    <h1 id="pageTitle">Buy Products</h1>
    <a href="logins.php"><button>Logout</button></a>
  </header>

  <!-- Buy Products -->
  <section id="buyProducts" class="card">
    <h2>Available Products</h2>
    <div id="productList" class="product-list"></div>
    <button class="payment-btn" onclick="showSection('payment')">Proceed to Payment</button>
  </section>

  <!-- My Purchases -->
  <section id="myPurchases" class="card" style="display:none;">
    <h2>My Purchases</h2>
    <div id="purchaseList" class="product-list"></div>
  </section>

  <!-- Payment Section -->
  <section id="payment" class="card" style="display:none;">
    <h2>Cart & Payment</h2>
    <div id="cartList" class="product-list"></div>
    <h3 id="totalAmount">Total: BDT 0</h3>
    <form id="paymentForm">
      <input type="text" placeholder="Account Holder Name" required>
      <input type="text" placeholder="Account Number" required>
      <select required>
        <option value="">Select Payment Method</option>
        <option value="bkash">bKash</option>
        <option value="nagad">Nagad</option>
        <option value="bank">Bank Transfer</option>
      </select>
      <button type="submit">Pay & Generate OTP</button>
    </form>
    <div id="otpCard" style="display:none; margin-top:20px;">
      <h3>Payment OTP:</h3>
      <p id="otpCode" style="font-size:24px; font-weight:bold;"></p>
      <input type="number" placeholder="Enter OTP" id="otpInput" style="margin-top:10px;">
      <button type="button" onclick="verifyOTP()">Verify OTP & Download PDF</button>
    </div>
  </section>
</div>

<script>
let cart = JSON.parse(localStorage.getItem('consumerCart')) || [];
localStorage.setItem('farmerCrops', '<?= $cropJson ?>'); // store crops
let generatedOTP = null;

// Section switching
function showSection(id){
  document.querySelectorAll('section').forEach(s=>s.style.display='none');
  document.getElementById(id).style.display='block';
  document.getElementById('pageTitle').innerText = 
      id==='buyProducts'?'Buy Products':id==='myPurchases'?'My Purchases':'Payment';
  if(id==='buyProducts') displayProducts();
  if(id==='myPurchases') displayPurchases();
  if(id==='payment') displayCart();
}

// Display products from farmers
function displayProducts(){
  const list = document.getElementById('productList');
  list.innerHTML = '';
  const crops = JSON.parse(localStorage.getItem('farmerCrops')) || [];

  crops.forEach(crop => {
    const div = document.createElement('div');
    div.className = 'product-item';
    div.innerHTML = `
      <img src="${crop.photo}" alt="${crop.name}">
      <div class="product-details">
        <h4>${crop.name}</h4>
        <p>Price: BDT ${crop.price}/kg</p>
        <input type="number" min="1" max="${crop.qty}" value="1" class="qtyInput">
        <button class="addBtn">Add to Cart</button>
      </div>
    `;
    list.appendChild(div);

    // Add event listener
    const addBtn = div.querySelector('.addBtn');
    const qtyInput = div.querySelector('.qtyInput');
    addBtn.addEventListener('click', () => {
      const qty = parseInt(qtyInput.value);
      if(qty>crop.qty) return alert('Quantity exceeds stock!');
      const existingIndex = cart.findIndex(item => item.id === crop.id);
      if(existingIndex > -1){
        cart[existingIndex].qty += qty;
      } else {
        cart.push({id: crop.id, name: crop.name, price: crop.price, qty: qty, photo: crop.photo});
      }
      localStorage.setItem('consumerCart', JSON.stringify(cart));
      alert(`${qty} kg of ${crop.name} added to cart!`);
    });
  });
}

// Display cart in payment
function displayCart(){
  const list = document.getElementById('cartList');
  list.innerHTML = '';
  let total = 0;
  cart.forEach(item=>{
    const subtotal = item.qty * item.price;
    total += subtotal;
    const div = document.createElement('div');
    div.className = 'product-item';
    div.innerHTML = `<span>${item.name} (${item.qty} kg)</span><span>BDT ${subtotal}</span>`;
    list.appendChild(div);
  });
  document.getElementById('totalAmount').innerText = `Total: BDT ${total}`;
}

// Payment form
document.getElementById('paymentForm').addEventListener('submit', function(e){
  e.preventDefault();
  if(cart.length===0) return alert('Cart is empty!');
  generatedOTP = Math.floor(100000 + Math.random() * 900000);
  document.getElementById('otpCode').innerText = generatedOTP;
  document.getElementById('otpCard').style.display='block';
  localStorage.setItem('consumerPurchases', JSON.stringify(cart));
  localStorage.removeItem('consumerCart');
  cart = [];
  alert('OTP generated! Please enter it below to verify.');
});

// Verify OTP and generate PDF
function verifyOTP(){
  const entered = document.getElementById('otpInput').value;
  if(entered == generatedOTP){
    generatePDF();
    document.getElementById('otpCard').style.display='none';
  } else {
    alert('Incorrect OTP! Try again.');
  }
}

// Generate PDF receipt
function generatePDF(){
  const { jsPDF } = window.jspdf;
  const doc = new jsPDF();
  doc.setFontSize(16);
  doc.text("Purchase Receipt", 20, 20);
  let y = 30;
  const purchases = JSON.parse(localStorage.getItem('consumerPurchases')) || [];
  let total = 0;
  purchases.forEach(item=>{
    const subtotal = item.qty * item.price;
    total += subtotal;
    doc.text(`${item.name} - ${item.qty} kg - BDT ${subtotal}`, 20, y);
    y += 10;
  });
  doc.text(`Total: BDT ${total}`, 20, y+10);
  doc.save('Purchase_Receipt.pdf');
  alert('PDF downloaded!');
  showSection('myPurchases');
}

// Display past purchases
function displayPurchases(){
  const list = document.getElementById('purchaseList');
  list.innerHTML = '';
  const purchases = JSON.parse(localStorage.getItem('consumerPurchases')) || [];
  purchases.forEach(item=>{
    const div = document.createElement('div');
    div.className = 'product-item';
    const total = item.qty * item.price;
    div.innerHTML = `<span>${item.name} (${item.qty} kg)</span><span>Total: BDT ${total}</span>`;
    list.appendChild(div);
  });
}

showSection('buyProducts');
</script>
</body>
</html>
