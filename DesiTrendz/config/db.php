<?php
$host = "localhost";
$user = "root";        // default XAMPP MySQL user
$password = "";        // default is empty
$dbname = "desitrendz_db";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>
