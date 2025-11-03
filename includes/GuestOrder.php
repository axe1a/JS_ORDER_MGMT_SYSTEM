<?php
require_once __DIR__ . '/Database.php';

class GuestOrder {
    private $db;

    public function __construct() {
        $this->db = new Database();
    }

    /**
     * $items = [ ['product_id'=>..., 'name'=>..., 'price'=>..., 'quantity'=>...], ... ]
     *
     * $guestAddress is optional pickup/delivery address for guest orders
     */
    public function createGuestOrder($items, $totalAmount, $guestName = null, $guestContact = null, $guestAddress = null) {
        /** @var \PDO $conn */
        $conn = $this->db->getConnection();

        try {
            $conn->beginTransaction();

            // Insert guest-style order into orders table (include guest_address when provided)
            $stmt = $conn->prepare("INSERT INTO orders (total_amount, cashier_id, guest_name, guest_contact, guest_address) VALUES (?, NULL, ?, ?, ?)");
            $stmt->execute([$totalAmount, $guestName, $guestContact, $guestAddress]);
            $orderId = $conn->lastInsertId();

            // Insert items into order_details. Use product_id when available, and server-side price/subtotal
            $stmt = $conn->prepare("INSERT INTO order_details (order_id, product_id, item_name, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?)");
            foreach ($items as $it) {
                $productId = isset($it['product_id']) && $it['product_id'] !== null ? $it['product_id'] : null;
                $name = $it['name'];
                $price = (float)$it['price'];
                $qty = (int)$it['quantity'];
                $subtotal = $price * $qty;
                $stmt->execute([$orderId, $productId, $name, $qty, $price, $subtotal]);
            }

            $conn->commit();
            return $orderId;
        } catch (PDOException $e) {
            $conn->rollBack();
            return false;
        }
    }
}
?>