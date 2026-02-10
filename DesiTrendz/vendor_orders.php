<?php
session_start();
require_once 'config/db.php';

// Only vendors allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'vendor') {
    header("Location: login.php");
    exit;
}

$vendor_id = $_SESSION['user_id'];

// Fetch orders that contain this vendor's products
$sql = "
SELECT 
    o.id AS order_id,
    o.order_date,
    o.status,
    o.total_amount,
    o.shipping_address,
    u.full_name AS customer_name,
    u.email AS customer_email,
    oi.quantity,
    oi.unit_price,
    p.name AS product_name
FROM orders o
JOIN order_items oi ON oi.order_id = o.id
JOIN products p ON p.id = oi.product_id
JOIN users u ON u.id = o.customer_id
WHERE p.vendor_id = ?
ORDER BY o.order_date DESC, o.id DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $vendor_id);
$stmt->execute();
$result = $stmt->get_result();
$recent_orders = [];
while ($row = $res->fetch_assoc()) {
    $recent_orders[] = $row;
}

// Group rows by order_id
$orders = [];
while ($row = $result->fetch_assoc()) {
    $oid = $row['order_id'];

    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'order_id' => $oid,
            'order_date' => $row['order_date'],
            'status' => $row['status'],
            'total_amount' => $row['total_amount'],
            'shipping_address' => $row['shipping_address'],
            'customer_name' => $row['customer_name'],
            'customer_email' => $row['customer_email'],
            'items' => []
        ];
    }

    $orders[$oid]['items'][] = [
        'product_name' => $row['product_name'],
        'quantity' => $row['quantity'],
        'unit_price' => $row['unit_price']
    ];
}
$stmt->close();

// possible statuses
$allowed_status = ['pending','confirmed','shipped','delivered','cancelled'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Vendor Orders - DesiTrendz</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header>
    <h1>DesiTrendz</h1>
    <p>Vendor Orders</p>
</header>

<nav>
    <a href="index.php">Home</a>
    <a href="vendor_dashboard.php">Vendor Dashboard</a>
    <a href="vendor_orders.php">Orders</a>
    <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
    <a href="logout.php">Logout</a>
</nav>

<main>
    <h2>Orders for Your Products</h2>

    <?php if (empty($orders)): ?>
        <p>No orders for your products yet.</p>
    <?php else: ?>
        <?php foreach ($orders as $o): ?>
            <div class="order-card">
                <h3>Order #<?php echo $o['order_id']; ?> (<?php echo ucfirst($o['status']); ?>)</h3>
                <p><strong>Date:</strong> <?php echo $o['order_date']; ?></p>
                <p><strong>Customer:</strong> <?php echo htmlspecialchars($o['customer_name']); ?> (<?php echo htmlspecialchars($o['customer_email']); ?>)</p>
                <p><strong>Shipping Address:</strong> <?php echo htmlspecialchars($o['shipping_address']); ?></p>

                <table class="cart-table">
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Unit Price (₹)</th>
                        <th>Subtotal (₹)</th>
                    </tr>
                    <?php foreach ($o['items'] as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo number_format($item['unit_price'], 2); ?></td>
                            <td><?php echo number_format($item['quantity'] * $item['unit_price'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" style="text-align:right;"><strong>Total (all vendors):</strong></td>
                        <td><strong>₹ <?php echo number_format($o['total_amount'], 2); ?></strong></td>
                    </tr>
                </table>

                <form method="POST" action="update_order_status.php" class="auth-form" style="max-width:300px;">
                    <input type="hidden" name="order_id" value="<?php echo $o['order_id']; ?>">
                    <input type="hidden" name="redirect" value="vendor_orders.php">
                    <label>Update Status</label>
                    <select name="status">
                        <?php foreach ($allowed_status as $st): ?>
                            <option value="<?php echo $st; ?>" <?php if ($st == $o['status']) echo 'selected'; ?>>
                                <?php echo ucfirst($st); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Save</button>
                </form>
            </div>
            <hr>
        <?php endforeach; ?>
    <?php endif; ?>
</main>

<footer>
    <p>&copy; <?php echo date('Y'); ?> DesiTrendz</p>
</footer>
 <!-- Bootstrap JS (for navbar toggler, etc.) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
            integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
            crossorigin="anonymous"></script>
</body>
</html>
