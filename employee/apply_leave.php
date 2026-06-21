<?php
$page_title = 'Apply for Leave';
$active_tab = 'apply';

require_once '../includes/auth.php';
checkEmployee(); // Ensure only employees can access

require_once '../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    verify_csrf();

    $employee_id = $_SESSION['employee_id'];
    $leave_type = $_POST['leave_type'] ?? '';
    $from_date = $_POST['from_date'] ?? '';
    $to_date = $_POST['to_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    // Server-side validation
    $valid_types = ['Casual Leave', 'Sick Leave', 'Earned Leave'];
    if (!in_array($leave_type, $valid_types)) {
        $error = "Please select a valid leave type.";
    } elseif (empty($from_date) || empty($to_date)) {
        $error = "From date and To date are required.";
    } elseif (strtotime($from_date) > strtotime($to_date)) {
        $error = "From date cannot be greater than To date.";
    } elseif (empty($reason)) {
        $error = "Please provide a reason for the leave request.";
    } else {
        // Calculate total days
        $from_time = strtotime($from_date);
        $to_time = strtotime($to_date);
        $total_days = (($to_time - $from_time) / 86400) + 1;

        // Prevent Duplicate / Overlapping Leave Requests
        // Check if there's any pending or approved request that overlaps with requested dates
        $overlap_query = $conn->prepare("
            SELECT COUNT(*) FROM leave_requests 
            WHERE employee_id = ? 
              AND status IN ('Pending', 'Approved') 
              AND from_date <= ? 
              AND to_date >= ?
        ");
        $overlap_query->execute([$employee_id, $to_date, $from_date]);
        $overlap_count = $overlap_query->fetchColumn();

        if ($overlap_count > 0) {
            $error = "You already have a pending or approved leave request overlapping with this period.";
        } else {
            // Insert Leave Request
            $stmt = $conn->prepare("
                INSERT INTO leave_requests (employee_id, leave_type, from_date, to_date, total_days, reason, status) 
                VALUES (?, ?, ?, ?, ?, ?, 'Pending')
            ");
            
            if ($stmt->execute([$employee_id, $leave_type, $from_date, $to_date, $total_days, $reason])) {
                $_SESSION['flash_success'] = "Leave applied successfully!";
                header("Location: leave_history.php");
                exit();
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="card">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold text-secondary">Apply for Leave</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form action="apply_leave.php" method="POST" id="leaveApplyForm">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary">Leave Type</label>
                        <select name="leave_type" class="form-select" required>
                            <option value="" disabled selected>-- Select Leave Type --</option>
                            <option value="Casual Leave">Casual Leave</option>
                            <option value="Sick Leave">Sick Leave</option>
                            <option value="Earned Leave">Earned Leave</option>
                        </select>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <label class="form-label fw-semibold text-secondary">From Date</label>
                            <input type="date" name="from_date" id="from_date" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-secondary">To Date</label>
                            <input type="date" name="to_date" id="to_date" class="form-control" required>
                        </div>
                    </div>

                    <div class="card bg-light border-0 mb-4 d-none" id="daysCalculationCard">
                        <div class="card-body py-3 d-flex align-items-center justify-content-between">
                            <span class="text-secondary fw-medium"><i class="fa-solid fa-calculator me-2 text-primary"></i> Calculated Leave Days:</span>
                            <span class="badge bg-primary fs-6" id="calculatedDays">0 Days</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold text-secondary">Reason for Leave</label>
                        <textarea name="reason" rows="4" class="form-control" placeholder="Provide a detailed reason for your leave request..." required></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="dashboard.php" class="btn btn-outline-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">Submit Application</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Function to calculate leave days
    function calculateLeaveDays() {
        const fromDateVal = $('#from_date').val();
        const toDateVal = $('#to_date').val();

        if (fromDateVal && toDateVal) {
            const fromDate = new Date(fromDateVal);
            const toDate = new Date(toDateVal);

            if (fromDate <= toDate) {
                // Calculate difference in milliseconds
                const diffTime = Math.abs(toDate - fromDate);
                // Convert to days
                const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;

                $('#calculatedDays').text(diffDays + (diffDays === 1 ? ' Day' : ' Days'));
                $('#daysCalculationCard').removeClass('d-none');
            } else {
                $('#daysCalculationCard').addClass('d-none');
            }
        } else {
            $('#daysCalculationCard').addClass('d-none');
        }
    }

    // Bind change events
    $('#from_date, #to_date').change(function() {
        calculateLeaveDays();
    });

    // Form submission validation
    $('#leaveApplyForm').submit(function(e) {
        const fromDateVal = $('#from_date').val();
        const toDateVal = $('#to_date').val();
        
        if (fromDateVal && toDateVal) {
            const fromDate = new Date(fromDateVal);
            const toDate = new Date(toDateVal);

            if (fromDate > toDate) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Invalid Dates',
                    text: 'From Date cannot be greater than To Date!',
                    confirmButtonColor: '#3b82f6'
                });
            }
        }
    });
});
</script>

<?php
require_once '../includes/footer.php';
?>
