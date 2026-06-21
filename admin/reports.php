<?php
$page_title = 'Leave Reports';
$active_tab = 'reports';

require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

// Fetch employees list for filter dropdown
$employees_list = $conn->query("SELECT id, name, employee_id FROM employees ORDER BY name ASC")->fetchAll();

$records = [];
$has_searched = false;

// Default to current month if no dates provided
$filter_from = $_GET['from'] ?? date('Y-m-01');
$filter_to = $_GET['to'] ?? date('Y-m-t');
$filter_status = $_GET['status'] ?? '';
$filter_employee = $_GET['employee_id'] ?? '';

if (isset($_GET['generate'])) {
    $has_searched = true;
    
    $sql = "
        SELECT 
            lr.id as request_id,
            e.employee_id as emp_uid,
            e.name as employee_name,
            e.department,
            lr.leave_type,
            lr.from_date,
            lr.to_date,
            lr.total_days,
            lr.status,
            lr.created_at
        FROM leave_requests lr
        JOIN employees e ON lr.employee_id = e.id
        WHERE lr.from_date >= ? AND lr.to_date <= ?
    ";
    
    $params = [$filter_from, $filter_to];

    if ($filter_status !== '') {
        $sql .= " AND lr.status = ?";
        $params[] = $filter_status;
    }

    if ($filter_employee !== '') {
        $sql .= " AND lr.employee_id = ?";
        $params[] = (int)$filter_employee;
    }

    $sql .= " ORDER BY lr.from_date DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
}

require_once '../includes/header.php';
?>

<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold text-secondary">Generate Report</h5>
    </div>
    <div class="card-body p-4">
        <form method="GET" action="reports.php" class="row g-3">
            <div class="col-12 col-md-3">
                <label class="form-label fw-medium text-secondary">Start Date</label>
                <input type="date" name="from" class="form-control" value="<?php echo htmlspecialchars($filter_from); ?>" required>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label fw-medium text-secondary">End Date</label>
                <input type="date" name="to" class="form-control" value="<?php echo htmlspecialchars($filter_to); ?>" required>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label fw-medium text-secondary">Status <small class="text-muted">(Optional)</small></label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Approved" <?php echo ($filter_status === 'Approved') ? 'selected' : ''; ?>>Approved</option>
                    <option value="Pending" <?php echo ($filter_status === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="Rejected" <?php echo ($filter_status === 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                    <option value="Cancelled" <?php echo ($filter_status === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label fw-medium text-secondary">Employee <small class="text-muted">(Optional)</small></label>
                <select name="employee_id" class="form-select">
                    <option value="">All Employees</option>
                    <?php foreach ($employees_list as $emp): ?>
                        <option value="<?php echo $emp['id']; ?>" <?php echo ($filter_employee == $emp['id']) ? 'selected' : ''; ?>>
                            <?php echo sanitize($emp['name']) . " (" . sanitize($emp['employee_id']) . ")"; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-12 d-flex justify-content-end gap-2 mt-4">
                <button type="submit" name="generate" value="1" class="btn btn-primary px-4">
                    <i class="fa-solid fa-magnifying-glass me-2"></i> Generate Report
                </button>
                <?php if ($has_searched && count($records) > 0): ?>
                    <a href="export_csv.php?from=<?php echo urlencode($filter_from); ?>&to=<?php echo urlencode($filter_to); ?>&status=<?php echo urlencode($filter_status); ?>&employee_id=<?php echo urlencode($filter_employee); ?>" class="btn btn-success px-4">
                        <i class="fa-solid fa-file-csv me-2"></i> Export to CSV
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php if ($has_searched): ?>
    <div class="card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0 fw-bold text-secondary">Report Results</h5>
            <span class="badge bg-primary fs-6"><?php echo count($records); ?> Record(s) Found</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-striped align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Req. ID</th>
                            <th>Employee</th>
                            <th>Leave Type</th>
                            <th>Date Range</th>
                            <th>Total Days</th>
                            <th>Status</th>
                            <th class="pe-4">Applied Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($records) > 0): ?>
                            <?php foreach ($records as $row): ?>
                                <tr>
                                    <td class="ps-4 text-muted">#<?php echo $row['request_id']; ?></td>
                                    <td>
                                        <div class="fw-bold"><?php echo sanitize($row['employee_name']); ?></div>
                                        <small class="text-muted"><?php echo sanitize($row['emp_uid']); ?> | <?php echo sanitize($row['department']); ?></small>
                                    </td>
                                    <td class="fw-medium"><?php echo sanitize($row['leave_type']); ?></td>
                                    <td>
                                        <?php echo date('d M Y', strtotime($row['from_date'])); ?> - 
                                        <?php echo date('d M Y', strtotime($row['to_date'])); ?>
                                    </td>
                                    <td><span class="badge bg-secondary"><?php echo $row['total_days']; ?></span></td>
                                    <td>
                                        <?php 
                                            $statusClass = 'badge-pending';
                                            if ($row['status'] === 'Approved') $statusClass = 'badge-approved';
                                            elseif ($row['status'] === 'Rejected') $statusClass = 'badge-rejected';
                                            elseif ($row['status'] === 'Cancelled') $statusClass = 'badge-cancelled';
                                        ?>
                                        <span class="badge <?php echo $statusClass; ?>"><?php echo $row['status']; ?></span>
                                    </td>
                                    <td class="pe-4 text-muted small"><?php echo date('d M Y, h:i A', strtotime($row['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">No leave requests found for the selected criteria.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php
require_once '../includes/footer.php';
?>
