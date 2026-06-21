<?php
$page_title = 'Employee Management';
$active_tab = 'employees';

require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

$success = '';
$error = '';

// 1. ADD EMPLOYEE HANDLER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_employee'])) {
    verify_csrf();

    $employee_id = trim($_POST['employee_id'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validations
    if (empty($employee_id) || empty($name) || empty($email) || empty($department) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } else {
        // Check duplicate email or employee ID
        $check = $conn->prepare("SELECT id FROM employees WHERE email = ? OR employee_id = ?");
        $check->execute([$email, $employee_id]);
        
        if ($check->rowCount() > 0) {
            $error = "Email or Employee ID already exists.";
        } else {
            // Hash password and insert
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("
                INSERT INTO employees (employee_id, name, email, department, password) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            if ($stmt->execute([$employee_id, $name, $email, $department, $hashed_pass])) {
                $success = "Employee added successfully.";
            } else {
                $error = "Failed to add employee. Please try again.";
            }
        }
    }
}

// 2. FETCH EMPLOYEES WITH PAGINATION (Fallback/Default view)
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$count_stmt = $conn->query("SELECT COUNT(*) FROM employees");
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

$employees_stmt = $conn->prepare("SELECT * FROM employees ORDER BY id DESC LIMIT ? OFFSET ?");
$employees_stmt->bindValue(1, $limit, PDO::PARAM_INT);
$employees_stmt->bindValue(2, $offset, PDO::PARAM_INT);
$employees_stmt->execute();
$employees = $employees_stmt->fetchAll();

require_once '../includes/header.php';
?>

<!-- SweetAlert Flash Messages -->
<?php if (!empty($success)): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Success',
            text: '<?php echo $success; ?>',
            confirmButtonColor: '#3b82f6'
        });
    </script>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: '<?php echo $error; ?>',
            confirmButtonColor: '#3b82f6'
        });
    </script>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header bg-white py-3 d-flex align-items-center justify-content-between">
        <h5 class="mb-0 fw-bold text-secondary">Employee Directory</h5>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addEmployeeModal">
            <i class="fa-solid fa-plus me-1"></i> Add Employee
        </button>
    </div>
    <div class="card-body">
        <!-- Live Search -->
        <div class="row mb-3 justify-content-end">
            <div class="col-12 col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="employeeSearch" class="form-control border-start-0 ps-0" placeholder="Search by name, ID, email, dept...">
                </div>
            </div>
        </div>

        <!-- Employee Table Container -->
        <div id="employeeTableContainer" class="table-responsive">
            <table class="table table-hover table-striped align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Employee ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Joined Date</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($employees) > 0): ?>
                        <?php foreach ($employees as $row): ?>
                            <tr id="emp-row-<?php echo $row['id']; ?>">
                                <td class="ps-4 fw-semibold"><?php echo sanitize($row['employee_id']); ?></td>
                                <td><?php echo sanitize($row['name']); ?></td>
                                <td><?php echo sanitize($row['email']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo sanitize($row['department']); ?></span></td>
                                <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                <td class="pe-4 text-end">
                                    <a href="edit_employee.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-primary btn-sm me-1">
                                        <i class="fa-solid fa-pen"></i> Edit
                                    </a>
                                    <button class="btn btn-outline-danger btn-sm delete-employee-btn" data-id="<?php echo $row['id']; ?>">
                                        <i class="fa-solid fa-trash-can"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No employees registered yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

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
        </div>
    </div>
</div>

<!-- Add Employee Modal -->
<div class="modal fade" id="addEmployeeModal" tabindex="-1" aria-labelledby="addEmployeeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="addEmployeeModalLabel">Add New Employee</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="employees.php" method="POST">
                <div class="modal-body p-4">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                    
                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Employee ID</label>
                        <input type="text" name="employee_id" class="form-control" placeholder="e.g. EMP-002" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Jane Smith" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="e.g. jane@company.com" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Department</label>
                        <input type="text" name="department" class="form-control" placeholder="e.g. Quality Assurance" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium text-secondary">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="add_employee" class="btn btn-primary">Add Employee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    const csrfToken = '<?php echo csrf_token(); ?>';

    // 1. AJAX LIVE SEARCH
    $('#employeeSearch').keyup(function() {
        const keyword = $(this).val();
        
        $.ajax({
            url: '../ajax/search_employee.php',
            type: 'GET',
            data: { query: keyword },
            success: function(htmlResponse) {
                $('#employeeTableContainer').html(htmlResponse);
                rebindDeleteHandlers(); // Re-bind dynamic events after HTML replacement
            }
        });
    });

    // 2. AJAX DELETE EMPLOYEE
    function rebindDeleteHandlers() {
        $('.delete-employee-btn').off('click').on('click', function() {
            const empId = $(this).data('id');

            Swal.fire({
                title: 'Delete Employee?',
                text: "All associated leave requests will be deleted too!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '../ajax/delete_employee.php',
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            id: empId,
                            csrf_token: csrfToken
                        },
                        success: function(response) {
                            if (response.status === 'success') {
                                Swal.fire({
                                    icon: 'success',
                                    title: 'Deleted!',
                                    text: 'Employee deleted successfully.',
                                    confirmButtonColor: '#3b82f6'
                                });
                                $(`#emp-row-${empId}`).fadeOut(300, function() {
                                    $(this).remove();
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: response.message || 'Failed to delete employee.',
                                    confirmButtonColor: '#3b82f6'
                                });
                            }
                        },
                        error: function() {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: 'Communication error occurred.',
                                confirmButtonColor: '#3b82f6'
                            });
                        }
                    });
                }
            });
        });
    }

    // Bind event handlers initially
    rebindDeleteHandlers();
});
</script>

<?php
require_once '../includes/footer.php';
?>
