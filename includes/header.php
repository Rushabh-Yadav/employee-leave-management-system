<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Employee Leave Management System'; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Custom CSS -->
    <link href="<?php echo getRedirectPath('assets/css/style.css'); ?>" rel="stylesheet">
</head>
<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav id="sidebar" class="bg-dark text-white">
            <div class="sidebar-header d-flex align-items-center justify-content-center p-4">
                <i class="fa-solid fa-calendar-check fs-4 me-2"></i>
                <h5 class="m-0 fw-bold">Leave System</h5>
            </div>
            <hr class="m-0 text-secondary">
            <ul class="list-unstyled components p-3">
                <?php if (isset($_SESSION['admin_id'])): ?>
                    <li class="<?php echo (isset($active_tab) && $active_tab == 'dashboard') ? 'active' : ''; ?>">
                        <a href="<?php echo getRedirectPath('admin/dashboard.php'); ?>">
                            <i class="fa-solid fa-chart-line me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="<?php echo (isset($active_tab) && $active_tab == 'employees') ? 'active' : ''; ?>">
                        <a href="<?php echo getRedirectPath('admin/employees.php'); ?>">
                            <i class="fa-solid fa-users me-2"></i> Employees
                        </a>
                    </li>
                    <li class="<?php echo (isset($active_tab) && $active_tab == 'leaves') ? 'active' : ''; ?>">
                        <a href="<?php echo getRedirectPath('admin/leaves.php'); ?>">
                            <i class="fa-solid fa-calendar-check me-2"></i> Leaves
                        </a>
                    </li>
                    <li class="<?php echo (isset($active_tab) && $active_tab == 'reports') ? 'active' : ''; ?>">
                        <a href="<?php echo getRedirectPath('admin/reports.php'); ?>">
                            <i class="fa-solid fa-file-invoice me-2"></i> Reports
                        </a>
                    </li>
                <?php elseif (isset($_SESSION['employee_id'])): ?>
                    <li class="<?php echo (isset($active_tab) && $active_tab == 'dashboard') ? 'active' : ''; ?>">
                        <a href="<?php echo getRedirectPath('employee/dashboard.php'); ?>">
                            <i class="fa-solid fa-gauge me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="<?php echo (isset($active_tab) && $active_tab == 'apply') ? 'active' : ''; ?>">
                        <a href="<?php echo getRedirectPath('employee/apply_leave.php'); ?>">
                            <i class="fa-solid fa-pen-to-square me-2"></i> Apply Leave
                        </a>
                    </li>
                    <li class="<?php echo (isset($active_tab) && $active_tab == 'history') ? 'active' : ''; ?>">
                        <a href="<?php echo getRedirectPath('employee/leave_history.php'); ?>">
                            <i class="fa-solid fa-clock-rotate-left me-2"></i> History
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <a href="<?php echo getRedirectPath('logout.php'); ?>" class="text-danger logout-btn">
                        <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Page Content -->
        <div id="content">
            <!-- Navbar -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-3 px-4">
                <div class="container-fluid p-0">
                    <button type="button" id="sidebarCollapse" class="btn btn-primary d-md-none me-3">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <h4 class="mb-0 fw-semibold text-secondary">
                        <?php echo $page_title ?? 'Dashboard'; ?>
                    </h4>
                    <div class="ms-auto d-flex align-items-center">
                        <span class="me-3 text-muted d-none d-sm-inline">
                            Welcome, <strong class="text-dark"><?php echo isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : ($_SESSION['employee_name'] ?? ''); ?></strong>
                        </span>
                        <div class="dropdown">
                            <button class="btn btn-outline-secondary dropdown-toggle px-3 btn-sm" type="button" data-bs-toggle="dropdown">
                                <i class="fa-solid fa-user me-1"></i> <?php echo isset($_SESSION['admin_id']) ? 'Admin' : 'Employee'; ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                                <li><a class="dropdown-item py-2 logout-btn" href="<?php echo getRedirectPath('logout.php'); ?>"><i class="fa-solid fa-right-from-bracket me-2 text-danger"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>
            <!-- Content Container -->
            <div class="container-fluid p-4">
