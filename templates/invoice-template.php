<?php
/**
 * Invoice PDF Template
 * This template is used by PDFGenerator as a reference
 * The actual PDF is generated using TCPDF methods
 */

// This file serves as documentation for the PDF structure
// The actual rendering is done in classes/PDFGenerator.php

/*
 * Invoice PDF Layout Structure:
 *
 * +--------------------------------------------------+
 * |  [COMPANY LOGO/NAME]                             |
 * |  Company Address                                 |
 * |  Company Email | Phone                           |
 * +--------------------------------------------------+
 * |                                                  |
 * |  BILL TO:              |          INVOICE        |
 * |  Customer Name         |    Invoice #: INV-XXXX  |
 * |  Customer Email        |    Date: Month DD, YYYY |
 * |  Customer Address      |    Status: PENDING      |
 * |                                                  |
 * +--------------------------------------------------+
 * |                                                  |
 * |  ITEMS                                           |
 * +--------------------------------------------------+
 * | Description    | Qty  | Unit Price  | Total     |
 * |----------------|------|-------------|-----------|
 * | Item 1         |   2  |    $50.00   |  $100.00  |
 * | Item 2         |   1  |   $100.00   |  $100.00  |
 * | Item 3         |   3  |    $25.00   |   $75.00  |
 * +--------------------------------------------------+
 * |                                                  |
 * |                         Subtotal:     $275.00   |
 * |                         Tax (10%):     $27.50   |
 * |                        -----------------------   |
 * |                         TOTAL:        $302.50   |
 * |                                                  |
 * +--------------------------------------------------+
 * |                                                  |
 * |  Notes:                                          |
 * |  [Customer notes if any]                         |
 * |                                                  |
 * +--------------------------------------------------+
 * |                                                  |
 * |     Thank you for your business!                 |
 * |                                                  |
 * |  [QR CODE]       Generated: YYYY-MM-DD HH:MM    |
 * +--------------------------------------------------+
 *
 * Color Scheme:
 * - Primary Blue: #3498db (RGB: 52, 152, 219)
 * - Success Green: #27ae60 (RGB: 39, 174, 96)
 * - Warning Orange: #f39c12 (RGB: 243, 156, 18)
 * - Danger Red: #e74c3c (RGB: 231, 76, 60)
 * - Dark Text: #2c3e50 (RGB: 44, 62, 80)
 * - Muted Text: #7f8c8d (RGB: 127, 140, 141)
 * - Light Background: #ecf0f1 (RGB: 236, 240, 241)
 *
 * Font Sizes:
 * - Company Name: 24pt Bold
 * - Invoice Title: 20pt Bold
 * - Section Headers: 11pt Bold
 * - Body Text: 10pt Regular
 * - Table Headers: 10pt Bold
 * - Footer: 8-9pt Regular
 *
 * Page Settings:
 * - Page Size: A4 (210 x 297 mm)
 * - Margins: 15mm all sides
 * - Orientation: Portrait
 */

// Example data structure expected by PDFGenerator
$invoiceStructure = [
    'invoice_number' => 'INV-20240115-0001',
    'customer_name' => 'John Doe',
    'customer_email' => 'john@example.com',
    'customer_address' => '123 Main Street, City, Country',
    'items' => [
        ['description' => 'Product A', 'quantity' => 2, 'unit_price' => 50.00, 'total' => 100.00],
        ['description' => 'Service B', 'quantity' => 1, 'unit_price' => 100.00, 'total' => 100.00],
    ],
    'subtotal' => 200.00,
    'tax' => 20.00,
    'total' => 220.00,
    'status' => 'accepted',
    'notes' => 'Thank you for your business!',
    'created_at' => '2024-01-15 10:30:00',
];

// Company settings from database
$companySettings = [
    'company_name' => 'Your Company Name',
    'company_address' => '123 Business Street, City, Country',
    'company_email' => 'info@yourcompany.com',
    'company_phone' => '+1 234 567 8900',
    'currency_symbol' => '$',
    'tax_rate' => '10',
];
