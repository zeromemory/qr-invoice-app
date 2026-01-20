<?php
/**
 * Test Email Connection API
 */

require_once __DIR__ . '/../config/config.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

try {
    $emailService = new EmailService();

    if ($emailService->testConnection()) {
        json_response([
            'success' => true,
            'message' => 'SMTP connection successful'
        ]);
    } else {
        json_response([
            'success' => false,
            'error' => $emailService->getLastError() ?? 'Connection test failed'
        ], 500);
    }

} catch (Exception $e) {
    error_log('Email test error: ' . $e->getMessage());
    json_response([
        'success' => false,
        'error' => 'Failed to test connection: ' . $e->getMessage()
    ], 500);
}
