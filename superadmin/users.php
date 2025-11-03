<?php
require_once '../includes/Auth.php';
require_once '../includes/Database.php';

$auth = new Auth();
if (!$auth->isLoggedIn() || !$auth->isSuperAdmin()) {
    header('Location: ../login.php');
    exit;
}

$db = new Database();
$conn = $db->getConnection();

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $username = $_POST['username'] ?? '';
                $password = $_POST['password'] ?? '';
                if ($auth->register($username, $password, 'admin')) {
                    $success = "User added successfully";
                } else {
                    $error = "Failed to add user";
                }
                break;
                
            case 'suspend':
                $userId = $_POST['user_id'] ?? '';
                if ($auth->suspendUser($userId)) {
                    $success = "User suspended successfully";
                } else {
                    $error = "Failed to suspend user";
                }
                break;
                
            case 'unsuspend':
                $userId = $_POST['user_id'] ?? '';
                if ($auth->unsuspendUser($userId)) {
                    $success = "User unsuspended successfully";
                } else {
                    $error = "Failed to unsuspend user";
                }
                break;
        }
    }
}

// Get all users
$stmt = $conn->query("SELECT * FROM users WHERE role = 'admin' ORDER BY date_added DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uaPOS - User Management</title>
    <link rel="stylesheet" href="../styles/style.css">
    <link rel="stylesheet" href="../styles/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #2a5748;">
        <div class="container-fluid" style="background-color: #2a5748; width: 100%">
            <a class="navbar-brand" href="dashboard.php" style="background-color: #2a5748;">uaPOS - Superadmin</a>
            <button class="navbar-toggler bg-transparent" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" >
                <span class="navbar-toggler-icon bg-transparent"></span>
            </button>
            <div class="collapse navbar-collapse bg-transparent" id="navbarNav" style="background-color: #2a5748;">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link" href="dashboard.php" style="background-color: #2a5748;">
                            <i class="bi bi-speedometer2" style="background-color: #2a5748;"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item" style="background-color: #2a5748;">
                        <a class="nav-link active" href="users.php" style="background-color: #2a5748;">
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

    <div class="container mt-4">
        <div class="card shadow-sm recent-users-card" style="width: 100%;">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">User Management</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                    <i class="bi bi-plus" style="background: transparent;"></i> Add New User
                </button>
            </div>
            <div class="card-body" style="background: transparent;">
                <div class="table-responsive" style="background: transparent;">
                    <table class="table" style="background: transparent;">
                        <thead style="background: transparent;  ">
                            <tr style="background: transparent; width:100%;">
                                <th>Username</th>
                                <th>Date Added</th>
                                <th>Last Login</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody style="background: transparent;">
                            <?php foreach ($users as $user): ?>
                            <tr style="background: transparent;">
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo $user['date_added']; ?></td>
                                <td><?php echo $user['last_login'] ?? 'Never'; ?></td>
                                <td>
                                    <?php if ($user['is_suspended']): ?>
                                        <span class="badge bg-danger">Suspended</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                        <?php if ($user['is_suspended']): ?>
                                            <button type="submit" name="action" value="unsuspend" class="btn btn-success btn-sm">
                                                <i class="bi bi-play" style="background: transparent;"></i> Unsuspend
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="suspend" class="btn btn-danger btn-sm">
                                                <i class="bi bi-pause" style="background: transparent;"></i> Suspend
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($users)): ?>
                            <tr style="background: transparent;">
                                <td colspan="5" class="text-center">No users found</td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>


    <!-- Add User Modal -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #2a5748; color: #fff;">
                    <h5 class="modal-title" style="background: transparent;">Add New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" style="background: transparent;">
                    <div class="modal-body" style="background-color: #f7f7fa;">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3" style="background-color: transparent;">
                            <label for="username" class="form-label" style="background-color: transparent;">Username</label>
                            <input type="text" class="form-control" id="username" name="username" required>
                        </div>
                        <div class="mb-3" style="background-color: transparent;">
                            <label for="password" class="form-label" style="background-color: transparent;">Password</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                    </div>
                    <div class="modal-footer" style="background-color: transparent;">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Add User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>