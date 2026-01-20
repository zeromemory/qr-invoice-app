<?php
/**
 * Helper Functions
 */

/**
 * Sanitize output to prevent XSS
 */
function e(string $string): string
{
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token input field
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

/**
 * Verify CSRF token
 */
function verify_csrf(string $token): bool
{
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if request is AJAX
 */
function is_ajax(): bool
{
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Return JSON response
 */
function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Redirect to URL
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Get client IP address
 */
function get_client_ip(): string
{
    $ipKeys = ['HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CLIENT_IP', 'REMOTE_ADDR'];

    foreach ($ipKeys as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = explode(',', $_SERVER[$key])[0];
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }

    return '0.0.0.0';
}

/**
 * Check rate limiting for password attempts
 */
function check_rate_limit(string $ip): bool
{
    $maxAttempts = (int) Database::getSetting('max_password_attempts', MAX_PASSWORD_ATTEMPTS);
    $lockoutDuration = (int) Database::getSetting('lockout_duration', LOCKOUT_DURATION);

    $result = Database::queryOne(
        "SELECT COUNT(*) as attempts FROM access_logs
         WHERE ip_address = ?
         AND access_type = 'password'
         AND success = 0
         AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)",
        [$ip, $lockoutDuration]
    );

    return ($result['attempts'] ?? 0) < $maxAttempts;
}

/**
 * Log access attempt
 */
function log_access(string $type, bool $success, ?string $details = null): void
{
    Database::insert(
        "INSERT INTO access_logs (access_type, success, ip_address, user_agent, details)
         VALUES (?, ?, ?, ?, ?)",
        [
            $type,
            $success ? 1 : 0,
            get_client_ip(),
            $_SERVER['HTTP_USER_AGENT'] ?? null,
            $details
        ]
    );
}

/**
 * Format currency
 */
function format_currency(float $amount): string
{
    $symbol = Database::getSetting('currency_symbol', '$');
    return $symbol . number_format($amount, 2);
}

/**
 * Format date
 */
function format_date(string $date, string $format = 'M d, Y'): string
{
    return date($format, strtotime($date));
}

/**
 * Format datetime
 */
function format_datetime(string $datetime, string $format = 'M d, Y H:i'): string
{
    return date($format, strtotime($datetime));
}

/**
 * Get status badge HTML
 */
function status_badge(string $status): string
{
    $classes = [
        'pending' => 'bg-warning text-dark',
        'accepted' => 'bg-success',
        'rejected' => 'bg-danger'
    ];

    $class = $classes[$status] ?? 'bg-secondary';
    return '<span class="badge ' . $class . '">' . ucfirst($status) . '</span>';
}

/**
 * Generate pagination HTML
 */
function pagination(int $currentPage, int $totalPages, string $baseUrl): string
{
    if ($totalPages <= 1) {
        return '';
    }

    $html = '<nav><ul class="pagination justify-content-center">';

    // Previous button
    if ($currentPage > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage - 1) . '">&laquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&laquo;</span></li>';
    }

    // Page numbers
    $start = max(1, $currentPage - 2);
    $end = min($totalPages, $currentPage + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=1">1</a></li>';
        if ($start > 2) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
    }

    for ($i = $start; $i <= $end; $i++) {
        if ($i == $currentPage) {
            $html .= '<li class="page-item active"><span class="page-link">' . $i . '</span></li>';
        } else {
            $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $i . '">' . $i . '</a></li>';
        }
    }

    if ($end < $totalPages) {
        if ($end < $totalPages - 1) {
            $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . $totalPages . '">' . $totalPages . '</a></li>';
    }

    // Next button
    if ($currentPage < $totalPages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $baseUrl . '?page=' . ($currentPage + 1) . '">&raquo;</a></li>';
    } else {
        $html .= '<li class="page-item disabled"><span class="page-link">&raquo;</span></li>';
    }

    $html .= '</ul></nav>';
    return $html;
}

/**
 * Flash message management
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][$type] = $message;
}

function get_flash(string $type): ?string
{
    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

function has_flash(string $type): bool
{
    return isset($_SESSION['flash'][$type]);
}

/**
 * Display all flash messages
 */
function display_flash_messages(): string
{
    $html = '';
    $types = ['success', 'error', 'warning', 'info'];

    foreach ($types as $type) {
        if (has_flash($type)) {
            $alertType = $type === 'error' ? 'danger' : $type;
            $html .= '<div class="alert alert-' . $alertType . ' alert-dismissible fade show" role="alert">';
            $html .= e(get_flash($type));
            $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            $html .= '</div>';
        }
    }

    return $html;
}

/**
 * Validate email
 */
function is_valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Clean filename for safe storage
 */
function clean_filename(string $filename): string
{
    $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
    return substr($filename, 0, 255);
}

/**
 * Get file extension
 */
function get_extension(string $filename): string
{
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Human readable file size
 */
function human_filesize(int $bytes, int $decimals = 2): string
{
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $factor = floor((strlen($bytes) - 1) / 3);
    return sprintf("%.{$decimals}f %s", $bytes / pow(1024, $factor), $units[$factor]);
}

/**
 * Time ago format
 */
function time_ago(string $datetime): string
{
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) {
        return 'just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return format_date($datetime);
    }
}

/**
 * Verify password against stored hash
 */
function verify_access_password(string $password): bool
{
    $storedHash = Database::getSetting('access_password');
    if (!$storedHash) {
        return false;
    }
    return password_verify($password, $storedHash);
}

/**
 * Build query string from array
 */
function build_query(array $params, array $exclude = []): string
{
    foreach ($exclude as $key) {
        unset($params[$key]);
    }
    return http_build_query($params);
}

/**
 * Get current URL with query parameters
 */
function current_url_with_params(array $params): string
{
    $currentParams = $_GET;
    $mergedParams = array_merge($currentParams, $params);
    $queryString = http_build_query($mergedParams);
    return strtok($_SERVER['REQUEST_URI'], '?') . ($queryString ? '?' . $queryString : '');
}

/**
 * Debug dump (only in development)
 */
function dd(...$vars): void
{
    echo '<pre>';
    foreach ($vars as $var) {
        var_dump($var);
    }
    echo '</pre>';
    exit;
}
