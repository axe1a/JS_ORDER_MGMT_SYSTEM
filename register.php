<?php
require_once 'includes/Database.php';
require_once 'includes/Auth.php';

$auth = new Auth();

// Check if any superadmin exists
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'superadmin'");
$result = $stmt->fetch(PDO::FETCH_ASSOC);

$isSuperadminSetup = ($result['count'] === 0);

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $fullName = $_POST['full_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $contactNumber = $_POST['contact_number'] ?? '';
    $role = $isSuperadminSetup ? 'superadmin' : 'admin';
    
    $error = null;
    
    // Validate input
    if (empty($username) || empty($password) || empty($confirmPassword) || empty($fullName) || empty($email)) {
        $error = "All required fields must be filled out";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format";
    } else {
        // Create account
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        try {
            $stmt = $conn->prepare("
                INSERT INTO users (
                    username, password, role, full_name, email, contact_number, is_approved
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?
                )
            ");
            
            // If it's the first superadmin, auto-approve
            $isApproved = $isSuperadminSetup;
            
            if ($stmt->execute([
                $username, 
                $hashedPassword, 
                $role,
                $fullName,
                $email,
                $contactNumber,
                $isApproved
            ])) {
                if ($isSuperadminSetup) {
                    header('Location: login.php?setup=success');
                } else {
                    header('Location: login.php?register=pending');
                }
                exit;
            } else {
                $error = "Failed to create account";
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "Username or email already exists";
            } else {
                $error = "An error occurred while creating the account";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uaPOS - <?php echo $isSuperadminSetup ? 'Initial Setup' : 'Registration'; ?></title>
    <link rel="stylesheet" href="styles/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #e8e8eb !important; }
        .card { border-radius: 12px; }
        .form-control, .form-label { font-family: 'Montserrat', sans-serif; }
        .btn-primary, .btn-primary:active, .btn-primary:focus {
            background-color: #2a5748 !important;
            border: none;
        }
        .btn-primary:hover {
            background-color: #18332a !important;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">
                            <?php echo $isSuperadminSetup ? 'uaPOS - Initial Setup' : 'Register for uaPOS'; ?>
                        </h4>
                    </div>
                    <div class="card-body">
                        <?php if ($isSuperadminSetup): ?>
                            <div class="alert alert-info">
                                Welcome to uaPOS! Please create your superadmin account to get started.
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                Register for a cashier account. Your registration will need to be approved by a superadmin.
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username *</label>
                                <input type="text" class="form-control payment-input" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control payment-input" id="full_name" name="full_name" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control payment-input" id="email" name="email" required>
                            </div>
                            <div class="mb-3">
                                <label for="contact_number" class="form-label">Contact Number</label>
                                <input type="text" class="form-control payment-input" id="contact_number" name="contact_number">
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password *</label>
                                <input type="password" class="form-control payment-input" id="password" name="password" required>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">Confirm Password *</label>
                                <input type="password" class="form-control payment-input" id="confirm_password" name="confirm_password" required>
                            </div>
                            <button type="submit" class="btn pay-btn w-100">
                                <?php echo $isSuperadminSetup ? 'Create Superadmin Account' : 'Register'; ?>
                            </button>
                            <?php if (!$isSuperadminSetup): ?>
                            <div class="text-center mt-3">
                                <a href="login.php">Already have an account? Login here</a>
                            </div>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>