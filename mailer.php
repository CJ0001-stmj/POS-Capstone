<?php
// Thin wrapper around bundled PHPMailer to send the OTP email.
// Requires: Exception.php, SMTP.php, PHPMailer.php, mail_config.php all in same dir.

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/mail_config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Send a 6-digit OTP code to $toEmail.
 * Returns true on success, false on failure (check error_log for details).
 */
function send_otp_email(string $toEmail, string $code): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_USER, SMTP_FROM_NAME);
        $mail->addAddress($toEmail);

        $mail->isHTML(true);
        $mail->Subject = 'Your verification code';
        $mail->Body    = '<p>Your login verification code is:</p>'
            . '<p style="font-size:28px;font-weight:800;letter-spacing:4px;">' . htmlspecialchars($code) . '</p>'
            . '<p>This code expires in 5 minutes. If you did not try to log in, ignore this email.</p>';
        $mail->AltBody = "Your login verification code is: $code (expires in 5 minutes)";

        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        error_log('OTP email failed: ' . $mail->ErrorInfo);
        return false;
    }
}
