<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/email/ImprovedMailService.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $to = $input['to'] ?? '';
        $subject = $input['subject'] ?? '';
        $message = $input['message'] ?? '';
        $replyTo = $input['reply_to'] ?? 'accounts@cybaemtech.net';
        $ccAdmin = $input['cc_admin'] ?? false;
        
        if (empty($to) || empty($subject) || empty($message)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Missing required fields: to, subject, and message are required'
            ]);
            exit;
        }
        
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid email address format'
            ]);
            exit;
        }
        
        $mailService = new ImprovedMailService();
        
        $plainText = strip_tags($message);
        $plainText = html_entity_decode($plainText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plainText = preg_replace('/\s+/', ' ', $plainText);
        
        $sent = $mailService->sendEmail($to, $subject, $message, [
            'reply_to' => $replyTo,
            'cc_admin' => $ccAdmin,
            'is_html' => true,
            'plain_text' => $plainText
        ]);
        
        if ($sent) {
            echo json_encode([
                'success' => true,
                'message' => 'Email sent successfully'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'error' => 'Failed to send email. Please check server logs.'
            ]);
        }
        
    } catch (Exception $e) {
        error_log("Email API error: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => 'Server error: ' . $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'error' => 'Method not allowed. Use POST.'
    ]);
}
