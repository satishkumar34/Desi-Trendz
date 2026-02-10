<?php
session_start();

// If user not logged in, redirect
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$order_id = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Success - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=1">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
        <img src="assets/images/logo.png" alt="Logo"
             style="height:32px;margin-right:8px;">
        DesiTrendz
    </a>
  </div>
</nav>

<main class="py-5 success-page">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-7">

                <div class="card text-center shadow-lg border-0 success-card p-4">

                    <div class="success-icon mb-3">🎉</div>

                    <h2 class="fw-bold">Order Placed Successfully!</h2>
                    <p class="text-muted mb-4">
                        Thank you for shopping with DesiTrendz.  
                        Your order will be processed shortly.
                    </p>

                    <h5 class="fw-semibold mb-3">Order ID:  
                        <span class="text-success">#<?php echo $order_id; ?></span>
                    </h5>

                    <p class="small text-secondary">
                        You can track your order anytime from your Order History.
                    </p>

                    <div class="mt-4 d-flex gap-3 justify-content-center">
                        <a href="order_history.php" class="btn btn-success btn-lg">View My Orders</a>
                        <a href="index.php" class="btn btn-outline-dark btn-lg">Continue Shopping</a>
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

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
