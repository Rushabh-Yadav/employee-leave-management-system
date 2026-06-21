<?php
$page_title = 'Edit Employee';
$active_tab = 'employees';

require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

$emp_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($emp_id <= 0) {
    header("Location: employees.php");
    exit();
}

// Fetch employee details
$stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->execute([$emp_id]);
$emp = $stmt->fetch();

if (!$emp) {
    header("Location: employees.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $employee_id = trim($_POST['employee_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validations
    if (empty($employee_id) || empty($name) || empty($email) || empty($department)) {
        $error = "All fields except password are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check duplicate email or employee ID (excluding current employee)
        $check = $conn->prepare("SELECT id FROM employees WHERE (email = ? OR employee_id = ?) AND id != ?");
        $check->execute([$email, $employee_id, $emp_id]);
        
        if ($check->rowCount() > 0) {
            $error = "Email or Employee ID already exists.";
        } else {
            if (!empty($password)) {
                // Update with password change
                $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("
                    UPDATE employees 
                    SET employee_id = ?, name = ?, email = ?, department = ?, password = ? 
                    WHERE id = ?
                ");
                $updated = $update_stmt->execute([$employee_id, $name, $email, $department, $hashed_pass, $emp_id]);
            } else {
                // Update without changing password
                $update_stmt = $conn->prepare("
                    UPDATE employees 
                    SET employee_id = ?, name = ?, email = ?, department = ? 
                    WHERE id = ?
                ");
                $updated = $update_stmt->execute([$employee_id, $name, $email, $department, $emp_id]);
            }

            if ($updated) {
                $_SESSION['flash_success'] = "Employee profile updated successfully.";
                header("Location: employees.php");
                exit();
            } else {
                $error = "Failed to update employee details. Please try again.";
            }
        }
    }
}

require_once '../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-12 col-md-8">
        <div class="card">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold text-secondary">Edit Employee Profile</h5>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-circle-exclamation me-2"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form action="edit_employee.php?id=<?php echo $emp_id; ?>" method="POST">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">

                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Employee ID</label>
                        <input type="text" name="employee_id" class="form-control" value="<?php echo sanitize($emp['employee_id']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo sanitize($emp['name']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?php echo sanitize($emp['email']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Department</label>
                        <input type="text" name="department" class="form-control" value="<?php echo sanitize($emp['department']); ?>" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-medium text-secondary">Password <small class="text-muted">(Leave blank to keep current password)</small></label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••">
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="employees.php" class="btn btn-outline-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
require_once '../includes/footer.php';
?>
