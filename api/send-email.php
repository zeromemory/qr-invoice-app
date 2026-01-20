<?php
/**
 * Send Invoice Email API
 */

require_once __DIR__ . '/../config/config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

// Check CSRF
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    json_response(['success' => false, 'error' => 'Invalid request token'], 403);
}

try {
    $invoiceId = filter_var($_POST['invoice_id'] ?? null, FILTER_VALIDATE_INT);
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $cc = trim($_POST['cc'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$invoiceId) {
        json_response(['success' => false, 'error' => 'Invalid invoice ID'], 400);
    }

    if (!$email) {
        json_response(['success' => false, 'error' => 'Valid email address is required'], 400);
    }

    // Load invoice
    $invoice = Invoice::findById($invoiceId);

    if (!$invoice) {
        json_response(['success' => false, 'error' => 'Invoice not found'], 404);
    }

    // Check if PDF exists, generate if needed
    if (!$invoice->pdf_path || !file_exists($invoice->pdf_path)) {
        try {
            $pdfPath = PDFGenerator::generateForInvoice($invoice);
            $invoice->update(['pdf_path' => $pdfPath]);
        } catch (Exception $e) {
            error_log('PDF generation failed: ' . $e->getMessage());
            // Continue without attachment
        }
    }

    // Override email if different from customer email
    if ($email !== $invoice->customer_email) {
        $invoice->customer_email = $email;
    }

    // Send email
    $emailService = new EmailService();
    $success = $emailService->sendInvoice($invoice, $cc, null, $message);

    if ($success) {
        json_response([
            'success' => true,
            'message' => 'Invoice sent successfully to ' . $email
        ]);
    } else {
        json_response([
            'success' => false,
            'error' => $emailService->getLastError() ?? 'Failed to send email'
        ], 500);
    }

} catch (Exception $e) {
    error_log('Send email error: ' . $e->getMessage());
    json_response(['success' => false, 'error' => 'An error occurred. Please try again.'], 500);
}
