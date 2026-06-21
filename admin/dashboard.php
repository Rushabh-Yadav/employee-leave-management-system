<?php
$page_title = 'Admin Dashboard';
$active_tab = 'dashboard';

require_once '../includes/auth.php';
checkAdmin(); // Ensure only admins can access

require_once '../config/database.php';
require_once '../includes/header.php';

// Fetch monthly leave requests data for Chart.js
$monthly_stmt = $conn->query("
    SELECT DATE_FORMAT(created_at, '%b %Y') as month, COUNT(*) as count 
    FROM leave_requests 
    GROUP BY DATE_FORMAT(created_at, '%Y-%m') 
    ORDER BY created_at ASC 
    LIMIT 6
");
$monthly_data = $monthly_stmt->fetchAll();

$months = [];
$monthly_counts = [];
foreach ($monthly_data as $row) {
    $months[] = $row['month'];
    $monthly_counts[] = (int)$row['count'];
}

// Fetch leave status distribution data for Chart.js
$status_stmt = $conn->query("
    SELECT 
        SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
        SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
    FROM leave_requests
");
$status_data = $status_stmt->fetch();

$approved_count = (int)($status_data['approved'] ?? 0);
$pending_count = (int)($status_data['pending'] ?? 0);
$rejected_count = (int)($status_data['rejected'] ?? 0);
?>

<!-- Stat Cards Container (Polled via AJAX) -->
<div id="dashboardStats">
    <!-- Spinner during first loading fallback -->
    <div class="d-flex justify-content-center py-5">
        <div class="spinner-border text-primary" role="status">
            <span class="visually-hidden">Loading statistics...</span>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="row g-4 mt-2">
    <!-- Leave Status Chart (Doughnut) -->
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold text-secondary">Leave Status Distribution</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 300px;">
                <canvas id="leaveStatusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Monthly Requests Chart (Bar) -->
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold text-secondary">Monthly Leave Requests</h5>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center" style="min-height: 300px;">
                <canvas id="monthlyRequestsChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
$(document).ready(function() {
    // 1. Stats Polling Function
    function fetchDashboardStats() {
        $('#dashboardStats').load('dashboard_stats.php');
    }

    // Initial load and set interval for every 5 seconds
    fetchDashboardStats();
    setInterval(fetchDashboardStats, 5000);

    // 2. Render Leave Status Chart (Doughnut)
    const approvedVal = <?php echo $approved_count; ?>;
    const pendingVal = <?php echo $pending_count; ?>;
    const rejectedVal = <?php echo $rejected_count; ?>;

    const ctxStatus = document.getElementById('leaveStatusChart').getContext('2d');
    const statusChart = new Chart(ctxStatus, {
        type: 'doughnut',
        data: {
            labels: ['Approved', 'Pending', 'Rejected'],
            datasets: [{
                data: [approvedVal, pendingVal, rejectedVal],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                borderWidth: 2,
                borderColor: '#ffffff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 20,
                        font: {
                            family: 'Outfit'
                        }
                    }
                }
            },
            cutout: '65%'
        }
    });

    // 3. Render Monthly Requests Chart (Bar)
    const monthsArr = <?php echo json_encode($months); ?>;
    const countsArr = <?php echo json_encode($monthly_counts); ?>;

    const ctxMonthly = document.getElementById('monthlyRequestsChart').getContext('2d');
    const monthlyChart = new Chart(ctxMonthly, {
        type: 'bar',
        data: {
            labels: monthsArr.length ? monthsArr : ['No Data'],
            datasets: [{
                label: 'Leave Requests',
                data: countsArr.length ? countsArr : [0],
                backgroundColor: '#3b82f6',
                borderRadius: 6,
                maxBarThickness: 35
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        precision: 0
                    },
                    grid: {
                        drawBorder: false,
                        color: '#f1f5f9'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
});
</script>

<?php
require_once '../includes/footer.php';
?>
