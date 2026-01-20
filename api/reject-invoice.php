<?php
/**
 * Reject Invoice API
 */

require_once __DIR__ . '/../config/config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

try {
    // Get data from JSON or POST
    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true) ?: $_POST;

    $invoiceId = filter_var($data['invoice_id'] ?? null, FILTER_VALIDATE_INT);
    $reason = trim($data['reason'] ?? '');

    if (!$invoiceId) {
        json_response(['success' => false, 'error' => 'Invalid invoice ID'], 400);
    }

    // Load invoice
    $invoice = Invoice::findById($invoiceId);

    if (!$invoice) {
        json_response(['success' => false, 'error' => 'Invoice not found'], 404);
    }

    // Check if already processed
    if ($invoice->status !== 'pending') {
        json_response([
            'success' => false,
            'error' => 'Invoice has already been ' . $invoice->status
        ], 400);
    }

    // Reject invoice
    if (!$invoice->reject($reason ?: null)) {
        json_response(['success' => false, 'error' => 'Failed to reject invoice'], 500);
    }

    // Log the action
    log_access('qr_scan', true, 'Invoice ' . $invoice->invoice_number . ' rejected: ' . ($reason ?: 'No reason provided'));

    json_response([
        'success' => true,
        'message' => 'Invoice rejected',
        'invoice_id' => $invoice->id,
        'redirect' => '../pages/invoices.php'
    ]);

} catch (Exception $e) {
    error_log('Reject invoice error: ' . $e->getMessage());
    json_response(['success' => false, 'error' => 'An error occurred. Please try again.'], 500);
}
