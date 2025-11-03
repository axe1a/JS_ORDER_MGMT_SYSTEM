<?php
session_start();
require_once 'includes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    header('Location: login.php');
    exit;
}

// Redirect to appropriate dashboard based on role
if ($_SESSION['role'] === 'superadmin') {
    header('Location: superadmin/dashboard.php');
} else {
    header('Location: admin/dashboard.php');
}
exit;