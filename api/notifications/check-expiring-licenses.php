<?php
/**
 * Check Expiring Licenses and Send Real Email Notifications
 * Uses PHP mail() function - sends to client AND admin (accounts@cybaemtech.com)
 */

// Set CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Include the simple mail service
require_once __DIR__ . '/../email/SimpleMailService.php';

try {
    $startTime = microtime(true);
    
    // Initialize the simple email service
    $emailService = new SimpleMailService();
    
    // Send daily notifications based on configured settings
    $results = $emailService->sendDailyNotifications();
    
    $executionTime = round((microtime(true) - $startTime), 2);
    
    // Return success response
    echo json_encode([
        'success' => true,
        'message' => "Checked expiring licenses and sent {$results['sent']} email(s) to clients with CC to admin (accounts@cybaemtech.com)",
        'timestamp' => date('Y-m-d H:i:s'),
        'execution_time' => $executionTime . ' seconds',
        'emailsSent' => $results['sent'],
        'totalProcessed' => $results['total'],
        'failed' => $results['failed'],
        'details' => $results['details'],
        'admin_email' => 'accounts@cybaemtech.com',
        'note' => 'Using PHP mail() function - emails sent to clients with CC to admin'
    ], JSON_PRETTY_PRINT);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s'),
        'message' => 'Failed to check expiring licenses'
    ], JSON_PRETTY_PRINT);
}
?>
