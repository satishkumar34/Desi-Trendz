<?php
session_start();
require_once 'config/db.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

// Handle remove action
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['remove_id'])) {
    $remove_id = (int) $_POST['remove_id'];
    $stmt = $conn->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $remove_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

// Fetch wishlist items with product details
$sql = "
SELECT w.id AS wishlist_id, w.created_at,
       p.id AS product_id, p.name, p.description, p.price, p.image_url
FROM wishlist w
JOIN products p ON p.id = w.product_id
WHERE w.user_id = ?
ORDER BY w.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
while ($row = $result->fetch_assoc()) {
    $items[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Wishlist - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" 
          rel="stylesheet">

    <!-- Your external CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=3">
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
          <a class="nav-link" href="cart.php">Cart</a>
        </li>
        <li class="nav-item">
          <a class="nav-link active" href="wishlist.php">Wishlist</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="order_history.php">My Orders</a>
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

<main class="wishlist-page py-5">
    <div class="container">
        <!-- Heading -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <h2 class="fw-bold">My Wishlist</h2>
                <p class="text-muted mb-0">
                    Save your favourite traditional products and move them to cart anytime.
                </p>
            </div>
        </div>

        <?php if (empty($items)): ?>
            <!-- Empty state -->
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card wishlist-empty-card text-center shadow-sm">
                        <div class="card-body py-5">
                            <div class="empty-icon mb-3">💚</div>
                            <h4 class="mb-2">Your wishlist is empty</h4>
                            <p class="text-muted mb-4">
                                Browse DesiTrendz and add some beautiful ethnic pieces to your wishlist.
                            </p>
                            <a href="index.php" class="btn btn-success btn-lg">
                                Explore Products
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>

            <!-- Wishlist grid -->
            <div class="row g-4">
                <?php foreach ($items as $item): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card wishlist-card h-100 shadow-sm">
                            <div class="wishlist-image-wrapper">
                                <a href="product.php?id=<?php echo $item['product_id']; ?>">
                                    <img 
                                        src="<?php echo !empty($item['image_url']) ? $item['image_url'] : 'assets/images/default-product.jpg'; ?>" 
                                        class="card-img-top" 
                                        alt="<?php echo htmlspecialchars($item['name']); ?>">
                                </a>
                                <span class="wishlist-badge">
                                    Saved
                                </span>
                            </div>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title mb-1">
                                    <a href="product.php?id=<?php echo $item['product_id']; ?>" 
                                       class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </a>
                                </h5>
                                <p class="card-text text-muted small mb-2">
                                    <?php echo htmlspecialchars(mb_strimwidth($item['description'], 0, 80, '...')); ?>
                                </p>
                                <p class="fw-bold mb-2">₹ <?php echo number_format($item['price'], 2); ?></p>
                                <p class="text-muted small mb-3">
                                    Added on: <?php echo date("d M Y", strtotime($item['created_at'])); ?>
                                </p>

                                <div class="mt-auto">
                                    <!-- Add to Cart -->
                                    <form method="POST" action="add_to_cart.php" class="d-grid mb-2">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm">
                                            Move to Cart
                                        </button>
                                    </form>

                                    <!-- Remove from wishlist -->
                                    <form method="POST" action="wishlist.php" class="d-grid">
                                        <input type="hidden" name="remove_id" value="<?php echo $item['wishlist_id']; ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            Remove
                                        </button>
                                    </form>
                                </div>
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
    <small>&copy; <?php echo date('Y'); ?> DesiTrendz. All rights reserved.</small>
  </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
