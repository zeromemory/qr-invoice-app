<?php
/**
 * Export Invoices API
 * Supports CSV and Excel formats
 */

require_once __DIR__ . '/../config/config.php';

// Get export format
$format = strtolower($_GET['format'] ?? 'csv');

// Validate format
if (!in_array($format, ['csv', 'excel'])) {
    http_response_code(400);
    die('Invalid format. Supported formats: csv, excel');
}

// Get filters
$filters = [
    'status' => filter_input(INPUT_GET, 'status', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'search' => filter_input(INPUT_GET, 'search', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'date_from' => filter_input(INPUT_GET, 'date_from', FILTER_SANITIZE_SPECIAL_CHARS) ?: '',
    'date_to' => filter_input(INPUT_GET, 'date_to', FILTER_SANITIZE_SPECIAL_CHARS) ?: ''
];

try {
    // Get invoices (no limit for export)
    $invoices = Invoice::getAll(array_filter($filters), 10000, 0);

    if (empty($invoices)) {
        http_response_code(404);
        die('No invoices found matching the criteria.');
    }

    // Get currency symbol
    $currency = Database::getSetting('currency_symbol', '$');

    // Prepare data
    $exportData = [];
    foreach ($invoices as $invoice) {
        $exportData[] = [
            'Invoice Number' => $invoice->invoice_number,
            'Customer Name' => $invoice->customer_name,
            'Customer Email' => $invoice->customer_email,
            'Subtotal' => $invoice->subtotal,
            'Tax' => $invoice->tax,
            'Total' => $invoice->total,
            'Status' => ucfirst($invoice->status),
            'Created Date' => $invoice->created_at,
            'Notes' => $invoice->notes
        ];
    }

    // Export based on format
    if ($format === 'csv') {
        exportCSV($exportData);
    } else {
        exportExcel($exportData, $currency);
    }

} catch (Exception $e) {
    error_log('Export error: ' . $e->getMessage());
    http_response_code(500);
    die('Export failed. Please try again.');
}

/**
 * Export as CSV
 */
function exportCSV(array $data): void
{
    $filename = 'invoices_' . date('Y-m-d_His') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');

    $output = fopen('php://output', 'w');

    // Add BOM for UTF-8 Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    // Header row
    if (!empty($data)) {
        fputcsv($output, array_keys($data[0]));
    }

    // Data rows
    foreach ($data as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

/**
 * Export as Excel using PhpSpreadsheet
 */
function exportExcel(array $data, string $currency): void
{
    // Check if PhpSpreadsheet is available
    if (!class_exists('PhpOffice\PhpSpreadsheet\Spreadsheet')) {
        // Fallback to CSV if PhpSpreadsheet not installed
        exportCSV($data);
        return;
    }

    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
    use PhpOffice\PhpSpreadsheet\Style\Alignment;
    use PhpOffice\PhpSpreadsheet\Style\Border;
    use PhpOffice\PhpSpreadsheet\Style\Fill;

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Invoices');

    // Set column headers
    if (!empty($data)) {
        $headers = array_keys($data[0]);
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '1', $header);
            $col++;
        }

        // Style header row
        $lastCol = chr(ord('A') + count($headers) - 1);
        $headerRange = 'A1:' . $lastCol . '1';

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF']
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '3498DB']
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER
            ]
        ]);

        // Add data rows
        $row = 2;
        foreach ($data as $rowData) {
            $col = 'A';
            foreach ($rowData as $value) {
                $sheet->setCellValue($col . $row, $value);
                $col++;
            }
            $row++;
        }

        // Auto-size columns
        foreach (range('A', $lastCol) as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        // Format currency columns
        $currencyFormat = $currency . '#,##0.00';
        $sheet->getStyle('D2:F' . ($row - 1))->getNumberFormat()->setFormatCode($currencyFormat);

        // Add borders
        $dataRange = 'A1:' . $lastCol . ($row - 1);
        $sheet->getStyle($dataRange)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'DDDDDD']
                ]
            ]
        ]);

        // Freeze header row
        $sheet->freezePane('A2');
    }

    // Output file
    $filename = 'invoices_' . date('Y-m-d_His') . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}
