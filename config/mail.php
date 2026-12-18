<?php
/**
 * Email Configuration — PHPMailer + Gmail SMTP
 *
 * Usage: require_once __DIR__ . '/../config/mail.php';
 *        $mailer = getMailer();
 *        $mailer->addAddress('user@example.com');
 *        $mailer->Subject = 'Test';
 *        $mailer->Body = 'Hello';
 *        $mailer->send();
 */

require_once __DIR__ . '/../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

function getMailer(): PHPMailer {
    $mail = new PHPMailer(true);

    // SMTP settings
    $mail->isSMTP();
    $mail->Host = getenv('MAIL_HOST') ?: 'smtp.gmail.com';
    $mail->SMTPAuth   = true;
    $mail->Username = getenv('MAIL_USERNAME') ?: '';
    $mail->Password = getenv('MAIL_PASSWORD') ?: '';
    if ($mail->Username === '' || $mail->Password === '') {
        throw new RuntimeException('MAIL_USERNAME and MAIL_PASSWORD must be configured to send email.');
    }
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    // Sender
    $mail->setFrom($mail->Username, 'CampusOne');

    // Email settings
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';

    return $mail;
}

