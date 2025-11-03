<?php
session_start();
require_once '../includes/Auth.php';
require_once '../includes/Database.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isSuperAdmin()) {
    header('Location: ../login.php');
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && isset($_POST['user_id'])) {
        $userId = $_POST['user_id'];
        
        if ($_POST['action'] === 'approve') {
            $stmt = $conn->prepare("
                UPDATE users 
                SET is_approved = 1, 
                    approved_by = ?, 
                    approval_date = CURRENT_TIMESTAMP 
                WHERE user_id = ?
            ");
            if ($stmt->execute([$_SESSION['user_id'], $userId])) {
                $success = "User approved successfully";
            } else {
                $error = "Failed to approve user";
            }
        } elseif ($_POST['action'] === 'reject') {
            $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ? AND is_approved = 0");
            if ($stmt->execute([$userId])) {
                $success = "Registration rejected";
            } else {
                $error = "Failed to reject registration";
            }
        }
    }
}

// Get pending registrations
$stmt = $conn->prepare("
    SELECT * FROM users 
    WHERE role = 'admin' 
    AND is_approved = 0 
    ORDER BY date_added DESC
");
$stmt->execute();
$pendingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recently approved users
$stmt = $conn->prepare("
    SELECT u.*, a.username as approved_by_name 
    FROM users u
    LEFT JOIN users a ON u.approved_by = a.user_id
    WHERE u.role = 'admin' 
    AND u.is_approved = 1 
    ORDER BY u.approval_date DESC 
    LIMIT 5
");
$stmt->execute();
$recentApprovals = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uaPOS - Registration Approval</title>
    <link rel="stylesheet" href="../styles/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body style="background-color: #e8e8eb; font-family: 'Montserrat', sans-serif;">
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #2a5748;">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">uaPOS - Superadmin</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="registrations.php">
                            <i class="bi bi-person-plus"></i> Registration Approval
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="bi bi-people"></i> User Management
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">
                            <i class="bi bi-box"></i> Products
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">
                            <i class="bi bi-file-text"></i> Reports
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="../logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>

        <!-- Pending Registrations -->
        <div class="card mb-4 shadow-sm recent-users-card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-clock-history"></i> 
                    Pending Registrations
                </h5>
            </div>
            <div class="card-body bg-white rounded">
                <?php if (empty($pendingUsers)): ?>
                    <p class="text-muted">No pending registrations</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Contact</th>
                                    <th>Registered On</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingUsers as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['contact_number'] ?? 'N/A'); ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($user['date_added'])); ?></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <button type="submit" name="action" value="approve" class="btn btn-success btn-sm">
                                                <i class="bi bi-check-circle"></i> Approve
                                            </button>
                                            <button type="submit" name="action" value="reject" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to reject this registration?')">
                                                <i class="bi bi-x-circle"></i> Reject
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Approvals -->
        <div class="card shadow-sm recent-users-card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-check-circle"></i> 
                    Recent Approvals
                </h5>
            </div>
            <div class="card-body bg-white rounded">
                <?php if (empty($recentApprovals)): ?>
                    <p class="text-muted">No recent approvals</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Full Name</th>
                                    <th>Email</th>
                                    <th>Approved By</th>
                                    <th>Approved On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentApprovals as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['approved_by_name']); ?></td>
                                    <td><?php echo date('M j, Y H:i', strtotime($user['approval_date'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>