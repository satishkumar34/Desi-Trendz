<?php
session_start();

// include database connection
require_once 'config/db.php';
// fetch categories for filter dropdown
$catSql = "SELECT id, name, region FROM categories ORDER BY name";
$catResult = $conn->query($catSql);
$categories = [];
if ($catResult && $catResult->num_rows > 0) {
    while ($rowCat = $catResult->fetch_assoc()) {
        $categories[] = $rowCat;
    }
}

// read filters from GET
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$filter_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
 
// fetch products from database
// build product query with filters
$where = [];

if ($search !== '') {
    $safeSearch = $conn->real_escape_string($search);
    $where[] = "(p.name LIKE '%$safeSearch%' OR p.description LIKE '%$safeSearch%')";
}

if ($filter_category > 0) {
    $where[] = "p.category_id = " . $filter_category;
}

if ($min_price > 0) {
    $where[] = "p.price >= " . $min_price;
}

if ($max_price > 0 && $max_price >= $min_price) {
    $where[] = "p.price <= " . $max_price;
}

$sql = "SELECT p.*, 
               c.name AS category_name, 
               c.region,
               (SELECT AVG(rating) FROM reviews WHERE product_id = p.id) AS avg_rating,
               (SELECT COUNT(*) FROM reviews WHERE product_id = p.id) AS review_count
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id";

if (!empty($where)) {
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY p.created_at DESC";

$result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DesiTrendz - Home</title>

    <!-- Mobile-friendly -->
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" 
          rel="stylesheet" 
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" 
          crossorigin="anonymous">

    <!-- Your custom CSS (after Bootstrap, so you can override) -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Bootstrap Navbar -->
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

<!-- Hero / Banner -->
<header class="bg-light border-bottom">
  <div class="container py-5">
    <div class="row align-items-center">
      
      <!-- LEFT: Text content -->
      <div class="col-md-6 mb-4 mb-md-0">
        <h1 class="display-5 fw-bold text-success">DesiTrendz</h1>
        <p class="lead mb-3">
          Discover authentic traditional clothing, jewellery and handicrafts from every corner of India.
        </p>
        <p class="mb-4">
          From Kullu shawls to Rajasthani jewellery – support local artisans with every purchase.
        </p>
        <a href="#products-section" class="btn btn-success btn-lg me-2">Shop Now</a>
        <a href="register.php" class="btn btn-outline-success btn-lg">Become a Vendor</a>
      </div>

      <!-- RIGHT: Carousel -->
      <div class="col-md-6">
        <div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
          
          <!-- Indicators (dots) -->
          <div class="carousel-indicators">
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Himachal"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="1" aria-label="Rajasthan"></button>
            <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="2" aria-label="South India"></button>
          </div>

          <!-- Slide 1 -->
<div class="carousel-item active" data-bs-interval="4000">
  <img src="assets/images/Himachal-Pradesh.png" 
       class="d-block w-100" alt="Himachali traditional products">
  <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-3 p-3">
    <h5>Himachal Pradesh</h5>
    <p>Handwoven Kullu shawls & winter wear from the mountains.</p>
  </div>
</div>

<!-- Slide 2 -->
<div class="carousel-item" data-bs-interval="4000">
  <img src="assets/images/Festive_Bandhani_Saree.jpeg" 
       class="d-block w-100" alt="Rajasthani jewellery">
  <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-3 p-3">
    <h5>Rajasthan</h5>
    <p>Royal jewellery, bandhej sarees and traditional accessories.</p>
  </div>
</div>

<!-- Slide 3 -->
<div class="carousel-item" data-bs-interval="4000">
  <img src="assets/images/Kanjivaram-Silk-Sarees.jp                                                                                            vcd g" 
       class="d-block w-100" alt="South Indian silk sarees">
  <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-3 p-3">
    <h5>South India</h5>
    <p>Pure silk sarees and temple jewellery from the South.</p>
  </div>
</div>


           

          <!-- Controls (arrows) -->
          <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Previous</span>
          </button>
          <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Next</span>
          </button>

        </div>
      </div>
    </div>
  </div>
</header>



<main class="container my-4">
    <h2 class="mb-3">Featured Traditional Products</h2>

      <!-- Search & Filter Form -->
     <!-- Search & Filter Form -->
    <form method="GET" action="index.php" class="filter-form mb-4">
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Search products..."
                       value="<?php echo htmlspecialchars($search); ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category" class="form-select">
                    <option value="0">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"
                            <?php if ($filter_category == $cat['id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($cat['name'] . " (" . $cat['region'] . ")"); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label">Min Price (₹)</label>
                <input type="number" step="0.01" name="min_price" class="form-control"
                       value="<?php echo $min_price > 0 ? htmlspecialchars($min_price) : ''; ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label">Max Price (₹)</label>
                <input type="number" step="0.01" name="max_price" class="form-control"
                       value="<?php echo $max_price > 0 ? htmlspecialchars($max_price) : ''; ?>">
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Apply</button>
            </div>
        </div>
    </form>


        <section id="products-section">
        <div class="row">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <div class="col-md-3 mb-4">
                        <div class="card h-100 shadow-sm">
                            <a href="product.php?id=<?php echo $row['id']; ?>">
                                <img src="<?php echo !empty($row['image_url']) ? $row['image_url'] : 'https://via.placeholder.com/300x200'; ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($row['name']); ?>">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title">
                                    <a href="product.php?id=<?php echo $row['id']; ?>" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($row['name']); ?>
                                    </a>
                                </h5>
                                <p class="card-subtitle mb-1 text-muted small">
                                    <?php echo htmlspecialchars($row['category_name'] . " • " . $row['region']); ?>
                                </p>
                                <p class="card-text small flex-grow-1">
                                    <?php echo htmlspecialchars(mb_strimwidth($row['description'], 0, 80, '...')); ?>
                                </p>
                                <p class="fw-bold mb-1">₹ <?php echo number_format($row['price'], 2); ?></p>
                                <p class="text-warning small mb-2">
                                    <?php
                                    if (!is_null($row['avg_rating'])) {
                                        $rounded = round($row['avg_rating'], 1);
                                        echo "★ $rounded / 5 (" . $row['review_count'] . " reviews)";
                                    } else {
                                        echo "No ratings yet";
                                    }
                                    ?>
                                </p>

                                <form method="POST" action="add_to_cart.php" class="d-grid gap-2 mb-2">
                                    <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                                    <button type="submit" class="btn btn-success btn-sm">Add to Cart</button>
                                </form>

                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <form method="POST" action="add_to_wishlist.php" class="d-grid gap-2">
                                        <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                                        <button type="submit" class="btn btn-outline-secondary btn-sm">Add to Wishlist</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No products available yet.</p>
            <?php endif; ?>
        </div>
    </section>
</main>

<footer class="py-3 bg-dark text-light mt-4">
  <div class="container text-center">
    <small>&copy; <?php echo date('Y'); ?> DesiTrendz. All rights reserved.</small>
  </div>
</footer>

    <!-- Bootstrap JS (for navbar toggler, etc.) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
            crossorigin="anonymous"></script>
</body>
</html>

