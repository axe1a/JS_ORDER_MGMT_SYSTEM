<?php
require_once __DIR__ . '/../includes/Auth.php';
require_once __DIR__ . '/../includes/Database.php';
require_once __DIR__ . '/../includes/Order.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$order = new Order();

// Default to current month if no dates are selected
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

// Get orders for the selected date range
$orders = $order->getOrdersByDateRange($startDate, $endDate);

// Calculate total
$totalAmount = array_sum(array_column($orders, 'total_amount'));

// (Server-side PDF generation removed — use reports_print.php for printable HTML/PDF via browser)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uaPOS - Reports</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/style.css">
    <link rel="stylesheet" href="../styles/styles.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #2a5748;">
        <div class="container-fluid" style="background-color: #2a5748; width: 100%">
            <a class="navbar-brand" href="dashboard.php" style="background-color: #2a5748;">uaPOS - Superadmin</a>
            <button class="navbar-toggler bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" >
                <span class="navbar-toggler-icon bg-transparent"></span>
            </button>
            <div class="collapse navbar-collapse bg-transparent" id="navbarNav" style="background-color: #2a5748;">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="dashboard.php" style="background-color: #2a5748;">
                            <i class="bi bi-speedometer2" style="background-color: #2a5748;"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="pos.php" style="background-color: #2a5748;">
                            <i class="bi bi-people" style="background-color: #2a5748;"></i> User Management
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="products.php" style="background-color: #2a5748;">
                            <i class="bi bi-box" style="background-color: #2a5748;"></i> Products
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link active" href="reports.php" style="background-color: #2a5748;">
                            <i class="bi bi-file-text" style="background-color: #2a5748;"></i> Reports
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item" >
                        <a class="nav-link" href="../logout.php" style="background-color: #2a5748;">
                            <i class="bi bi-box-arrow-right" style="background-color: #2a5748;"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">Transaction Reports</h5>
            </div>
            <div class="card-body" style="background: transparent;">
                <form method="GET" class="row g-3 mb-4" style="background: transparent;">
                    <div class="col-md-4" style="background: transparent;">
                        <label for="start_date" class="form-label" style="background: transparent;">Start Date</label>
                        <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                    </div>
                    <div class="col-md-4" style="background: transparent;">
                        <label for="end_date" class="form-label" style="background: transparent;">End Date</label>
                        <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                    </div>
                    <div class="col-md-4" style="background: transparent;">
                        <label class="form-label" style="background: transparent;">&nbsp;</label>
                        <div style="background: transparent;">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search" style="background: transparent;"></i> Filter
                            </button>
                            <a href="reports_print.php?start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" target="_blank" class="btn btn-success" >
                                <i class="bi bi-file-earmark-pdf" style="background: transparent;"></i> Print / Save PDF
                            </a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive" style="background: transparent;">
                    <table class="table table-striped" style="background: #fffaf5;">
                        <thead style="background: #fffaf5;">
                            <tr style="background: #fffaf5;">
                                <th>Order ID</th>
                                <th>Date/Time</th>
                                <th>Cashier</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody style="background: #fffaf5;">
                            <?php foreach ($orders as $order): ?>
                            <tr style="background: #fffaf5;">
                                <td><?php echo $order['order_id']; ?></td>
                                <td><?php echo date('M j, Y H:i', strtotime($order['date_added'])); ?></td>
                                <td><?php echo htmlspecialchars($order['cashier_name']); ?></td>
                                <td class="text-end">₱<?php echo number_format($order['total_amount'], 2); ?></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($orders)): ?>
                            <tr style="background: #fffaf5;">
                                <td colspan="4" class="text-center" style="background-color: #fffaf5;">No transactions found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                        <tfoot>
                            <tr class="table-primary" >
                                <td colspan="3" class="text-end"><strong style="background: transparent;">Total Amount:</strong></td>
                                <td class="text-end"><strong style="background: transparent;">₱<?php echo number_format($totalAmount, 2); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>