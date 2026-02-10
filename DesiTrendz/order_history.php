<?php
session_start();
require_once 'config/db.php';

// Ensure login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$full_name = $_SESSION['full_name'] ?? "";



// Fetch orders
$sql = "
SELECT id, total_amount, status
FROM orders
WHERE user_id = ?
ORDER BY id DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();


$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Orders - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=15">
</head>
<body>

<!-- Navbar (same style as other pages) -->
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
          <a class="nav-link " href="cart.php">Cart</a>
        </li>
        <li class="nav-item">
          <a class="nav-link " href="wishlist.php">Wishlist</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="order_history.php">My Orders</a>
        </li>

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

<main class="orders-page py-5">
    <div class="container">

        <h2 class="fw-bold mb-4">My Orders</h2>

        <?php if (empty($orders)): ?>
            <!-- Empty state -->
            <div class="text-center py-5 empty-card shadow-sm">
                <div class="empty-icon mb-3">📦</div>
                <h4>No orders placed yet</h4>
                <p class="text-muted">
                    Explore products and place your first order!
                </p>
                <a href="index.php" class="btn btn-success">Shop Now</a>
            </div>
        <?php else: ?>

            <div class="row g-4">
                <?php foreach ($orders as $o): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card order-card shadow-sm p-3 h-100">
                            <h5 class="fw-bold">Order #<?php echo $o['id']; ?></h5>
                            <p class="small text-muted mb-2">
                                Placed on <?php echo date("d M Y", strtotime($o['created_at'])); ?>
                            </p>

                            <p class="fw-bold mb-2">
                                Total: <span class="text-success">
                                    ₹ <?php echo number_format($o['total_amount'], 2); ?>
                                </span>
                            </p>

                            <span class="badge order-badge status-<?php echo $o['status']; ?>">
                                <?php echo ucfirst($o['status']); ?>
                            </span>

                            <div class="mt-3">
                                <a href="order_details.php?id=<?php echo $o['id']; ?>" 
                                   class="btn btn-outline-dark btn-sm w-100">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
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
