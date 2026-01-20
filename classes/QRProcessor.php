<?php
/**
 * QR Code Data Processor
 * Parses different QR code formats into invoice data
 */

class QRProcessor
{
    private string $rawData;
    private array $parsedData = [];
    private ?string $error = null;

    public function __construct(string $qrData)
    {
        $this->rawData = trim($qrData);
    }

    /**
     * Process QR data and return parsed invoice data
     */
    public function process(): ?array
    {
        if (empty($this->rawData)) {
            $this->error = 'Empty QR data provided';
            return null;
        }

        // Try JSON format first
        if ($this->parseJSON()) {
            return $this->parsedData;
        }

        // Try pipe-delimited format
        if ($this->parsePipeDelimited()) {
            return $this->parsedData;
        }

        // Try semicolon-delimited (simple) format
        if ($this->parseSemicolonDelimited()) {
            return $this->parsedData;
        }

        $this->error = 'Unable to parse QR data. Unsupported format.';
        return null;
    }

    /**
     * Parse JSON format
     * Format: {"customer": "Name", "email": "email@test.com", "items": [...], "tax_rate": 10}
     */
    private function parseJSON(): bool
    {
        $data = json_decode($this->rawData, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return false;
        }

        $this->parsedData = [
            'customer_name' => $data['customer'] ?? $data['customer_name'] ?? null,
            'customer_email' => $data['email'] ?? $data['customer_email'] ?? null,
            'customer_address' => $data['address'] ?? $data['customer_address'] ?? null,
            'items' => [],
            'qr_data' => $this->rawData
        ];

        // Parse items
        $items = $data['items'] ?? [];
        foreach ($items as $item) {
            $this->parsedData['items'][] = [
                'description' => $item['desc'] ?? $item['description'] ?? 'Item',
                'quantity' => (int) ($item['qty'] ?? $item['quantity'] ?? 1),
                'unit_price' => (float) ($item['price'] ?? $item['unit_price'] ?? 0)
            ];
        }

        // If no items but has amount, create single item
        if (empty($this->parsedData['items']) && isset($data['amount'])) {
            $this->parsedData['items'][] = [
                'description' => $data['description'] ?? 'Service/Product',
                'quantity' => 1,
                'unit_price' => (float) $data['amount']
            ];
        }

        return true;
    }

    /**
     * Parse pipe-delimited format
     * Format: CUSTOMER|John Doe|john@example.com|ITEM|Product A|2|50.00|ITEM|Service B|1|100.00|TAX|10
     */
    private function parsePipeDelimited(): bool
    {
        if (strpos($this->rawData, '|') === false) {
            return false;
        }

        $parts = explode('|', $this->rawData);

        if (count($parts) < 3) {
            return false;
        }

        $this->parsedData = [
            'customer_name' => null,
            'customer_email' => null,
            'customer_address' => null,
            'items' => [],
            'qr_data' => $this->rawData
        ];

        $i = 0;
        while ($i < count($parts)) {
            $token = strtoupper(trim($parts[$i]));

            switch ($token) {
                case 'CUSTOMER':
                    if (isset($parts[$i + 1])) {
                        $this->parsedData['customer_name'] = trim($parts[$i + 1]);
                    }
                    if (isset($parts[$i + 2]) && filter_var(trim($parts[$i + 2]), FILTER_VALIDATE_EMAIL)) {
                        $this->parsedData['customer_email'] = trim($parts[$i + 2]);
                        $i += 3;
                    } else {
                        $i += 2;
                    }
                    break;

                case 'ADDRESS':
                    if (isset($parts[$i + 1])) {
                        $this->parsedData['customer_address'] = trim($parts[$i + 1]);
                    }
                    $i += 2;
                    break;

                case 'ITEM':
                    if (isset($parts[$i + 1], $parts[$i + 2], $parts[$i + 3])) {
                        $this->parsedData['items'][] = [
                            'description' => trim($parts[$i + 1]),
                            'quantity' => (int) trim($parts[$i + 2]),
                            'unit_price' => (float) trim($parts[$i + 3])
                        ];
                    }
                    $i += 4;
                    break;

                case 'TAX':
                    // Tax rate is handled at invoice creation
                    $i += 2;
                    break;

                default:
                    $i++;
                    break;
            }
        }

        return !empty($this->parsedData['customer_name']) || !empty($this->parsedData['items']);
    }

    /**
     * Parse semicolon-delimited (simple) format
     * Format: John Doe;john@example.com;Product A;2;50.00;10
     */
    private function parseSemicolonDelimited(): bool
    {
        if (strpos($this->rawData, ';') === false) {
            return false;
        }

        $parts = explode(';', $this->rawData);

        if (count($parts) < 5) {
            return false;
        }

        $this->parsedData = [
            'customer_name' => trim($parts[0]) ?: null,
            'customer_email' => filter_var(trim($parts[1]), FILTER_VALIDATE_EMAIL) ? trim($parts[1]) : null,
            'customer_address' => null,
            'items' => [
                [
                    'description' => trim($parts[2]) ?: 'Item',
                    'quantity' => (int) (trim($parts[3]) ?: 1),
                    'unit_price' => (float) (trim($parts[4]) ?: 0)
                ]
            ],
            'qr_data' => $this->rawData
        ];

        return true;
    }

    /**
     * Get parsing error
     */
    public function getError(): ?string
    {
        return $this->error;
    }

    /**
     * Get raw data
     */
    public function getRawData(): string
    {
        return $this->rawData;
    }

    /**
     * Validate parsed data
     */
    public function validate(): array
    {
        $errors = [];

        if (empty($this->parsedData)) {
            $errors[] = 'No data parsed from QR code';
            return $errors;
        }

        if (empty($this->parsedData['customer_name'])) {
            $errors[] = 'Customer name is required';
        }

        if (empty($this->parsedData['items'])) {
            $errors[] = 'At least one item is required';
        }

        foreach ($this->parsedData['items'] as $index => $item) {
            if (empty($item['description'])) {
                $errors[] = "Item " . ($index + 1) . ": Description is required";
            }
            if ($item['quantity'] < 1) {
                $errors[] = "Item " . ($index + 1) . ": Quantity must be at least 1";
            }
            if ($item['unit_price'] < 0) {
                $errors[] = "Item " . ($index + 1) . ": Price cannot be negative";
            }
        }

        return $errors;
    }

    /**
     * Static method to quickly process QR data
     */
    public static function parse(string $qrData): ?array
    {
        $processor = new self($qrData);
        return $processor->process();
    }

    /**
     * Get sample QR data formats for testing
     */
    public static function getSampleFormats(): array
    {
        return [
            'json' => json_encode([
                'customer' => 'John Doe',
                'email' => 'john@example.com',
                'items' => [
                    ['desc' => 'Product A', 'qty' => 2, 'price' => 50.00],
                    ['desc' => 'Service B', 'qty' => 1, 'price' => 100.00]
                ],
                'tax_rate' => 10
            ]),
            'pipe' => 'CUSTOMER|John Doe|john@example.com|ITEM|Product A|2|50.00|ITEM|Service B|1|100.00|TAX|10',
            'simple' => 'John Doe;john@example.com;Product A;2;50.00;10'
        ];
    }
}
