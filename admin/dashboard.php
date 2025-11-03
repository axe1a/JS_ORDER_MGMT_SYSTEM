<?php
require_once '../includes/Auth.php';
require_once '../includes/Database.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uaPOS - Admin Dashboard</title>
    <link rel="stylesheet" href="../styles/style.css">
    <link rel="stylesheet" href="../styles/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <?php
    $db = new Database();
    /** @var \PDO $conn */
    $conn = $db->getConnection();

    // Stats for tiles
    $todaysSales = (float)$conn->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(date_added) = CURDATE() AND status IN ('completed')")->fetchColumn();
    $totalOrders = (int)$conn->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalProducts = (int)$conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $categoriesCount = 0; // No categories table in current schema

    // Recent transactions: last 5 orders with item count
    $recentOrdersStmt = $conn->query("SELECT o.order_id, o.date_added, o.total_amount,
        (SELECT COALESCE(SUM(quantity),0) FROM order_details od WHERE od.order_id = o.order_id) AS items
        FROM orders o ORDER BY o.date_added DESC LIMIT 5");
    $recentOrders = $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #a5661e;">
        <div class="container-fluid" style="background-color: #a5661e; width: 100%">
            <a class="navbar-brand" href="#" style="background-color: #a5661e;">uaPOS - Cashier</a>
            <button class="navbar-toggler bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" >
                <span class="navbar-toggler-icon bg-transparent"></span>
            </button>
            <div class="collapse navbar-collapse bg-transparent" id="navbarNav" style="background-color: #a5661e;">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item" style="background-color: #a5661e;">
                        <a class="nav-link active" href="dashboard.php" style="background-color: #a5661e;">
                            <i class="bi bi-speedometer2" style="background-color: #a5661e;"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #a5661e;">
                        <a class="nav-link" href="pos.php" style="background-color: #a5661e;">
                            <i class="bi bi-bell" style="background-color: #a5661e;"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #a5661e;">
                        <a class="nav-link" href="products.php" style="background-color: #a5661e;">
                            <i class="bi bi-box" style="background-color: #a5661e;"></i> Products
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #a5661e;">
                        <a class="nav-link" href="reports.php" style="background-color: #a5661e;">
                            <i class="bi bi-file-text" style="background-color: #a5661e;"></i> Reports
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item" >
                        <a class="nav-link" href="../logout.php" style="background-color: #a5661e;">
                            <i class="bi bi-box-arrow-right" style="background-color: #a5661e;"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>


    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-card green" style="background: #a5661e;">
                    <div class="stat-title">Today's Sales</div>
                    <div class="stat-value">₱<?php echo number_format($todaysSales, 2); ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card green" style="background: #a5661e;">
                    <div class="stat-title">Total Orders</div>
                    <div class="stat-value"><?php echo $totalOrders; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card brown" style="background: #a5661e;">
                    <div class="stat-title">Products</div>
                    <div class="stat-value"><?php echo $totalProducts; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card brown" style="background: #a5661e;">
                    <div class="stat-title">Categories</div>
                    <div class="stat-value"><?php echo $categoriesCount; ?></div>
                </div>
            </div>

        <div class="row mt-9">
            <div class="col-12">
                <div class="card shadow-sm" style="width:75%;">
                    <div class="card-header d-flex justify-content-between align-items-center" style="background: transparent;" >
                        <h5 class="card-title mb-0">Recent Transactions</h5>
                    </div>
                    <div class="card-body" style="background: transparent;">
                        <div class="table-responsive" style="background: transparent;">
                            <table class="table" style="background: transparent;">
                                <thead style="background: transparent;">
                                    <tr style="background: transparent;width:100%;">
                                        <th>Order ID</th>
                                        <th>Date</th>
                                        <th>Total Amount</th>
                                        <th>Items</th>
                                    </tr>
                                </thead>
                                <tbody style="background-color: transparent;">
                                    <?php if (!$recentOrders): ?>
                                    <tr style="background-color: transparent;">
                                        <td colspan="4" class="text-center" style="background-color: transparent;">No recent transactions</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($recentOrders as $ro): ?>
                                    <tr style="background-color: transparent;">
                                        <td>#<?php echo (int)$ro['order_id']; ?></td>
                                        <td><?php echo htmlspecialchars($ro['date_added']); ?></td>
                                        <td>₱<?php echo number_format((float)$ro['total_amount'], 2); ?></td>
                                        <td><?php echo (int)$ro['items']; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        </div>


       

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>