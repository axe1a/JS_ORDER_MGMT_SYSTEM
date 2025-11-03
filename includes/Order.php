<?php
class Order {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function createOrder($items, $totalAmount, $cashierId) {
        $conn = $this->db->getConnection();
        
        try {
            $conn->beginTransaction();
            
            // Create the order
            $stmt = $conn->prepare("INSERT INTO orders (total_amount, cashier_id) VALUES (?, ?)");
            $stmt->execute([$totalAmount, $cashierId]);
            $orderId = $conn->lastInsertId();
            
            // Add order details
            $stmt = $conn->prepare("INSERT INTO order_details (order_id, product_id, item_name, quantity, unit_price, subtotal) VALUES (?, ?, NULL, ?, ?, ?)");
            foreach ($items as $item) {
                $stmt->execute([
                    $orderId,
                    $item['product_id'],
                    $item['quantity'],
                    $item['price'],
                    $item['quantity'] * $item['price']
                ]);
            }
            
            $conn->commit();
            return $orderId;
        } catch (PDOException $e) {
            $conn->rollBack();
            return false;
        }
    }
    
    public function getOrderById($orderId) {
        $conn = $this->db->getConnection();
        
        // Get order details
        $stmt = $conn->prepare("
            SELECT o.*, u.username as cashier_name
            FROM orders o
            LEFT JOIN users u ON o.cashier_id = u.user_id
            WHERE o.order_id = ?
        ");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order) {
            return null;
        }
        
        // Get order items
        $stmt = $conn->prepare("
            SELECT od.*, COALESCE(p.name, od.item_name) as product_name
            FROM order_details od
            LEFT JOIN products p ON od.product_id = p.product_id
            WHERE od.order_id = ?
        ");
        $stmt->execute([$orderId]);
        $order['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return $order;
    }
    
    public function getOrdersByDateRange($startDate, $endDate) {
        $conn = $this->db->getConnection();
        
        $stmt = $conn->prepare("
            SELECT o.*, COALESCE(u.username, 'Guest') as cashier_name
            FROM orders o
            LEFT JOIN users u ON o.cashier_id = u.user_id
            WHERE DATE(o.date_added) BETWEEN ? AND ?
            ORDER BY o.date_added DESC
        ");
        $stmt->execute([$startDate, $endDate]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>