<?php
require_once '../includes/Auth.php';
require_once '../includes/Database.php';
require_once '../includes/Order.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$order = new Order();

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-t');

$orders = $order->getOrdersByDateRange($startDate, $endDate);
$totalAmount = array_sum(array_column($orders, 'total_amount'));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Printable Transactions Report</title>
    <link rel="stylesheet" href="../styles/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none; }
        }
        body { padding: 20px; background-color: #e8e8eb !important; }
        table { font-size: 12px; }
        .btn-primary, .btn-primary:active, .btn-primary:focus {
            background-color: #2a5748 !important;
            border: none;
        }
        .btn-primary:hover {
            background-color: #18332a !important;
        }
        .btn-success, .btn-success:active, .btn-success:focus {
            background-color: #a5661e !important;
            border: none;
        }
        .btn-success:hover {
            background-color: #7a4201 !important;
        }
        .form-control, .form-label { font-family: 'Montserrat', sans-serif; }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3>uaPOS - Transactions Report</h3>
                <div>From: <?php echo date('M j, Y', strtotime($startDate)); ?> To: <?php echo date('M j, Y', strtotime($endDate)); ?></div>
            </div>
        </div>
    </div>
    
    
    <div class="container">
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Date/Time</th>
                    <th>Cashier</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr><td colspan="4" class="text-center">No transactions found</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                        <tr>
                            <td><?php echo $o['order_id']; ?></td>
                            <td><?php echo date('M j, Y H:i', strtotime($o['date_added'])); ?></td>
                            <td><?php echo htmlspecialchars($o['cashier_name']); ?></td>
                            <td class="text-end">₱<?php echo number_format($o['total_amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" class="text-end"><strong>Total Amount:</strong></td>
                    <td class="text-end"><strong>₱<?php echo number_format($totalAmount, 2); ?></strong></td>
                </tr>
            </tfoot>
        </table>

        
    </div>

    <div class="container">
            <div class="no-print">
                <button onclick="window.print()" class="btn btn-primary">Print / Save as PDF</button>
                <a href="reports.php?start_date=<?php echo urlencode($startDate); ?>&end_date=<?php echo urlencode($endDate); ?>" class="btn btn-secondary">Back</a>
            </div>
    </div>

    <script>
        // Auto-open print dialog for convenience (small delay to ensure styles load)
        window.onload = function() {
            setTimeout(function() {
            }, 300);
        }
    </script>
</body>
</html>