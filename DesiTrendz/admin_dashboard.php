<?php
session_start();
require_once 'config/db.php';

// Only admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// get counts
// total users
$users_count = $conn->query("SELECT COUNT(*) AS cnt FROM users")->fetch_assoc()['cnt'];

// total vendors
$vendors_count = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role='vendor'")->fetch_assoc()['cnt'];

// total customers
$customers_count = $conn->query("SELECT COUNT(*) AS cnt FROM users WHERE role='customer'")->fetch_assoc()['cnt'];

// total products
$products_count = $conn->query("SELECT COUNT(*) AS cnt FROM products")->fetch_assoc()['cnt'];

// total orders
$orders_count = $conn->query("SELECT COUNT(*) AS cnt FROM orders")->fetch_assoc()['cnt'];

// recent orders (last 5)
$sql = "
SELECT o.id, o.order_date, o.status, o.total_amount,
       u.full_name AS customer_name
FROM orders o
JOIN users u ON u.id = o.user_id
ORDER BY o.order_date DESC
LIMIT 5
";
$recent_orders = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=21">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
        <img src="assets/images/logo.png" style="height:32px;margin-right:8px;" alt="Logo">
        DesiTrendz Admin
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="adminNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link active" href="admin_dashboard.php">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_users.php">Users</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_vendors.php">Vendors</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_products.php">Products</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_orders.php">Orders & Payments</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="admin_categories.php">Categories</a>
        </li>
      </ul>

      <ul class="navbar-nav ms-auto">
        <?php if (isset($_SESSION['full_name'])): ?>
            <li class="nav-item">
              <span class="navbar-text me-2">
                Admin: <?php echo htmlspecialchars($_SESSION['full_name']); ?>
              </span>
            </li>
        <?php endif; ?>
        <li class="nav-item">
          <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<main class="admin-dashboard py-5">
    <div class="container">

        <!-- Heading -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">Admin Dashboard</h2>
                <p class="text-muted mb-0">
                    Overview of platform activity: users, vendors, orders and revenue.
                </p>
            </div>
        </div>

        <!-- Stat cards -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card admin-stat-card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Users</p>
                        <h3 class="fw-bold mb-0">
                            <?php echo isset($total_users) ? (int)$total_users : 0; ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card admin-stat-card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Vendors</p>
                        <h3 class="fw-bold mb-0">
                            <?php echo isset($total_vendors) ? (int)$total_vendors : 0; ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card admin-stat-card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Orders</p>
                        <h3 class="fw-bold mb-0">
                            <?php echo isset($total_orders) ? (int)$total_orders : 0; ?>
                        </h3>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card admin-stat-card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Revenue</p>
                        <h3 class="fw-bold mb-0 text-success">
                            ₹ <?php echo isset($total_revenue) ? number_format($total_revenue, 2) : '0.00'; ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <div class="row g-4">
            <!-- Recent orders -->
            <div class="col-lg-8">
                <div class="card admin-orders-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">Recent Orders</h5>
                            <a href="admin_orders.php" class="small text-decoration-none">
                                View all →
                            </a>
                        </div>

                        <?php if (!empty($recent_orders) && is_array($recent_orders)): ?>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order ID</th>
                                            <th>User</th>
                                            <th>Total (₹)</th>
                                            <th>Status</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $ord): ?>
                                            <tr>
                                                <td>#<?php echo (int)($ord['id'] ?? $ord['order_id'] ?? 0); ?></td>
                                                <td>
                                                    <?php 
                                                    if (!empty($ord['user_name'])) {
                                                        echo htmlspecialchars($ord['user_name']);
                                                    } elseif (!empty($ord['email'])) {
                                                        echo htmlspecialchars($ord['email']);
                                                    } else {
                                                        echo '-';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    ₹ <?php 
                                                    $amount = $ord['total_amount'] ?? $ord['amount'] ?? 0;
                                                    echo number_format($amount, 2);
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php $st = $ord['status'] ?? 'pending'; ?>
                                                    <span class="badge admin-status-<?php echo htmlspecialchars($st); ?>">
                                                        <?php echo ucfirst($st); ?>
                                                    </span>
                                                </td>
                                                <td class="small text-muted">
                                                    <?php 
                                                    if (!empty($ord['created_at'])) {
                                                        echo date("d M Y", strtotime($ord['created_at']));
                                                    } else {
                                                        echo '-';
                                                    }
                                                    ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">
                                No recent orders found.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick actions & system info -->
            <div class="col-lg-4">
                <div class="card admin-quick-card shadow-sm mb-3">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Quick Actions</h5>
                        <div class="d-grid gap-2">
                            <a href="admin_users.php" class="btn btn-outline-dark btn-sm">
                                Manage Users
                            </a>
                            <a href="admin_vendors.php" class="btn btn-outline-primary btn-sm">
                                Approve Vendors
                            </a>
                            <a href="admin_products.php" class="btn btn-outline-secondary btn-sm">
                                Moderate Products
                            </a>
                            <a href="admin_categories.php" class="btn btn-outline-success btn-sm">
                                Manage Categories
                            </a>
                            <a href="admin_orders.php" class="btn btn-outline-danger btn-sm">
                                Review Orders & Payments
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card admin-info-card shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2">Platform health</h6>
                        <ul class="small text-muted mb-0 ps-3">
                            <li>Check pending vendor approvals regularly.</li>
                            <li>Monitor high-value orders for fraud risks.</li>
                            <li>Remove duplicate or low-quality product listings.</li>
                            <li>Review user reports and disputes quickly.</li>
                        </ul>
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

