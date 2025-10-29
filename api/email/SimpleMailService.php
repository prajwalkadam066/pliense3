<?php
/**
 * Simple Email Service using PHP mail() function
 * IMPROVED VERSION - Emails will arrive in INBOX, not SPAM
 * No SMTP, No SendGrid, No external services required
 * Sends emails to both client and admin automatically
 */

class SimpleMailService {
    private $db;
    private $admin_email = 'accounts@cybaemtech.net';
    private $from_email = 'noreply@cybaemtech.net';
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
    }
    
    private function generateMessageId() {
        return '<' . uniqid('msg-', true) . '@cybaemtech.net>';
    }
    
    /**
     * Send email using PHP's mail() function with IMPROVED HEADERS for inbox delivery
     */
    public function sendEmail($to, $subject, $htmlBody, $ccAdmin = true) {
        $plainText = strip_tags($htmlBody);
        $plainText = html_entity_decode($plainText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $plainText = preg_replace('/\s+/', ' ', trim($plainText));
        
        $boundary = '----=_NextPart_' . md5(uniqid(time()));
        
        $headers = [];
        $headers[] = "From: {$this->from_name} <{$this->from_email}>";
        $headers[] = "Reply-To: {$this->admin_email}";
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
        
        $emailBody = "--{$boundary}\r\n";
        $emailBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $emailBody .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $emailBody .= quoted_printable_encode($plainText) . "\r\n\r\n";
        
        $emailBody .= "--{$boundary}\r\n";
        $emailBody .= "Content-Type: text/html; charset=UTF-8\r\n";
        $emailBody .= "Content-Transfer-Encoding: quoted-printable\r\n\r\n";
        $emailBody .= quoted_printable_encode($htmlBody) . "\r\n\r\n";
        
        $emailBody .= "--{$boundary}--";
        
        $headerString = implode("\r\n", $headers);
        
        $params = "-f{$this->from_email} -r{$this->from_email}";
        
        $success = @mail($to, $subject, $emailBody, $headerString, $params);
        
        if ($success) {
            error_log("✅ Email sent successfully to: $to" . ($ccAdmin ? " (CC: {$this->admin_email})" : ""));
            return true;
        } else {
            error_log("❌ Failed to send email to: $to");
            return false;
        }
    }
    
    /**
     * Send notification email for license expiration
     */
    public function sendLicenseNotification($license, $notificationType, $daysRemaining) {
        $subject = $this->generateSubject($license, $notificationType, $daysRemaining);
        $htmlBody = $this->generateHtmlBody($license, $notificationType, $daysRemaining);
        
        $clientEmail = $license['client_email'] ?? null;
        $sent = false;
        
        if ($clientEmail && filter_var($clientEmail, FILTER_VALIDATE_EMAIL)) {
            $sent = $this->sendEmail($clientEmail, $subject, $htmlBody, true);
        }
        
        if (!$clientEmail) {
            $sent = $this->sendEmail($this->admin_email, $subject, $htmlBody, false);
        }
        
        if ($sent) {
            $this->logNotification($license, $notificationType, $subject, 'sent');
        } else {
            $this->logNotification($license, $notificationType, $subject, 'failed');
        }
        
        return $sent;
    }
    
    /**
     * Generate email subject
     */
    private function generateSubject($license, $type, $days) {
        $toolName = $license['tool_name'] ?? 'License';
        
        if ($days == 0) {
            return "URGENT: {$toolName} License Expires TODAY!";
        } elseif ($days == 1) {
            return "URGENT: {$toolName} License Expires TOMORROW!";
        } elseif ($days < 0) {
            return "EXPIRED: {$toolName} License Has Expired";
        } else {
            return "REMINDER: {$toolName} License Expires in {$days} Days";
        }
    }
    
    /**
     * Generate HTML email body with professional template
     */
    private function generateHtmlBody($license, $type, $days) {
        $toolName = htmlspecialchars($license['tool_name'] ?? 'N/A');
        $vendor = htmlspecialchars($license['vendor'] ?? 'N/A');
        $serialNo = htmlspecialchars($license['serial_no'] ?? 'N/A');
        $expirationDate = date('d M Y', strtotime($license['expiration_date']));
        $clientName = htmlspecialchars($license['client_name'] ?? 'Valued Customer');
        $quantity = $license['quantity'] ?? 1;
        $cost = $license['total_cost'] ?? 0;
        $currency = $license['currency_code'] ?? 'INR';
        
        $urgencyClass = 'normal';
        $urgencyText = 'Reminder';
        $urgencyColor = '#3b82f6';
        
        if ($days < 0) {
            $urgencyClass = 'expired';
            $urgencyText = 'EXPIRED';
            $urgencyColor = '#dc3545';
        } elseif ($days <= 1) {
            $urgencyClass = 'critical';
            $urgencyText = 'CRITICAL';
            $urgencyColor = '#dc3545';
        } elseif ($days <= 7) {
            $urgencyClass = 'urgent';
            $urgencyText = 'URGENT';
            $urgencyColor = '#ff6b6b';
        } elseif ($days <= 15) {
            $urgencyClass = 'warning';
            $urgencyText = 'WARNING';
            $urgencyColor = '#ffc107';
        }
        
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>License Expiration Notice</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; padding: 0; background-color: #f4f4f4;">
    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px 20px; text-align: center;">
        <h1 style="margin: 0; font-size: 28px;">🔐 License Management System</h1>
        <p style="margin: 10px 0 0 0; font-size: 16px;">Cybaem Tech</p>
    </div>
    
    <div style="background: white; padding: 30px 20px; margin: 20px 0;">
        <div style="background: ' . ($days < 0 ? '#f8d7da' : ($days <= 7 ? '#fff3cd' : '#d1ecf1')) . '; 
                    border-left: 4px solid ' . $urgencyColor . '; 
                    padding: 15px; 
                    margin-bottom: 20px;">
            <h2 style="margin: 0 0 10px 0; color: ' . $urgencyColor . ';">⚠️ ' . $urgencyText . ': License Expiration Notice</h2>
            <p style="margin: 0; font-size: 14px;">This is an automated notification from Cybaem Tech License Management System</p>
        </div>
        
        <p style="font-size: 16px;">Dear <strong>' . $clientName . '</strong>,</p>
        
        <p style="font-size: 15px;">' . 
        ($days < 0 
            ? 'Your software license has <strong style="color: #dc3545;">EXPIRED</strong>. Please take immediate action to renew.' 
            : ($days == 0 
                ? 'Your software license <strong style="color: #dc3545;">expires TODAY</strong>!'
                : ($days == 1
                    ? 'Your software license <strong style="color: #dc3545;">expires TOMORROW</strong>!'
                    : 'Your software license will expire in <strong style="color: ' . $urgencyColor . ';">' . $days . ' days</strong>.'
                )
            )
        ) . '</p>
        
        <table style="width: 100%; border-collapse: collapse; margin: 25px 0; background: #f9f9f9; border-radius: 8px; overflow: hidden;">
            <tr style="background: #667eea; color: white;">
                <td colspan="2" style="padding: 15px; font-size: 18px; font-weight: bold;">📋 License Details</td>
            </tr>
            <tr>
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd; font-weight: bold; width: 40%;">Tool/Software Name:</td>
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd;">' . $toolName . '</td>
            </tr>
            <tr style="background: white;">
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd; font-weight: bold;">Vendor:</td>
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd;">' . $vendor . '</td>
            </tr>
            <tr>
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd; font-weight: bold;">Expiration Date:</td>
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd; color: ' . $urgencyColor . '; font-weight: bold;">' . $expirationDate . '</td>
            </tr>
            <tr style="background: white;">
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd; font-weight: bold;">Days Remaining:</td>
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd; color: ' . $urgencyColor . '; font-weight: bold; font-size: 18px;">' . ($days < 0 ? 'EXPIRED' : $days . ' days') . '</td>
            </tr>
            <tr>
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd; font-weight: bold;">Quantity:</td>
                <td style="padding: 12px 15px; border-bottom: 1px solid #ddd;">' . $quantity . ' license(s)</td>
            </tr>
            <tr style="background: white;">
                <td style="padding: 12px 15px; font-weight: bold;">Total Cost:</td>
                <td style="padding: 12px 15px;">' . $currency . ' ' . number_format($cost, 2) . '</td>
            </tr>
        </table>
        
        <div style="background: ' . ($days < 0 ? '#f8d7da' : '#e7f3ff') . '; 
                    padding: 20px; 
                    border-radius: 8px; 
                    margin: 25px 0; 
                    text-align: center;">
            <h3 style="margin: 0 0 15px 0; color: ' . $urgencyColor . ';">⏰ Action Required</h3>
            <p style="margin: 0 0 20px 0; font-size: 15px;">' . 
            ($days < 0 
                ? 'Your license has expired. Please contact us immediately to renew and avoid service interruption.'
                : 'Please initiate the renewal process to ensure uninterrupted service.'
            ) . '</p>
            <a href="mailto:' . $this->admin_email . '?subject=License Renewal Request - ' . $toolName . '" 
               style="display: inline-block; 
                      padding: 15px 40px; 
                      background: ' . $urgencyColor . '; 
                      color: white; 
                      text-decoration: none; 
                      border-radius: 5px; 
                      font-weight: bold; 
                      font-size: 16px;">
                📧 Contact for Renewal
            </a>
        </div>
        
        <p style="font-size: 14px; color: #666; margin-top: 30px;">
            If you have already initiated the renewal process or have any questions, please contact us at 
            <a href="mailto:' . $this->admin_email . '" style="color: #667eea;">' . $this->admin_email . '</a>
        </p>
        
        <p style="font-size: 15px; margin-top: 25px;">
            Best regards,<br>
            <strong>Cybaem Tech Team</strong><br>
            License Management Department
        </p>
    </div>
    
    <div style="background: #333; color: #fff; padding: 20px; text-align: center; font-size: 12px;">
        <p style="margin: 0 0 10px 0;">This is an automated email from Cybaem Tech License Management System</p>
        <p style="margin: 0 0 10px 0;">📧 Support: <a href="mailto:' . $this->admin_email . '" style="color: #7c9eff;">' . $this->admin_email . '</a></p>
        <p style="margin: 0; color: #999;">To unsubscribe from these notifications, please contact ' . $this->admin_email . '</p>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Log notification in database
     */
    private function logNotification($license, $type, $subject, $status) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO notification_history 
                (license_id, user_id, notification_type, subject, recipient_email, status, sent_at) 
                VALUES (:license_id, :user_id, :notification_type, :subject, :recipient_email, :status, NOW())
            ");
            
            $stmt->execute([
                ':license_id' => $license['id'] ?? null,
                ':user_id' => $license['user_id'] ?? 1,
                ':notification_type' => $type,
                ':subject' => $subject,
                ':recipient_email' => $license['client_email'] ?? $this->admin_email,
                ':status' => $status
            ]);
        } catch (PDOException $e) {
            error_log("Failed to log notification: " . $e->getMessage());
        }
    }
    
    /**
     * Send daily notifications based on notification settings
     * This is the main function called by check-expiring-licenses.php
     */
    public function sendDailyNotifications() {
        $results = [
            'sent' => 0,
            'failed' => 0,
            'total' => 0,
            'details' => []
        ];
        
        try {
            $settings = $this->getNotificationSettings();
            $today = date('Y-m-d');
            
            $stmt = $this->db->prepare("
                SELECT 
                    lp.*,
                    c.name as client_name,
                    c.email as client_email,
                    DATEDIFF(lp.expiration_date, :today) as days_remaining
                FROM license_purchases lp
                LEFT JOIN clients c ON lp.client_id = c.id
                WHERE lp.expiration_date >= DATE_SUB(:today2, INTERVAL 1 DAY)
                ORDER BY lp.expiration_date ASC
            ");
            
            $stmt->execute([
                ':today' => $today,
                ':today2' => $today
            ]);
            
            $licenses = $stmt->fetchAll();
            
            foreach ($licenses as $license) {
                $daysRemaining = (int)$license['days_remaining'];
                
                $shouldNotify = false;
                $notificationType = 'reminder';
                
                if ($daysRemaining < 0 && isset($settings['notify_expired']) && $settings['notify_expired']) {
                    $shouldNotify = !$this->wasNotifiedToday($license['id'], 'expired');
                    $notificationType = 'expired';
                } elseif ($daysRemaining == 0 && isset($settings['notify_0_days']) && $settings['notify_0_days']) {
                    $shouldNotify = !$this->wasNotifiedToday($license['id'], '0_days');
                    $notificationType = '0_days';
                } elseif ($daysRemaining == 1 && isset($settings['notify_1_days']) && $settings['notify_1_days']) {
                    $shouldNotify = !$this->wasNotifiedToday($license['id'], '1_days');
                    $notificationType = '1_days';
                } elseif ($daysRemaining == 5 && isset($settings['notify_5_days']) && $settings['notify_5_days']) {
                    $shouldNotify = !$this->wasNotifiedToday($license['id'], '5_days');
                    $notificationType = '5_days';
                } elseif ($daysRemaining == 7 && isset($settings['notify_7_days']) && $settings['notify_7_days']) {
                    $shouldNotify = !$this->wasNotifiedToday($license['id'], '7_days');
                    $notificationType = '7_days';
                } elseif ($daysRemaining == 15 && isset($settings['notify_15_days']) && $settings['notify_15_days']) {
                    $shouldNotify = !$this->wasNotifiedToday($license['id'], '15_days');
                    $notificationType = '15_days';
                } elseif ($daysRemaining == 30 && isset($settings['notify_30_days']) && $settings['notify_30_days']) {
                    $shouldNotify = !$this->wasNotifiedToday($license['id'], '30_days');
                    $notificationType = '30_days';
                } elseif ($daysRemaining == 45 && isset($settings['notify_45_days']) && $settings['notify_45_days']) {
                    $shouldNotify = !$this->wasNotifiedToday($license['id'], '45_days');
                    $notificationType = '45_days';
                }
                
                if ($shouldNotify) {
                    $results['total']++;
                    
                    $sent = $this->sendLicenseNotification($license, $notificationType, $daysRemaining);
                    
                    if ($sent) {
                        $results['sent']++;
                        $results['details'][] = [
                            'license' => $license['tool_name'],
                            'client' => $license['client_name'],
                            'days_remaining' => $daysRemaining,
                            'status' => 'sent'
                        ];
                    } else {
                        $results['failed']++;
                        $results['details'][] = [
                            'license' => $license['tool_name'],
                            'client' => $license['client_name'],
                            'days_remaining' => $daysRemaining,
                            'status' => 'failed'
                        ];
                    }
                }
            }
            
        } catch (PDOException $e) {
            error_log("Error in sendDailyNotifications: " . $e->getMessage());
            throw $e;
        }
        
        return $results;
    }
    
    /**
     * Get notification settings from database
     */
    private function getNotificationSettings() {
        try {
            $stmt = $this->db->query("SELECT * FROM notification_settings LIMIT 1");
            $settings = $stmt->fetch();
            
            if (!$settings) {
                return [
                    'notify_45_days' => true,
                    'notify_30_days' => true,
                    'notify_15_days' => true,
                    'notify_7_days' => true,
                    'notify_5_days' => true,
                    'notify_1_days' => true,
                    'notify_0_days' => true,
                    'notify_expired' => true
                ];
            }
            
            return $settings;
        } catch (PDOException $e) {
            error_log("Error fetching notification settings: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Check if license was already notified today
     */
    private function wasNotifiedToday($licenseId, $notificationType) {
        try {
            $stmt = $this->db->prepare("
                SELECT COUNT(*) as count 
                FROM notification_history 
                WHERE license_id = :license_id 
                AND notification_type = :notification_type 
                AND DATE(sent_at) = CURDATE()
                AND status = 'sent'
            ");
            
            $stmt->execute([
                ':license_id' => $licenseId,
                ':notification_type' => $notificationType
            ]);
            
            $result = $stmt->fetch();
            return $result['count'] > 0;
        } catch (PDOException $e) {
            error_log("Error checking notification history: " . $e->getMessage());
            return false;
        }
    }
}
