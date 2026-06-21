<?php
require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

// Fetch statistics
$total_employees = $conn->query("SELECT COUNT(*) FROM employees")->fetchColumn();
$total_leaves = $conn->query("SELECT COUNT(*) FROM leave_requests")->fetchColumn();
$total_approved = $conn->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'Approved'")->fetchColumn();
$total_pending = $conn->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'Pending'")->fetchColumn();
$total_rejected = $conn->query("SELECT COUNT(*) FROM leave_requests WHERE status = 'Rejected'")->fetchColumn();
?>
<div class="row g-4">
    <!-- Total Employees -->
    <div class="col-12 col-sm-6 col-lg">
        <div class="card stat-card stat-card-employees p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Employees</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_employees; ?></h2>
            </div>
            <i class="fa-solid fa-users stat-icon"></i>
        </div>
    </div>
    <!-- Total Leaves Applied -->
    <div class="col-12 col-sm-6 col-lg">
        <div class="card stat-card stat-card-total p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Total Requests</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_leaves; ?></h2>
            </div>
            <i class="fa-solid fa-list-check stat-icon"></i>
        </div>
    </div>
    <!-- Approved Leaves -->
    <div class="col-12 col-sm-6 col-lg">
        <div class="card stat-card stat-card-approved p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Approved</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_approved; ?></h2>
            </div>
            <i class="fa-solid fa-circle-check stat-icon"></i>
        </div>
    </div>
    <!-- Pending Leaves -->
    <div class="col-12 col-sm-6 col-lg">
        <div class="card stat-card stat-card-pending p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Pending</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_pending; ?></h2>
            </div>
            <i class="fa-solid fa-clock stat-icon"></i>
        </div>
    </div>
    <!-- Rejected Leaves -->
    <div class="col-12 col-sm-6 col-lg">
        <div class="card stat-card stat-card-rejected p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Rejected</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_rejected; ?></h2>
            </div>
            <i class="fa-solid fa-circle-xmark stat-icon"></i>
        </div>
    </div>
</div>
