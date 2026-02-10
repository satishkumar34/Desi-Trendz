<?php
session_start();

// cart uses only session; no DB needed here
if (!isset($_POST['product_id'])) {
    header("Location: index.php");
    exit;
}

$product_id = (int) $_POST['product_id'];
$quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// if already in cart, increase quantity
if (isset($_SESSION['cart'][$product_id])) {
    $_SESSION['cart'][$product_id] += $quantity;
} else {
    $_SESSION['cart'][$product_id] = $quantity;
}

// redirect back to home or cart
header("Location: cart.php");
exit;
