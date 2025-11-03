<?php
require_once '../includes/Auth.php';
require_once '../includes/Database.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isSuperAdmin()) {
    header('Location: ../login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uaPOS - Superadmin Dashboard</title>
    <link rel="stylesheet" href="../styles/style.css">
    <link rel="stylesheet" href="../styles/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #2a5748;">
        <div class="container-fluid" style="background-color: #2a5748; width: 100%">
            <a class="navbar-brand" href="#" style="background-color: #2a5748;">uaPOS - Superadmin</a>
            <button class="navbar-toggler bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" >
                <span class="navbar-toggler-icon bg-transparent"></span>
            </button>
            <div class="collapse navbar-collapse bg-transparent" id="navbarNav" style="background-color: #2a5748;">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link active" href="dashboard.php" style="background-color: #2a5748;">
                            <i class="bi bi-speedometer2" style="background-color: #2a5748;"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="users.php" style="background-color: #2a5748;">
                        <i class="bi bi-people" style="background-color: #2a5748;"></i> User Management
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="products.php" style="background-color: #2a5748;">
                            <i class="bi bi-box" style="background-color: #2a5748;"></i> Products
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="reports.php" style="background-color: #2a5748;">
                            <i class="bi bi-file-text" style="background-color: #2a5748;"></i> Reports
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item" >
                        <a class="nav-link" href="../logout.php" style="background-color: #2a5748;">
                            <i class="bi bi-box-arrow-right" style="background-color: #2a5748;"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <?php
    // Fetch stats for tiles
    $db = new Database();
    /** @var \PDO $conn */
    $conn = $db->getConnection();

    $totalUsers = (int)$conn->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $activeUsers = (int)$conn->query("SELECT COUNT(*) FROM users WHERE is_suspended = 0")->fetchColumn();
    $suspendedUsers = (int)$conn->query("SELECT COUNT(*) FROM users WHERE is_suspended = 1")->fetchColumn();
    $totalProducts = (int)$conn->query("SELECT COUNT(*) FROM products")->fetchColumn();

    // Recent users (last 5 by date_added desc)
    $recentStmt = $conn->query("SELECT username, role, is_suspended, last_login FROM users ORDER BY date_added DESC LIMIT 5");
    $recentUsers = $recentStmt->fetchAll(PDO::FETCH_ASSOC);
    ?>

    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-card green" style="background: #2a5748;">
                    <div class="stat-title">Total Users</div>
                    <div class="stat-value"><?php echo $totalUsers; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card green" style="background: #2a5748;">
                    <div class="stat-title">Active Users</div>
                    <div class="stat-value"><?php echo $activeUsers; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card brown" style="background: #2a5748;">
                    <div class="stat-title">Suspended Users</div>
                    <div class="stat-value"><?php echo $suspendedUsers; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card brown" style="background: #2a5748;">
                    <div class="stat-title">Total Products</div>
                    <div class="stat-value"><?php echo $totalProducts; ?></div>
                </div>
            </div>
       

        <div class="row mt-9">
            <div class="col-12">
                <div class="card shadow-sm" style="width:75%;">
                    <div class="card-header d-flex justify-content-between align-items-center" style="background: transparent;" >
                        <h5 class="card-title mb-0">Recent Users</h5>
                        <a href="users.php" class="btn btn-primary btn-sm">
                            <i class="bi bi-plus" style="background: transparent;"></i> Add New User
                        </a>
                    </div>
                    <div class="card-body" style="background: transparent;">
                        <div class="table-responsive" style="background: transparent;">
                            <table class="table" style="background: transparent;">
                                <thead style="background: transparent;">
                                    <tr style="background: transparent;width:100%;">
                                        <th>Username</th>
                                        <th>Role</th>
                                        <th>Status</th>
                                        <th>Last Login</th>
                                    </tr>
                                </thead>
                                <tbody style="background: transparent; width:75%;">
                                    <?php if (!$recentUsers): ?>
                                    <tr style="background: transparent;">
                                        <td colspan="5" class="text-center" >No users found</td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($recentUsers as $u): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                                        <td><?php echo htmlspecialchars($u['role']); ?></td>
                                        <td><?php echo $u['is_suspended'] ? 'Suspended' : 'Active'; ?></td>
                                        <td><?php echo $u['last_login'] ? htmlspecialchars($u['last_login']) : '—'; ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
     </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>