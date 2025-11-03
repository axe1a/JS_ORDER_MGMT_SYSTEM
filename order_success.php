<?php
require_once 'includes/Database.php';

if (!isset($_GET['order_id'])) {
    echo "<p>Missing order id.</p>";
    exit;
}
$orderId = (int)$_GET['order_id'];
$db = new Database();
$conn = $db->getConnection();

// Fetch order
$stmt = $conn->prepare('SELECT order_id, total_amount, guest_name, guest_contact, guest_address, date_added FROM orders WHERE order_id = ?');
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    echo "<p>Order not found.</p>";
    exit;
}

// Fetch order details
$stmt = $conn->prepare('SELECT item_name, quantity, unit_price, subtotal FROM order_details WHERE order_id = ?');
$stmt->execute([$orderId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order Confirmation - #<?php echo htmlspecialchars($order['order_id']); ?></title>
    <link rel="stylesheet" href="styles/styles.css">
    <link rel="stylesheet" href="styles/style.css">
    <style>
        .receipt { max-width: 720px; margin: 20px auto; background: #fff; padding: 20px; border-radius: 8px; }
        .receipt h1 { margin-bottom: 8px; }
        .receipt .meta { color: #666; font-size: 14px; }
        .receipt table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        .receipt th, .receipt td { padding: 8px; border-bottom: 1px solid #eee; text-align: left; }
        .receipt .total { text-align: right; font-weight: 700; font-size: 18px; }
        .actions { display:flex; gap:8px; margin-top:12px; }
        .btn { padding:8px 12px; border-radius:6px; border:none; cursor:pointer; }
        .btn-print { background:#2a5748; color:white; }
        .btn-home { background:#a5661e; color:white; }
    </style>
</head>
<body>
    <div class="receipt">
        <h1 style="background: #fff;">Thank you!</h1>
        <p class="meta" style="background: #fff;">Order #: <?php echo htmlspecialchars($order['order_id']); ?> &middot; Placed: <?php echo htmlspecialchars($order['date_added']); ?></p>
        <br>
        <h3 style="background: #fff;">Contact details</h3>
        <p style="background: #fff;">
            <?php if ($order['guest_name']): ?>Name: <?php echo htmlspecialchars($order['guest_name']); ?><br><?php endif; ?>
            <?php if ($order['guest_contact']): ?>Contact#: <?php echo htmlspecialchars($order['guest_contact']); ?><br><?php endif; ?>
            <?php if ($order['guest_address']): ?>Address: <?php echo nl2br(htmlspecialchars($order['guest_address'])); ?><br><?php endif; ?>
        </p>
        <br>
        <h3 style="background: #fff;">Items</h3>
        <table>
            <thead>
                <tr>
                    <th style="background: #fff;">Item</th>
                    <th style="background: #fff;width:90px">Qty</th>
                    <th style="background: #fff;width:120px">Unit</th>
                    <th style="background: #fff;width:120px">Subtotal</th>
                </tr>
            </thead>
            <tbody style="background: #fff;">
                <?php foreach ($items as $it): ?>
                <tr>
                    <td style="background: #fff;"><?php echo htmlspecialchars($it['item_name']); ?></td>
                    <td style="background: #fff;"><?php echo (int)$it['quantity']; ?></td>
                    <td style="background: #fff;">₱<?php echo number_format($it['unit_price'],2); ?></td>
                    <td style="background: #fff;">₱<?php echo number_format($it['subtotal'],2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <br>
        <p class="total" style="background: #fff;">Total: ₱<?php echo number_format($order['total_amount'],2); ?></p>

        <div class="container" style="background: #fff;">
            <div class="no-print" style="background: #fff;">
                <button class="btn btn-print" onclick="window.print()">Print receipt</button>
                <a class="btn btn-home" href="/tapsiloganpos/">Back to menu</a>
            </div>
        </div>
    </div>
</body>
</html>
