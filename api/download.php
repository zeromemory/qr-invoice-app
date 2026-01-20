<?php
/**
 * Download Invoice PDF API
 */

require_once __DIR__ . '/../config/config.php';

$invoiceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$invoiceId) {
    http_response_code(400);
    die('Invalid invoice ID');
}

try {
    // Load invoice
    $invoice = Invoice::findById($invoiceId);

    if (!$invoice) {
        http_response_code(404);
        die('Invoice not found');
    }

    // Check if PDF exists
    if (!$invoice->pdf_path || !file_exists($invoice->pdf_path)) {
        // Try to generate PDF
        try {
            $pdfPath = PDFGenerator::generateForInvoice($invoice);
            $invoice->update(['pdf_path' => $pdfPath]);
        } catch (Exception $e) {
            http_response_code(500);
            die('PDF not available');
        }
    }

    $filepath = $invoice->pdf_path;
    $filename = $invoice->invoice_number . '.pdf';

    // Send file
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filepath));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');

    readfile($filepath);
    exit;

} catch (Exception $e) {
    error_log('Download error: ' . $e->getMessage());
    http_response_code(500);
    die('Download failed');
}
