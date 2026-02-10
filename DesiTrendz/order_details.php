<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id  = (int) $_SESSION['user_id'];
$full_name = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : "";

// Get order id from URL: order_details.php?id=123
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: order_history.php");
    exit;
}
$order_id = (int) $_GET['id'];

// 1) Fetch order + payment info
$stmt = $conn->prepare("
    SELECT 
        o.id,
        o.user_id,
        o.total_amount,
        o.status,
        o.created_at,
        p.payment_method,
        p.status AS payment_status
    FROM orders o
    LEFT JOIN payments p ON p.order_id = o.id
    WHERE o.id = ? AND o.user_id = ?
    LIMIT 1
");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order_result = $stmt->get_result();
$order = $order_result->fetch_assoc();
$stmt->close();

// If no such order for this user
if (!$order) {
    header("Location: order_history.php");
    exit;
}

// 2) Fetch shipping details
$stmt = $conn->prepare("
    SELECT full_name, phone, address_line, city, state, pincode, created_at
    FROM shipping
    WHERE order_id = ?
    ORDER BY id DESC
    LIMIT 1
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$ship_res = $stmt->get_result();
$shipping = $ship_res->fetch_assoc();
$stmt->close();

// 3) Fetch order items + product info
$stmt = $conn->prepare("
    SELECT 
        oi.product_id,
        oi.quantity,
        oi.price,
        oi.subtotal,
        p.name,
        p.image_url
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items_res = $stmt->get_result();

$order_items = [];
while ($row = $items_res->fetch_assoc()) {
    $order_items[] = $row;
}
$stmt->close();

// Small helper: status steps
$status_steps = ['pending', 'processing', 'shipped', 'delivered'];
$current_index = array_search($order['status'], $status_steps);
if ($current_index === false) {
    $current_index = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order #<?php echo $order_id; ?> - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=13">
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
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="order_history.php">My Orders</a></li>
      </ul>

      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <span class="navbar-text me-2">
            Hello, <?php echo htmlspecialchars($full_name); ?>
          </span>
        </li>
        <li class="nav-item">
          <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
        </li>
      </ul>
    </div>
  </div>
</nav>

<main class="order-page py-5">
    <div class="container">

        <!-- Back link -->
        <div class="mb-3">
            <a href="order_history.php" class="text-decoration-none small">
                ← Back to Orders
            </a>
        </div>

        <!-- Top Heading -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <h2 class="fw-bold mb-1">Order #<?php echo $order_id; ?></h2>
                <p class="text-muted mb-0">
                    Placed on <?php echo date("d M Y, H:i", strtotime($order['created_at'])); ?>
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <span class="badge order-status-badge status-<?php echo htmlspecialchars($order['status']); ?>">
                    <?php echo ucfirst($order['status']); ?>
                </span>
                <?php if (!empty($order['payment_status'])): ?>
                    <span class="badge bg-light text-dark ms-2">
                        Payment: <?php echo ucfirst($order['payment_status']); ?>
                        <?php if (!empty($order['payment_method'])): ?>
                            (<?php echo htmlspecialchars($order['payment_method']); ?>)
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Status timeline -->
        <div class="row mb-4">
            <div class="col-lg-10">
                <div class="order-steps d-flex flex-wrap gap-2">
                    <?php
                    $labels = [
                        'pending'    => 'Order Placed',
                        'processing' => 'Processing',
                        'shipped'    => 'Shipped',
                        'delivered'  => 'Delivered'
                    ];
                    foreach ($status_steps as $index => $step_key):
                        $step_class = '';
                        if ($index < $current_index) $step_class = 'completed';
                        elseif ($index == $current_index) $step_class = 'active';
                    ?>
                        <div class="step <?php echo $step_class; ?>">
                            <span class="step-number"><?php echo $index + 1; ?></span>
                            <span class="step-label"><?php echo $labels[$step_key]; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Left: Items -->
            <div class="col-lg-8">
                <div class="card order-card shadow-sm mb-3">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Items in this order</h5>

                        <?php foreach ($order_items as $it): ?>
                            <div class="d-flex flex-wrap align-items-center mb-3 pb-3 border-bottom last-border-0">
                                <div class="order-item-image me-3 mb-2 mb-md-0">
                                    <img src="<?php echo !empty($it['image_url']) ? $it['image_url'] : 'assets/images/default-product.jpg'; ?>"
                                         class="img-fluid rounded"
                                         alt="<?php echo htmlspecialchars($it['name']); ?>">
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fw-semibold">
                                        <?php echo htmlspecialchars($it['name']); ?>
                                    </div>
                                    <div class="text-muted small mb-1">
                                        Qty: <?php echo (int)$it['quantity']; ?>
                                    </div>
                                    <div class="small">
                                        Price: ₹ <?php echo number_format($it['price'], 2); ?>  
                                        &nbsp;|&nbsp;
                                        Subtotal: <strong>₹ <?php echo number_format($it['subtotal'], 2); ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="d-flex justify-content-end mt-2">
                            <h5 class="mb-0">
                                Total: <span class="text-success">
                                    ₹ <?php echo number_format($order['total_amount'], 2); ?>
                                </span>
                            </h5>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right: Shipping info -->
            <div class="col-lg-4">
                <div class="card order-card shadow-sm mb-3">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Shipping Address</h5>

                        <?php if ($shipping): ?>
                            <p class="mb-1 fw-semibold">
                                <?php echo htmlspecialchars($shipping['full_name']); ?>
                            </p>
                            <p class="mb-1">
                                <?php echo htmlspecialchars($shipping['address_line']); ?><br>
                                <?php echo htmlspecialchars($shipping['city']); ?>,
                                <?php echo htmlspecialchars($shipping['state']); ?> -
                                <?php echo htmlspecialchars($shipping['pincode']); ?>
                            </p>
                            <p class="mb-1">
                                Phone: <?php echo htmlspecialchars($shipping['phone']); ?>
                            </p>
                        <?php else: ?>
                            <p class="text-muted mb-0">No shipping info found.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card order-card shadow-sm">
                    <div class="card-body">
                        <h5 class="fw-bold mb-3">Order Summary</h5>

                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Items Total</span>
                            <span>₹ <?php echo number_format($order['total_amount'], 2); ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Shipping</span>
                            <span>₹ 0.00</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <span class="fw-bold">Total Paid</span>
                            <span class="fw-bold text-success">
                                ₹ <?php echo number_format($order['total_amount'], 2); ?>
                            </span>
                        </div>
                        <p class="small text-muted mt-3 mb-0">
                            If you have any issue with this order, please contact support with your Order ID.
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
