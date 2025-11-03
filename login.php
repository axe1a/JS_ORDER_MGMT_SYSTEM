<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>uaPOS - Login</title>
    <link rel="stylesheet" href="styles/styles.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #e8e8eb !important; }
        .card { border-radius: 16px; }
        .form-control, .form-label { font-family: 'Montserrat', sans-serif; }
        .pay-btn, .btn-primary, .btn-primary:active, .btn-primary:focus {
            background-color: #2a5748 !important;
            border: none;
            color: #fff;
        }
        .pay-btn:hover, .btn-primary:hover {
            background-color: #a5661e !important;
            color: #fff;
        }
        .card-header {
            background: transparent !important;
            color: #2a5748 !important;
            border-bottom: none;
            text-align: center;
        }
        .card {
            box-shadow: 0 6px 32px 0 rgba(42,87,72,0.10);
        }
        .login-title {
            font-family: 'Tropikal', serif;
            font-size: 2rem;
            color: #2a5748;
            background: transparent;
        }
        @media (min-width: 768px) {
            .login-card-col {
                min-width: 400px;
                max-width: 480px;
            }
        }
    </style>
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center mt-5">
            <div class="col-md-6 login-card-col d-flex align-items-center justify-content-center">
                <div class="card shadow w-100">
                    <div class="card-header">
                        <h4 class="mb-0 login-title">uaPOS Login</h4>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['register']) && $_GET['register'] === 'pending'): ?>
                            <div class="alert alert-info">
                                Your registration has been submitted! Please wait for superadmin approval.
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($_GET['setup']) && $_GET['setup'] === 'success'): ?>
                            <div class="alert alert-success">
                                Superadmin account created successfully! You can now log in.
                            </div>
                        <?php endif; ?>
                        
                        <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" action="login_process.php">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control payment-input" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control payment-input" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn pay-btn w-100">Login</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>