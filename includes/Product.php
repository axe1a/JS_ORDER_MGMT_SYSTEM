<?php
class Product {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function addProduct($name, $price, $image, $addedBy) {
        $conn = $this->db->getConnection();
        
        // Handle image upload
        $imagePath = null;
        if ($image['error'] === 0) {
            $imageFileType = strtolower(pathinfo($image['name'], PATHINFO_EXTENSION));
            $newFileName = uniqid() . '.' . $imageFileType;
            $targetPath = UPLOAD_DIR . $newFileName;
            
            if (move_uploaded_file($image['tmp_name'], $targetPath)) {
                $imagePath = 'img/' . $newFileName;
            }
        }
        
        try {
            $stmt = $conn->prepare("INSERT INTO products (name, price, image_path, added_by) VALUES (?, ?, ?, ?)");
            return $stmt->execute([$name, $price, $imagePath, $addedBy]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function getAllProducts() {
        $conn = $this->db->getConnection();
        $stmt = $conn->query("SELECT p.*, u.username as added_by_name FROM products p LEFT JOIN users u ON p.added_by = u.user_id ORDER BY p.date_added DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function deleteProduct($productId) {
        $conn = $this->db->getConnection();
        
        // Get the image path first
        $stmt = $conn->prepare("SELECT image_path FROM products WHERE product_id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete the image file if it exists
        if ($product && $product['image_path']) {
            $fullPath = __DIR__ . '/../' . $product['image_path'];
            if (file_exists($fullPath)) {
                unlink($fullPath);
            }
        }
        
        // Delete the product record
        $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
        return $stmt->execute([$productId]);
    }
}
?>