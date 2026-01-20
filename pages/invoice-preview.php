<?php
/**
 * Invoice Preview Page
 * Shows invoice details before accepting or rejecting
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Invoice Preview';
$currentPage = 'invoices';

// Get invoice ID
$invoiceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$invoiceId) {
    set_flash('error', 'Invalid invoice ID.');
    redirect(APP_URL . '/pages/invoices.php');
}

// Load invoice
$invoice = Invoice::findById($invoiceId);

if (!$invoice) {
    set_flash('error', 'Invoice not found.');
    redirect(APP_URL . '/pages/invoices.php');
}

// Load company settings
$settings = Database::getSettings(['company_name', 'company_address', 'company_email', 'company_phone', 'currency_symbol', 'tax_rate']);
$currency = $settings['currency_symbol'] ?? '$';

include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Page Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0">Invoice Preview</h1>
                    <p class="text-muted mb-0">Review invoice details before accepting or rejecting</p>
                </div>
                <div>
                    <?= status_badge($invoice->status) ?>
                </div>
            </div>

            <!-- Invoice Preview Card -->
            <div class="card mb-4">
                <div class="card-body invoice-preview">
                    <!-- Header -->
                    <div class="row company-header mb-4">
                        <div class="col-md-6">
                            <h2 class="mb-1"><?= e($settings['company_name'] ?? 'Company Name') ?></h2>
                            <?php if (!empty($settings['company_address'])): ?>
                                <p class="text-muted mb-1"><?= e($settings['company_address']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($settings['company_email'])): ?>
                                <p class="text-muted mb-1"><?= e($settings['company_email']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($settings['company_phone'])): ?>
                                <p class="text-muted mb-0"><?= e($settings['company_phone']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <h1 class="invoice-title mb-3">INVOICE</h1>
                            <p class="mb-1"><strong>Invoice #:</strong> <?= e($invoice->invoice_number) ?></p>
                            <p class="mb-1"><strong>Date:</strong> <?= format_date($invoice->created_at, 'F d, Y') ?></p>
                            <p class="mb-0"><strong>Status:</strong> <?= ucfirst($invoice->status) ?></p>
                        </div>
                    </div>

                    <!-- Bill To -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5 class="text-muted mb-2">Bill To:</h5>
                            <?php if ($invoice->customer_name): ?>
                                <h5 class="mb-1"><?= e($invoice->customer_name) ?></h5>
                            <?php endif; ?>
                            <?php if ($invoice->customer_email): ?>
                                <p class="mb-1"><?= e($invoice->customer_email) ?></p>
                            <?php endif; ?>
                            <?php if ($invoice->customer_address): ?>
                                <p class="mb-0"><?= nl2br(e($invoice->customer_address)) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Items Table -->
                    <div class="table-responsive invoice-items">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Description</th>
                                    <th class="text-center" style="width: 100px;">Qty</th>
                                    <th class="text-end" style="width: 120px;">Unit Price</th>
                                    <th class="text-end" style="width: 120px;">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoice->items as $item): ?>
                                    <tr>
                                        <td><?= e($item['description']) ?></td>
                                        <td class="text-center"><?= (int)$item['quantity'] ?></td>
                                        <td class="text-end"><?= $currency . number_format($item['unit_price'], 2) ?></td>
                                        <td class="text-end"><?= $currency . number_format($item['total'], 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Totals -->
                    <div class="row justify-content-end">
                        <div class="col-md-4">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="text-end">Subtotal:</td>
                                    <td class="text-end"><?= $currency . number_format($invoice->subtotal, 2) ?></td>
                                </tr>
                                <tr>
                                    <td class="text-end">Tax (<?= e($settings['tax_rate'] ?? '10') ?>%):</td>
                                    <td class="text-end"><?= $currency . number_format($invoice->tax, 2) ?></td>
                                </tr>
                                <tr class="border-top">
                                    <td class="text-end"><strong>Total:</strong></td>
                                    <td class="text-end invoice-total">
                                        <?= $currency . number_format($invoice->total, 2) ?>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Notes -->
                    <?php if ($invoice->notes): ?>
                        <div class="mt-4 pt-4 border-top">
                            <h6>Notes:</h6>
                            <p class="text-muted mb-0"><?= nl2br(e($invoice->notes)) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Action Buttons -->
            <?php if ($invoice->status === 'pending'): ?>
                <div class="card">
                    <div class="card-body">
                        <h5 class="mb-3">Actions</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <button type="button" class="btn btn-success btn-lg w-100"
                                        onclick="InvoiceActions.accept(<?= $invoice->id ?>)">
                                    <i class="bi bi-check-lg me-2"></i>Accept Invoice
                                </button>
                                <small class="text-muted d-block mt-1">
                                    Accept and generate PDF. Invoice will be saved.
                                </small>
                            </div>
                            <div class="col-md-6">
                                <button type="button" class="btn btn-danger btn-lg w-100"
                                        onclick="InvoiceActions.reject(<?= $invoice->id ?>)">
                                    <i class="bi bi-x-lg me-2"></i>Reject Invoice
                                </button>
                                <small class="text-muted d-block mt-1">
                                    Reject invoice. You can optionally provide a reason.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-1">Invoice <?= ucfirst($invoice->status) ?></h5>
                                <?php if ($invoice->status === 'rejected' && $invoice->rejection_reason): ?>
                                    <p class="text-muted mb-0">Reason: <?= e($invoice->rejection_reason) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="action-buttons">
                                <?php if ($invoice->pdf_path && file_exists($invoice->pdf_path)): ?>
                                    <a href="../api/download.php?id=<?= $invoice->id ?>" class="btn btn-outline-primary">
                                        <i class="bi bi-download me-1"></i>Download PDF
                                    </a>
                                <?php endif; ?>
                                <a href="invoice-view.php?id=<?= $invoice->id ?>" class="btn btn-primary">
                                    <i class="bi bi-eye me-1"></i>View Full Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Back Link -->
            <div class="mt-4 text-center">
                <a href="invoices.php" class="btn btn-link text-muted">
                    <i class="bi bi-arrow-left me-1"></i>Back to Invoices
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    // Set CSRF token for AJAX requests
    App.csrfToken = '<?= $_SESSION['csrf_token'] ?>';
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
