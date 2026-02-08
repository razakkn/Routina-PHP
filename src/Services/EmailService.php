<?php

namespace Routina\Services;

/**
 * Email service for sending transactional emails.
 * Uses PHP's mail() function by default, can be extended for SMTP.
 */
class EmailService
{
    private static ?array $config = null;

    /**
     * Sanitize a display name for safe use in email content.
     * Prevents email header injection and HTML injection.
     * 
     * @param string $name The display name to sanitize
     * @return string Sanitized display name
     */
    public static function sanitizeDisplayName(string $name): string
    {
        // Remove newlines, carriage returns, and angle brackets that could enable injection
        $sanitized = preg_replace('/[\r\n<>]/', '', $name);
        // Remove any null bytes
        $sanitized = str_replace("\0", '', $sanitized);
        // Limit length to prevent buffer issues
        $sanitized = mb_substr($sanitized, 0, 100);
        // HTML encode for safe display in email body
        return htmlspecialchars($sanitized, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Get application configuration.
     */
    private static function getConfig(): array
    {
        if (self::$config === null) {
            $configFile = __DIR__ . '/../../config/config.php';
            if (file_exists($configFile)) {
                self::$config = require $configFile;
            } else {
                self::$config = [];
            }
        }
        return self::$config;
    }

    /**
     * Get the application name.
     */
    private static function getAppName(): string
    {
        $config = self::getConfig();
        return $config['app_name'] ?? 'Routina';
    }

    /**
     * Get the application URL.
     */
    private static function getAppUrl(): string
    {
        $config = self::getConfig();
        return rtrim($config['app_url'] ?? 'http://localhost', '/');
    }

    /**
     * Get the from email address.
     */
    private static function getFromEmail(): string
    {
        $config = self::getConfig();
        return $config['mail_from'] ?? 'noreply@routina.app';
    }

    /**
     * Sanitize a string for safe inclusion in HTML email content.
     * 
     * @param string $input User-provided string
     * @return string Sanitized string safe for HTML
     */
    private static function sanitizeForHtml(string $input): string
    {
        // Remove any potential script tags and encode HTML entities
        $sanitized = strip_tags($input);
        return htmlspecialchars($sanitized, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Send an email.
     *
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $htmlBody HTML body content
     * @param string|null $textBody Plain text fallback (auto-generated if null)
     * @return bool True on success
     */
    public static function send(string $to, string $subject, string $htmlBody, ?string $textBody = null): bool
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log("EmailService: Invalid recipient email: {$to}");
            return false;
        }

        $appName = self::getAppName();
        $fromEmail = self::getFromEmail();
        
        // Generate plain text if not provided
        if ($textBody === null) {
            $textBody = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $htmlBody));
            $textBody = html_entity_decode($textBody, ENT_QUOTES, 'UTF-8');
            $textBody = preg_replace('/\n{3,}/', "\n\n", $textBody);
        }

        // Use cryptographically secure random bytes for boundary (avoid MD5)
        $boundary = bin2hex(random_bytes(16));

        $headers = [
            "From: {$appName} <{$fromEmail}>",
            "Reply-To: {$fromEmail}",
            "MIME-Version: 1.0",
            "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
            "X-Mailer: PHP/" . phpversion(),
        ];

        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $body .= $textBody . "\r\n\r\n";
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $body .= $htmlBody . "\r\n\r\n";
        $body .= "--{$boundary}--";

        $result = @mail($to, $subject, $body, implode("\r\n", $headers));
        
        if (!$result) {
            error_log("EmailService: Failed to send email to {$to} - Subject: {$subject}");
        }

        return $result;
    }

    /**
     * Send account deletion scheduled notification.
     *
     * @param string $email User's email
     * @param string $displayName User's display name
     * @param string $deletionDate When the account will be permanently deleted
     * @param string $cancellationToken Token to cancel deletion
     * @return bool True on success
     */
    public static function sendAccountDeletionScheduled(
        string $email,
        string $displayName,
        string $deletionDate,
        string $cancellationToken
    ): bool {
        $appName = self::getAppName();
        $appUrl = self::getAppUrl();
        $cancelUrl = $appUrl . '/account/cancel-deletion?token=' . urlencode($cancellationToken);
        
        // Sanitize user-provided content to prevent HTML injection
        $safeDisplayName = self::sanitizeForHtml($displayName);
        $safeDeletionDate = self::sanitizeForHtml($deletionDate);
        
        $subject = "{$appName} - Account Deletion Scheduled";
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; padding: 20px 0; border-bottom: 2px solid #dc3545; }
        .content { padding: 30px 0; }
        .warning-box { background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; padding: 16px; margin: 20px 0; }
        .btn { display: inline-block; padding: 12px 24px; background: #28a745; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; }
        .btn-danger { background: #6c757d; }
        .footer { text-align: center; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="color: #dc3545; margin: 0;">⚠️ Account Deletion Scheduled</h1>
        </div>
        <div class="content">
            <p>Hi {$safeDisplayName},</p>
            
            <p>Your {$appName} account deletion has been scheduled as requested.</p>
            
            <div class="warning-box">
                <strong>⏰ Your account will be permanently deleted on:</strong><br>
                <span style="font-size: 18px; font-weight: bold;">{$safeDeletionDate}</span>
            </div>
            
            <p>Until that date, your account is deactivated and you won't be able to log in. All your data remains intact.</p>
            
            <h3>Changed your mind?</h3>
            <p>If you want to keep your account, you can cancel the deletion at any time before the scheduled date:</p>
            
            <p style="text-align: center; margin: 30px 0;">
                <a href="{$cancelUrl}" class="btn">🔄 Cancel Deletion & Restore Account</a>
            </p>
            
            <p style="color: #666; font-size: 14px;">Or copy this link: <br>{$cancelUrl}</p>
            
            <h3>What happens next?</h3>
            <ul>
                <li>After the scheduled date, all your data will be permanently erased</li>
                <li>This includes: profile, journals, finances, vehicles, vacations, health records, calendar, and family tree</li>
                <li>This action cannot be undone once completed</li>
            </ul>
        </div>
        <div class="footer">
            <p>If you didn't request this deletion, please <a href="{$cancelUrl}">cancel it immediately</a> and secure your account.</p>
            <p>&copy; {$appName}</p>
        </div>
    </div>
</body>
</html>
HTML;

        return self::send($email, $subject, $html);
    }

    /**
     * Send account deletion completed notification.
     *
     * @param string $email User's email
     * @param string $displayName User's display name
     * @return bool True on success
     */
    public static function sendAccountDeleted(string $email, string $displayName): bool
    {
        $appName = self::getAppName();
        
        // Sanitize user-provided content
        $safeDisplayName = self::sanitizeForHtml($displayName);
        
        $subject = "{$appName} - Your Account Has Been Deleted";
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; padding: 20px 0; }
        .content { padding: 30px 0; }
        .footer { text-align: center; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="color: #333; margin: 0;">Account Deleted</h1>
        </div>
        <div class="content">
            <p>Hi {$safeDisplayName},</p>
            
            <p>Your {$appName} account has been permanently deleted as scheduled.</p>
            
            <p>All your personal data has been removed from our systems, including:</p>
            <ul>
                <li>Profile information and settings</li>
                <li>Journal entries and memories</li>
                <li>Financial records and transactions</li>
                <li>Vehicle and vacation records</li>
                <li>Health and calendar data</li>
                <li>Family tree information</li>
            </ul>
            
            <p>We're sorry to see you go. If you ever want to come back, you're always welcome to create a new account.</p>
            
            <p>Thank you for being part of {$appName}.</p>
        </div>
        <div class="footer">
            <p>&copy; {$appName}</p>
        </div>
    </div>
</body>
</html>
HTML;

        return self::send($email, $subject, $html);
    }

    /**
     * Send account restoration confirmation.
     *
     * @param string $email User's email
     * @param string $displayName User's display name
     * @return bool True on success
     */
    public static function sendAccountRestored(string $email, string $displayName): bool
    {
        $appName = self::getAppName();
        $appUrl = self::getAppUrl();
        
        // Sanitize user-provided content
        $safeDisplayName = self::sanitizeForHtml($displayName);
        
        $subject = "{$appName} - Account Restored Successfully";
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { text-align: center; padding: 20px 0; }
        .content { padding: 30px 0; }
        .btn { display: inline-block; padding: 12px 24px; background: #28a745; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; }
        .footer { text-align: center; padding-top: 20px; border-top: 1px solid #eee; color: #666; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1 style="color: #28a745; margin: 0;">✅ Account Restored!</h1>
        </div>
        <div class="content">
            <p>Hi {$safeDisplayName},</p>
            
            <p>Great news! Your {$appName} account has been successfully restored.</p>
            
            <p>The scheduled deletion has been cancelled and all your data is intact. You can now log in and continue using your account as normal.</p>
            
            <p style="text-align: center; margin: 30px 0;">
                <a href="{$appUrl}/login" class="btn">🔑 Log In Now</a>
            </p>
            
            <p>If you didn't request this restoration, please secure your account by changing your password immediately.</p>
        </div>
        <div class="footer">
            <p>&copy; {$appName}</p>
        </div>
    </div>
</body>
</html>
HTML;

        return self::send($email, $subject, $html);
    }
}
