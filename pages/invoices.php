<?php
/**
 * Invoice List Page
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Invoices';
$currentPage = 'invoices';

// Pagination
$page = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Filters
$filters = [
    'status' => filter_input(INPUT_GET, 'status', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'search' => filter_input(INPUT_GET, 'search', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'date_from' => filter_input(INPUT_GET, 'date_from', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'date_to' => filter_input(INPUT_GET, 'date_to', FILTER_SANITIZE_SPECIAL_CHARS) ?: ''
];

// Get invoices
$invoices = Invoice::getAll(array_filter($filters), $perPage, $offset);
$totalCount = Invoice::count(array_filter($filters));
$totalPages = ceil($totalCount / $perPage);

// Currency symbol
$currency = Database::getSetting('currency_symbol', '$');

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">Invoices</h1>
            <p class="text-muted mb-0"><?= number_format($totalCount) ?> invoice(s) found</p>
        </div>
        <div class="d-flex gap-2">
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button"
                        data-bs-toggle="dropdown">
                    <i class="bi bi-download me-1"></i>Export
                </button>
                <ul class="dropdown-menu">
                    <li>
                        <a class="dropdown-item" href="../api/export.php?format=csv&<?= http_build_query($filters) ?>">
                            <i class="bi bi-filetype-csv me-2"></i>Export as CSV
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="../api/export.php?format=excel&<?= http_build_query($filters) ?>">
                            <i class="bi bi-file-earmark-excel me-2"></i>Export as Excel
                        </a>
                    </li>
                </ul>
            </div>
            <a href="scan.php" class="btn btn-primary">
                <i class="bi bi-qr-code-scan me-1"></i>Scan New
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card filter-section mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" name="search" class="form-control"
                           value="<?= e($filters['search']) ?>"
                           placeholder="Search invoices...">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="accepted" <?= $filters['status'] === 'accepted' ? 'selected' : '' ?>>Accepted</option>
                        <option value="rejected" <?= $filters['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">From Date</label>
                    <input type="date" name="date_from" class="form-control"
                           value="<?= e($filters['date_from']) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">To Date</label>
                    <input type="date" name="date_to" class="form-control"
                           value="<?= e($filters['date_to']) ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search me-1"></i>Filter
                    </button>
                    <a href="invoices.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-lg me-1"></i>Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Invoices Table -->
    <div class="card">
        <div class="card-body p-0">
            <?php if (empty($invoices)): ?>
                <div class="empty-state py-5">
                    <i class="bi bi-inbox"></i>
                    <h5>No invoices found</h5>
                    <p class="text-muted">
                        <?php if (array_filter($filters)): ?>
                            Try adjusting your filters
                        <?php else: ?>
                            Get started by scanning your first QR code
                        <?php endif; ?>
                    </p>
                    <a href="scan.php" class="btn btn-primary">
                        <i class="bi bi-qr-code-scan me-1"></i>Scan QR Code
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer</th>
                                <th>Date</th>
                                <th class="text-end">Total</th>
                                <th class="text-center">Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $invoice): ?>
                                <tr class="invoice-row" onclick="window.location='invoice-view.php?id=<?= $invoice->id ?>'">
                                    <td>
                                        <strong><?= e($invoice->invoice_number) ?></strong>
                                    </td>
                                    <td>
                                        <div>
                                            <?= e($invoice->customer_name ?: 'N/A') ?>
                                        </div>
                                        <?php if ($invoice->customer_email): ?>
                                            <small class="text-muted"><?= e($invoice->customer_email) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?= format_date($invoice->created_at, 'M d, Y') ?></div>
                                        <small class="text-muted"><?= format_date($invoice->created_at, 'H:i') ?></small>
                                    </td>
                                    <td class="text-end">
                                        <strong><?= $currency . number_format($invoice->total, 2) ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <?= status_badge($invoice->status) ?>
                                    </td>
                                    <td class="text-end" onclick="event.stopPropagation()">
                                        <div class="btn-group btn-group-sm">
                                            <a href="invoice-view.php?id=<?= $invoice->id ?>"
                                               class="btn btn-outline-primary" title="View">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <?php if ($invoice->status === 'pending'): ?>
                                                <a href="invoice-preview.php?id=<?= $invoice->id ?>"
                                                   class="btn btn-outline-success" title="Review">
                                                    <i class="bi bi-check-lg"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($invoice->pdf_path): ?>
                                                <a href="../api/download.php?id=<?= $invoice->id ?>"
                                                   class="btn btn-outline-secondary" title="Download PDF">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="card-footer">
                        <?= pagination($page, $totalPages, 'invoices.php?' . build_query($filters, ['page'])) ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
