<?php
/**
 * Settings Page
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Settings';
$currentPage = 'settings';

$message = null;
$messageType = 'success';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid request. Please try again.';
        $messageType = 'danger';
    } else {
        $section = $_POST['section'] ?? '';

        try {
            switch ($section) {
                case 'company':
                    Database::setSetting('company_name', trim($_POST['company_name'] ?? ''));
                    Database::setSetting('company_address', trim($_POST['company_address'] ?? ''));
                    Database::setSetting('company_email', trim($_POST['company_email'] ?? ''));
                    Database::setSetting('company_phone', trim($_POST['company_phone'] ?? ''));
                    $message = 'Company settings updated successfully.';
                    break;

                case 'invoice':
                    Database::setSetting('invoice_prefix', trim($_POST['invoice_prefix'] ?? 'INV'));
                    Database::setSetting('tax_rate', max(0, (float)($_POST['tax_rate'] ?? 10)));
                    Database::setSetting('currency_symbol', trim($_POST['currency_symbol'] ?? '$'));
                    $message = 'Invoice settings updated successfully.';
                    break;

                case 'email':
                    Database::setSetting('smtp_host', trim($_POST['smtp_host'] ?? ''));
                    Database::setSetting('smtp_port', (int)($_POST['smtp_port'] ?? 587));
                    Database::setSetting('smtp_username', trim($_POST['smtp_username'] ?? ''));
                    if (!empty($_POST['smtp_password'])) {
                        Database::setSetting('smtp_password', $_POST['smtp_password']);
                    }
                    $message = 'Email settings updated successfully.';
                    break;

                case 'security':
                    Database::setSetting('max_password_attempts', max(1, (int)($_POST['max_password_attempts'] ?? 5)));
                    Database::setSetting('lockout_duration', max(60, (int)($_POST['lockout_duration'] ?? 300)));
                    Database::setSetting('require_manual_password', isset($_POST['require_manual_password']) ? '1' : '0');
                    if (!empty($_POST['new_access_password'])) {
                        if ($_POST['new_access_password'] === $_POST['confirm_password']) {
                            Database::setSetting('access_password', password_hash($_POST['new_access_password'], PASSWORD_DEFAULT));
                            $message = 'Security settings and password updated successfully.';
                        } else {
                            $message = 'Passwords do not match.';
                            $messageType = 'danger';
                        }
                    } else {
                        $message = 'Security settings updated successfully.';
                    }
                    break;

                default:
                    $message = 'Unknown settings section.';
                    $messageType = 'warning';
            }
        } catch (Exception $e) {
            $message = 'Failed to save settings. Please try again.';
            $messageType = 'danger';
            error_log('Settings update error: ' . $e->getMessage());
        }
    }
}

// Load current settings
$settings = Database::getSettings([
    'company_name', 'company_address', 'company_email', 'company_phone',
    'invoice_prefix', 'tax_rate', 'currency_symbol',
    'smtp_host', 'smtp_port', 'smtp_username',
    'max_password_attempts', 'lockout_duration', 'require_manual_password'
]);

include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Page Header -->
            <div class="mb-4">
                <h1 class="h3">
                    <i class="bi bi-gear text-primary me-2"></i>Settings
                </h1>
                <p class="text-muted">Configure application settings</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType ?> alert-dismissible fade show">
                    <?= e($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Company Settings -->
            <div class="card settings-section mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-building me-2"></i>Company Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="company">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Company Name</label>
                                <input type="text" name="company_name" class="form-control"
                                       value="<?= e($settings['company_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email</label>
                                <input type="email" name="company_email" class="form-control"
                                       value="<?= e($settings['company_email'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone</label>
                                <input type="text" name="company_phone" class="form-control"
                                       value="<?= e($settings['company_phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Address</label>
                                <input type="text" name="company_address" class="form-control"
                                       value="<?= e($settings['company_address'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Company Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Invoice Settings -->
            <div class="card settings-section mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-receipt me-2"></i>Invoice Settings</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="invoice">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Invoice Prefix</label>
                                <input type="text" name="invoice_prefix" class="form-control"
                                       value="<?= e($settings['invoice_prefix'] ?? 'INV') ?>"
                                       placeholder="INV">
                                <div class="form-text">e.g., INV, BILL, REC</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tax Rate (%)</label>
                                <input type="number" name="tax_rate" class="form-control"
                                       value="<?= e($settings['tax_rate'] ?? '10') ?>"
                                       min="0" max="100" step="0.01">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Currency Symbol</label>
                                <input type="text" name="currency_symbol" class="form-control"
                                       value="<?= e($settings['currency_symbol'] ?? '$') ?>"
                                       maxlength="5">
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Invoice Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Email Settings -->
            <div class="card settings-section mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-envelope me-2"></i>Email (SMTP) Settings</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="email">

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label">SMTP Host</label>
                                <input type="text" name="smtp_host" class="form-control"
                                       value="<?= e($settings['smtp_host'] ?? '') ?>"
                                       placeholder="smtp.gmail.com">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">SMTP Port</label>
                                <input type="number" name="smtp_port" class="form-control"
                                       value="<?= e($settings['smtp_port'] ?? '587') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">SMTP Username</label>
                                <input type="text" name="smtp_username" class="form-control"
                                       value="<?= e($settings['smtp_username'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">SMTP Password</label>
                                <input type="password" name="smtp_password" class="form-control"
                                       placeholder="Leave blank to keep current">
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Email Settings
                            </button>
                            <button type="button" class="btn btn-outline-secondary" onclick="testEmailConnection()">
                                <i class="bi bi-send me-1"></i>Test Connection
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Security Settings -->
            <div class="card settings-section mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>Security Settings</h5>
                </div>
                <div class="card-body">
                    <form method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="security">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Max Password Attempts</label>
                                <input type="number" name="max_password_attempts" class="form-control"
                                       value="<?= e($settings['max_password_attempts'] ?? '5') ?>"
                                       min="1" max="10">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Lockout Duration (seconds)</label>
                                <input type="number" name="lockout_duration" class="form-control"
                                       value="<?= e($settings['lockout_duration'] ?? '300') ?>"
                                       min="60" max="3600">
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input type="checkbox" name="require_manual_password" class="form-check-input"
                                           id="require_manual_password"
                                           <?= ($settings['require_manual_password'] ?? '0') === '1' ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="require_manual_password">
                                        Require password for manual entry
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">New Access Password</label>
                                <input type="password" name="new_access_password" class="form-control"
                                       placeholder="Leave blank to keep current">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm Password</label>
                                <input type="password" name="confirm_password" class="form-control"
                                       placeholder="Confirm new password">
                            </div>
                        </div>

                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>Save Security Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- System Info -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>System Information</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted">PHP Version:</td>
                            <td><?= phpversion() ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Application Path:</td>
                            <td><code><?= APP_ROOT ?></code></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Storage Path:</td>
                            <td>
                                <code><?= STORAGE_PATH ?></code>
                                <?php if (is_writable(STORAGE_PATH)): ?>
                                    <span class="badge bg-success ms-2">Writable</span>
                                <?php else: ?>
                                    <span class="badge bg-danger ms-2">Not Writable</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Server Time:</td>
                            <td><?= date('Y-m-d H:i:s T') ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function testEmailConnection() {
    App.showToast('Testing email connection...', 'info');

    fetch('../api/test-email.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            App.showToast('Email connection successful!', 'success');
        } else {
            App.showAlert('Email test failed: ' + (result.error || 'Unknown error'), 'danger');
        }
    })
    .catch(error => {
        App.showAlert('Failed to test connection', 'danger');
    });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
