<?php
session_start();
require_once 'config/db.php';

// Only admin can access
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Handle updates (role / status)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = (int) $_POST['user_id'];
    $role = $_POST['role'];
    $status = $_POST['status'];

    $allowed_roles = ['customer','vendor','admin'];
    $allowed_status = ['active','blocked'];

    if (in_array($role, $allowed_roles) && in_array($status, $allowed_status)) {
        // avoid blocking & demoting yourself in a demo project? (optional)
        $stmt = $conn->prepare("UPDATE users SET role = ?, status = ? WHERE id = ?");
        $stmt->bind_param("ssi", $role, $status, $user_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Fetch all users
$result = $conn->query("SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC");
$users = [];
if ($result && $result->num_rows > 0) {
    while ($u = $result->fetch_assoc()) {
        $users[] = $u;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Users - Admin - DesiTrendz</title>

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=23">
</head>
<body>

<!-- Navbar (same as other admin pages) -->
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
        <li class="nav-item"><a class="nav-link active" href="admin_users.php">Users</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_vendors.php">Vendors</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_products.php">Products</a></li>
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

<main class="admin-users-page py-5">
    <div class="container">

        <!-- Heading -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-1">Manage Users</h2>
                <p class="text-muted mb-0">
                    View, block or upgrade users. Keep the platform safe and healthy.
                </p>
            </div>
        </div>

        <!-- Filters/Search -->
        <div class="card admin-filter-card shadow-sm mb-4">
            <div class="card-body">
                <form method="GET" action="admin_users.php" class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label small mb-1">Search by name or email</label>
                        <input type="text" name="q" class="form-control form-control-sm"
                               placeholder="e.g. satish@example.com"
                               value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Role</label>
                        <select name="role" class="form-select form-select-sm">
                            <option value="">All</option>
                            <option value="customer" <?php echo (isset($_GET['role']) && $_GET['role'] === 'customer') ? 'selected' : ''; ?>>
                                Customer
                            </option>
                            <option value="vendor" <?php echo (isset($_GET['role']) && $_GET['role'] === 'vendor') ? 'selected' : ''; ?>>
                                Vendor
                            </option>
                            <option value="admin" <?php echo (isset($_GET['role']) && $_GET['role'] === 'admin') ? 'selected' : ''; ?>>
                                Admin
                            </option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small mb-1">Status</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="">All</option>
                            <option value="active" <?php echo (isset($_GET['status']) && $_GET['status'] === 'active') ? 'selected' : ''; ?>>
                                Active
                            </option>
                            <option value="blocked" <?php echo (isset($_GET['status']) && $_GET['status'] === 'blocked') ? 'selected' : ''; ?>>
                                Blocked
                            </option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary btn-sm w-100">
                            Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Users table -->
        <div class="card admin-users-card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">All Users</h5>
                    <span class="small text-muted">
                        Total: 
                        <?php
                        if (isset($total_users)) {
                            echo (int)$total_users;
                        } elseif (isset($users) && is_array($users)) {
                            echo count($users);
                        } else {
                            echo 0;
                        }
                        ?>
                    </span>
                </div>

                <?php if (!empty($users) && is_array($users)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>ID</th>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Joined</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td>#<?php echo (int)$u['id']; ?></td>
                                        <td>
                                            <div class="fw-semibold">
                                                <?php echo htmlspecialchars($u['full_name'] ?? $u['name'] ?? ''); ?>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <?php echo htmlspecialchars($u['email'] ?? ''); ?>
                                        </td>
                                        <td>
                                            <?php $role = $u['role'] ?? 'customer'; ?>
                                            <span class="badge user-role-<?php echo htmlspecialchars($role); ?>">
                                                <?php echo ucfirst($role); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php $status = $u['status'] ?? 'active'; ?>
                                            <span class="badge user-status-<?php echo htmlspecialchars($status); ?>">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted">
                                            <?php 
                                            if (!empty($u['created_at'])) {
                                                echo date("d M Y", strtotime($u['created_at']));
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td class="text-end">
                                            <!-- Adjust these URLs according to your actual logic -->
                                            <?php if (($u['status'] ?? 'active') === 'active'): ?>
                                                <a href="admin_users.php?block=<?php echo $u['id']; ?>"
                                                   class="btn btn-sm btn-outline-warning mb-1"
                                                   onclick="return confirm('Block this user?');">
                                                    Block
                                                </a>
                                            <?php else: ?>
                                                <a href="admin_users.php?unblock=<?php echo $u['id']; ?>"
                                                   class="btn btn-sm btn-outline-success mb-1"
                                                   onclick="return confirm('Unblock this user?');">
                                                    Unblock
                                                </a>
                                            <?php endif; ?>

                                            <?php if (($u['role'] ?? '') !== 'admin'): ?>
                                                <a href="admin_users.php?make_admin=<?php echo $u['id']; ?>"
                                                   class="btn btn-sm btn-outline-primary mb-1"
                                                   onclick="return confirm('Make this user an admin?');">
                                                    Make Admin
                                                </a>
                                            <?php endif; ?>

                                            <a href="admin_users.php?delete=<?php echo $u['id']; ?>"
                                               class="btn btn-sm btn-outline-danger mb-1"
                                               onclick="return confirm('Delete this user permanently?');">
                                                Delete
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">
                        No users found.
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
