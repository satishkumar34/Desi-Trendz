<?php
session_start();
require_once 'config/db.php';

// Only vendor or admin can change status
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['vendor','admin'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

$order_id = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
$status = isset($_POST['status']) ? $_POST['status'] : '';
$redirect = isset($_POST['redirect']) ? $_POST['redirect'] : 'index.php';

$allowed_status = ['pending','confirmed','shipped','delivered','cancelled'];

if ($order_id <= 0 || !in_array($status, $allowed_status)) {
    header("Location: " . $redirect);
    exit;
}

// For simplicity, we won't restrict vendors to only their orders here,
// but you could add extra checks if you want.
$stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
$stmt->bind_param("si", $status, $order_id);
$stmt->execute();
$stmt->close();

header("Location: " . $redirect);
exit;
