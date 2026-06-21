<?php
$page_title = 'My Leave History';
$active_tab = 'history';

require_once '../includes/auth.php';
checkEmployee(); // Ensure only employees can access

require_once '../config/database.php';
require_once '../includes/header.php';

$employee_id = $_SESSION['employee_id'];

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Get total count
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM leave_requests WHERE employee_id = ?");
$count_stmt->execute([$employee_id]);
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

// Fetch leaves
$stmt = $conn->prepare("
    SELECT * FROM leave_requests 
    WHERE employee_id = ? 
    ORDER BY id DESC 
    LIMIT ? OFFSET ?
");
$stmt->bindValue(1, $employee_id, PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$leaves = $stmt->fetchAll();
?>

<!-- Flash Messages using SweetAlert2 -->
<?php if (isset($_SESSION['flash_success'])): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: '<?php echo $_SESSION['flash_success']; ?>',
            confirmButtonColor: '#3b82f6'
        });
    </script>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h5 class="mb-0 fw-bold text-secondary">My Leave History</h5>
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
                        <th>Total Days</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Admin Comment</th>
                        <th>Applied Date</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($leaves) > 0): ?>
                        <?php foreach ($leaves as $leave): ?>
                            <tr id="leave-row-<?php echo $leave['id']; ?>">
                                <td class="ps-4 fw-semibold"><?php echo sanitize($leave['leave_type']); ?></td>
                                <td><?php echo date('d M Y', strtotime($leave['from_date'])); ?></td>
                                <td><?php echo date('d M Y', strtotime($leave['to_date'])); ?></td>
                                <td><span class="badge bg-secondary"><?php echo $leave['total_days']; ?> Day(s)</span></td>
                                <td><span class="text-truncate d-inline-block" style="max-width: 180px;" title="<?php echo sanitize($leave['reason']); ?>"><?php echo sanitize($leave['reason']); ?></span></td>
                                <td>
                                    <?php 
                                        $statusClass = 'badge-pending';
                                        if ($leave['status'] === 'Approved') $statusClass = 'badge-approved';
                                        elseif ($leave['status'] === 'Rejected') $statusClass = 'badge-rejected';
                                        elseif ($leave['status'] === 'Cancelled') $statusClass = 'badge-cancelled';
                                    ?>
                                    <span class="badge <?php echo $statusClass; ?>" id="status-badge-<?php echo $leave['id']; ?>">
                                        <?php echo $leave['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-muted small" id="admin-comment-<?php echo $leave['id']; ?>">
                                        <?php echo !empty($leave['admin_comment']) ? sanitize($leave['admin_comment']) : '—'; ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?php echo date('d M Y, h:i A', strtotime($leave['created_at'])); ?></td>
                                <td class="pe-4 text-end" id="action-cell-<?php echo $leave['id']; ?>">
                                    <?php if ($leave['status'] === 'Pending'): ?>
                                        <a href="edit_leave.php?id=<?php echo $leave['id']; ?>" class="btn btn-outline-primary btn-sm me-1">
                                            <i class="fa-solid fa-pen"></i> Edit
                                        </a>
                                        <button class="btn btn-outline-danger btn-sm cancel-leave-btn" data-id="<?php echo $leave['id']; ?>">
                                            <i class="fa-solid fa-xmark"></i> Cancel
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No leave applications found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination Links -->
<?php if ($total_pages > 1): ?>
    <nav class="mt-4">
        <ul class="pagination justify-content-center">
            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $page - 1; ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?php echo ($page == $i) ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>
            <li class="page-item <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?page=<?php echo $page + 1; ?>">Next</a>
            </li>
        </ul>
    </nav>
<?php endif; ?>

<script>
$(document).ready(function() {
    // CSRF Token from auth.php configuration
    const csrfToken = '<?php echo csrf_token(); ?>';

    // Handle cancel leave action via AJAX
    $('.cancel-leave-btn').click(function() {
        const leaveId = $(this).data('id');

        Swal.fire({
            title: 'Cancel Leave Request?',
            text: "Are you sure you want to cancel this pending leave request?",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, Cancel it',
            cancelButtonText: 'No, keep it'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: 'cancel_leave.php',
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
                                title: 'Cancelled',
                                text: 'Your leave request has been cancelled.',
                                confirmButtonColor: '#3b82f6'
                            });
                            
                            // Update badge style and content
                            $(`#status-badge-${leaveId}`)
                                .removeClass('badge-pending')
                                .addClass('badge-cancelled')
                                .text('Cancelled');
                            
                            // Remove Action buttons
                            $(`#action-cell-${leaveId}`).html('<span class="text-muted small">—</span>');
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: response.message || 'Failed to cancel the request.',
                                confirmButtonColor: '#3b82f6'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'A communication error occurred.',
                            confirmButtonColor: '#3b82f6'
                        });
                    }
                });
            }
        });
    });
});
</script>

<?php
require_once '../includes/footer.php';
?>
