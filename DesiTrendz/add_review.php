<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$product_id = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;
$comment = trim($_POST['comment'] ?? '');

if ($product_id <= 0 || $rating < 1 || $rating > 5) {
    header("Location: product.php?id=" . $product_id);
    exit;
}

// Check if user already reviewed this product
$sql = "SELECT id FROM reviews WHERE user_id = ? AND product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $user_id, $product_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    // Update existing review
    $stmt->close();
    $sql = "UPDATE reviews SET rating = ?, comment = ?, created_at = NOW()
            WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isii", $rating, $comment, $user_id, $product_id);
    $stmt->execute();
    $stmt->close();
} else {
    // Insert new review
    $stmt->close();
    $sql = "INSERT INTO reviews (user_id, product_id, rating, comment)
            VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiis", $user_id, $product_id, $rating, $comment);
    $stmt->execute();
    $stmt->close();
}

// Redirect back to product page
header("Location: product.php?id=" . $product_id);
exit;
