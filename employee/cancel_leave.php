<?php
require_once '../includes/auth.php';
checkEmployee(); // Ensure only employees can access

require_once '../config/database.php';

// Set response content type to JSON for AJAX calls
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    verify_csrf();

    $leave_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $employee_id = $_SESSION['employee_id'];

    if ($leave_id <= 0) {
        echo json_encode(["status" => "error", "message" => "Invalid request ID."]);
        exit();
    }

    // Verify leave exists, belongs to employee, and is pending
    $stmt = $conn->prepare("SELECT status FROM leave_requests WHERE id = ? AND employee_id = ?");
    $stmt->execute([$leave_id, $employee_id]);
    $leave = $stmt->fetch();

    if (!$leave) {
        echo json_encode(["status" => "error", "message" => "Leave request not found."]);
        exit();
    }

    if ($leave['status'] !== 'Pending') {
        echo json_encode(["status" => "error", "message" => "Only pending leave requests can be cancelled."]);
        exit();
    }

    // Update status to 'Cancelled'
    $update = $conn->prepare("UPDATE leave_requests SET status = 'Cancelled' WHERE id = ?");
    if ($update->execute([$leave_id])) {
        echo json_encode(["status" => "success", "message" => "Leave request cancelled successfully."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to cancel leave request. Please try again."]);
    }
    exit();
} else {
    // Fallback redirect for GET access
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed"]);
    exit();
}
?>
