<?php
require_once 'includes/Database.php';

// Check if any users exist
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT COUNT(*) as count FROM users");
$result = $stmt->fetch(PDO::FETCH_ASSOC);

// If no users exist, redirect to setup
if ($result['count'] === 0) {
    header('Location: setup.php');
    exit;
}

// Otherwise, show the public menu (dynamic)
require_once 'menu.php';
exit;