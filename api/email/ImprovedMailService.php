<?php

class ImprovedMailService {
    private $db;
    private $admin_email = 'accounts@cybaemtech.net';
    private $server_domain;
    private $from_email;
    private $from_name = 'Cybaem Tech License Management';
    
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
        
        $this->server_domain = $this->getServerDomain();
        $this->from_email = 'noreply@' . $this->server_domain;
    }
    
    private function getServerDomain() {
        if (!empty($_SERVER['HTTP_HOST'])) {
            $domain = $_SERVER['HTTP_HOST'];
            $domain = preg_replace('/:\d+$/', '', $domain);
            return $domain;
        }
        
        if (!empty($_SERVER['SERVER_NAME'])) {
            return $_SERVER['SERVER_NAME'];
        }
        
        return 'cybaemtech.net';
    }
    
    private function sanitizeHeader($input) {
        return str_replace(["\r", "\n", "%0a", "%0d"], '', $input);
    }
    
    private function generateMessageId() {
        return '<' . uniqid('mail-', true) . '@' . $this->server_domain . '>';
    }
    
    public function sendEmail($to, $subject, $message, $options = []) {
        $replyTo = $options['reply_to'] ?? $this->admin_email;
        $ccAdmin = $options['cc_admin'] ?? false;
        $isHtml = $options['is_html'] ?? true;
        $plainText = $options['plain_text'] ?? '';
        
        $to = $this->sanitizeHeader($to);
        $subject = $this->sanitizeHeader($subject);
        $replyTo = $this->sanitizeHeader($replyTo);
        
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log("Invalid recipient email: $to");
            return false;
        }
        
        $boundary = md5(uniqid(time()));
        
        $headers = "From: {$this->from_name} <{$this->from_email}>" . "\r\n";
        $headers .= "Reply-To: " . $replyTo . "\r\n";
        
        if ($ccAdmin) {
            $headers .= "Cc: " . $this->admin_email . "\r\n";
        }
        
        $headers .= "MIME-Version: 1.0" . "\r\n";
        
        if ($isHtml && !empty($plainText)) {
            $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"" . "\r\n";
        } elseif ($isHtml) {
            $headers .= "Content-Type: text/html; charset=UTF-8" . "\r\n";
        } else {
            $headers .= "Content-Type: text/plain; charset=UTF-8" . "\r\n";
        }
        
        $headers .= "Message-ID: " . $this->generateMessageId() . "\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
        $headers .= "X-Priority: 3" . "\r\n";
        $headers .= "Return-Path: {$this->from_email}" . "\r\n";
        
        if ($isHtml && !empty($plainText)) {
            $body = "--{$boundary}\r\n";
            $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
            $body .= $plainText . "\r\n\r\n";
            
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
            $body .= $message . "\r\n\r\n";
            
            $body .= "--{$boundary}--";
        } else {
            $body = $message;
        }
        
        $params = "-f" . $this->from_email;
        
        $success = mail($to, $subject, $body, $headers, $params);
        
        if ($success) {
            error_log("✅ Email sent successfully to: $to" . ($ccAdmin ? " (CC: {$this->admin_email})" : ""));
            return true;
        } else {
            $error = error_get_last();
            error_log("❌ Failed to send email to: $to - Error: " . ($error['message'] ?? 'Unknown error'));
            return false;
        }
    }
    
    public function sendLicenseNotification($license, $notificationType, $daysRemaining) {
        $subject = $this->generateSubject($license, $notificationType, $daysRemaining);
        $htmlBody = $this->generateHtmlBody($license, $notificationType, $daysRemaining);
        $plainText = $this->generatePlainText($license, $notificationType, $daysRemaining);
        
        $clientEmail = $license['client_email'] ?? null;
        $sent = false;
        
        if ($clientEmail && filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $sent = $this->sendEmail($clientEmail, $subject, $htmlBody, [
                'reply_to' => $this->admin_email,
                'cc_admin' => true,
                'is_html' => true,
                'plain_text' => $plainText
            ]);
        }
        
        if (!$clientEmail) {
            $sent = $this->sendEmail($this->admin_email, $subject, $htmlBody, [
                'reply_to' => $this->admin_email,
                'cc_admin' => false,
                'is_html' => true,
                'plain_text' => $plainText
            ]);
        }
        
        if ($sent) {
            $this->logNotification($license, $notificationType, $subject, 'sent');
        } else {
            $this->logNotification($license, $notificationType, $subject, 'failed');
        }
        
        return $sent;
    }
    
    private function generateSubject($license, $notificationType, $daysRemaining) {
        $toolName = $license['tool_name'] ?? 'License';
        
        if ($notificationType === 'expired') {
            return "License Expired: {$toolName}";
        } elseif ($daysRemaining <= 7) {
            return "Urgent: {$toolName} License Expiring in {$daysRemaining} Days";
        } else {
            return "Reminder: {$toolName} License Expiring in {$daysRemaining} Days";
        }
    }
    
    private function generatePlainText($license, $notificationType, $daysRemaining) {
        $toolName = $license['tool_name'] ?? 'Unknown Tool';
        $clientName = $license['client_name'] ?? 'Valued Customer';
        $expiryDate = $license['expiration_date'] ?? 'N/A';
        
        $text = "Dear {$clientName},\n\n";
        
        if ($notificationType === 'expired') {
            $text .= "Your license for {$toolName} has expired.\n\n";
        } else {
            $text .= "Your license for {$toolName} will expire in {$daysRemaining} days.\n\n";
        }
        
        $text .= "License Details:\n";
        $text .= "- Tool: {$toolName}\n";
        $text .= "- Expiry Date: {$expiryDate}\n\n";
        
        $text .= "Please contact us to renew your license.\n\n";
        $text .= "Best regards,\n";
        $text .= "Cybaem Tech License Management Team\n";
        $text .= "Email: {$this->admin_email}";
        
        return $text;
    }
    
    private function generateHtmlBody($license, $notificationType, $daysRemaining) {
        $toolName = htmlspecialchars($license['tool_name'] ?? 'Unknown Tool');
        $clientName = htmlspecialchars($license['client_name'] ?? 'Valued Customer');
        $expiryDate = htmlspecialchars($license['expiration_date'] ?? 'N/A');
        
        $urgencyColor = $daysRemaining <= 7 ? '#dc2626' : '#f59e0b';
        $urgencyText = $notificationType === 'expired' ? 'EXPIRED' : "Expiring in {$daysRemaining} Days";
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>License Notification</title>
</head>
<body style="margin: 0; padding: 0; font-family: Arial, sans-serif; background-color: #f3f4f6;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color: #f3f4f6; padding: 20px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                    
                    <tr>
                        <td style="background-color: #4f46e5; padding: 30px; text-align: center;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 24px;">License Notification</h1>
                        </td>
                    </tr>
                    
                    <tr>
                        <td style="padding: 30px;">
                            <p style="margin: 0 0 20px; color: #374151; font-size: 16px;">Dear ' . $clientName . ',</p>
                            
                            <div style="background-color: ' . $urgencyColor . '20; border-left: 4px solid ' . $urgencyColor . '; padding: 15px; margin: 20px 0;">
                                <p style="margin: 0; color: ' . $urgencyColor . '; font-weight: bold; font-size: 18px;">' . $urgencyText . '</p>
                            </div>
                            
                            <p style="margin: 20px 0; color: #374151; font-size: 16px; line-height: 1.6;">
                                Your license for <strong>' . $toolName . '</strong> ' . ($notificationType === 'expired' ? 'has expired' : 'will expire soon') . '.
                            </p>
                            
                            <table width="100%" style="margin: 20px 0; border-collapse: collapse;">
                                <tr>
                                    <td style="padding: 12px; background-color: #f9fafb; border-bottom: 1px solid #e5e7eb; color: #6b7280;">Tool Name:</td>
                                    <td style="padding: 12px; border-bottom: 1px solid #e5e7eb; color: #111827; font-weight: 500;">' . $toolName . '</td>
                                </tr>
                                <tr>
                                    <td style="padding: 12px; background-color: #f9fafb; border-bottom: 1px solid #e5e7eb; color: #6b7280;">Expiry Date:</td>
                                    <td style="padding: 12px; border-bottom: 1px solid #e5e7eb; color: #111827; font-weight: 500;">' . $expiryDate . '</td>
                                </tr>
                            </table>
                            
                            <p style="margin: 20px 0; color: #374151; font-size: 16px; line-height: 1.6;">
                                Please contact us to renew your license and avoid service interruption.
                            </p>
                            
                            <table width="100%" cellpadding="0" cellspacing="0" style="margin: 30px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="mailto:' . $this->admin_email . '" style="display: inline-block; background-color: #4f46e5; color: #ffffff; padding: 14px 28px; text-decoration: none; border-radius: 6px; font-weight: 500; font-size: 16px;">Contact Us to Renew</a>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <tr>
                        <td style="background-color: #f9fafb; padding: 20px; text-align: center; border-top: 1px solid #e5e7eb;">
                            <p style="margin: 0 0 10px; color: #6b7280; font-size: 14px;">Cybaem Tech License Management Team</p>
                            <p style="margin: 0; color: #9ca3af; font-size: 12px;">
                                Email: <a href="mailto:' . $this->admin_email . '" style="color: #4f46e5; text-decoration: none;">' . $this->admin_email . '</a>
                            </p>
                        </td>
                    </tr>
                    
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
        
        return $html;
    }
    
    private function logNotification($license, $notificationType, $subject, $status) {
        try {
            $sql = "INSERT INTO email_notifications 
                    (license_id, user_id, notification_type, subject, status, sent_at) 
                    VALUES (:license_id, :user_id, :notification_type, :subject, :status, NOW())";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':license_id' => $license['id'] ?? null,
                ':user_id' => $license['user_id'] ?? 1,
                ':notification_type' => $notificationType,
                ':subject' => $subject,
                ':status' => $status
            ]);
        } catch (PDOException $e) {
            error_log("Failed to log notification: " . $e->getMessage());
        }
    }
}
