<?php
/**
 * Automatic Email Notification Sender
 * यह file automatically configured time पर emails भेजेगी
 * cPanel Cron Job से इसे call करें
 */

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Include the simple mail service
require_once __DIR__ . '/email/SimpleMailService.php';

// Log file for debugging
$logFile = __DIR__ . '/../logs/auto_email_log.txt';

function writeLog($message) {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] {$message}\n";
    
    // Create logs directory if it doesn't exist
    $logDir = dirname($logFile);
    if (!file_exists($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    
    @file_put_contents($logFile, $logMessage, FILE_APPEND);
}

try {
    writeLog("=== Auto Email Check Started ===");
    
    // Database connection
    $host = getenv('MYSQL_HOST') ?: '82.25.105.94';
    $dbname = getenv('MYSQL_DATABASE') ?: 'cybaemtechnet_LMS_Project';
    $username = getenv('MYSQL_USER') ?: 'cybaemtechnet_LMS_Project';
    $password = getenv('MYSQL_PASSWORD') ?: 'PrajwalAK12';

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Get notification settings
    $stmt = $pdo->prepare("SELECT * FROM notification_settings WHERE user_id = 1 LIMIT 1");
    $stmt->execute();
    $settings = $stmt->fetch();

    if (!$settings) {
        writeLog("No notification settings found. Using defaults.");
        $settings = [
            'email_notifications_enabled' => 1,
            'notification_time' => '09:00:00',
            'timezone' => 'Asia/Kolkata'
        ];
    }

    // Check if email notifications are enabled
    if (!$settings['email_notifications_enabled']) {
        writeLog("Email notifications are disabled. Exiting.");
        echo json_encode([
            'success' => false,
            'message' => 'Email notifications are disabled in settings'
        ]);
        exit;
    }

    // Get configured notification time
    $configuredTime = substr($settings['notification_time'], 0, 5); // HH:MM format
    $currentTime = date('H:i');
    
    writeLog("Configured Time: {$configuredTime}, Current Time: {$currentTime}");

    // Check if current time matches configured time (within 5 minute window)
    $configTimestamp = strtotime($configuredTime);
    $currentTimestamp = strtotime($currentTime);
    $timeDifference = abs($currentTimestamp - $configTimestamp);
    
    // Allow 5 minute window (300 seconds)
    if ($timeDifference > 300) {
        writeLog("Not the scheduled time yet. Time difference: {$timeDifference} seconds");
        echo json_encode([
            'success' => false,
            'message' => 'Not the scheduled time yet',
            'configured_time' => $configuredTime,
            'current_time' => $currentTime,
            'next_run' => $configuredTime
        ]);
        exit;
    }

    // Check if we already sent emails today
    $lastRunFile = __DIR__ . '/../logs/last_email_run.txt';
    $today = date('Y-m-d');
    
    if (file_exists($lastRunFile)) {
        $lastRun = file_get_contents($lastRunFile);
        if ($lastRun === $today) {
            writeLog("Emails already sent today. Skipping.");
            echo json_encode([
                'success' => false,
                'message' => 'Emails already sent today',
                'last_run' => $lastRun
            ]);
            exit;
        }
    }

    writeLog("✅ Time matched! Sending emails now...");

    // Initialize the email service and send notifications
    $emailService = new SimpleMailService();
    $results = $emailService->sendDailyNotifications();

    // Update last run date
    file_put_contents($lastRunFile, $today);

    writeLog("✅ Emails sent successfully! Total sent: {$results['sent']}");

    echo json_encode([
        'success' => true,
        'message' => "Automatic emails sent successfully at {$currentTime}",
        'timestamp' => date('Y-m-d H:i:s'),
        'configured_time' => $configuredTime,
        'emails_sent' => $results['sent'],
        'emails_failed' => $results['failed'],
        'total_processed' => $results['total'],
        'details' => $results['details']
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    writeLog("❌ Error: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}
