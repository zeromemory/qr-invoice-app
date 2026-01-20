<?php
/**
 * Dashboard - Main Entry Point
 */

require_once __DIR__ . '/config/config.php';

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
$extraScripts = ['dashboard.js'];

// Get statistics
$stats = Invoice::getStatistics();
$chartData = Invoice::getChartData(30);

// Get recent invoices
$recentInvoices = Invoice::getAll([], 10, 0);

include 'includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Dashboard</h1>
            <p class="text-muted mb-0">Welcome to QR Invoice Management System</p>
        </div>
        <a href="pages/scan.php" class="btn btn-primary btn-lg">
            <i class="bi bi-qr-code-scan me-2"></i>Scan QR Code
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card stat-primary h-100">
                <div class="card-body">
                    <p class="stat-value" data-count="<?= $stats['total'] ?>">0</p>
                    <p class="stat-label">Total Invoices</p>
                    <i class="bi bi-receipt stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card stat-warning h-100">
                <div class="card-body">
                    <p class="stat-value" data-count="<?= $stats['pending'] ?>">0</p>
                    <p class="stat-label">Pending</p>
                    <i class="bi bi-hourglass-split stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card stat-success h-100">
                <div class="card-body">
                    <p class="stat-value" data-count="<?= $stats['accepted'] ?>">0</p>
                    <p class="stat-label">Accepted</p>
                    <i class="bi bi-check-circle stat-icon"></i>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card stat-danger h-100">
                <div class="card-body">
                    <p class="stat-value" data-count="<?= $stats['rejected'] ?>">0</p>
                    <p class="stat-label">Rejected</p>
                    <i class="bi bi-x-circle stat-icon"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Card -->
    <div class="row g-4 mb-4">
        <div class="col-md-6 col-lg-4">
            <div class="card bg-primary text-white h-100">
                <div class="card-body">
                    <h6 class="text-white-50">Total Revenue (Accepted)</h6>
                    <h2 class="stat-value" data-count="<?= $stats['total_revenue'] ?>" data-currency="true">$0.00</h2>
                    <small class="text-white-50">
                        <i class="bi bi-calendar3 me-1"></i>
                        <?= $stats['this_month_count'] ?> invoices this month
                    </small>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-lg-8">
            <div class="card h-100">
                <div class="card-body">
                    <h6 class="card-title">Quick Actions</h6>
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <a href="pages/scan.php" class="quick-action d-block text-decoration-none text-dark">
                                <i class="bi bi-qr-code-scan text-primary"></i>
                                <span>Scan QR</span>
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="pages/manual-entry.php" class="quick-action d-block text-decoration-none text-dark">
                                <i class="bi bi-keyboard text-primary"></i>
                                <span>Manual Entry</span>
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="pages/invoices.php" class="quick-action d-block text-decoration-none text-dark">
                                <i class="bi bi-list-ul text-primary"></i>
                                <span>View All</span>
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="pages/invoices.php?status=pending" class="quick-action d-block text-decoration-none text-dark">
                                <i class="bi bi-hourglass text-primary"></i>
                                <span>Pending</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <!-- Invoice Trend Chart -->
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Invoice Trends (Last 30 Days)</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="invoiceTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Status Distribution -->
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Status Distribution</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="statusPieChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Revenue Chart & Recent Activity -->
    <div class="row g-4">
        <!-- Monthly Revenue -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <h5 class="mb-0">Monthly Revenue</h5>
                </div>
                <div class="card-body">
                    <div class="chart-container">
                        <canvas id="revenueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Activity</h5>
                    <a href="pages/invoices.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentInvoices)): ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p>No invoices yet</p>
                            <a href="pages/scan.php" class="btn btn-primary btn-sm">
                                <i class="bi bi-qr-code-scan me-1"></i>Scan First QR Code
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="activity-list">
                            <?php foreach ($recentInvoices as $invoice): ?>
                                <div class="activity-item">
                                    <div class="activity-icon <?= $invoice->status ?>">
                                        <?php
                                        $icon = match($invoice->status) {
                                            'accepted' => 'check-lg',
                                            'rejected' => 'x-lg',
                                            default => 'hourglass'
                                        };
                                        ?>
                                        <i class="bi bi-<?= $icon ?>"></i>
                                    </div>
                                    <div class="activity-details">
                                        <h6 class="mb-0">
                                            <a href="pages/invoice-view.php?id=<?= $invoice->id ?>" class="text-decoration-none">
                                                <?= e($invoice->invoice_number) ?>
                                            </a>
                                        </h6>
                                        <small>
                                            <?= e($invoice->customer_name ?: 'No name') ?> -
                                            <?= format_currency($invoice->total) ?>
                                        </small>
                                    </div>
                                    <div class="activity-time">
                                        <small class="text-muted"><?= time_ago($invoice->created_at) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Initialize dashboard charts with data from PHP
    document.addEventListener('DOMContentLoaded', function() {
        const chartData = <?= json_encode([
            'daily' => $chartData['daily'],
            'monthly_revenue' => $chartData['monthly_revenue'],
            'stats' => $stats
        ]) ?>;

        if (typeof DashboardCharts !== 'undefined') {
            new DashboardCharts(chartData);
        }
    });
</script>

<?php include 'includes/footer.php'; ?>
