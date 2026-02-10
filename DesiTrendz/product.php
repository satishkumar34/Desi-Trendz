<?php
session_start();
require_once 'config/db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$product_id = (int) $_GET['id'];

// Fetch product info
$sql = "SELECT p.*, c.name AS category_name, c.region
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product_result = $stmt->get_result();
$product = $product_result->fetch_assoc();
$stmt->close();

if (!$product) {
    echo "Product not found.";
    exit;
}

// Fetch average rating + count
$sql = "SELECT AVG(rating) AS avg_rating, COUNT(*) AS review_count
        FROM reviews
        WHERE product_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$rating_result = $stmt->get_result()->fetch_assoc();
$stmt->close();

$avg_rating = $rating_result['avg_rating'] ?? 0;
$review_count = $rating_result['review_count'] ?? 0;

// Fetch individual reviews
$sql = "SELECT r.*, u.full_name
        FROM reviews r
        JOIN users u ON u.id = r.user_id
        WHERE r.product_id = ?
        ORDER BY r.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $product_id);
$stmt->execute();
$reviews_result = $stmt->get_result();
$reviews = [];
while ($row = $reviews_result->fetch_assoc()) {
    $reviews[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($product['name']); ?> - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" 
          rel="stylesheet">

    <!-- Your CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=11">
</head>
<body>

<!-- Navbar -->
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

<main class="product-page py-5">
    <div class="container">

        <!-- Top section: product hero -->
        <div class="row g-4 align-items-start mb-4">
            <!-- Image side -->
            <div class="col-md-5">
                <div class="card product-hero-card shadow-sm mb-3">
                    <div class="product-hero-image">
                        <img 
                            src="<?php echo !empty($product['image_url']) ? $product['image_url'] : 'assets/images/default-product.jpg'; ?>" 
                            alt="<?php echo htmlspecialchars($product['name']); ?>"
                            class="img-fluid">
                    </div>
                </div>
            </div>

            <!-- Info side -->
            <div class="col-md-7">
                <div class="card product-hero-card shadow-sm">
                    <div class="card-body">
                        <h1 class="h3 fw-bold mb-2">
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h1>

                        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                            <?php if (!empty($product['category_name'])): ?>
                                <span class="badge rounded-pill bg-success-subtle text-success product-pill">
                                    <?php echo htmlspecialchars($product['category_name']); ?>
                                </span>
                            <?php endif; ?>

                            <?php if (!empty($product['region'])): ?>
                                <span class="badge rounded-pill bg-primary-subtle text-primary product-pill">
                                    <?php echo htmlspecialchars($product['region']); ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                            <h2 class="h4 text-success fw-bold mb-0">
                                ₹ <?php echo number_format($product['price'], 2); ?>
                            </h2>

                            <div class="product-rating text-warning small">
                                <?php
                                if ($review_count > 0) {
                                    $rounded = round($avg_rating, 1);
                                    echo "★ $rounded / 5 ({$review_count} reviews)";
                                } else {
                                    echo "<span class='text-muted'>No ratings yet</span>";
                                }
                                ?>
                            </div>
                        </div>

                        <p class="text-muted mb-3">
                            <?php echo nl2br(htmlspecialchars($product['description'])); ?>
                        </p>

                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <!-- Add to Cart -->
                            <form method="POST" action="add_to_cart.php">
                                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                <button type="submit" class="btn btn-success">
                                    Add to Cart
                                </button>
                            </form>

                            <!-- Add to Wishlist -->
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <form method="POST" action="add_to_wishlist.php">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <button type="submit" class="btn btn-outline-secondary">
                                        Add to Wishlist
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>

                        <p class="small text-muted mb-0">
                            ✔ Authentic traditional product • ✔ Secure payments • ✔ Support local artisans
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bottom section: reviews -->
        <div class="row g-4">
            <div class="col-md-7">
                <h3 class="h5 fw-bold mb-3">Customer Reviews</h3>

                <?php if (empty($reviews)): ?>
                    <div class="alert alert-light border">
                        No reviews yet. Be the first to share your experience!
                    </div>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <div class="review-card mb-3">
                            <div class="d-flex justify-content-between mb-1">
                                <strong><?php echo htmlspecialchars($rev['full_name']); ?></strong>
                                <span class="text-warning small">
                                    ★ <?php echo (int)$rev['rating']; ?>/5
                                </span>
                            </div>
                            <p class="mb-1">
                                <?php echo nl2br(htmlspecialchars($rev['comment'])); ?>
                            </p>
                            <p class="small text-muted mb-0">
                                <?php echo date("d M Y, H:i", strtotime($rev['created_at'])); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="col-md-5">
                <h3 class="h5 fw-bold mb-3">Write a Review</h3>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <form method="POST" action="add_review.php" class="review-form card shadow-sm">
                        <div class="card-body">
                            <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">

                            <div class="mb-3">
                                <label class="form-label">Rating (1–5)</label>
                                <select name="rating" class="form-select" required>
                                    <option value="">Select rating</option>
                                    <option value="1">1 - Very bad</option>
                                    <option value="2">2 - Bad</option>
                                    <option value="3">3 - Okay</option>
                                    <option value="4">4 - Good</option>
                                    <option value="5">5 - Excellent</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Comment (optional)</label>
                                <textarea name="comment" rows="3" class="form-control"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                Submit Review
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info">
                        <a href="login.php" class="alert-link">Login</a> to write a review.
                    </div>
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

