# QR Code Scanning & Invoice Management App

A web-based application that scans QR codes, generates invoices from scanned data, and provides invoice management with acceptance/rejection workflow.

## Features

- **QR Code Scanning**: Camera-based scanning using html5-qrcode library
- **Multiple QR Formats**: Supports JSON, pipe-delimited, and semicolon-delimited formats
- **Invoice Generation**: Professional PDF invoices with TCPDF
- **Accept/Reject Workflow**: Review invoices before accepting or rejecting
- **Dashboard & Analytics**: Charts and statistics with Chart.js
- **Email Integration**: Send invoices via email with PHPMailer
- **Export Options**: CSV and Excel export with PhpSpreadsheet
- **Password Protection**: Optional password for manual entry
- **Responsive Design**: Works on desktop and mobile devices

## Requirements

- PHP 8.0 or higher
- MySQL 8.x
- Composer
- Apache with mod_rewrite enabled (or Nginx)
- HTTPS recommended for camera access

## Installation

### 1. Clone or Download

```bash
cd /var/www/html/
git clone <repository-url> qr-invoice-app
# or extract the downloaded archive
```

### 2. Install Dependencies

```bash
cd qr-invoice-app
composer install
```

### 3. Create Database

```bash
mysql -u root -p < sql/schema.sql
```

Or import `sql/schema.sql` using phpMyAdmin.

### 4. Configure Database

Edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'qr_invoice_app');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### 5. Configure Application

Edit `config/config.php`:

```php
define('APP_URL', 'http://your-domain.com/qr-invoice-app');
```

### 6. Set Permissions

```bash
chmod -R 755 storage/
chmod -R 755 storage/invoices/
chmod -R 755 storage/temp/
```

### 7. Configure Web Server

**Apache**: The included `.htaccess` file handles configuration.

**Nginx**: Add the following to your server block:

```nginx
location /qr-invoice-app {
    try_files $uri $uri/ /qr-invoice-app/index.php?$query_string;
}

location ~ /qr-invoice-app/(config|classes|includes|storage|sql|templates|vendor)/ {
    deny all;
}
```

### 8. Access the Application

Open your browser and navigate to:
```
http://your-domain.com/qr-invoice-app/
```

## Configuration

### Company Settings

Navigate to **Settings > Company Information** to configure:
- Company name
- Address
- Email
- Phone

### Invoice Settings

Configure invoice-related options:
- Invoice prefix (e.g., INV, BILL)
- Tax rate
- Currency symbol

### Email Settings

Configure SMTP for sending invoices:
- SMTP Host (e.g., smtp.gmail.com)
- SMTP Port (e.g., 587)
- Username and Password

For Gmail, use an App Password instead of your regular password.

### Security Settings

- Max password attempts
- Lockout duration
- Enable/disable password for manual entry
- Change access password

## QR Code Formats

The application supports three QR data formats:

### JSON Format
```json
{
  "customer": "John Doe",
  "email": "john@example.com",
  "items": [
    {"desc": "Product A", "qty": 2, "price": 50.00},
    {"desc": "Service B", "qty": 1, "price": 100.00}
  ],
  "tax_rate": 10
}
```

### Pipe-Delimited Format
```
CUSTOMER|John Doe|john@example.com|ITEM|Product A|2|50.00|ITEM|Service B|1|100.00|TAX|10
```

### Simple Format (Single Item)
```
John Doe;john@example.com;Product A;2;50.00;10
```

## Usage

### Scanning QR Codes

1. Click **Scan QR** in the navigation
2. Allow camera access when prompted
3. Position the QR code within the frame
4. The invoice will be created automatically

### Manual Entry

1. Click **Manual Entry** in the navigation
2. Fill in customer information
3. Add invoice items
4. Click **Preview Invoice**

### Managing Invoices

1. Go to **Invoices** to see all invoices
2. Filter by status, date, or search term
3. Click on an invoice to view details
4. Accept or reject pending invoices

### Exporting Data

1. Go to **Invoices**
2. Apply any filters needed
3. Click **Export** and choose CSV or Excel

## API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/process-scan.php` | POST | Process QR data |
| `/api/save-invoice.php` | POST | Accept invoice |
| `/api/reject-invoice.php` | POST | Reject invoice |
| `/api/send-email.php` | POST | Send invoice via email |
| `/api/export.php` | GET | Export invoices |
| `/api/download.php` | GET | Download PDF |
| `/api/delete-invoice.php` | POST | Delete invoice |

## Troubleshooting

### Camera Not Working

- Ensure HTTPS is enabled (required for camera access)
- Check browser permissions for camera
- Try a different browser

### PDFs Not Generating

- Ensure Composer dependencies are installed
- Check `storage/invoices/` is writable
- Check PHP error logs

### Emails Not Sending

- Verify SMTP settings in Settings
- For Gmail, use App Password
- Check firewall allows outbound connections on port 587

### Database Connection Issues

- Verify database credentials in `config/database.php`
- Ensure MySQL is running
- Check if database exists

## Security Considerations

- Change the default access password
- Use HTTPS in production
- Keep PHP and dependencies updated
- Configure proper file permissions
- Disable display_errors in production

## License

MIT License

## Support

For issues or questions, please create an issue in the repository.
