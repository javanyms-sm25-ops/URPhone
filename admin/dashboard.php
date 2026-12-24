<?php
require_once '../includes/app.php';
require_once '../includes/auth.php';

require_admin();

$pageTitle = 'Admin Dashboard Charts | URPhone';
$bodyClass = 'catalog-body';
$basePath = '../';
$navLinks = [
    ['href' => '../index.php', 'label' => 'Home'],
    ['href' => 'products.php', 'label' => 'Products'],
    ['href' => 'dashboard.php', 'label' => 'Dashboard'],
];

// Fetch data for charts
try {
    // 1. Orders by Status (Pie Chart)
    $orderStatusQuery = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM orders 
        GROUP BY status
    ");
    $orderStatusData = $orderStatusQuery->fetchAll();

    // 2. Top Selling Products (Bar Chart) - Top 8 products
    $topProductsQuery = $pdo->query("
        SELECT p.title, SUM(oi.quantity) as total_sold
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        GROUP BY oi.product_id
        ORDER BY total_sold DESC
        LIMIT 8
    ");
    $topProductsData = $topProductsQuery->fetchAll();

    // 3. Sales Over Time (Line Chart) - Last 30 days
    $salesOverTimeQuery = $pdo->query("
        SELECT DATE(created_at) as date, SUM(total_amount) as total_sales
        FROM orders
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $salesOverTimeData = $salesOverTimeQuery->fetchAll();

    // 4. Product Stock Overview (Bar Chart) - Top 8 products
    $stockOverviewQuery = $pdo->query("
        SELECT title, stock
        FROM products
        WHERE stock > 0
        ORDER BY stock DESC
        LIMIT 8
    ");
    $stockOverviewData = $stockOverviewQuery->fetchAll();

    // 5. Monthly Revenue (Column Chart) - Last 12 months
    $monthlyRevenueQuery = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            DATE_FORMAT(created_at, '%b %Y') as month_label,
            SUM(total_amount) as revenue
        FROM orders
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month ASC
    ");
    $monthlyRevenueData = $monthlyRevenueQuery->fetchAll();

} catch (Exception $e) {
    $orderStatusData = [];
    $topProductsData = [];
    $salesOverTimeData = [];
    $stockOverviewData = [];
    $monthlyRevenueData = [];
}

include '../includes/header.php';
?>

<main class="page-shell container">
    <section class="panel-card" style="margin-bottom: 30px;">
        <p class="eyebrow">Analytics</p>
        <h1 class="page-title">Dashboard Charts</h1>
        <p>View your sales and product analytics with interactive charts</p>
    </section>

    <!-- Charts Container -->
    <div class="charts-grid">
        <!-- 1. Orders by Status - Pie Chart -->
        <div class="chart-card">
            <h2>Orders by Status</h2>
            <canvas id="orderStatusChart"></canvas>
        </div>

        <!-- 2. Top Selling Products - Bar Chart -->
        <div class="chart-card">
            <h2>Top Selling Products</h2>
            <canvas id="topProductsChart"></canvas>
        </div>

        <!-- 3. Sales Over Time - Line Chart -->
        <div class="chart-card" style="grid-column: 1 / -1;">
            <h2>Sales Over Last 30 Days</h2>
            <canvas id="salesOverTimeChart"></canvas>
        </div>

        <!-- 4. Product Stock Overview - Bar Chart -->
        <div class="chart-card">
            <h2>Product Stock Overview</h2>
            <canvas id="stockOverviewChart"></canvas>
        </div>

        <!-- 5. Monthly Revenue - Column Chart -->
        <div class="chart-card">
            <h2>Monthly Revenue</h2>
            <canvas id="monthlyRevenueChart"></canvas>
        </div>
    </div>
</main>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    $(document).ready(function() {
        // 1. Orders by Status - Pie Chart
        var orderStatusCtx = $('#orderStatusChart')[0].getContext('2d');
        new Chart(orderStatusCtx, {
            type: 'pie',
            data: {
                labels: [<?php echo implode(',', array_map(fn($item) => "'" . $item['status'] . "'", $orderStatusData)); ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_map(fn($item) => $item['count'], $orderStatusData)); ?>],
                    backgroundColor: [
                        '#5c73ff',
                        '#ff6b6b',
                        '#51cf66',
                        '#ffd43b',
                        '#a78bfa'
                    ],
                    borderColor: '#ffffff',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });

        // 2. Top Selling Products - Bar Chart
        var topProductsCtx = $('#topProductsChart')[0].getContext('2d');
        new Chart(topProductsCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(fn($item) => "'" . $item['title'] . "'", $topProductsData)); ?>],
                datasets: [{
                    label: 'Units Sold',
                    data: [<?php echo implode(',', array_map(fn($item) => $item['total_sold'], $topProductsData)); ?>],
                    backgroundColor: 'black',
                    borderRadius: 8,
                    hoverBackgroundColor: 'black'
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'x',
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            maxRotation: 0,
                            minRotation: 0
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                layout: {
                    padding: {
                        bottom: 50
                    }
                }
            }
        });

        // 3. Sales Over Time - Line Chart
        var salesOverTimeCtx = $('#salesOverTimeChart')[0].getContext('2d');
        new Chart(salesOverTimeCtx, {
            type: 'line',
            data: {
                labels: [<?php echo implode(',', array_map(fn($item) => "'" . $item['date'] . "'", $salesOverTimeData)); ?>],
                datasets: [{
                    label: 'Total Sales',
                    data: [<?php echo implode(',', array_map(fn($item) => $item['total_sales'], $salesOverTimeData)); ?>],
                    borderColor: '#5c73ff',
                    backgroundColor: 'rgba(92, 115, 255, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#5c73ff',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'RM ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });

        // 4. Product Stock Overview - Bar Chart
        var stockOverviewCtx = $('#stockOverviewChart')[0].getContext('2d');
        new Chart(stockOverviewCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(fn($item) => "'" . $item['title'] . "'", $stockOverviewData)); ?>],
                datasets: [{
                    label: 'Stock Quantity',
                    data: [<?php echo implode(',', array_map(fn($item) => $item['stock'], $stockOverviewData)); ?>],
                    backgroundColor: 'orange',
                    borderRadius: 8,
                    hoverBackgroundColor: 'orange'
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'x',
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            maxRotation: 0,
                            minRotation: 0
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                layout: {
                    padding: {
                        bottom: 50
                    }
                }
            }
        });

        // 5. Monthly Revenue - Column Chart (Vertical)
        var monthlyRevenueCtx = $('#monthlyRevenueChart')[0].getContext('2d');
        new Chart(monthlyRevenueCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo implode(',', array_map(fn($item) => "'" . $item['month_label'] . "'", $monthlyRevenueData)); ?>],
                datasets: [{
                    label: 'Revenue (RM)',
                    data: [<?php echo implode(',', array_map(fn($item) => $item['revenue'], $monthlyRevenueData)); ?>],
                    backgroundColor: '#4fd44a',
                    borderRadius: 8,
                    hoverBackgroundColor: '#4fd44a',
                    borderColor: '#4fd44a',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                indexAxis: 'x',
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'RM ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    });
</script>

<?php include '../includes/footer.php'; ?>
