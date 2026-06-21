<?php
require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';

$filter_from = $_GET['from'] ?? date('Y-m-01');
$filter_to = $_GET['to'] ?? date('Y-m-t');
$filter_status = $_GET['status'] ?? '';
$filter_employee = $_GET['employee_id'] ?? '';

$sql = "
    SELECT 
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

// Generate filename based on date range
$filename = "leave_report_{$filter_from}_to_{$filter_to}.csv";

// Set headers to force download as CSV
header('Content-Type: text/csv; charset=utf-8');
header("Content-Disposition: attachment; filename=\"$filename\"");

// Open output stream
$output = fopen('php://output', 'w');

// Write column headers
fputcsv($output, [
    'Employee ID', 
    'Employee Name', 
    'Department', 
    'Leave Type', 
    'From Date', 
    'To Date', 
    'Total Days', 
    'Status', 
    'Applied Date'
]);

// Write data rows
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, [
        $row['emp_uid'],
        $row['employee_name'],
        $row['department'],
        $row['leave_type'],
        $row['from_date'],
        $row['to_date'],
        $row['total_days'],
        $row['status'],
        $row['created_at']
    ]);
}

fclose($output);
exit();
?>
