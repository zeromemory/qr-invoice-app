<?php
/**
 * Invoice Model Class
 * Handles all invoice-related database operations
 */

class Invoice
{
    public ?int $id = null;
    public string $invoice_number = '';
    public ?string $qr_data = null;
    public ?string $customer_name = null;
    public ?string $customer_email = null;
    public ?string $customer_address = null;
    public float $subtotal = 0.00;
    public float $tax = 0.00;
    public float $total = 0.00;
    public string $status = 'pending';
    public ?string $pdf_path = null;
    public ?string $notes = null;
    public ?string $rejection_reason = null;
    public ?string $created_at = null;
    public ?string $updated_at = null;
    public array $items = [];

    /**
     * Generate a unique invoice number
     */
    public static function generateInvoiceNumber(): string
    {
        $date = date('Ymd');
        $prefix = Database::getSetting('invoice_prefix', 'INV');

        // Get the last invoice number for today
        $result = Database::queryOne(
            "SELECT invoice_number FROM invoices
             WHERE invoice_number LIKE ?
             ORDER BY id DESC LIMIT 1",
            [$prefix . '-' . $date . '-%']
        );

        if ($result) {
            // Extract the sequence number and increment
            $parts = explode('-', $result['invoice_number']);
            $sequence = (int) end($parts) + 1;
        } else {
            $sequence = 1;
        }

        return sprintf('%s-%s-%04d', $prefix, $date, $sequence);
    }

    /**
     * Create a new invoice from data
     */
    public static function create(array $data): ?Invoice
    {
        try {
            Database::beginTransaction();

            $invoiceNumber = self::generateInvoiceNumber();
            $subtotal = 0;
            $items = $data['items'] ?? [];

            // Calculate subtotal from items
            foreach ($items as $item) {
                $subtotal += ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
            }

            $taxRate = (float) Database::getSetting('tax_rate', 10);
            $tax = $subtotal * ($taxRate / 100);
            $total = $subtotal + $tax;

            // Insert invoice
            $invoiceId = Database::insert(
                "INSERT INTO invoices (invoice_number, qr_data, customer_name, customer_email,
                 customer_address, subtotal, tax, total, status, notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $invoiceNumber,
                    $data['qr_data'] ?? null,
                    $data['customer_name'] ?? null,
                    $data['customer_email'] ?? null,
                    $data['customer_address'] ?? null,
                    $subtotal,
                    $tax,
                    $total,
                    'pending',
                    $data['notes'] ?? null
                ]
            );

            // Insert invoice items
            foreach ($items as $item) {
                $itemTotal = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
                Database::insert(
                    "INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total)
                     VALUES (?, ?, ?, ?, ?)",
                    [
                        $invoiceId,
                        $item['description'] ?? 'Item',
                        $item['quantity'] ?? 1,
                        $item['unit_price'] ?? 0,
                        $itemTotal
                    ]
                );
            }

            Database::commit();

            return self::findById($invoiceId);
        } catch (Exception $e) {
            Database::rollback();
            error_log('Invoice creation failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Find invoice by ID
     */
    public static function findById(int $id): ?Invoice
    {
        $data = Database::queryOne(
            "SELECT * FROM invoices WHERE id = ?",
            [$id]
        );

        if (!$data) {
            return null;
        }

        $invoice = self::hydrate($data);
        $invoice->loadItems();
        return $invoice;
    }

    /**
     * Find invoice by invoice number
     */
    public static function findByNumber(string $invoiceNumber): ?Invoice
    {
        $data = Database::queryOne(
            "SELECT * FROM invoices WHERE invoice_number = ?",
            [$invoiceNumber]
        );

        if (!$data) {
            return null;
        }

        $invoice = self::hydrate($data);
        $invoice->loadItems();
        return $invoice;
    }

    /**
     * Get all invoices with optional filters
     */
    public static function getAll(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(customer_name LIKE ? OR customer_email LIKE ? OR invoice_number LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if (!empty($filters['date_from'])) {
            $where[] = 'DATE(created_at) >= ?';
            $params[] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $where[] = 'DATE(created_at) <= ?';
            $params[] = $filters['date_to'];
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $params[] = $limit;
        $params[] = $offset;

        $sql = "SELECT * FROM invoices $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $results = Database::query($sql, $params);

        $invoices = [];
        foreach ($results as $data) {
            $invoices[] = self::hydrate($data);
        }

        return $invoices;
    }

    /**
     * Count invoices with optional filters
     */
    public static function count(array $filters = []): int
    {
        $where = [];
        $params = [];

        if (!empty($filters['status'])) {
            $where[] = 'status = ?';
            $params[] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(customer_name LIKE ? OR customer_email LIKE ? OR invoice_number LIKE ?)';
            $searchTerm = '%' . $filters['search'] . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT COUNT(*) as count FROM invoices $whereClause";
        $result = Database::queryOne($sql, $params);

        return $result ? (int) $result['count'] : 0;
    }

    /**
     * Get statistics for dashboard
     */
    public static function getStatistics(): array
    {
        $stats = [
            'total' => 0,
            'pending' => 0,
            'accepted' => 0,
            'rejected' => 0,
            'total_revenue' => 0,
            'today_count' => 0,
            'this_month_count' => 0
        ];

        // Count by status
        $statusCounts = Database::query(
            "SELECT status, COUNT(*) as count, SUM(total) as sum_total
             FROM invoices GROUP BY status"
        );

        foreach ($statusCounts as $row) {
            $stats[$row['status']] = (int) $row['count'];
            $stats['total'] += (int) $row['count'];
            if ($row['status'] === 'accepted') {
                $stats['total_revenue'] = (float) $row['sum_total'];
            }
        }

        // Today's count
        $today = Database::queryOne(
            "SELECT COUNT(*) as count FROM invoices WHERE DATE(created_at) = CURDATE()"
        );
        $stats['today_count'] = $today ? (int) $today['count'] : 0;

        // This month's count
        $month = Database::queryOne(
            "SELECT COUNT(*) as count FROM invoices
             WHERE YEAR(created_at) = YEAR(CURDATE())
             AND MONTH(created_at) = MONTH(CURDATE())"
        );
        $stats['this_month_count'] = $month ? (int) $month['count'] : 0;

        return $stats;
    }

    /**
     * Get chart data for dashboard
     */
    public static function getChartData(int $days = 30): array
    {
        // Daily invoice counts
        $dailyData = Database::query(
            "SELECT DATE(created_at) as date,
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted,
                    SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
             FROM invoices
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
             GROUP BY DATE(created_at)
             ORDER BY date",
            [$days]
        );

        // Monthly revenue
        $monthlyRevenue = Database::query(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') as month,
                    SUM(CASE WHEN status = 'accepted' THEN total ELSE 0 END) as revenue
             FROM invoices
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY month"
        );

        return [
            'daily' => $dailyData,
            'monthly_revenue' => $monthlyRevenue
        ];
    }

    /**
     * Load invoice items
     */
    public function loadItems(): void
    {
        if ($this->id) {
            $this->items = Database::query(
                "SELECT * FROM invoice_items WHERE invoice_id = ?",
                [$this->id]
            );
        }
    }

    /**
     * Update invoice
     */
    public function update(array $data): bool
    {
        $fields = [];
        $params = [];

        $allowedFields = [
            'customer_name', 'customer_email', 'customer_address',
            'subtotal', 'tax', 'total', 'status', 'pdf_path', 'notes', 'rejection_reason'
        ];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "$field = ?";
                $params[] = $data[$field];
                $this->$field = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $params[] = $this->id;
        $sql = "UPDATE invoices SET " . implode(', ', $fields) . " WHERE id = ?";

        return Database::execute($sql, $params) > 0;
    }

    /**
     * Accept invoice
     */
    public function accept(?string $pdfPath = null): bool
    {
        $data = ['status' => 'accepted'];
        if ($pdfPath) {
            $data['pdf_path'] = $pdfPath;
        }
        return $this->update($data);
    }

    /**
     * Reject invoice
     */
    public function reject(?string $reason = null): bool
    {
        return $this->update([
            'status' => 'rejected',
            'rejection_reason' => $reason
        ]);
    }

    /**
     * Delete invoice
     */
    public function delete(): bool
    {
        // Delete PDF file if exists
        if ($this->pdf_path && file_exists($this->pdf_path)) {
            unlink($this->pdf_path);
        }

        return Database::execute("DELETE FROM invoices WHERE id = ?", [$this->id]) > 0;
    }

    /**
     * Update invoice items
     */
    public function updateItems(array $items): bool
    {
        try {
            Database::beginTransaction();

            // Delete existing items
            Database::execute("DELETE FROM invoice_items WHERE invoice_id = ?", [$this->id]);

            $subtotal = 0;

            // Insert new items
            foreach ($items as $item) {
                $itemTotal = ($item['quantity'] ?? 1) * ($item['unit_price'] ?? 0);
                $subtotal += $itemTotal;

                Database::insert(
                    "INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total)
                     VALUES (?, ?, ?, ?, ?)",
                    [
                        $this->id,
                        $item['description'] ?? 'Item',
                        $item['quantity'] ?? 1,
                        $item['unit_price'] ?? 0,
                        $itemTotal
                    ]
                );
            }

            // Update invoice totals
            $taxRate = (float) Database::getSetting('tax_rate', 10);
            $tax = $subtotal * ($taxRate / 100);
            $total = $subtotal + $tax;

            $this->update([
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $total
            ]);

            Database::commit();
            $this->loadItems();
            return true;
        } catch (Exception $e) {
            Database::rollback();
            error_log('Update items failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Hydrate invoice object from database row
     */
    private static function hydrate(array $data): Invoice
    {
        $invoice = new self();
        $invoice->id = (int) $data['id'];
        $invoice->invoice_number = $data['invoice_number'];
        $invoice->qr_data = $data['qr_data'];
        $invoice->customer_name = $data['customer_name'];
        $invoice->customer_email = $data['customer_email'];
        $invoice->customer_address = $data['customer_address'];
        $invoice->subtotal = (float) $data['subtotal'];
        $invoice->tax = (float) $data['tax'];
        $invoice->total = (float) $data['total'];
        $invoice->status = $data['status'];
        $invoice->pdf_path = $data['pdf_path'];
        $invoice->notes = $data['notes'];
        $invoice->rejection_reason = $data['rejection_reason'] ?? null;
        $invoice->created_at = $data['created_at'];
        $invoice->updated_at = $data['updated_at'];
        return $invoice;
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'qr_data' => $this->qr_data,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_address' => $this->customer_address,
            'subtotal' => $this->subtotal,
            'tax' => $this->tax,
            'total' => $this->total,
            'status' => $this->status,
            'pdf_path' => $this->pdf_path,
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'items' => $this->items
        ];
    }
}
