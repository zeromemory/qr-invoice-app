<?php
/**
 * Save/Accept Invoice API
 * Generates PDF and marks invoice as accepted
 */

require_once __DIR__ . '/../config/config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

try {
    // Get invoice ID from JSON or POST
    $jsonInput = file_get_contents('php://input');
    $data = json_decode($jsonInput, true) ?: $_POST;

    $invoiceId = filter_var($data['invoice_id'] ?? null, FILTER_VALIDATE_INT);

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

    // Generate PDF
    try {
        $pdfPath = PDFGenerator::generateForInvoice($invoice);
    } catch (Exception $e) {
        error_log('PDF generation failed: ' . $e->getMessage());
        // Continue without PDF if generation fails
        $pdfPath = null;
    }

    // Accept invoice
    if (!$invoice->accept($pdfPath)) {
        json_response(['success' => false, 'error' => 'Failed to update invoice status'], 500);
    }

    // Log the action
    log_access('qr_scan', true, 'Invoice ' . $invoice->invoice_number . ' accepted');

    json_response([
        'success' => true,
        'message' => 'Invoice accepted successfully',
        'invoice_id' => $invoice->id,
        'pdf_path' => $pdfPath,
        'redirect' => '../pages/invoice-view.php?id=' . $invoice->id
    ]);

} catch (Exception $e) {
    error_log('Save invoice error: ' . $e->getMessage());
    json_response(['success' => false, 'error' => 'An error occurred. Please try again.'], 500);
}
