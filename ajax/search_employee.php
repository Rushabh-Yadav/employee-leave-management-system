<?php
require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

$query = isset($_GET['query']) ? trim($_GET['query']) : '';

// Build query
$sql = "SELECT * FROM employees ";
$params = [];

if ($query !== '') {
    $sql .= "WHERE employee_id LIKE ? OR name LIKE ? OR email LIKE ? OR department LIKE ? ";
    $keyword = "%{$query}%";
    $params = [$keyword, $keyword, $keyword, $keyword];
}
$sql .= "ORDER BY id DESC LIMIT 50"; // Limit results for performance during live search

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$employees = $stmt->fetchAll();
?>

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
                <td colspan="6" class="text-center py-4 text-muted">No employees found matching your search.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
