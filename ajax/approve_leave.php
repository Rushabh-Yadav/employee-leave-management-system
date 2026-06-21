<?php
require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $leave_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

    if ($leave_id <= 0) {
        echo json_encode(["status" => "error", "message" => "Invalid leave request ID."]);
        exit();
    }

    // Verify leave is currently Pending
    $stmt = $conn->prepare("SELECT status FROM leave_requests WHERE id = ?");
    $stmt->execute([$leave_id]);
    $leave = $stmt->fetch();

    if (!$leave) {
        echo json_encode(["status" => "error", "message" => "Leave request not found."]);
        exit();
    }

    if ($leave['status'] !== 'Pending') {
        echo json_encode(["status" => "error", "message" => "Only pending leave requests can be approved."]);
        exit();
    }

    // Update status to Approved
    $update = $conn->prepare("UPDATE leave_requests SET status = 'Approved' WHERE id = ?");
    if ($update->execute([$leave_id])) {
        echo json_encode(["status" => "success", "message" => "Leave request approved."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to approve leave request."]);
    }
    exit();
} else {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method Not Allowed"]);
    exit();
}
?>
