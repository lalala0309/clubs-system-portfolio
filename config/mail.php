<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/environment.php';

/**
 * Gửi thông báo đặt sân qua SMTP; giữ nguyên kết quả true/false cho nơi gọi.
 */
function sendBookingMail($to, $subject, $html)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();

        $mail->Host = clubsEnv('MAIL_HOST', '');
        $mail->SMTPAuth = true;

        $mail->Username = clubsEnv('MAIL_USERNAME', '');
        $mail->Password = clubsEnv('MAIL_PASSWORD', '');

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int) clubsEnv('MAIL_PORT', '587');

        $mail->CharSet = 'UTF-8';

        $mail->setFrom(
            clubsEnv('MAIL_USERNAME', ''),
            clubsEnv('MAIL_FROM_NAME', '')
        );

        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;

        $mail->send();

        return true;

    } catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}
