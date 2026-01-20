<?php
/**
 * Test QR Codes Page
 * Displays scannable QR codes for testing the app
 */

require_once __DIR__ . '/../config/config.php';

$pageTitle = 'Test QR Codes';
$currentPage = 'test';

// Sample test data
$testData = [
    [
        'name' => 'JSON Format - Multiple Items',
        'data' => '{"customer":"John Doe","email":"john@example.com","address":"123 Main Street, New York, NY 10001","items":[{"desc":"Web Development","qty":1,"price":500.00},{"desc":"Hosting (1 year)","qty":1,"price":120.00}],"tax_rate":10}'
    ],
    [
        'name' => 'JSON Format - Single Item',
        'data' => '{"customer":"Jane Smith","email":"jane@example.com","items":[{"desc":"Consulting Service","qty":3,"price":150.00}],"tax_rate":8}'
    ],
    [
        'name' => 'Pipe-Delimited Format',
        'data' => 'CUSTOMER|Bob Wilson|bob@example.com|ITEM|Product A|2|75.00|ITEM|Product B|1|200.00|TAX|10'
    ],
    [
        'name' => 'Simple Format (Single Item)',
        'data' => 'Alice Brown;alice@example.com;Premium Support;1;299.00;5'
    ]
];

include __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <!-- Page Header -->
            <div class="text-center mb-4">
                <h1 class="h3">
                    <i class="bi bi-qr-code text-primary me-2"></i>Test QR Codes
                </h1>
                <p class="text-muted">Scan these QR codes with your camera to test the app</p>
                <a href="scan.php" class="btn btn-primary">
                    <i class="bi bi-camera me-1"></i>Open Scanner
                </a>
            </div>

            <div class="alert alert-info">
                <i class="bi bi-info-circle me-2"></i>
                <strong>How to test:</strong>
                <ol class="mb-0 mt-2">
                    <li>Open the <a href="scan.php" target="_blank">Scanner page</a> in another tab or on your phone</li>
                    <li>Point your camera at any QR code below</li>
                    <li>The app will process the data and create an invoice</li>
                </ol>
            </div>

            <!-- QR Codes Grid -->
            <div class="row">
                <?php foreach ($testData as $index => $test): ?>
                <div class="col-md-6 col-lg-3 mb-4">
                    <div class="card h-100">
                        <div class="card-header">
                            <h6 class="mb-0"><?= htmlspecialchars($test['name']) ?></h6>
                        </div>
                        <div class="card-body text-center">
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=<?= urlencode($test['data']) ?>"
                                 alt="QR Code <?= $index + 1 ?>"
                                 class="img-fluid mb-3"
                                 style="max-width: 200px;">
                            <details>
                                <summary class="btn btn-sm btn-outline-secondary">View Data</summary>
                                <pre class="text-start mt-2 bg-light p-2 rounded small" style="white-space: pre-wrap; word-break: break-all;"><?= htmlspecialchars($test['data']) ?></pre>
                            </details>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Print Instructions -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-printer me-2"></i>Print QR Codes</h5>
                </div>
                <div class="card-body">
                    <p>You can print this page to have physical QR codes for testing:</p>
                    <button onclick="window.print()" class="btn btn-outline-primary">
                        <i class="bi bi-printer me-1"></i>Print This Page
                    </button>
                </div>
            </div>

            <!-- Custom QR Generator -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>Generate Custom QR Code</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label">Enter custom data:</label>
                                <textarea id="customData" class="form-control" rows="4" placeholder='{"customer":"Name","email":"email@example.com","items":[{"desc":"Item","qty":1,"price":100}],"tax_rate":10}'></textarea>
                            </div>
                            <button id="generateQR" class="btn btn-primary">
                                <i class="bi bi-qr-code me-1"></i>Generate QR Code
                            </button>
                        </div>
                        <div class="col-md-6 text-center">
                            <div id="customQRResult" class="mt-3">
                                <p class="text-muted">QR code will appear here</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('generateQR').addEventListener('click', function() {
    const data = document.getElementById('customData').value.trim();
    if (!data) {
        alert('Please enter some data');
        return;
    }

    const qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(data);
    document.getElementById('customQRResult').innerHTML = '<img src="' + qrUrl + '" alt="Custom QR Code" class="img-fluid">';
});
</script>

<style>
@media print {
    .btn, .alert, details, .card:last-child, nav, footer {
        display: none !important;
    }
    .card {
        break-inside: avoid;
    }
}
</style>

<?php include __DIR__ . '/../includes/footer.php'; ?>
