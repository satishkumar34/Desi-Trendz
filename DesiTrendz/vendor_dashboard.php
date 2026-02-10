<?php
session_start();
require_once 'config/db.php';

// Only allow logged-in vendors
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    header("Location: login.php");
    exit;
}

$vendor_id = $_SESSION['user_id'];
$error = "";
$success = "";
// Fetch vendor stats
$sql = "
SELECT 
    o.id AS order_id,
    o.total_amount,
    o.status,
    o.created_at,
    COUNT(oi.id) AS item_count
FROM orders o
JOIN order_items oi ON oi.order_id = o.id
JOIN products p ON p.id = oi.product_id
WHERE p.vendor_id = ?
GROUP BY o.id, o.total_amount, o.status, o.created_at
ORDER BY o.created_at DESC
LIMIT 5
";

// Handle new product form submit
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $category_id = intval($_POST['category_id']);
    $image_url = trim($_POST['image_url']);

    if (empty($name) || empty($price) || empty($category_id)) {
        $error = "Product name, price, and category are required.";
    } else {
        $stmt = $conn->prepare("INSERT INTO products (name, description, price, stock, image_url, category_id, vendor_id) 
                                VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdisii", $name, $description, $price, $stock, $image_url, $category_id, $vendor_id);

        if ($stmt->execute()) {
            $success = "Product added successfully.";
        } else {
            $error = "Error adding product. Please try again.";
        }
        $stmt->close();
    }
}

// Get categories for dropdown
$categories = [];
$result = $conn->query("SELECT id, name, region FROM categories ORDER BY name");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Get this vendor's products
$products = [];
$stmt = $conn->prepare("SELECT p.*, c.name AS category_name 
                        FROM products p 
                        LEFT JOIN categories c ON p.category_id = c.id
                        WHERE p.vendor_id = ?
                        ORDER BY p.created_at DESC");
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    $products[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vendor Dashboard - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=20">
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
        <img src="assets/images/logo.png" style="height:32px;margin-right:8px;" alt="Logo">
       
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#vendorNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="vendorNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link active" href="vendor_dashboard.php">Dashboard</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="vendor_products.php">My Products</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="vendor_orders.php">Orders</a>
        </li>
       
      </ul>

      <ul class="navbar-nav ms-auto">
        <?php if (isset($_SESSION['full_name'])): ?>
            <li class="nav-item">
              <span class="navbar-text me-2">
                Vendor: <?php echo htmlspecialchars($_SESSION['full_name']); ?>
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

<main class="vendor-dashboard py-5">
    <div class="container">

        <!-- Heading -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">Vendor Dashboard</h2>
                <p class="text-muted mb-0">
                    Overview of your products, orders and earnings.
                </p>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="vendor_add_product.php" class="btn btn-success">
                    + Add New Product
                </a>
            </div>
        </div>

        <!-- Stats row -->
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card vendor-stat-card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Products</p>
                        <h3 class="fw-bold mb-0">
                            <?php echo isset($total_products) ? (int)$total_products : 0; ?>
                        </h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card vendor-stat-card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Orders</p>
                        <h3 class="fw-bold mb-0">
                            <?php echo isset($total_orders) ? (int)$total_orders : 0; ?>
                        </h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card vendor-stat-card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Pending Orders</p>
                        <h3 class="fw-bold mb-0 text-warning">
                            <?php echo isset($pending_orders) ? (int)$pending_orders : 0; ?>
                        </h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card vendor-stat-card shadow-sm">
                    <div class="card-body">
                        <p class="text-muted mb-1">Total Earnings</p>
                        <h3 class="fw-bold mb-0 text-success">
                            ₹ <?php echo isset($total_earnings) ? number_format($total_earnings, 2) : '0.00'; ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content row -->
        <div class="row g-4">
            <!-- Recent orders -->
            <div class="col-lg-8">
                <div class="card vendor-orders-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold mb-0">Recent Orders</h5>
                            <a href="vendor_orders.php" class="small text-decoration-none">
                                View all →
                            </a>
                        </div>

                        <?php if (!empty($recent_orders) && is_array($recent_orders)): ?>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Order ID</th>
                                            <th>Date</th>
                                            <th>Items</th>
                                            <th>Total (₹)</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($recent_orders as $ord): ?>
                                            <tr>
                                                <td>#<?php echo (int)$ord['order_id']; ?></td>
                                                <td>
                                                    <?php 
                                                    if (!empty($ord['created_at'])) {
                                                        echo date("d M Y", strtotime($ord['created_at']));
                                                    } else {
                                                        echo '-';
                                                    }
                                                    ?>
                                                </td>
                                                <td><?php echo isset($ord['item_count']) ? (int)$ord['item_count'] : 1; ?></td>
                                                <td><?php echo number_format($ord['total_amount'], 2); ?></td>
                                                <td>
                                                    <span class="badge vendor-status-<?php echo htmlspecialchars($ord['status']); ?>">
                                                        <?php echo ucfirst($ord['status']); ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-0">
                                No recent orders yet. Once customers start buying your products, 
                                their orders will appear here.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick actions + info -->
            <div class="col-lg-4">
                <div class="card vendor-quick-card shadow-sm mb-3">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Quick Actions</h5>
                        <div class="d-grid gap-2">
                            <a href="vendor_add_product.php" class="btn btn-success btn-sm">
                                + Add New Product
                            </a>
                            <a href="vendor_products.php" class="btn btn-outline-dark btn-sm">
                                Manage Products
                            </a>
                            <a href="vendor_orders.php" class="btn btn-outline-primary btn-sm">
                                View Orders
                            </a>
                            <a href="vendor_payouts.php" class="btn btn-outline-secondary btn-sm">
                                Earnings & Payouts
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card vendor-info-card shadow-sm">
                    <div class="card-body">
                        <h6 class="fw-bold mb-2">Tips for better sales</h6>
                        <ul class="small text-muted mb-0 ps-3">
                            <li>Use clear, high-quality product photos.</li>
                            <li>Add detailed descriptions and size info.</li>
                            <li>Keep your inventory updated.</li>
                            <li>Deliver orders quickly for better ratings.</li>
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

