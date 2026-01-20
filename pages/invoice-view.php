<?php
/**
 * Single Invoice View Page
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Invoice Details';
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

// Load settings
$settings = Database::getSettings(['company_name', 'company_address', 'company_email', 'company_phone', 'currency_symbol', 'tax_rate']);
$currency = $settings['currency_symbol'] ?? '$';

// Get email logs for this invoice
$emailLogs = EmailService::getLogsForInvoice($invoiceId);

include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="invoices.php">Invoices</a></li>
                    <li class="breadcrumb-item active"><?= e($invoice->invoice_number) ?></li>
                </ol>
            </nav>
            <h1 class="h3 mb-0 mt-2">Invoice <?= e($invoice->invoice_number) ?></h1>
        </div>
        <div class="d-flex gap-2 no-print">
            <?php if ($invoice->status === 'pending'): ?>
                <a href="invoice-preview.php?id=<?= $invoice->id ?>" class="btn btn-primary">
                    <i class="bi bi-check-lg me-1"></i>Review & Accept
                </a>
            <?php endif; ?>
            <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
                <i class="bi bi-printer me-1"></i>Print
            </button>
            <?php if ($invoice->pdf_path): ?>
                <a href="../api/download.php?id=<?= $invoice->id ?>" class="btn btn-outline-primary">
                    <i class="bi bi-download me-1"></i>Download PDF
                </a>
            <?php endif; ?>
            <?php if ($invoice->customer_email && $invoice->status === 'accepted'): ?>
                <button type="button" class="btn btn-outline-success"
                        onclick="InvoiceActions.sendEmail(<?= $invoice->id ?>)">
                    <i class="bi bi-envelope me-1"></i>Send Email
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="row">
        <!-- Invoice Details -->
        <div class="col-lg-8">
            <div class="card mb-4">
                <div class="card-body invoice-preview">
                    <!-- Header -->
                    <div class="row mb-4 pb-3 border-bottom">
                        <div class="col-md-6">
                            <h3 class="mb-1"><?= e($settings['company_name'] ?? 'Company') ?></h3>
                            <p class="text-muted mb-0">
                                <?= e($settings['company_address'] ?? '') ?><br>
                                <?= e($settings['company_email'] ?? '') ?><br>
                                <?= e($settings['company_phone'] ?? '') ?>
                            </p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <h2 class="text-primary mb-3">INVOICE</h2>
                            <p class="mb-0">
                                <strong><?= e($invoice->invoice_number) ?></strong><br>
                                <span class="text-muted">Date: <?= format_date($invoice->created_at, 'F d, Y') ?></span>
                            </p>
                        </div>
                    </div>

                    <!-- Customer Info -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-2">Bill To:</h6>
                            <h5 class="mb-1"><?= e($invoice->customer_name ?: 'N/A') ?></h5>
                            <?php if ($invoice->customer_email): ?>
                                <p class="mb-1"><?= e($invoice->customer_email) ?></p>
                            <?php endif; ?>
                            <?php if ($invoice->customer_address): ?>
                                <p class="mb-0 text-muted"><?= nl2br(e($invoice->customer_address)) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Items -->
                    <div class="table-responsive">
                        <table class="table">
                            <thead class="table-light">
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
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end">Subtotal:</td>
                                    <td class="text-end"><?= $currency . number_format($invoice->subtotal, 2) ?></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end">Tax (<?= e($settings['tax_rate'] ?? '10') ?>%):</td>
                                    <td class="text-end"><?= $currency . number_format($invoice->tax, 2) ?></td>
                                </tr>
                                <tr class="table-primary">
                                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                    <td class="text-end"><strong class="fs-5"><?= $currency . number_format($invoice->total, 2) ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Notes -->
                    <?php if ($invoice->notes): ?>
                        <div class="mt-4 pt-3 border-top">
                            <h6>Notes:</h6>
                            <p class="text-muted mb-0"><?= nl2br(e($invoice->notes)) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Status Card -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Status</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center mb-3">
                        <?php
                        $statusClass = match($invoice->status) {
                            'accepted' => 'text-success',
                            'rejected' => 'text-danger',
                            default => 'text-warning'
                        };
                        $statusIcon = match($invoice->status) {
                            'accepted' => 'check-circle-fill',
                            'rejected' => 'x-circle-fill',
                            default => 'hourglass-split'
                        };
                        ?>
                        <i class="bi bi-<?= $statusIcon ?> <?= $statusClass ?> fs-3 me-3"></i>
                        <div>
                            <h5 class="mb-0"><?= ucfirst($invoice->status) ?></h5>
                            <small class="text-muted">Updated <?= time_ago($invoice->updated_at) ?></small>
                        </div>
                    </div>

                    <?php if ($invoice->status === 'rejected' && $invoice->rejection_reason): ?>
                        <div class="alert alert-danger mb-0">
                            <strong>Rejection Reason:</strong><br>
                            <?= e($invoice->rejection_reason) ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Invoice Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">Invoice Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted">Invoice #:</td>
                            <td class="text-end"><strong><?= e($invoice->invoice_number) ?></strong></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Created:</td>
                            <td class="text-end"><?= format_datetime($invoice->created_at) ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Updated:</td>
                            <td class="text-end"><?= format_datetime($invoice->updated_at) ?></td>
                        </tr>
                        <?php if ($invoice->pdf_path): ?>
                            <tr>
                                <td class="text-muted">PDF:</td>
                                <td class="text-end text-success">
                                    <i class="bi bi-check-lg"></i> Generated
                                </td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>
            </div>

            <!-- Email History -->
            <?php if (!empty($emailLogs)): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Email History</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach ($emailLogs as $log): ?>
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <small class="text-muted"><?= e($log['recipient_email']) ?></small>
                                            <div>
                                                <?php if ($log['status'] === 'sent'): ?>
                                                    <span class="badge bg-success">Sent</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Failed</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <small class="text-muted"><?= time_ago($log['created_at']) ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- QR Data (if available) -->
            <?php if ($invoice->qr_data): ?>
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Original QR Data</h5>
                        <button class="btn btn-sm btn-outline-secondary"
                                onclick="toggleQRData()" id="toggle-qr">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="card-body d-none" id="qr-data-container">
                        <pre class="bg-light p-3 rounded mb-0" style="max-height: 200px; overflow: auto;"><code><?= e($invoice->qr_data) ?></code></pre>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Danger Zone -->
            <div class="card border-danger mt-4 no-print">
                <div class="card-header bg-danger text-white">
                    <h5 class="mb-0">Danger Zone</h5>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">Permanently delete this invoice and all related data.</p>
                    <button type="button" class="btn btn-outline-danger w-100"
                            onclick="InvoiceActions.delete(<?= $invoice->id ?>)">
                        <i class="bi bi-trash me-1"></i>Delete Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Email Modal -->
<div class="modal fade" id="emailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Send Invoice via Email</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="../api/send-email.php" method="POST" data-ajax>
                <div class="modal-body">
                    <?= csrf_field() ?>
                    <input type="hidden" name="invoice_id" value="<?= $invoice->id ?>">

                    <div class="mb-3">
                        <label class="form-label">Recipient Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?= e($invoice->customer_email) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">CC (optional)</label>
                        <input type="text" name="cc" class="form-control"
                               placeholder="Separate multiple emails with commas">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Custom Message (optional)</label>
                        <textarea name="message" class="form-control" rows="3"
                                  placeholder="Add a personal message..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-send me-1"></i>Send Email
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    App.csrfToken = '<?= $_SESSION['csrf_token'] ?>';

    function toggleQRData() {
        const container = document.getElementById('qr-data-container');
        const btn = document.getElementById('toggle-qr');

        container.classList.toggle('d-none');
        btn.innerHTML = container.classList.contains('d-none')
            ? '<i class="bi bi-eye"></i>'
            : '<i class="bi bi-eye-slash"></i>';
    }
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
