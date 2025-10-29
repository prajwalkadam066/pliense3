<?php

class InboxMailService {
    private $db;
    private $from_email = 'noreply@cybaemtech.net';
    private $from_name = 'Cybaem Tech License System';
    private $admin_email = 'accounts@cybaemtech.net';
    
    public function __construct() {
        $host = getenv('MYSQL_HOST') ?: '82.25.105.94';
        $dbname = getenv('MYSQL_DATABASE') ?: 'cybaemtechnet_LMS_Project';
        $username = getenv('MYSQL_USER') ?: 'cybaemtechnet_LMS_Project';
        $password = getenv('MYSQL_PASSWORD') ?: '';

        try {
            $this->db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log("Database connection failed: " . $e->getMessage());
            throw new Exception("Database connection failed");
        }
    }
    
    private function sanitizeHeader($input) {
        return str_replace(["\r", "\n", "%0a", "%0d", "\0"], '', $input);
    }
    
    private function generateMessageId() {
        return '<' . uniqid('msg-', true) . '@cybaemtech.net>';
    }
    
    public function sendEmail($to, $subject, $htmlMessage, $options = []) {
        $to = $this->sanitizeHeader($to);
        $subject = $this->sanitizeHeader($subject);
        $replyTo = $options['reply_to'] ?? $this->admin_email;
        $ccAdmin = $options['cc_admin'] ?? false;
        
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log("Invalid recipient email: $to");
            return false;
        }
        
        $plainText = strip_tags($htmlMessage);
        $plainText = html_entity_decode($plainText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plainText = preg_replace('/\s+/', ' ', trim($plainText));
        
        $boundary = '----=_NextPart_' . md5(uniqid(time()));
        
        $headers = [];
        $headers[] = "From: {$this->from_name} <{$this->from_email}>";
        $headers[] = "Reply-To: {$replyTo}";
        $headers[] = "Return-Path: {$this->from_email}";
        
        if ($ccAdmin) {
            $headers[] = "Cc: {$this->admin_email}";
        }
        
        $headers[] = "MIME-Version: 1.0";
        $headers[] = "Content-Type: multipart/alternative; boundary=\"{$boundary}\"";
        $headers[] = "Message-ID: " . $this->generateMessageId();
        $headers[] = "Date: " . date('r');
        $headers[] = "X-Mailer: PHP/" . phpversion();
        $headers[] = "X-Priority: 3 (Normal)";
        $headers[] = "Importance: Normal";
        $headers[] = "X-MSMail-Priority: Normal";
        $headers[] = "List-Unsubscribe: <mailto:{$this->admin_email}?subject=Unsubscribe>";
        $headers[] = "Precedence: bulk";
        
        $emailBody = "--{$boundary}\r\n";
        $emailBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $emailBody .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $emailBody .= quoted_printable_encode($plainText) . "\r\n\r\n";
        
        $emailBody .= "--{$boundary}\r\n";
        $emailBody .= "Content-Type: text/html; charset=UTF-8\r\n";
        $emailBody .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $emailBody .= quoted_printable_encode($this->wrapHtmlTemplate($htmlMessage, $subject)) . "\r\n\r\n";
        
        $emailBody .= "--{$boundary}--";
        
        $headerString = implode("\r\n", $headers);
        
        $params = "-f{$this->from_email} -r{$this->from_email}";
        
        $success = @mail($to, $subject, $emailBody, $headerString, $params);
        
        if ($success) {
            error_log("✅ Email sent successfully to: {$to}" . ($ccAdmin ? " (CC: {$this->admin_email})" : ""));
            $this->logEmailHistory($to, $subject, 'sent');
            return true;
        } else {
            error_log("❌ Failed to send email to: {$to}");
            $this->logEmailHistory($to, $subject, 'failed');
            return false;
        }
    }
    
    private function wrapHtmlTemplate($content, $subject) {
        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($subject) . '</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; border-radius: 0 0 8px 8px; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
        .button { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 15px 0; }
        .alert { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 15px 0; }
        .urgent { background: #f8d7da; border-left: 4px solid #dc3545; padding: 15px; margin: 15px 0; }
    </style>
</head>
<body>
    <div class="header">
        <h2>🔐 Cybaem Tech License Management</h2>
    </div>
    <div class="content">
        ' . $content . '
    </div>
    <div class="footer">
        <p>This email was sent by Cybaem Tech License Management System</p>
        <p>For support, contact: <a href="mailto:' . $this->admin_email . '">' . $this->admin_email . '</a></p>
        <p style="font-size: 10px; color: #999;">To unsubscribe, reply with "Unsubscribe" in the subject line</p>
    </div>
</body>
</html>';
    }
    
    public function sendLicenseExpiry($to, $clientName, $toolName, $expiryDate, $daysRemaining) {
        $urgency = $daysRemaining <= 7 ? 'urgent' : 'alert';
        $subject = $daysRemaining <= 0 
            ? "LICENSE EXPIRED: {$toolName} - Immediate Action Required"
            : "License Expiring Soon: {$toolName} - {$daysRemaining} Days Remaining";
        
        $message = "
        <div class='{$urgency}'>
            <h3>⚠️ License Expiration Notice</h3>
        </div>
        
        <p>Dear <strong>{$clientName}</strong>,</p>
        
        <p>This is an automated reminder regarding your software license:</p>
        
        <table style='width: 100%; border-collapse: collapse; margin: 20px 0;'>
            <tr style='background: #f5f5f5;'>
                <td style='padding: 10px; border: 1px solid #ddd;'><strong>Tool Name:</strong></td>
                <td style='padding: 10px; border: 1px solid #ddd;'>{$toolName}</td>
            </tr>
            <tr>
                <td style='padding: 10px; border: 1px solid #ddd;'><strong>Expiry Date:</strong></td>
                <td style='padding: 10px; border: 1px solid #ddd;'>{$expiryDate}</td>
            </tr>
            <tr style='background: #f5f5f5;'>
                <td style='padding: 10px; border: 1px solid #ddd;'><strong>Days Remaining:</strong></td>
                <td style='padding: 10px; border: 1px solid #ddd; color: " . ($daysRemaining <= 7 ? '#dc3545' : '#ffc107') . ";'><strong>{$daysRemaining} days</strong></td>
            </tr>
        </table>
        
        " . ($daysRemaining <= 0 
            ? "<p><strong style='color: #dc3545;'>Your license has expired. Please contact us immediately to renew.</strong></p>"
            : "<p>Please take action to renew your license before it expires to avoid service interruption.</p>") . "
        
        <p style='text-align: center;'>
            <a href='mailto:{$this->admin_email}?subject=License Renewal Request - {$toolName}' class='button'>Contact for Renewal</a>
        </p>
        
        <p>If you have already renewed, please disregard this message.</p>
        
        <p>Best regards,<br>
        <strong>Cybaem Tech Team</strong></p>
        ";
        
        return $this->sendEmail($to, $subject, $message, ['cc_admin' => true]);
    }
    
    private function logEmailHistory($to, $subject, $status) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO notification_history 
                (recipient_email, subject, status, sent_at, notification_type, user_id) 
                VALUES (?, ?, ?, NOW(), 'email', 1)
            ");
            $stmt->execute([$to, $subject, $status]);
        } catch (PDOException $e) {
            error_log("Failed to log email history: " . $e->getMessage());
        }
    }
    
    public function getEmailHistory($limit = 50) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    recipient_email,
                    subject,
                    status,
                    sent_at,
                    notification_type
                FROM notification_history
                ORDER BY sent_at DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Failed to fetch email history: " . $e->getMessage());
            return [];
        }
    }
}
