<?php
header('Content-Type: application/json');

require_once 'includes/GuestOrder.php';

// Expect JSON POST
$input = file_get_contents('php://input');
if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No input received']);
    exit;
}

$data = json_decode($input, true);
if (!$data || !isset($data['items']) || !isset($data['total'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid payload']);
    exit;
}

$items = $data['items'];
$total = $data['total'];
$guestName = $data['guest_name'] ?? null;
$guestContact = $data['guest_contact'] ?? null;
$guestAddress = $data['guest_address'] ?? null;

$go = new GuestOrder();
try {
    // Server-side validation: verify products and prices, recalc total
    require_once 'includes/Database.php';
    $db = new Database();
    $conn = $db->getConnection();

    $validated = [];
    $calculatedTotal = 0.0;

    if (!is_array($items) || count($items) === 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No items provided']);
        exit;
    }

    $stmtById = $conn->prepare('SELECT product_id, name, price FROM products WHERE product_id = ? LIMIT 1');
    $stmtByName = $conn->prepare('SELECT product_id, name, price FROM products WHERE name = ? LIMIT 1');

    foreach ($items as $it) {
        // expected keys: name, price, quantity OR product_id
        $qty = isset($it['quantity']) ? (int)$it['quantity'] : 0;
        if ($qty <= 0) {
            // skip items with no quantity (user requested blank qty means don't include)
            continue;
        }

        $productId = $it['product_id'] ?? null;
        $prodRow = null;

        if ($productId) {
            $stmtById->execute([$productId]);
            $prodRow = $stmtById->fetch(PDO::FETCH_ASSOC);
        }

        if (!$prodRow && isset($it['name'])) {
            $stmtByName->execute([$it['name']]);
            $prodRow = $stmtByName->fetch(PDO::FETCH_ASSOC);
        }

        if (!$prodRow) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Product not found: ' . ($it['name'] ?? 'unknown')]);
            exit;
        }

        $serverPrice = (float)$prodRow['price'];
        $subtotal = $serverPrice * $qty;

        $validated[] = [
            'product_id' => (int)$prodRow['product_id'],
            'name' => $prodRow['name'],
            'price' => $serverPrice,
            'quantity' => $qty,
            'subtotal' => $subtotal
        ];

        $calculatedTotal += $subtotal;
    }

    if (count($validated) === 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No valid items to order']);
        exit;
    }

    // Allow a small epsilon for floating point rounding
    if (abs((float)$calculatedTotal - (float)$total) > 0.01) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Total mismatch (client vs server)']);
        exit;
    }

    $orderId = $go->createGuestOrder($validated, $calculatedTotal, $guestName, $guestContact, $guestAddress);
    if ($orderId === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save order']);
        exit;
    }

    http_response_code(201);
    echo json_encode(['success' => true, 'order_id' => $orderId]);
} catch (Exception $e) {
    // return error message from exception if available
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage() ?: 'Failed to save order']);
}
exit;
?>