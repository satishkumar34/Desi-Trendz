<?php
session_start();
require_once 'config/db.php';

// initialize cart if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// handle quantity update / remove
if ($_SERVER["REQUEST_METHOD"] == "POST") {
     // remove single item
    if (isset($_POST['clear_single'])) {
        $pid = (int) $_POST['clear_single'];
        if (isset($_SESSION['cart'][$pid])) {
            unset($_SESSION['cart'][$pid]);
        }
    }
    if (isset($_POST['update_cart'])) {
        // update quantities
        foreach ($_POST['qty'] as $product_id => $qty) {
            $qty = (int) $qty;
            if ($qty <= 0) {
                unset($_SESSION['cart'][$product_id]);
            } else {
                $_SESSION['cart'][$product_id] = $qty;
            }
        }
    } elseif (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
    }
}

// if cart has items, fetch product details from DB
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $ids = implode(',', array_keys($_SESSION['cart']));
    $sql = "SELECT * FROM products WHERE id IN ($ids)";
    $result = $conn->query($sql);

    while ($row = $result->fetch_assoc()) {
        $pid = $row['id'];
        $qty = $_SESSION['cart'][$pid];
        $row['qty'] = $qty;
        $row['subtotal'] = $qty * $row['price'];
        $total += $row['subtotal'];
        $cart_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Cart - DesiTrendz</title>

    <!-- Responsive -->
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" 
          rel="stylesheet">
    
    <!-- Your custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
/* ---------- Cart page modern styling ---------- */

.cart-page {
    background: radial-gradient(circle at top left, #e9f5ff, #fdfdfd);
    min-height: 100vh;
}

.cart-steps .step {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 6px 12px;
    border-radius: 999px;
    background: #f3f4f6;
    color: #6b7280;
    font-size: 0.85rem;
}

.cart-steps .step .step-number {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    background: #e5e7eb;
}

.cart-steps .step.active {
    background: #dcfce7;
    color: #166534;
}

.cart-steps .step.active .step-number {
    background: #22c55e;
    color: #fff;
}

.empty-cart-card {
    border-radius: 16px;
    background: linear-gradient(135deg, #ffffff, #f9fafb);
}

.empty-cart-card .empty-icon {
    font-size: 3rem;
}

/* Cart item cards */
.cart-item-card {
    border-radius: 16px;
    border: none;
    background: #ffffff;
}

.cart-item-image {
    width: 90px;
    height: 90px;
    overflow: hidden;
    border-radius: 12px;
    background: #f3f4f6;
    flex-shrink: 0;
}

.cart-item-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.cart-item-actions {
    width: 140px;
}

.cart-item-actions .btn {
    font-size: 0.8rem;
}

/* Summary card */
.summary-card {
    border-radius: 18px;
    border: none;
    background: linear-gradient(135deg, #ecfdf3, #ffffff);
}
</style>


</head>
<body>



<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
        <img src="assets/images/logo.png" alt="DesiTrendz Logo" 
             style="height:32px; width:auto; margin-right:8px;">
   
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
          <a class="nav-link active" href="cart.php">Cart</a>
        </li>

        <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item">
              <a class="nav-link" href="wishlist.php">Wishlist</a>
            </li>
            <li class="nav-item">
              <a class="nav-link" href="order_history.php">My Orders</a>
            </li>

            <?php if ($_SESSION['role'] == 'vendor'): ?>
                <li class="nav-item">
                  <a class="nav-link" href="vendor_dashboard.php">Vendor Dashboard</a>
                </li>
            <?php elseif ($_SESSION['role'] == 'admin'): ?>
                <li class="nav-item">
                  <a class="nav-link" href="admin_dashboard.php">Admin Dashboard</a>
                </li>
            <?php endif; ?>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
        <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item">
              <span class="navbar-text me-2">
                Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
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


<main class="cart-page py-5">
    <div class="container">
        <!-- Page title + subtitle -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <h2 class="fw-bold">Your Shopping Cart</h2>
                <p class="text-muted mb-0">
                    Review your selected traditional treasures before checkout.
                </p>
            </div>
        </div>

        <!-- Step indicator -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <div class="cart-steps d-flex flex-wrap gap-2">
                    <div class="step active">
                        <span class="step-number">1</span>
                        <span class="step-label">Cart</span>
                    </div>
                    <div class="step">
                        <span class="step-number">2</span>
                        <span class="step-label">Address</span>
                    </div>
                    <div class="step">
                        <span class="step-number">3</span>
                        <span class="step-label">Payment</span>
                    </div>
                    <div class="step">
                        <span class="step-number">4</span>
                        <span class="step-label">Done</span>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($cart_items)): ?>
            <!-- Empty cart state -->
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card empty-cart-card text-center shadow-sm">
                        <div class="card-body">
                            <div class="empty-icon mb-3">🧺</div>
                            <h4 class="mb-2">Your cart feels a little empty</h4>
                            <p class="text-muted mb-4">
                                Explore DesiTrendz and add some beautiful traditional products.
                            </p>
                            <a href="index.php" class="btn btn-success btn-lg">
                                Browse Products
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>

            <div class="row g-4">
                <!-- Left: Cart items -->
                <div class="col-lg-8">
                    <form method="POST" action="cart.php">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="card cart-item-card mb-3 shadow-sm">
                                <div class="card-body d-flex flex-wrap align-items-center">
                                    <!-- Product image -->
                                    <div class="cart-item-image me-3">
                                        <img 
                                            src="<?php echo !empty($item['image_url']) ? $item['image_url'] : 'assets/images/default-product.jpg'; ?>" 
                                            alt="<?php echo htmlspecialchars($item['name']); ?>"
                                            class="img-fluid rounded">
                                    </div>

                                    <!-- Product info -->
                                    <div class="flex-grow-1">
                                        <h5 class="mb-1">
                                            <?php echo htmlspecialchars($item['name']); ?>
                                        </h5>
                                        <p class="text-muted small mb-2">
                                            <?php echo htmlspecialchars(mb_strimwidth($item['description'], 0, 80, '...')); ?>
                                        </p>
                                        <div class="d-flex flex-wrap align-items-center gap-3">
                                            <div class="price-tag fw-bold">
                                                ₹ <?php echo number_format($item['price'], 2); ?>
                                            </div>
                                            <div class="text-muted small">
                                                Subtotal: 
                                                <span class="fw-semibold">
                                                    ₹ <?php echo number_format($item['subtotal'], 2); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Quantity + actions -->
                                    <div class="cart-item-actions ms-auto mt-3 mt-md-0 text-end">
                                        <label class="form-label small mb-1">Quantity</label>
                                        <input 
                                            type="number" 
                                            name="qty[<?php echo $item['id']; ?>]" 
                                            value="<?php echo $item['qty']; ?>" 
                                            min="0"
                                            class="form-control form-control-sm mb-2 text-center">

                                        <button type="submit" name="update_cart" class="btn btn-outline-primary btn-sm w-100 mb-1">
                                            Update
                                        </button>

                                        <!-- remove = quantity 0 -->
                                        <button type="submit" name="clear_single" value="<?php echo $item['id']; ?>" 
                                                class="btn btn-outline-danger btn-sm w-100">
                                            Remove
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <a href="index.php" class="btn btn-link">
                                ← Continue Shopping
                            </a>
                            <button type="submit" name="clear_cart" class="btn btn-outline-danger btn-sm">
                                Clear Cart
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Right: Summary & checkout -->
                <div class="col-lg-4">
                    <div class="card shadow summary-card">
                        <div class="card-body">
                            <h5 class="card-title mb-3">Order Summary</h5>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Items Total</span>
                                <span>₹ <?php echo number_format($total, 2); ?></span>
                            </div>

                            <div class="d-flex justify-content-between mb-2">
                                <span class="text-muted">Estimated Shipping</span>
                                <span>₹ 0.00</span>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between mb-3">
                                <span class="fw-bold">Total Amount</span>
                                <span class="fw-bold">₹ <?php echo number_format($total, 2); ?></span>
                            </div>

                            <?php if (isset($_SESSION['user_id'])): ?>
                                <a href="checkout.php" class="btn btn-success w-100 mb-2">
                                    Proceed to Checkout
                                </a>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-warning w-100 mb-2">
                                    Login to Checkout
                                </a>
                            <?php endif; ?>

                            <p class="small text-muted mb-0 text-center">
                                Secure payments • Easy returns • Support for local artisans
                            </p>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>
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
