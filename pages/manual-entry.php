<?php
/**
 * Manual Entry / Password Entry Page
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Manual Entry';
$currentPage = 'manual';

$error = null;
$showForm = false;

// Check if password authentication is required
$requirePassword = Database::getSetting('require_manual_password', '0') === '1';

if ($requirePassword) {
    // Check rate limiting
    $clientIp = get_client_ip();
    if (!check_rate_limit($clientIp)) {
        $error = 'Too many failed attempts. Please try again later.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['access_password'])) {
        // Verify CSRF
        if (!verify_csrf($_POST['csrf_token'] ?? '')) {
            $error = 'Invalid request. Please try again.';
        } else {
            // Verify password
            if (verify_access_password($_POST['access_password'])) {
                log_access('password', true);
                $_SESSION['manual_entry_authorized'] = true;
                $showForm = true;
            } else {
                log_access('password', false);
                $error = 'Invalid password. Please try again.';
            }
        }
    } elseif (isset($_SESSION['manual_entry_authorized']) && $_SESSION['manual_entry_authorized']) {
        $showForm = true;
    }
} else {
    $showForm = true;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Page Header -->
            <div class="text-center mb-4">
                <h1 class="h3">
                    <i class="bi bi-pencil-square text-primary me-2"></i>Manual Invoice Entry
                </h1>
                <p class="text-muted">Create an invoice by entering details manually</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= e($error) ?></div>
            <?php endif; ?>

            <?php if ($requirePassword && !$showForm): ?>
                <!-- Password Entry Form -->
                <div class="card">
                    <div class="card-body password-entry text-center py-5">
                        <i class="bi bi-lock lock-icon"></i>
                        <h4 class="mb-4">Authentication Required</h4>
                        <p class="text-muted mb-4">Please enter the access password to continue.</p>
                        <form method="POST" action="">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <input type="password" name="access_password" class="form-control form-control-lg text-center"
                                       placeholder="Enter Password" required autofocus>
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-unlock me-2"></i>Unlock
                            </button>
                        </form>
                        <hr class="my-4">
                        <p class="text-muted mb-0">
                            <a href="scan.php" class="text-decoration-none">
                                <i class="bi bi-qr-code-scan me-1"></i>Use QR Code Scanner Instead
                            </a>
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <!-- Invoice Entry Form -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-person me-2"></i>Customer Information</h5>
                    </div>
                    <div class="card-body">
                        <form id="invoice-form" action="../api/process-scan.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="manual_entry" value="1">

                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label for="customer_name" class="form-label">Customer Name *</label>
                                    <input type="text" name="customer_name" id="customer_name"
                                           class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="customer_email" class="form-label">Email Address</label>
                                    <input type="email" name="customer_email" id="customer_email"
                                           class="form-control">
                                </div>
                                <div class="col-12">
                                    <label for="customer_address" class="form-label">Address</label>
                                    <textarea name="customer_address" id="customer_address"
                                              class="form-control" rows="2"></textarea>
                                </div>
                            </div>

                            <hr>

                            <h5 class="mb-3"><i class="bi bi-list-ul me-2"></i>Invoice Items</h5>

                            <div id="items-container">
                                <!-- Item Row Template -->
                                <div class="item-row mb-3">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-md-1">
                                            <label class="form-label">#</label>
                                            <span class="form-control-plaintext item-number">1</span>
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Description *</label>
                                            <input type="text" name="items[0][description]"
                                                   class="form-control item-desc" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Qty *</label>
                                            <input type="number" name="items[0][quantity]"
                                                   class="form-control item-qty" value="1" min="1" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Unit Price *</label>
                                            <input type="number" name="items[0][unit_price]"
                                                   class="form-control item-price" step="0.01" min="0" required>
                                        </div>
                                        <div class="col-md-2">
                                            <label class="form-label">Total</label>
                                            <div class="form-control-plaintext item-total">$0.00</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" id="add-item" class="btn btn-outline-primary btn-sm mb-4">
                                <i class="bi bi-plus-lg me-1"></i>Add Item
                            </button>

                            <hr>

                            <!-- Totals -->
                            <div class="row justify-content-end">
                                <div class="col-md-4">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Subtotal:</span>
                                        <strong id="subtotal">$0.00</strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Tax (<span id="tax-rate-display"><?= e(Database::getSetting('tax_rate', '10')) ?></span>%):</span>
                                        <strong id="tax">$0.00</strong>
                                    </div>
                                    <hr>
                                    <div class="d-flex justify-content-between">
                                        <span class="h5">Total:</span>
                                        <strong class="h5 text-primary" id="total">$0.00</strong>
                                    </div>
                                </div>
                            </div>

                            <hr>

                            <!-- Notes -->
                            <div class="mb-4">
                                <label for="notes" class="form-label">Notes (Optional)</label>
                                <textarea name="notes" id="notes" class="form-control" rows="2"
                                          placeholder="Any additional notes for this invoice..."></textarea>
                            </div>

                            <!-- Submit -->
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="<?= APP_URL ?>" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-lg me-1"></i>Cancel
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-eye me-1"></i>Preview Invoice
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Item Row Template -->
<template id="item-template">
    <div class="item-row mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-md-1">
                <span class="form-control-plaintext item-number">1</span>
            </div>
            <div class="col-md-5">
                <input type="text" name="items[0][description]"
                       class="form-control item-desc" required placeholder="Description">
            </div>
            <div class="col-md-2">
                <input type="number" name="items[0][quantity]"
                       class="form-control item-qty" value="1" min="1" required>
            </div>
            <div class="col-md-2">
                <input type="number" name="items[0][unit_price]"
                       class="form-control item-price" step="0.01" min="0" required>
            </div>
            <div class="col-md-1">
                <div class="form-control-plaintext item-total">$0.00</div>
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-outline-danger btn-sm remove-item">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Store tax rate
    const taxRate = <?= (float)Database::getSetting('tax_rate', 10) ?>;
    document.getElementById('tax-rate')?.value && (document.getElementById('tax-rate').value = taxRate);

    // Handle form submission
    document.getElementById('invoice-form')?.addEventListener('submit', async function(e) {
        e.preventDefault();

        const form = this;
        const submitBtn = form.querySelector('[type="submit"]');
        const originalText = submitBtn.innerHTML;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading-spinner me-2"></span>Processing...';

        try {
            const formData = new FormData(form);
            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (result.success) {
                if (result.redirect) {
                    window.location.href = result.redirect;
                } else if (result.invoice_id) {
                    window.location.href = 'invoice-preview.php?id=' + result.invoice_id;
                }
            } else {
                App.showAlert(result.error || 'Failed to create invoice', 'danger');
            }
        } catch (error) {
            App.showAlert('Network error. Please try again.', 'danger');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
