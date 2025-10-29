<?php
/**
 * Email Notification History API
 * Returns history of sent email notifications
 */

// Set CORS headers
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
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
    
    // Get limit from query parameter (default 50)
    $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 50;
    $limit = min($limit, 200); // Max 200 records
    
    // Fetch email notification history
    $stmt = $pdo->prepare("
        SELECT 
            en.id,
            en.license_id,
            en.notification_type,
            en.email_status,
            en.email_subject,
            en.email_sent_at,
            en.client_email,
            en.admin_email,
            l.tool_name,
            l.vendor,
            l.expiration_date,
            c.name as client_name
        FROM email_notifications en
        LEFT JOIN licenses l ON en.license_id = l.id
        LEFT JOIN clients c ON l.client_id = c.id
        ORDER BY en.email_sent_at DESC
        LIMIT ?
    ");
    
    $stmt->execute([$limit]);
    $history = $stmt->fetchAll();
    
    echo json_encode([
        'success' => true,
        'data' => [
            'history' => $history,
            'count' => count($history),
            'limit' => $limit
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT);
}
?>
