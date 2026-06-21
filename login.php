<?php
require_once 'includes/auth.php';
require_once 'config/database.php';

// Redirect to dashboard if session is already active
if (isset($_SESSION['admin_id'])) {
    header("Location: admin/dashboard.php");
    exit();
}
if (isset($_SESSION['employee_id'])) {
    header("Location: employee/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF Token
    verify_csrf();

    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'employee';

    if (!$email) {
        $error = "Please enter a valid email address.";
    } elseif (empty($password)) {
        $error = "Please enter your password.";
    } else {
        if ($role === 'admin') {
            $stmt = $conn->prepare("SELECT * FROM admins WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['name'];
                $_SESSION['LAST_ACTIVITY'] = time();
                header("Location: admin/dashboard.php");
                exit();
            } else {
                $error = "Invalid Email or Password.";
            }
        } elseif ($role === 'employee') {
            $stmt = $conn->prepare("SELECT * FROM employees WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['employee_id'] = $user['id'];
                $_SESSION['employee_name'] = $user['name'];
                $_SESSION['employee_uid'] = $user['employee_id'];
                $_SESSION['LAST_ACTIVITY'] = time();
                header("Location: employee/dashboard.php");
                exit();
            } else {
                $error = "Invalid Email or Password.";
            }
        } else {
            $error = "Invalid role selected.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Leave Management System</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            border: none;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.3);
            background: #ffffff;
            overflow: hidden;
            width: 100%;
            max-width: 450px;
        }
        .login-header {
            background: #3b82f6;
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        .nav-tabs {
            border-bottom: 2px solid #e2e8f0;
        }
        .nav-link {
            border: none !important;
            color: #64748b;
            font-weight: 500;
            padding: 12px;
            text-align: center;
            width: 50%;
            transition: all 0.2s;
        }
        .nav-link.active {
            color: #3b82f6 !important;
            border-bottom: 3px solid #3b82f6 !important;
            background: transparent !important;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px;
            border: 1px solid #cbd5e1;
        }
        .form-control:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
            border-color: #3b82f6;
        }
        .btn-primary {
            background-color: #3b82f6;
            border: none;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-primary:hover {
            background-color: #2563eb;
        }
    </style>
</head>
<body>
    <div class="login-card m-3">
        <div class="login-header">
            <i class="fa-solid fa-calendar-check fa-3x mb-3"></i>
            <h4 class="m-0 fw-bold">Leave Management System</h4>
            <p class="m-0 opacity-75 mt-1">Sign in to manage your account</p>
        </div>

        <nav class="nav nav-tabs" id="loginTabs" role="tablist">
            <button class="nav-link active" id="employee-tab" data-role="employee" type="button">Employee</button>
            <button class="nav-link" id="admin-tab" data-role="admin" type="button">Admin</button>
        </nav>

        <div class="card-body p-4 pt-5">
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" id="loginForm">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <!-- Role Field -->
                <input type="hidden" name="role" id="selectedRole" value="employee">

                <div class="mb-4">
                    <label class="form-label text-secondary fw-semibold">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fa-solid fa-envelope"></i></span>
                        <input type="email" name="email" class="form-control border-start-0" placeholder="name@company.com" required>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label text-secondary fw-semibold m-0">Password</label>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-muted border-end-0"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" class="form-control border-start-0" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-2">
                    <i class="fa-solid fa-right-to-bracket me-2"></i> Log In
                </button>
            </form>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script>
        $(document).ready(function() {
            // Handle tab changes
            $('#employee-tab').click(function() {
                $('.nav-link').removeClass('active');
                $(this).addClass('active');
                $('#selectedRole').val('employee');
            });

            $('#admin-tab').click(function() {
                $('.nav-link').removeClass('active');
                $(this).addClass('active');
                $('#selectedRole').val('admin');
            });

            // Handle session timeout redirect indicator
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('timeout')) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Session Expired',
                    text: 'Your session has expired due to inactivity. Please log in again.',
                    confirmButtonColor: '#3b82f6'
                });
            }
        });
    </script>
</body>
</html>
