<?php
require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $emp_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($emp_id <= 0) {
        echo json_encode(["status" => "error", "message" => "Invalid employee ID."]);
        exit();
    }

    // Delete the employee (Leave requests will be deleted automatically due to ON DELETE CASCADE)
    $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
    if ($stmt->execute([$emp_id])) {
        echo json_encode(["status" => "success", "message" => "Employee deleted successfully."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to delete employee."]);
    }
    exit();
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed"]);
    exit();
}
?>
