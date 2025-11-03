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

$inputMethod = $_SERVER['REQUEST_METHOD'];
$orderId = null;
$action = null;
if ($inputMethod === 'POST') {
    $orderId = isset($_POST['order_id']) ? (int)$_POST['order_id'] : null;
    $action = isset($_POST['action']) ? $_POST['action'] : null;
} else {
    $orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : null;
    $action = isset($_GET['action']) ? $_GET['action'] : null;
}

if (!$orderId || !$action) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'order_id and action are required']);
    exit;
}

$allowed = ['accept','prepare','complete','cancel'];
if (!in_array($action, $allowed, true)) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid action']);
    exit;
}

$db = new Database();
/** @var \PDO $conn */
$conn = $db->getConnection();

// Fetch current order
$stmt = $conn->prepare("SELECT * FROM orders WHERE order_id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) {
    http_response_code(404);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Order not found']);
    exit;
}

$nextStatus = [
    'accept' => 'accepted',
    'prepare' => 'preparing',
    'complete' => 'completed',
    'cancel' => 'cancelled',
][$action];

try {
    if ($action === 'accept') {
        // Auto-assign to current user and set status to accepted
        $update = $conn->prepare("UPDATE orders SET status = 'accepted', cashier_id = ? WHERE order_id = ? AND status = 'new'");
        $ok = $update->execute([$_SESSION['user_id'], $orderId]);
    } elseif ($action === 'prepare') {
        $update = $conn->prepare("UPDATE orders SET status = 'preparing' WHERE order_id = ? AND status IN ('accepted','preparing')");
        $ok = $update->execute([$orderId]);
    } elseif ($action === 'complete') {
        $update = $conn->prepare("UPDATE orders SET status = 'completed' WHERE order_id = ? AND status IN ('accepted','preparing')");
        $ok = $update->execute([$orderId]);
    } else { // cancel
        $update = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE order_id = ? AND status IN ('new','accepted','preparing')");
        $ok = $update->execute([$orderId]);
    }

    header('Content-Type: application/json');
    echo json_encode(['success' => (bool)$ok]);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database error']);
}
?>


