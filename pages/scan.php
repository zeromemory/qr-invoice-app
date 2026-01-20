<?php
/**
 * QR Code Scanning Page
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Scan QR Code';
$currentPage = 'scan';
$extraScripts = ['scanner.js'];

include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- Page Header -->
            <div class="text-center mb-4">
                <h1 class="h3">
                    <i class="bi bi-qr-code-scan text-primary me-2"></i>Scan QR Code
                </h1>
                <p class="text-muted">Position the QR code within the frame to scan</p>
            </div>

            <!-- Scanner Status -->
            <div id="scanner-status" class="mb-3"></div>

            <!-- Scanner Container -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="scanner-container">
                        <div id="qr-reader"></div>
                    </div>
                </div>
            </div>

            <!-- Manual Input Option -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-keyboard me-2"></i>Can't scan? Enter QR data manually
                    </h5>
                </div>
                <div class="card-body">
                    <form id="manual-qr-form" action="../api/process-scan.php" method="POST" data-ajax>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label for="qr_data" class="form-label">QR Code Data</label>
                            <textarea name="qr_data" id="qr_data" class="form-control" rows="4"
                                      placeholder="Paste or type the QR code data here..."></textarea>
                            <div class="form-text">
                                Supported formats: JSON, pipe-delimited (|), or semicolon-delimited (;)
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-arrow-right me-1"></i>Process Data
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sample QR Codes for Testing -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="bi bi-info-circle me-2"></i>Sample QR Data Formats (for testing)
                    </h5>
                </div>
                <div class="card-body">
                    <div class="accordion" id="sampleFormats">
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#jsonFormat">
                                    JSON Format
                                </button>
                            </h2>
                            <div id="jsonFormat" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <pre class="bg-light p-3 rounded"><code>{
  "customer": "John Doe",
  "email": "john@example.com",
  "items": [
    {"desc": "Product A", "qty": 2, "price": 50.00},
    {"desc": "Service B", "qty": 1, "price": 100.00}
  ],
  "tax_rate": 10
}</code></pre>
                                    <button class="btn btn-sm btn-outline-primary copy-sample"
                                            data-sample='{"customer":"John Doe","email":"john@example.com","items":[{"desc":"Product A","qty":2,"price":50},{"desc":"Service B","qty":1,"price":100}],"tax_rate":10}'>
                                        <i class="bi bi-clipboard me-1"></i>Copy to Input
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#pipeFormat">
                                    Pipe-Delimited Format
                                </button>
                            </h2>
                            <div id="pipeFormat" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <pre class="bg-light p-3 rounded"><code>CUSTOMER|John Doe|john@example.com|ITEM|Product A|2|50.00|ITEM|Service B|1|100.00|TAX|10</code></pre>
                                    <button class="btn btn-sm btn-outline-primary copy-sample"
                                            data-sample="CUSTOMER|John Doe|john@example.com|ITEM|Product A|2|50.00|ITEM|Service B|1|100.00|TAX|10">
                                        <i class="bi bi-clipboard me-1"></i>Copy to Input
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button"
                                        data-bs-toggle="collapse" data-bs-target="#simpleFormat">
                                    Simple Format (Single Item)
                                </button>
                            </h2>
                            <div id="simpleFormat" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <pre class="bg-light p-3 rounded"><code>John Doe;john@example.com;Product A;2;50.00;10</code></pre>
                                    <button class="btn btn-sm btn-outline-primary copy-sample"
                                            data-sample="John Doe;john@example.com;Product A;2;50.00;10">
                                        <i class="bi bi-clipboard me-1"></i>Copy to Input
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Alternative Options -->
            <div class="text-center mt-4">
                <p class="text-muted mb-2">Other options:</p>
                <a href="manual-entry.php" class="btn btn-outline-secondary">
                    <i class="bi bi-pencil-square me-1"></i>Manual Invoice Entry
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize QR Scanner
    const scanner = new QRScanner({
        elementId: 'qr-reader',
        processUrl: '../api/process-scan.php',
        csrfToken: '<?= $_SESSION['csrf_token'] ?>',
        onScanSuccess: function(result) {
            if (result.redirect) {
                window.location.href = result.redirect;
            } else if (result.invoice_id) {
                window.location.href = 'invoice-preview.php?id=' + result.invoice_id;
            }
        },
        onScanError: function(error) {
            App.showAlert(error, 'danger');
        }
    });

    // Copy sample to input
    document.querySelectorAll('.copy-sample').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('qr_data').value = this.dataset.sample;
            App.showToast('Sample copied to input!', 'success');
        });
    });

    // Handle manual form submission
    document.getElementById('manual-qr-form').addEventListener('submit', async function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        const submitBtn = this.querySelector('[type="submit"]');
        const originalText = submitBtn.innerHTML;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="loading-spinner me-2"></span>Processing...';

        try {
            const response = await fetch(this.action, {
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
                App.showAlert(result.error || 'Failed to process QR data', 'danger');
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
