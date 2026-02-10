<?php
session_start();
require_once 'config/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);


// OPTIONAL: Debug (jab problem aaye to uncomment karo)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

// 1. User must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id   = (int) $_SESSION['user_id'];
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : "";

// 2. Cart must not be empty
if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit;
}

// 3. Build cart items & total using product IDs from session cart
$cart_items = [];
$total = 0;

foreach ($_SESSION['cart'] as $product_id => $qty) {
    $product_id = (int) $product_id;
    $qty = (int) $qty;

    if ($qty <= 0) continue;

    $stmt = $conn->prepare("SELECT id, name, description, price, image_url FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $row['qty'] = $qty;
        $row['subtotal'] = $row['price'] * $qty;
        $cart_items[] = $row;
        $total += $row['subtotal'];
    }
    $stmt->close();
}

if (empty($cart_items)) {
    // If somehow no valid products found
    header("Location: cart.php");
    exit;
}

// 4. Handle form submit (place order)
$error_message = "";
$success = false;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['place_order'])) {

    // Read & validate form fields
    $name         = trim($_POST['full_name'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $address_line = trim($_POST['address_line'] ?? '');
    $city         = trim($_POST['city'] ?? '');
    $state        = trim($_POST['state'] ?? '');
    $pincode      = trim($_POST['pincode'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'COD';

    if ($name === '' || $phone === '' || $address_line === '' || $city === '' || $state === '' || $pincode === '') {
        $error_message = "Please fill all required address fields.";
    } else {

        // Transaction start
        $conn->begin_transaction();

      try {
    // sab INSERT orders, order_items, shipping, payments
    $conn->commit();
    unset($_SESSION['cart']);
    header("Location: order_success.php?order_id=" . $order_id);
    exit;

} catch (Exception $e) {
    $conn->rollback();
    $error_message = "Something went wrong while placing the order. Please try again.";
}

    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Checkout - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" 
          rel="stylesheet">

    <!-- Your CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=12">
</head>
<body>

<!-- Navbar (same as other pages) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
        <img src="assets/images/logo.png" alt="DesiTrendz Logo" 
             style="height:32px; width:auto; margin-right:8px;">
        DesiTrendz
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="index.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="cart.php">Cart</a>
        </li>
        <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item">
              <a class="nav-link" href="wishlist.php">Wishlist</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="order_history.php">My Orders</a>
            </li>
        <?php endif; ?>

        <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'vendor'): ?>
            <li class="nav-item">
              <a class="nav-link" href="vendor_dashboard.php">Vendor Dashboard</a>
            </li>
        <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
            <li class="nav-item">
              <a class="nav-link" href="admin_dashboard.php">Admin Dashboard</a>
            </li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
        <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item">
              <span class="navbar-text me-2">
                Welcome, <?php echo htmlspecialchars($full_name); ?>
              </span>
            </li>
            <li class="nav-item">
              <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
            </li>
        <?php else: ?>
            <li class="nav-item">
              <a class="btn btn-outline-light btn-sm me-2" href="login.php">Login</a>
            </li>
            <li class="nav-item">
              <a class="btn btn-warning btn-sm" href="register.php">Register</a>
            </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<main class="checkout-page py-5">
    <div class="container">
        <!-- Heading + steps -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <h2 class="fw-bold">Checkout</h2>
                <p class="text-muted mb-0">
                    Provide your delivery details and confirm your order.
                </p>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-lg-8">
                <div class="checkout-steps d-flex flex-wrap gap-2">
                    <div class="step completed">
                        <span class="step-number">1</span>
                        <span class="step-label">Cart</span>
                    </div>
                    <div class="step active">
                        <span class="step-number">2</span>
                        <span class="step-label">Address</span>
                    </div>
                    <div class="step">
                        <span class="step-number">3</span>
                        <span class="step-label">Payment</span>
                    </div>
                    <div class="step">
                        <span class="step-number">4</span>
                        <span class="step-label">Confirm</span>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                Your order has been placed successfully!
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Left: Address & payment form -->
            <div class="col-lg-8">
                <div class="card checkout-card shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 fw-bold mb-3">Shipping Details</h3>

                        <form method="POST" action="checkout.php">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" 
                                           value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : htmlspecialchars($full_name); ?>" 
                                           required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-control" 
                                           value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>" 
                                           required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Address Line</label>
                                    <input type="text" name="address_line" class="form-control" 
                                           value="<?php echo isset($_POST['address_line']) ? htmlspecialchars($_POST['address_line']) : ''; ?>" 
                                           required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">City</label>
                                    <input type="text" name="city" class="form-control" 
                                           value="<?php echo isset($_POST['city']) ? htmlspecialchars($_POST['city']) : ''; ?>" 
                                           required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">State</label>
                                    <input type="text" name="state" class="form-control" 
                                           value="<?php echo isset($_POST['state']) ? htmlspecialchars($_POST['state']) : ''; ?>" 
                                           required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Pincode</label>
                                    <input type="text" name="pincode" class="form-control" 
                                           value="<?php echo isset($_POST['pincode']) ? htmlspecialchars($_POST['pincode']) : ''; ?>" 
                                           required>
                                </div>
                            </div>

                            <hr class="my-4">

                            <h3 class="h5 fw-bold mb-3">Payment Method</h3>

                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" 
                                           id="pm_cod" value="COD" checked>
                                    <label class="form-check-label" for="pm_cod">
                                        Cash on Delivery (COD)
                                    </label>
                                </div>
                            </div>

                            <?php if (!empty($error_message)): ?>
                                <div class="alert alert-danger py-2">
                                    <?php echo htmlspecialchars($error_message); ?>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between mt-4">
                                <a href="cart.php" class="btn btn-link">
                                    ← Back to Cart
                                </a>
                                <button type="submit" name="place_order" class="btn btn-success btn-lg">
                                    Place Order
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right: Order summary -->
            <div class="col-lg-4">
                <div class="card order-summary-card shadow-sm">
                    <div class="card-body">
                        <h3 class="h5 fw-bold mb-3">Order Summary</h3>

                        <?php foreach ($cart_items as $item): ?>
                            <div class="d-flex justify-content-between mb-1 small">
                                <span><?php echo htmlspecialchars($item['name']); ?> × <?php echo (int)$item['qty']; ?></span>
                                <span>₹ <?php echo number_format($item['subtotal'], 2); ?></span>
                            </div>
                        <?php endforeach; ?>

                        <hr>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Items Total</span>
                            <span>₹ <?php echo number_format($total, 2); ?></span>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Shipping</span>
                            <span>₹ 0.00</span>
                        </div>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Taxes</span>
                            <span>₹ 0.00</span>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between mb-3">
                            <span class="fw-bold">Total Payable</span>
                            <span class="fw-bold text-success">
                                ₹ <?php echo number_format($total, 2); ?>
                            </span>
                        </div>

                        <p class="small text-muted mb-0">
                            By placing the order, you agree to our terms and conditions.
                            We support local artisans and ensure safe packaging of all traditional products.
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</main>

<footer class="py-3 bg-dark text-light mt-4">
  <div class="container text-center">
    <small>&copy; <?php echo date('Y'); ?> DesiTrendz</small>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
