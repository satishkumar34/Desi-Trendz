<?php
session_start();
require_once 'config/db.php';

// Only admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Handle delete
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_product'])) {
    $product_id = (int) $_POST['product_id'];

    // Simple delete – in real systems you might soft delete
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();
}

// Fetch all products with vendor and category info
$sql = "
SELECT p.id, p.name, p.price, p.stock, p.created_at,
       c.name AS category_name,
       u.full_name AS vendor_name, u.email AS vendor_email
FROM products p
LEFT JOIN categories c ON c.id = p.category_id
LEFT JOIN users u ON u.id = p.vendor_id
ORDER BY p.created_at DESC
";

$result = $conn->query($sql);
$products = [];
if ($result && $result->num_rows > 0) {
    while ($p = $result->fetch_assoc()) {
        $products[] = $p;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Products - Admin - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=22">
</head>
<body>

<!-- Navbar (same style as admin dashboard) -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand fw-bold d-flex align-items-center" href="admin_dashboard.php">
        <img src="assets/images/logo.png" style="height:32px;margin-right:8px;" alt="Logo">
        DesiTrendz Admin
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="adminNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="admin_dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_users.php">Users</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_vendors.php">Vendors</a></li>
        <li class="nav-item"><a class="nav-link active" href="admin_products.php">Products</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_orders.php">Orders & Payments</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_categories.php">Categories</a></li>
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

<main class="admin-products-page py-5">
    <div class="container">

        <!-- Heading + add button -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">Manage Products</h2>
                <p class="text-muted mb-0">
                    View, moderate and remove products across the platform.
                </p>
            </div>
            <div class="mt-3 mt-md-0">
                <!-- Optional: if you have global product add for admin -->
                <a href="admin_add_product.php" class="btn btn-success btn-sm">
                    + Add New Product
                </a>
            </div>
        </div>

        <!-- Filters/Search -->
        <div class="card admin-filter-card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="admin_products.php" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Search by name</label>
                        <input type="text" name="q" class="form-control form-control-sm"
                               placeholder="e.g. Kullu Shawl"
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Category</label>
                        <input type="text" name="category" class="form-control form-control-sm"
                               placeholder="e.g. Shawls"
                               value="<?php echo isset($_GET['category']) ? htmlspecialchars($_GET['category']) : ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Vendor</label>
                        <input type="text" name="vendor" class="form-control form-control-sm"
                               placeholder="Vendor name"
                               value="<?php echo isset($_GET['vendor']) ? htmlspecialchars($_GET['vendor']) : ''; ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Products table -->
        <div class="card admin-products-card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">All Products</h5>
                    <span class="small text-muted">
                        Total: 
                        <?php 
                        if (isset($total_products)) {
                            echo (int)$total_products;
                        } elseif (isset($products) && is_array($products)) {
                            echo count($products);
                        } else {
                            echo 0;
                        }
                        ?>
                    </span>
                </div>

                <?php if (!empty($products) && is_array($products)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Vendor</th>
                                    <th>Price (₹)</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $prod): ?>
                                    <tr>
                                        <td>#<?php echo (int)$prod['id']; ?></td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="admin-product-thumb me-2">
                                                    <img src="<?php echo !empty($prod['image_url']) ? $prod['image_url'] : 'assets/images/default-product.jpg'; ?>"
                                                         alt="<?php echo htmlspecialchars($prod['name']); ?>">
                                                </div>
                                                <div>
                                                    <div class="fw-semibold">
                                                        <?php echo htmlspecialchars($prod['name']); ?>
                                                    </div>
                                                    <?php if (!empty($prod['region'])): ?>
                                                        <div class="small text-muted">
                                                            <?php echo htmlspecialchars($prod['region']); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php 
                                            echo !empty($prod['category_name']) 
                                                ? htmlspecialchars($prod['category_name']) 
                                                : '-';
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                            echo !empty($prod['vendor_name']) 
                                                ? htmlspecialchars($prod['vendor_name']) 
                                                : '-';
                                            ?>
                                        </td>
                                        <td>
                                            <?php echo number_format($prod['price'], 2); ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $status = $prod['status'] ?? 'active';
                                            ?>
                                            <span class="badge product-status-<?php echo htmlspecialchars($status); ?>">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted">
                                            <?php 
                                            if (!empty($prod['created_at'])) {
                                                echo date("d M Y", strtotime($prod['created_at']));
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td class="text-end">
                                            <!-- Adjust links to match your existing routes -->
                                            <a href="admin_edit_product.php?id=<?php echo $prod['id']; ?>" 
                                               class="btn btn-sm btn-outline-primary mb-1">
                                                Edit
                                            </a>

                                            <a href="admin_products.php?delete=<?php echo $prod['id']; ?>"
                                               class="btn btn-sm btn-outline-danger mb-1"
                                               onclick="return confirm('Are you sure you want to delete this product?');">
                                                Delete
                                            </a>

                                            <?php if (($prod['status'] ?? 'active') === 'active'): ?>
                                                <a href="admin_products.php?block=<?php echo $prod['id']; ?>"
                                                   class="btn btn-sm btn-outline-warning mb-1">
                                                    Block
                                                </a>
                                            <?php else: ?>
                                                <a href="admin_products.php?unblock=<?php echo $prod['id']; ?>"
                                                   class="btn btn-sm btn-outline-success mb-1">
                                                    Unblock
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">
                        No products found.
                    </p>
                <?php endif; ?>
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
