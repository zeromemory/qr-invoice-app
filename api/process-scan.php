<?php
/**
 * Process QR Scan API
 * Handles QR data processing and invoice creation
 */

require_once __DIR__ . '/../config/config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

// Check CSRF for form submissions
if (!is_ajax()) {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        json_response(['success' => false, 'error' => 'Invalid request token'], 403);
    }
}

try {
    $invoiceData = [];

    // Check if this is a manual entry or QR scan
    if (!empty($_POST['manual_entry'])) {
        // Manual entry
        $invoiceData = [
            'customer_name' => trim($_POST['customer_name'] ?? ''),
            'customer_email' => trim($_POST['customer_email'] ?? ''),
            'customer_address' => trim($_POST['customer_address'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''),
            'items' => [],
            'qr_data' => null
        ];

        // Validate customer name
        if (empty($invoiceData['customer_name'])) {
            json_response(['success' => false, 'error' => 'Customer name is required'], 400);
        }

        // Process items
        $items = $_POST['items'] ?? [];
        if (empty($items)) {
            json_response(['success' => false, 'error' => 'At least one item is required'], 400);
        }

        foreach ($items as $item) {
            if (empty($item['description'])) {
                continue;
            }

            $invoiceData['items'][] = [
                'description' => trim($item['description']),
                'quantity' => max(1, (int)($item['quantity'] ?? 1)),
                'unit_price' => max(0, (float)($item['unit_price'] ?? 0))
            ];
        }

        if (empty($invoiceData['items'])) {
            json_response(['success' => false, 'error' => 'At least one valid item is required'], 400);
        }
    } else {
        // QR scan data processing
        $qrData = null;

        // Check for JSON body (AJAX)
        $jsonInput = file_get_contents('php://input');
        $jsonData = json_decode($jsonInput, true);

        if ($jsonData && isset($jsonData['qr_data'])) {
            $qrData = $jsonData['qr_data'];
        } elseif (isset($_POST['qr_data'])) {
            $qrData = $_POST['qr_data'];
        }

        if (empty($qrData)) {
            json_response(['success' => false, 'error' => 'No QR data provided'], 400);
        }

        // Process QR data
        $processor = new QRProcessor($qrData);
        $invoiceData = $processor->process();

        if (!$invoiceData) {
            json_response(['success' => false, 'error' => $processor->getError() ?? 'Failed to parse QR data'], 400);
        }

        // Validate parsed data
        $validationErrors = $processor->validate();
        if (!empty($validationErrors)) {
            json_response(['success' => false, 'error' => implode(', ', $validationErrors)], 400);
        }

        // Log successful QR scan
        log_access('qr_scan', true, 'Data parsed successfully');
    }

    // Create invoice
    $invoice = Invoice::create($invoiceData);

    if (!$invoice) {
        json_response(['success' => false, 'error' => 'Failed to create invoice'], 500);
    }

    // Return success response
    json_response([
        'success' => true,
        'message' => 'Invoice created successfully',
        'invoice_id' => $invoice->id,
        'invoice_number' => $invoice->invoice_number,
        'redirect' => '../pages/invoice-preview.php?id=' . $invoice->id
    ]);

} catch (Exception $e) {
    error_log('Process scan error: ' . $e->getMessage());
    json_response(['success' => false, 'error' => 'An error occurred while processing. Please try again.'], 500);
}
