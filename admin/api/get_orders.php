<?php
require_once __DIR__ . '/../../includes/Auth.php';
require_once __DIR__ . '/../../includes/Database.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$db = new Database();
/** @var \PDO $conn */
$conn = $db->getConnection();

$status = isset($_GET['status']) ? $_GET['status'] : 'new';
$limit = isset($_GET['limit']) ? max(1, min(200, (int)$_GET['limit'])) : 100;

$allowedStatuses = ['new','accepted','preparing','completed','cancelled','active'];
if (!in_array($status, $allowedStatuses, true)) {
    $status = 'new';
}

if ($status === 'active') {
    $stmt = $conn->prepare("SELECT o.*, COALESCE(u.username, 'Unassigned') as cashier_name
        FROM orders o
        LEFT JOIN users u ON o.cashier_id = u.user_id
        WHERE o.status IN ('new','accepted','preparing')
        ORDER BY o.date_added DESC
        LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
} else {
    $stmt = $conn->prepare("SELECT o.*, COALESCE(u.username, 'Unassigned') as cashier_name
        FROM orders o
        LEFT JOIN users u ON o.cashier_id = u.user_id
        WHERE o.status = ?
        ORDER BY o.date_added DESC
        LIMIT ?");
    $stmt->bindValue(1, $status, PDO::PARAM_STR);
    $stmt->bindValue(2, $limit, PDO::PARAM_INT);
}

$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// attach items for each order
$itemsStmt = $conn->prepare("SELECT od.*, COALESCE(p.name, od.item_name) as product_name
    FROM order_details od
    LEFT JOIN products p ON od.product_id = p.product_id
    WHERE od.order_id = ?");
foreach ($orders as &$o) {
    $itemsStmt->execute([$o['order_id']]);
    $o['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($o);

header('Content-Type: application/json');
echo json_encode(['orders' => $orders]);
?>


