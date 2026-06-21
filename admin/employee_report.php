<?php
require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

$emp_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($emp_id <= 0) {
    echo "<div class='alert alert-danger'>Invalid employee ID.</div>";
    exit();
}

$stmt = $conn->prepare("SELECT * FROM leave_requests WHERE employee_id = ? ORDER BY id DESC");
$stmt->execute([$emp_id]);
$leaves = $stmt->fetchAll();

$total_leaves = count($leaves);
$approved_leaves = 0;
$pending_leaves = 0;
$rejected_leaves = 0;

foreach ($leaves as $leave) {
    if ($leave['status'] === 'Approved') $approved_leaves++;
    elseif ($leave['status'] === 'Pending') $pending_leaves++;
    elseif ($leave['status'] === 'Rejected') $rejected_leaves++;
}
?>

<div class="row text-center mb-4">
    <div class="col-3">
        <h5 class="fw-bold text-primary mb-0"><?php echo $total_leaves; ?></h5>
        <small class="text-muted">Total</small>
    </div>
    <div class="col-3">
        <h5 class="fw-bold text-success mb-0"><?php echo $approved_leaves; ?></h5>
        <small class="text-muted">Approved</small>
    </div>
    <div class="col-3">
        <h5 class="fw-bold text-warning mb-0"><?php echo $pending_leaves; ?></h5>
        <small class="text-muted">Pending</small>
    </div>
    <div class="col-3">
        <h5 class="fw-bold text-danger mb-0"><?php echo $rejected_leaves; ?></h5>
        <small class="text-muted">Rejected</small>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover table-sm align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>Type</th>
                <th>Date Range</th>
                <th>Days</th>
                <th>Status</th>
                <th>Applied On</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($total_leaves > 0): ?>
                <?php foreach ($leaves as $leave): ?>
                    <tr>
                        <td class="fw-medium"><?php echo sanitize($leave['leave_type']); ?></td>
                        <td style="font-size: 0.9em;">
                            <?php echo date('M d, Y', strtotime($leave['from_date'])); ?> - 
                            <?php echo date('M d, Y', strtotime($leave['to_date'])); ?>
                        </td>
                        <td><span class="badge bg-secondary"><?php echo $leave['total_days']; ?></span></td>
                        <td>
                            <?php 
                                $statusClass = 'bg-warning text-dark';
                                if ($leave['status'] === 'Approved') $statusClass = 'bg-success';
                                elseif ($leave['status'] === 'Rejected') $statusClass = 'bg-danger';
                                elseif ($leave['status'] === 'Cancelled') $statusClass = 'bg-secondary';
                            ?>
                            <span class="badge <?php echo $statusClass; ?>">
                                <?php echo $leave['status']; ?>
                            </span>
                        </td>
                        <td class="text-muted" style="font-size: 0.85em;"><?php echo date('M d, Y', strtotime($leave['created_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" class="text-center py-3 text-muted">No leave history available.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
