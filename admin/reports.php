<?php
require_once '../config.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

require_admin('login.php', '../index.php');

// Performance by Event
$byEvent = $conn->query("
    SELECT 
        e.id,
        e.title,
        e.venue,
        c.name AS category_name,
        COUNT(b.id) AS bookings_count,
        COALESCE(SUM(CASE WHEN b.booking_status <> 'Cancelled' THEN b.quantity ELSE 0 END), 0) AS total_guests,
        COALESCE(SUM(CASE WHEN b.payment_status = 'Paid' AND b.booking_status <> 'Cancelled' THEN b.total_amount ELSE 0 END), 0) AS revenue
    FROM events e
    LEFT JOIN event_categories c ON c.id = e.category_id
    LEFT JOIN bookings b ON b.event_id = e.id
    GROUP BY e.id
    ORDER BY revenue DESC, e.title ASC
");

// Monthly Summary
$monthly = $conn->query("
    SELECT 
        DATE_FORMAT(booking_date, '%b %Y') AS month_label,
        DATE_FORMAT(booking_date, '%Y-%m') AS month_key,
        COUNT(*) AS bookings_count,
        COALESCE(SUM(CASE WHEN payment_status = 'Paid' AND booking_status <> 'Cancelled' THEN total_amount ELSE 0 END), 0) AS revenue
    FROM bookings
    WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month_key, month_label
    ORDER BY month_key ASC
");

// Category Distribution
$byCategory = $conn->query("
    SELECT 
        COALESCE(c.name, 'Uncategorized') AS category_name,
        COUNT(b.id) AS bookings_count,
        COALESCE(SUM(CASE WHEN b.payment_status = 'Paid' AND b.booking_status <> 'Cancelled' THEN b.total_amount ELSE 0 END), 0) AS revenue
    FROM events e
    LEFT JOIN event_categories c ON c.id = e.category_id
    LEFT JOIN bookings b ON b.event_id = e.id
    GROUP BY c.name
    ORDER BY revenue DESC
");

// High-level KPI aggregates
$kpi = $conn->query("
    SELECT 
        COUNT(id) AS total_bookings,
        COALESCE(SUM(CASE WHEN payment_status = 'Paid' AND booking_status <> 'Cancelled' THEN total_amount ELSE 0 END), 0) AS total_revenue,
        COALESCE(SUM(CASE WHEN payment_status = 'Paid' THEN 1 ELSE 0 END), 0) AS paid_bookings,
        COALESCE(AVG(CASE WHEN payment_status = 'Paid' THEN total_amount ELSE NULL END), 0) AS avg_order_value
    FROM bookings
")->fetch_assoc();

$monthlyLabels = [];
$monthlyRevenue = [];
$monthlyBookings = [];
while ($m = $monthly->fetch_assoc()) {
    $monthlyLabels[] = $m['month_label'];
    $monthlyRevenue[] = (float)$m['revenue'];
    $monthlyBookings[] = (int)$m['bookings_count'];
}

$catLabels = [];
$catRevenue = [];
while ($cat = $byCategory->fetch_assoc()) {
    if ((float)$cat['revenue'] > 0 || (int)$cat['bookings_count'] > 0) {
        $catLabels[] = $cat['category_name'];
        $catRevenue[] = (float)$cat['revenue'];
    }
}

include '../includes/header.php';
?>

<?php include 'navbar.php'; ?>

<div class="dashboard-wrapper">
    <section class="dashboard">
        <div class="container">
            <div class="dashboard-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px;">
                <div>
                    <h1>Financial &amp; Booking Reports</h1>
                    <p>Analytics, performance insights and revenue tracking across EventSphere.</p>
                </div>
                <div>
                    <button type="button" class="btn btn-outline" onclick="window.print();">
                        <i class="fas fa-print"></i> Print Report
                    </button>
                </div>
            </div>

            <!-- KPI Cards -->
            <div class="stats-grid">
                <div class="stat-box">
                    <h2>Rs. <?= number_format((float)($kpi['total_revenue'] ?? 0), 2) ?></h2>
                    <p>Total Realized Revenue</p>
                </div>
                <div class="stat-box">
                    <h2><?= (int)($kpi['total_bookings'] ?? 0) ?></h2>
                    <p>Total Bookings Placed</p>
                </div>
                <div class="stat-box">
                    <h2><?= (int)($kpi['paid_bookings'] ?? 0) ?></h2>
                    <p>Paid &amp; Confirmed Orders</p>
                </div>
                <div class="stat-box">
                    <h2>Rs. <?= number_format((float)($kpi['avg_order_value'] ?? 0), 2) ?></h2>
                    <p>Average Order Value</p>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-row" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin: 30px 0;">
                <div class="chart-card" style="background:#fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                    <h3 style="margin-top:0; margin-bottom:15px; font-size:16px;"><i class="fas fa-chart-bar" style="color:var(--primary, #4f46e5);"></i> Monthly Revenue Trend</h3>
                    <div style="position:relative; height:250px;">
                        <canvas id="monthlyRevenueChart"></canvas>
                    </div>
                </div>

                <div class="chart-card" style="background:#fff; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
                    <h3 style="margin-top:0; margin-bottom:15px; font-size:16px;"><i class="fas fa-chart-pie" style="color:#10b981;"></i> Revenue by Event Category</h3>
                    <div style="position:relative; height:250px;">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Event Performance Table -->
            <h2 style="margin-top: 40px; margin-bottom: 15px;">Event Performance Breakdown</h2>
            <div class="dashboard-table-container">
                <table class="dashboard-table">
                    <thead>
                        <tr>
                            <th>Event Name</th>
                            <th>Category</th>
                            <th>Venue</th>
                            <th>Total Bookings</th>
                            <th>Event Bookings</th>
                            <th>Paid Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($byEvent && $byEvent->num_rows > 0): ?>
                            <?php while ($r = $byEvent->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= e($r['title']) ?></strong></td>
                                    <td><span class="badge badge-info"><?= e($r['category_name'] ?? 'General') ?></span></td>
                                    <td><?= e($r['venue']) ?></td>
                                    <td><?= (int)$r['bookings_count'] ?></td>
                                    <td><strong><?= (int)$r['total_guests'] ?></strong></td>
                                    <td><strong style="color:#10b981;">Rs. <?= number_format((float)$r['revenue'], 2) ?></strong></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align:center; padding:20px; color:#64748b;">No event booking records found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Monthly Revenue Chart
    const mCtx = document.getElementById('monthlyRevenueChart');
    if (mCtx) {
        new Chart(mCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthlyLabels) ?>,
                datasets: [{
                    label: 'Revenue (Rs.)',
                    data: <?= json_encode($monthlyRevenue) ?>,
                    backgroundColor: 'rgba(79, 70, 229, 0.7)',
                    borderColor: 'rgb(79, 70, 229)',
                    borderWidth: 1,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(val) { return 'Rs. ' + val.toLocaleString(); }
                        }
                    }
                }
            }
        });
    }

    // Category Doughnut Chart
    const cCtx = document.getElementById('categoryChart');
    if (cCtx) {
        new Chart(cCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(!empty($catLabels) ? $catLabels : ['General']) ?>,
                datasets: [{
                    data: <?= json_encode(!empty($catRevenue) ? $catRevenue : [0]) ?>,
                    backgroundColor: [
                        '#4f46e5', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>

