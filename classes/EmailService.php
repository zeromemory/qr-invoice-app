<?php
/**
 * Email Service Class
 * Handles sending invoice emails using PHPMailer
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once APP_ROOT . '/vendor/autoload.php';

class EmailService
{
    private PHPMailer $mailer;
    private array $settings;
    private ?string $lastError = null;

    public function __construct()
    {
        $this->loadSettings();
        $this->initMailer();
    }

    /**
     * Load email settings from database
     */
    private function loadSettings(): void
    {
        $this->settings = Database::getSettings([
            'smtp_host',
            'smtp_port',
            'smtp_username',
            'smtp_password',
            'company_name',
            'company_email'
        ]);
    }

    /**
     * Initialize PHPMailer
     */
    private function initMailer(): void
    {
        $this->mailer = new PHPMailer(true);

        try {
            // Server settings
            $this->mailer->isSMTP();
            $this->mailer->Host = $this->settings['smtp_host'] ?? 'smtp.gmail.com';
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = $this->settings['smtp_username'] ?? '';
            $this->mailer->Password = $this->settings['smtp_password'] ?? '';
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $this->mailer->Port = (int) ($this->settings['smtp_port'] ?? 587);

            // Set default from
            $fromEmail = $this->settings['company_email'] ?? $this->settings['smtp_username'] ?? 'noreply@example.com';
            $fromName = $this->settings['company_name'] ?? MAIL_FROM_NAME;
            $this->mailer->setFrom($fromEmail, $fromName);

            // Content settings
            $this->mailer->isHTML(true);
            $this->mailer->CharSet = 'UTF-8';
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            error_log('PHPMailer initialization failed: ' . $e->getMessage());
        }
    }

    /**
     * Send invoice email
     */
    public function sendInvoice(Invoice $invoice, ?string $cc = null, ?string $bcc = null, ?string $customMessage = null): bool
    {
        if (!$invoice->customer_email) {
            $this->lastError = 'No customer email address provided';
            return false;
        }

        try {
            // Reset mailer
            $this->mailer->clearAddresses();
            $this->mailer->clearAttachments();
            $this->mailer->clearCCs();
            $this->mailer->clearBCCs();

            // Recipients
            $this->mailer->addAddress($invoice->customer_email, $invoice->customer_name ?? '');

            if ($cc) {
                foreach (explode(',', $cc) as $email) {
                    $email = trim($email);
                    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $this->mailer->addCC($email);
                    }
                }
            }

            if ($bcc) {
                foreach (explode(',', $bcc) as $email) {
                    $email = trim($email);
                    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $this->mailer->addBCC($email);
                    }
                }
            }

            // Subject
            $companyName = $this->settings['company_name'] ?? 'Company';
            $this->mailer->Subject = "Invoice {$invoice->invoice_number} from {$companyName}";

            // Body
            $this->mailer->Body = $this->getEmailBody($invoice, $customMessage);
            $this->mailer->AltBody = $this->getPlainTextBody($invoice, $customMessage);

            // Attach PDF if exists
            if ($invoice->pdf_path && file_exists($invoice->pdf_path)) {
                $this->mailer->addAttachment(
                    $invoice->pdf_path,
                    $invoice->invoice_number . '.pdf'
                );
            }

            // Send
            $this->mailer->send();

            // Log success
            $this->logEmail($invoice->id, $invoice->customer_email, $this->mailer->Subject, 'sent');

            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            error_log('Email sending failed: ' . $e->getMessage());

            // Log failure
            $this->logEmail($invoice->id, $invoice->customer_email, $this->mailer->Subject ?? '', 'failed', $e->getMessage());

            return false;
        }
    }

    /**
     * Send batch emails for multiple invoices
     */
    public function sendBatch(array $invoices, ?string $customMessage = null): array
    {
        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => []
        ];

        foreach ($invoices as $invoice) {
            if ($this->sendInvoice($invoice, null, null, $customMessage)) {
                $results['success']++;
            } else {
                $results['failed']++;
                $results['errors'][$invoice->invoice_number] = $this->lastError;
            }
        }

        return $results;
    }

    /**
     * Get HTML email body
     */
    private function getEmailBody(Invoice $invoice, ?string $customMessage = null): string
    {
        $companyName = htmlspecialchars($this->settings['company_name'] ?? 'Company');
        $customerName = htmlspecialchars($invoice->customer_name ?? 'Customer');
        $invoiceNumber = htmlspecialchars($invoice->invoice_number);
        $total = number_format($invoice->total, 2);
        $currency = htmlspecialchars(Database::getSetting('currency_symbol', '$'));
        $date = date('F d, Y', strtotime($invoice->created_at));
        $message = $customMessage ? '<p>' . nl2br(htmlspecialchars($customMessage)) . '</p>' : '';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #3498db; color: white; padding: 20px; text-align: center; }
        .content { padding: 20px; background: #f9f9f9; }
        .invoice-box { background: white; padding: 15px; margin: 15px 0; border-radius: 5px; border: 1px solid #ddd; }
        .total { font-size: 24px; color: #3498db; font-weight: bold; }
        .footer { padding: 20px; text-align: center; font-size: 12px; color: #777; }
        .btn { display: inline-block; padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>{$companyName}</h1>
        </div>
        <div class="content">
            <p>Dear {$customerName},</p>
            <p>Please find attached your invoice from {$companyName}.</p>
            {$message}
            <div class="invoice-box">
                <p><strong>Invoice Number:</strong> {$invoiceNumber}</p>
                <p><strong>Date:</strong> {$date}</p>
                <p class="total">Total: {$currency}{$total}</p>
            </div>
            <p>The invoice is attached to this email as a PDF document.</p>
            <p>If you have any questions, please don't hesitate to contact us.</p>
            <p>Thank you for your business!</p>
        </div>
        <div class="footer">
            <p>This email was sent by {$companyName}</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Get plain text email body
     */
    private function getPlainTextBody(Invoice $invoice, ?string $customMessage = null): string
    {
        $companyName = $this->settings['company_name'] ?? 'Company';
        $customerName = $invoice->customer_name ?? 'Customer';
        $total = number_format($invoice->total, 2);
        $currency = Database::getSetting('currency_symbol', '$');
        $message = $customMessage ? "\n{$customMessage}\n" : '';

        return <<<TEXT
Dear {$customerName},

Please find attached your invoice from {$companyName}.
{$message}
Invoice Number: {$invoice->invoice_number}
Date: {$invoice->created_at}
Total: {$currency}{$total}

The invoice is attached to this email as a PDF document.

If you have any questions, please don't hesitate to contact us.

Thank you for your business!

--
{$companyName}
TEXT;
    }

    /**
     * Log email to database
     */
    private function logEmail(?int $invoiceId, string $email, string $subject, string $status, ?string $error = null): void
    {
        try {
            Database::insert(
                "INSERT INTO email_logs (invoice_id, recipient_email, subject, status, error_message, sent_at)
                 VALUES (?, ?, ?, ?, ?, ?)",
                [
                    $invoiceId,
                    $email,
                    $subject,
                    $status,
                    $error,
                    $status === 'sent' ? date('Y-m-d H:i:s') : null
                ]
            );
        } catch (Exception $e) {
            error_log('Failed to log email: ' . $e->getMessage());
        }
    }

    /**
     * Get last error message
     */
    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    /**
     * Test SMTP connection
     */
    public function testConnection(): bool
    {
        try {
            $this->mailer->smtpConnect();
            $this->mailer->smtpClose();
            return true;
        } catch (Exception $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    /**
     * Get email logs for an invoice
     */
    public static function getLogsForInvoice(int $invoiceId): array
    {
        return Database::query(
            "SELECT * FROM email_logs WHERE invoice_id = ? ORDER BY created_at DESC",
            [$invoiceId]
        );
    }

    /**
     * Get recent email logs
     */
    public static function getRecentLogs(int $limit = 50): array
    {
        return Database::query(
            "SELECT el.*, i.invoice_number
             FROM email_logs el
             LEFT JOIN invoices i ON el.invoice_id = i.id
             ORDER BY el.created_at DESC
             LIMIT ?",
            [$limit]
        );
    }
}
