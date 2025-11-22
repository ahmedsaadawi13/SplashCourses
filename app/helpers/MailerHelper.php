// FILE: /app/helpers/MailerHelper.php
<?php

class MailerHelper
{
    private $logFile;

    public function __construct()
    {
        $this->logFile = __DIR__ . '/../../storage/logs/email_log.txt';

        // Create log directory if it doesn't exist
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }

    public function send($to, $subject, $body, $fromName = 'SplashCourses', $fromEmail = 'noreply@splashcourses.com')
    {
        // In a real application, integrate with an email service like:
        // - PHPMailer
        // - SendGrid
        // - Mailgun
        // - Amazon SES

        // For now, log emails to file
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'to' => $to,
            'from' => "{$fromName} <{$fromEmail}>",
            'subject' => $subject,
            'body' => $body
        ];

        $logText = "\n" . str_repeat('=', 80) . "\n";
        $logText .= "Email Log Entry - " . $logEntry['timestamp'] . "\n";
        $logText .= str_repeat('-', 80) . "\n";
        $logText .= "To: " . $logEntry['to'] . "\n";
        $logText .= "From: " . $logEntry['from'] . "\n";
        $logText .= "Subject: " . $logEntry['subject'] . "\n";
        $logText .= "Body:\n" . $logEntry['body'] . "\n";
        $logText .= str_repeat('=', 80) . "\n";

        file_put_contents($this->logFile, $logText, FILE_APPEND);

        return true;
    }

    public function sendEnrollmentConfirmation($student, $course, $tenant)
    {
        $subject = "Welcome to {$course['title']}!";

        $body = "Hi {$student['name']},\n\n";
        $body .= "Thank you for enrolling in {$course['title']}!\n\n";
        $body .= "You can start learning right away by visiting your student dashboard.\n\n";
        $body .= "Course Details:\n";
        $body .= "- Title: {$course['title']}\n";
        $body .= "- Level: {$course['level']}\n\n";
        $body .= "Happy learning!\n\n";
        $body .= "Best regards,\n";
        $body .= "{$tenant['name']} Team";

        return $this->send($student['email'], $subject, $body, $tenant['name']);
    }

    public function sendCertificateNotification($student, $course, $certificateCode, $tenant)
    {
        $subject = "Congratulations! You've earned a certificate!";

        $body = "Hi {$student['name']},\n\n";
        $body .= "Congratulations on completing {$course['title']}!\n\n";
        $body .= "You have been awarded a certificate of completion.\n\n";
        $body .= "Certificate Code: {$certificateCode}\n";
        $body .= "You can view and download your certificate from your dashboard.\n\n";
        $body .= "Keep up the great work!\n\n";
        $body .= "Best regards,\n";
        $body .= "{$tenant['name']} Team";

        return $this->send($student['email'], $subject, $body, $tenant['name']);
    }

    public function sendPasswordReset($user, $resetToken)
    {
        $subject = "Password Reset Request";

        $resetLink = "http://localhost/reset-password?token={$resetToken}";

        $body = "Hi {$user['name']},\n\n";
        $body .= "We received a request to reset your password.\n\n";
        $body .= "Click the link below to reset your password:\n";
        $body .= $resetLink . "\n\n";
        $body .= "If you didn't request this, please ignore this email.\n\n";
        $body .= "This link will expire in 1 hour.\n\n";
        $body .= "Best regards,\n";
        $body .= "SplashCourses Team";

        return $this->send($user['email'], $subject, $body);
    }

    public function sendPaymentConfirmation($student, $order, $tenant)
    {
        $subject = "Payment Confirmation - Order #{$order['order_number']}";

        $body = "Hi {$student['name']},\n\n";
        $body .= "Thank you for your purchase!\n\n";
        $body .= "Order Details:\n";
        $body .= "- Order Number: {$order['order_number']}\n";
        $body .= "- Amount: \${$order['total_amount']} {$order['currency']}\n";
        $body .= "- Payment Method: {$order['payment_method']}\n";
        $body .= "- Date: " . date('M d, Y', strtotime($order['paid_at'])) . "\n\n";
        $body .= "You can access your purchased content from your dashboard.\n\n";
        $body .= "Best regards,\n";
        $body .= "{$tenant['name']} Team";

        return $this->send($student['email'], $subject, $body, $tenant['name']);
    }
}
