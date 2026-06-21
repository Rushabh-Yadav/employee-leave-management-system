<?php
$page_title = 'Leave Applications';
$active_tab = 'leaves';

require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

// Fetch employees list for filter dropdown
$employees_list = $conn->query("SELECT id, name, employee_id FROM employees ORDER BY name ASC")->fetchAll();

// 1. GET FILTER PARAMETERS
$filter_status = $_GET['status'] ?? '';
$filter_type = $_GET['type'] ?? '';
$filter_employee = $_GET['employee_id'] ?? '';
$filter_date = $_GET['date'] ?? '';

// Build Query
$sql = "
    SELECT 
        lr.*, 
        e.name as employee_name, 
        e.employee_id as emp_uid,
        e.department
    FROM leave_requests lr 
    JOIN employees e ON lr.employee_id = e.id 
    WHERE 1=1
";

$params = [];

if ($filter_status !== '') {
    $sql .= " AND lr.status = ?";
    $params[] = $filter_status;
}
if ($filter_type !== '') {
    $sql .= " AND lr.leave_type = ?";
    $params[] = $filter_type;
}
if ($filter_employee !== '') {
    $sql .= " AND lr.employee_id = ?";
    $params[] = (int)$filter_employee;
}
if ($filter_date !== '') {
    $sql .= " AND ? BETWEEN lr.from_date AND lr.to_date";
    $params[] = $filter_date;
}

$sql .= " ORDER BY lr.id DESC";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$leaves = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="card mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold text-secondary">Filter Leave Applications</h5>
    </div>
    <div class="card-body">
        <form method="GET" action="leaves.php" class="row g-3">
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label text-muted small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Pending" <?php echo ($filter_status === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="Approved" <?php echo ($filter_status === 'Approved') ? 'selected' : ''; ?>>Approved</option>
                    <option value="Rejected" <?php echo ($filter_status === 'Rejected') ? 'selected' : ''; ?>>Rejected</option>
                    <option value="Cancelled" <?php echo ($filter_status === 'Cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label text-muted small fw-semibold">Leave Type</label>
                <select name="type" class="form-select">
                    <option value="">All Types</option>
                    <option value="Casual Leave" <?php echo ($filter_type === 'Casual Leave') ? 'selected' : ''; ?>>Casual Leave</option>
                    <option value="Sick Leave" <?php echo ($filter_type === 'Sick Leave') ? 'selected' : ''; ?>>Sick Leave</option>
                    <option value="Earned Leave" <?php echo ($filter_type === 'Earned Leave') ? 'selected' : ''; ?>>Earned Leave</option>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label text-muted small fw-semibold">Employee</label>
                <select name="employee_id" class="form-select">
                    <option value="">All Employees</option>
                    <?php foreach ($employees_list as $emp): ?>
                        <option value="<?php echo $emp['id']; ?>" <?php echo ($filter_employee == $emp['id']) ? 'selected' : ''; ?>>
                            <?php echo sanitize($emp['name']) . " (" . sanitize($emp['employee_id']) . ")"; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label text-muted small fw-semibold">Overlapping Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo $filter_date; ?>">
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                <a href="leaves.php" class="btn btn-outline-secondary px-3 btn-sm">Clear Filters</a>
                <button type="submit" class="btn btn-primary px-4 btn-sm">Apply Filters</button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0 fw-bold text-secondary">Leave Requests Log</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Employee</th>
                        <th>Leave Type</th>
                        <th>Date Range</th>
                        <th>Days</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Admin Comment</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($leaves) > 0): ?>
                        <?php foreach ($leaves as $row): ?>
                            <tr id="row-<?php echo $row['id']; ?>">
                                <td class="ps-4">
                                    <div class="fw-bold"><?php echo sanitize($row['employee_name']); ?></div>
                                    <small class="text-muted"><?php echo sanitize($row['emp_uid']); ?> | <?php echo sanitize($row['department']); ?></small>
                                </td>
                                <td><span class="fw-semibold"><?php echo sanitize($row['leave_type']); ?></span></td>
                                <td>
                                    <?php echo date('d M Y', strtotime($row['from_date'])); ?> to 
                                    <?php echo date('d M Y', strtotime($row['to_date'])); ?>
                                </td>
                                <td><span class="badge bg-secondary"><?php echo $row['total_days']; ?> Day(s)</span></td>
                                <td>
                                    <span class="text-truncate d-inline-block" style="max-width: 150px;" title="<?php echo sanitize($row['reason']); ?>">
                                        <?php echo sanitize($row['reason']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                        $statusClass = 'badge-pending';
                                        if ($row['status'] === 'Approved') $statusClass = 'badge-approved';
                                        elseif ($row['status'] === 'Rejected') $statusClass = 'badge-rejected';
                                        elseif ($row['status'] === 'Cancelled') $statusClass = 'badge-cancelled';
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>" id="status-badge-<?php echo $row['id']; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td id="comment-text-<?php echo $row['id']; ?>">
                                    <span class="text-muted small">
                                        <?php echo !empty($row['admin_comment']) ? sanitize($row['admin_comment']) : '—'; ?>
                                    </span>
                                </td>
                                <td class="pe-4 text-end" id="action-cell-<?php echo $row['id']; ?>">
                                    <button class="btn btn-outline-info btn-sm view-history-btn me-1" data-id="<?php echo $row['employee_id']; ?>" data-name="<?php echo sanitize($row['employee_name']); ?>">
                                        <i class="fa-solid fa-history"></i> History
                                    </button>
                                    <?php if ($row['status'] === 'Pending'): ?>
                                        <button class="btn btn-success btn-sm approve-leave-btn me-1" data-id="<?php echo $row['id']; ?>">
                                            Approve
                                        </button>
                                        <button class="btn btn-danger btn-sm reject-leave-btn" data-id="<?php echo $row['id']; ?>">
                                            Reject
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No leave requests match the criteria.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Reject Leave Modal -->
<div class="modal fade" id="rejectLeaveModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-danger" id="rejectModalLabel">Reject Leave Application</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="rejectLeaveId">
                <div class="mb-3">
                    <label class="form-label fw-medium text-secondary">Reason for Rejection <small class="text-danger">*</small></label>
                    <textarea id="rejectionComment" class="form-control" rows="4" placeholder="Describe the reason for rejection (mandatory)..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" id="confirmRejectBtn" class="btn btn-danger">Confirm Rejection</button>
            </div>
        </div>
    </div>
</div>

<!-- Employee History Modal -->
<div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="historyModalLabel">Leave History - <span id="historyEmployeeName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="historyModalBody" style="max-height: 450px; overflow-y: auto;">
                <!-- Content loaded dynamically via AJAX -->
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const csrfToken = '<?php echo csrf_token(); ?>';

    // 1. AJAX APPROVE LEAVE
    $('.approve-leave-btn').click(function() {
        const leaveId = $(this).data('id');

        Swal.fire({
            title: 'Approve Leave Request?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Approve',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '../ajax/approve_leave.php',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        id: leaveId,
                        csrf_token: csrfToken
                    },
                    success: function(response) {
                        if (response.status === 'success') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Approved',
                                text: 'Leave request approved successfully.',
                                confirmButtonColor: '#3b82f6'
                            });
                            
                            // Update badge
                            $(`#status-badge-${leaveId}`)
                                .removeClass('badge-pending')
                                .addClass('badge-approved')
                                .text('Approved');
                            
                            // Remove approve/reject buttons, keep history button
                            $(`#action-cell-${leaveId}`).find('.approve-leave-btn, .reject-leave-btn').remove();
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Failed to approve leave.',
                                confirmButtonColor: '#3b82f6'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'An error occurred during communication.',
                            confirmButtonColor: '#3b82f6'
                        });
                    }
                });
            }
        });
    });

    // 2. REJECT LEAVE MODAL LAUNCH
    $('.reject-leave-btn').click(function() {
        const leaveId = $(this).data('id');
        $('#rejectLeaveId').val(leaveId);
        $('#rejectionComment').val('');
        $('#rejectLeaveModal').modal('show');
    });

    // 3. AJAX REJECT LEAVE CONFIRMATION
    $('#confirmRejectBtn').click(function() {
        const leaveId = $('#rejectLeaveId').val();
        const comment = $('#rejectionComment').val().trim();

        if (comment === '') {
            Swal.fire({
                icon: 'warning',
                title: 'Comment Required',
                text: 'You must provide a comment specifying why the leave is rejected.',
                confirmButtonColor: '#3b82f6'
            });
            return;
        }

        $.ajax({
            url: '../ajax/reject_leave.php',
            type: 'POST',
            dataType: 'json',
            data: {
                id: leaveId,
                comment: comment,
                csrf_token: csrfToken
            },
            success: function(response) {
                if (response.status === 'success') {
                    $('#rejectLeaveModal').modal('hide');
                    Swal.fire({
                        icon: 'success',
                        title: 'Rejected',
                        text: 'Leave request rejected successfully.',
                        confirmButtonColor: '#3b82f6'
                    });
                    
                    // Update badge and comment
                    $(`#status-badge-${leaveId}`)
                        .removeClass('badge-pending')
                        .addClass('badge-rejected')
                        .text('Rejected');
                    
                    $(`#comment-text-${leaveId}`).html(`<span class="text-muted small">${escapeHtml(comment)}</span>`);
                    
                    // Remove buttons
                    $(`#action-cell-${leaveId}`).find('.approve-leave-btn, .reject-leave-btn').remove();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: response.message || 'Failed to reject leave.',
                        confirmButtonColor: '#3b82f6'
                    });
                }
            },
            error: function() {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred during communication.',
                    confirmButtonColor: '#3b82f6'
                });
            }
        });
    });

    // Helper to escape HTML tags
    function escapeHtml(text) {
        return text
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // 4. VIEW EMPLOYEE LEAVE HISTORY MODAL
    $('.view-history-btn').click(function() {
        const empId = $(this).data('id');
        const empName = $(this).data('name');

        $('#historyEmployeeName').text(empName);
        $('#historyModalBody').html(`
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status"></div>
            </div>
        `);
        $('#historyModal').modal('show');

        // Fetch individual employee leave history
        $.ajax({
            url: 'employee_report.php',
            type: 'GET',
            data: { id: empId },
            success: function(responseHtml) {
                $('#historyModalBody').html(responseHtml);
            },
            error: function() {
                $('#historyModalBody').html('<div class="alert alert-danger">Failed to fetch leave history.</div>');
            }
        });
    });
});
</script>

<?php
require_once '../includes/footer.php';
?>
