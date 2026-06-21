<?php
$page_title = 'Employee Dashboard';
$active_tab = 'dashboard';

require_once '../includes/auth.php';
checkEmployee(); // Ensure only employees can access

require_once '../config/database.php';
require_once '../includes/header.php';

$employee_id = $_SESSION['employee_id'];

// Get statistics
$stats_query = $conn->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM leave_requests 
    WHERE employee_id = ?
");
$stats_query->execute([$employee_id]);
$stats = $stats_query->fetch();

$total_applied = $stats['total'] ?? 0;
$total_approved = $stats['approved'] ?? 0;
$total_pending = $stats['pending'] ?? 0;
$total_rejected = $stats['rejected'] ?? 0;

// Fetch recent leave requests (limit 5)
$recent_query = $conn->prepare("
    SELECT * FROM leave_requests 
    WHERE employee_id = ? 
    ORDER BY created_at DESC 
    LIMIT 5
");
$recent_query->execute([$employee_id]);
$recent_leaves = $recent_query->fetchAll();
?>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card stat-card-total p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Total Applied</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_applied; ?></h2>
            </div>
            <i class="fa-solid fa-list-check stat-icon"></i>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card stat-card-approved p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Approved Leaves</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_approved; ?></h2>
            </div>
            <i class="fa-solid fa-circle-check stat-icon"></i>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card stat-card-pending p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Pending Leaves</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_pending; ?></h2>
            </div>
            <i class="fa-solid fa-clock stat-icon"></i>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card stat-card stat-card-rejected p-4 h-100">
            <div>
                <p class="text-uppercase fw-semibold mb-1 opacity-75">Rejected Leaves</p>
                <h2 class="mb-0 fw-bold"><?php echo $total_rejected; ?></h2>
            </div>
            <i class="fa-solid fa-circle-xmark stat-icon"></i>
        </div>
    </div>
</div>

<!-- Recent Leave Requests Table -->
<div class="card mt-4">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h5 class="mb-0 fw-bold text-secondary">Recent Leave Requests</h5>
        <a href="apply_leave.php" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus me-1"></i> Apply New Leave
        </a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Leave Type</th>
                        <th>From Date</th>
                        <th>To Date</th>
                        <th>Days</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Admin Comment</th>
                        <th class="pe-4">Applied Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recent_leaves) > 0): ?>
                        <?php foreach ($recent_leaves as $leave): ?>
                            <tr>
                                <td class="ps-4 fw-semibold"><?php echo sanitize($leave['leave_type']); ?></td>
                                <td><?php echo date('d M Y', strtotime($leave['from_date'])); ?></td>
                                <td><?php echo date('d M Y', strtotime($leave['to_date'])); ?></td>
                                <td><span class="badge bg-secondary"><?php echo $leave['total_days']; ?> Day(s)</span></td>
                                <td><span class="text-truncate d-inline-block" style="max-width: 200px;" title="<?php echo sanitize($leave['reason']); ?>"><?php echo sanitize($leave['reason']); ?></span></td>
                                <td>
                                    <?php 
                                        $statusClass = 'badge-pending';
                                        if ($leave['status'] === 'Approved') $statusClass = 'badge-approved';
                                        elseif ($leave['status'] === 'Rejected') $statusClass = 'badge-rejected';
                                        elseif ($leave['status'] === 'Cancelled') $statusClass = 'badge-cancelled';
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>"><?php echo $leave['status']; ?></span>
                                </td>
                                <td>
                                    <span class="text-muted small">
                                        <?php echo !empty($leave['admin_comment']) ? sanitize($leave['admin_comment']) : '—'; ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-muted small"><?php echo date('d M Y, h:i A', strtotime($leave['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No recent leave requests found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once '../includes/footer.php';
?>
