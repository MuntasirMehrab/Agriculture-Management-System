<?php
// db.php - Database connection

$servername = "localhost";
$username = "root";       // your MySQL username
$password = "";           // your MySQL password
$database = "farmdb";     // your database name

// Create connection
$conn = new mysqli($servername, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Optional: set charset to avoid UTF-8 issues
$conn->set_charset("utf8");
?>
