<?php
/**
 * PDF Invoice Generator
 * Uses TCPDF library to generate professional invoices
 */

require_once APP_ROOT . '/vendor/autoload.php';

class PDFGenerator
{
    private Invoice $invoice;
    private TCPDF $pdf;
    private array $settings;

    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
        $this->loadSettings();
        $this->initPDF();
    }

    /**
     * Load company settings from database
     */
    private function loadSettings(): void
    {
        $this->settings = Database::getSettings([
            'company_name',
            'company_address',
            'company_email',
            'company_phone',
            'currency_symbol',
            'tax_rate'
        ]);

        // Set defaults
        $this->settings['company_name'] = $this->settings['company_name'] ?? 'Your Company';
        $this->settings['currency_symbol'] = $this->settings['currency_symbol'] ?? '$';
    }

    /**
     * Initialize TCPDF instance
     */
    private function initPDF(): void
    {
        $this->pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        // Set document information
        $this->pdf->SetCreator(APP_PDF_AUTHOR);
        $this->pdf->SetAuthor($this->settings['company_name']);
        $this->pdf->SetTitle('Invoice ' . $this->invoice->invoice_number);
        $this->pdf->SetSubject('Invoice');

        // Remove default header/footer
        $this->pdf->setPrintHeader(false);
        $this->pdf->setPrintFooter(false);

        // Set margins
        $this->pdf->SetMargins(15, 15, 15);
        $this->pdf->SetAutoPageBreak(true, 25);

        // Set font
        $this->pdf->SetFont('helvetica', '', 10);

        // Add a page
        $this->pdf->AddPage();
    }

    /**
     * Generate the PDF invoice
     */
    public function generate(): string
    {
        $this->addHeader();
        $this->addInvoiceInfo();
        $this->addCustomerInfo();
        $this->addItemsTable();
        $this->addTotals();
        $this->addFooter();
        $this->addQRCode();

        return $this->save();
    }

    /**
     * Add company header
     */
    private function addHeader(): void
    {
        // Company name
        $this->pdf->SetFont('helvetica', 'B', 24);
        $this->pdf->SetTextColor(44, 62, 80);
        $this->pdf->Cell(0, 15, $this->settings['company_name'], 0, 1, 'L');

        // Company details
        $this->pdf->SetFont('helvetica', '', 9);
        $this->pdf->SetTextColor(127, 140, 141);

        if (!empty($this->settings['company_address'])) {
            $this->pdf->Cell(0, 5, $this->settings['company_address'], 0, 1, 'L');
        }
        if (!empty($this->settings['company_email'])) {
            $this->pdf->Cell(0, 5, $this->settings['company_email'], 0, 1, 'L');
        }
        if (!empty($this->settings['company_phone'])) {
            $this->pdf->Cell(0, 5, $this->settings['company_phone'], 0, 1, 'L');
        }

        $this->pdf->Ln(10);
    }

    /**
     * Add invoice information
     */
    private function addInvoiceInfo(): void
    {
        // Invoice title
        $this->pdf->SetFont('helvetica', 'B', 20);
        $this->pdf->SetTextColor(52, 152, 219);
        $this->pdf->Cell(0, 10, 'INVOICE', 0, 1, 'R');

        // Invoice details
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->SetTextColor(44, 62, 80);

        $y = $this->pdf->GetY();
        $this->pdf->SetXY(120, $y);

        $this->pdf->Cell(35, 6, 'Invoice Number:', 0, 0, 'R');
        $this->pdf->SetFont('helvetica', 'B', 10);
        $this->pdf->Cell(40, 6, $this->invoice->invoice_number, 0, 1, 'R');

        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->SetX(120);
        $this->pdf->Cell(35, 6, 'Date:', 0, 0, 'R');
        $this->pdf->Cell(40, 6, date('F d, Y', strtotime($this->invoice->created_at)), 0, 1, 'R');

        $this->pdf->SetX(120);
        $this->pdf->Cell(35, 6, 'Status:', 0, 0, 'R');
        $statusColor = $this->getStatusColor($this->invoice->status);
        $this->pdf->SetTextColor($statusColor[0], $statusColor[1], $statusColor[2]);
        $this->pdf->SetFont('helvetica', 'B', 10);
        $this->pdf->Cell(40, 6, ucfirst($this->invoice->status), 0, 1, 'R');

        $this->pdf->SetTextColor(44, 62, 80);
        $this->pdf->Ln(5);
    }

    /**
     * Add customer information
     */
    private function addCustomerInfo(): void
    {
        // Bill To section
        $this->pdf->SetFont('helvetica', 'B', 11);
        $this->pdf->SetFillColor(236, 240, 241);
        $this->pdf->Cell(90, 8, 'Bill To:', 0, 1, 'L', true);

        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->Ln(2);

        if ($this->invoice->customer_name) {
            $this->pdf->SetFont('helvetica', 'B', 10);
            $this->pdf->Cell(0, 6, $this->invoice->customer_name, 0, 1, 'L');
            $this->pdf->SetFont('helvetica', '', 10);
        }

        if ($this->invoice->customer_email) {
            $this->pdf->Cell(0, 5, $this->invoice->customer_email, 0, 1, 'L');
        }

        if ($this->invoice->customer_address) {
            $this->pdf->MultiCell(90, 5, $this->invoice->customer_address, 0, 'L');
        }

        $this->pdf->Ln(10);
    }

    /**
     * Add items table
     */
    private function addItemsTable(): void
    {
        $currency = $this->settings['currency_symbol'];

        // Table header
        $this->pdf->SetFont('helvetica', 'B', 10);
        $this->pdf->SetFillColor(52, 152, 219);
        $this->pdf->SetTextColor(255, 255, 255);

        $this->pdf->Cell(90, 8, 'Description', 1, 0, 'L', true);
        $this->pdf->Cell(25, 8, 'Quantity', 1, 0, 'C', true);
        $this->pdf->Cell(30, 8, 'Unit Price', 1, 0, 'R', true);
        $this->pdf->Cell(35, 8, 'Total', 1, 1, 'R', true);

        // Table rows
        $this->pdf->SetFont('helvetica', '', 10);
        $this->pdf->SetTextColor(44, 62, 80);

        $fill = false;
        foreach ($this->invoice->items as $item) {
            $this->pdf->SetFillColor(249, 249, 249);

            $this->pdf->Cell(90, 7, $item['description'], 'LR', 0, 'L', $fill);
            $this->pdf->Cell(25, 7, $item['quantity'], 'LR', 0, 'C', $fill);
            $this->pdf->Cell(30, 7, $currency . number_format($item['unit_price'], 2), 'LR', 0, 'R', $fill);
            $this->pdf->Cell(35, 7, $currency . number_format($item['total'], 2), 'LR', 1, 'R', $fill);

            $fill = !$fill;
        }

        // Close table
        $this->pdf->Cell(180, 0, '', 'T');
        $this->pdf->Ln(5);
    }

    /**
     * Add totals section
     */
    private function addTotals(): void
    {
        $currency = $this->settings['currency_symbol'];

        $this->pdf->SetFont('helvetica', '', 10);

        // Subtotal
        $this->pdf->SetX(120);
        $this->pdf->Cell(35, 7, 'Subtotal:', 0, 0, 'R');
        $this->pdf->Cell(35, 7, $currency . number_format($this->invoice->subtotal, 2), 0, 1, 'R');

        // Tax
        $taxRate = $this->settings['tax_rate'] ?? 10;
        $this->pdf->SetX(120);
        $this->pdf->Cell(35, 7, "Tax ({$taxRate}%):", 0, 0, 'R');
        $this->pdf->Cell(35, 7, $currency . number_format($this->invoice->tax, 2), 0, 1, 'R');

        // Total
        $this->pdf->SetFont('helvetica', 'B', 12);
        $this->pdf->SetX(120);
        $this->pdf->SetFillColor(52, 152, 219);
        $this->pdf->SetTextColor(255, 255, 255);
        $this->pdf->Cell(35, 9, 'Total:', 1, 0, 'R', true);
        $this->pdf->Cell(35, 9, $currency . number_format($this->invoice->total, 2), 1, 1, 'R', true);

        $this->pdf->SetTextColor(44, 62, 80);
        $this->pdf->Ln(10);
    }

    /**
     * Add footer with notes
     */
    private function addFooter(): void
    {
        if ($this->invoice->notes) {
            $this->pdf->SetFont('helvetica', 'B', 10);
            $this->pdf->Cell(0, 7, 'Notes:', 0, 1, 'L');
            $this->pdf->SetFont('helvetica', '', 9);
            $this->pdf->SetTextColor(127, 140, 141);
            $this->pdf->MultiCell(0, 5, $this->invoice->notes, 0, 'L');
            $this->pdf->SetTextColor(44, 62, 80);
        }

        // Thank you message
        $this->pdf->Ln(10);
        $this->pdf->SetFont('helvetica', 'I', 10);
        $this->pdf->SetTextColor(127, 140, 141);
        $this->pdf->Cell(0, 5, 'Thank you for your business!', 0, 1, 'C');

        // Page footer
        $this->pdf->SetY(-20);
        $this->pdf->SetFont('helvetica', '', 8);
        $this->pdf->Cell(0, 5, 'Generated on ' . date('Y-m-d H:i:s'), 0, 0, 'C');
    }

    /**
     * Add QR code with invoice data
     */
    private function addQRCode(): void
    {
        $qrData = json_encode([
            'invoice' => $this->invoice->invoice_number,
            'total' => $this->invoice->total,
            'date' => $this->invoice->created_at
        ]);

        // Position QR code in bottom right
        $this->pdf->write2DBarcode($qrData, 'QRCODE,L', 160, 250, 30, 30);
    }

    /**
     * Save PDF to file and return path
     */
    private function save(): string
    {
        // Create directory structure: storage/invoices/YYYY/MM/
        $year = date('Y', strtotime($this->invoice->created_at));
        $month = date('m', strtotime($this->invoice->created_at));
        $directory = INVOICES_PATH . "/{$year}/{$month}";

        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = $this->invoice->invoice_number . '.pdf';
        $filepath = $directory . '/' . $filename;

        $this->pdf->Output($filepath, 'F');

        return $filepath;
    }

    /**
     * Output PDF to browser
     */
    public function output(string $mode = 'I'): void
    {
        $this->addHeader();
        $this->addInvoiceInfo();
        $this->addCustomerInfo();
        $this->addItemsTable();
        $this->addTotals();
        $this->addFooter();
        $this->addQRCode();

        $filename = $this->invoice->invoice_number . '.pdf';
        $this->pdf->Output($filename, $mode);
    }

    /**
     * Get status color for PDF
     */
    private function getStatusColor(string $status): array
    {
        return match ($status) {
            'accepted' => [39, 174, 96],   // Green
            'rejected' => [231, 76, 60],   // Red
            default => [243, 156, 18]      // Orange (pending)
        };
    }

    /**
     * Static method to generate PDF for an invoice
     */
    public static function generateForInvoice(Invoice $invoice): string
    {
        $generator = new self($invoice);
        return $generator->generate();
    }
}
