<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * مدیریت ارسال ایمیل‌های پروژه از طریق SMTP.
 */
class MailService
{
    /**
     * تنظیمات سرویس ایمیل.
     *
     * @var array<string, mixed>
     */
    private array $config;

    /**
     * دریافت تنظیمات سرویس ایمیل.
     *
     * @param array<string, mixed> $config تنظیمات SMTP
     * @return void
     */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * ارسال اطلاع‌رسانی ثبت پیام جدید به مدیر.
     *
     * @param int $messageId شناسه پیام ثبت‌شده
     * @param string $name نام فرستنده پیام
     * @param string $email ایمیل فرستنده پیام
     * @param string $subject موضوع پیام
     * @param string $message متن پیام
     * @return bool نتیجه ارسال ایمیل
     */
    public function sendAdminNotification(
        int $messageId, 
        string $name,
        string $email,
        string $subject,
        string $message
    ): bool {
        $mail = new PHPMailer(true);

        try {
            $this->validateConfiguration();

            $mail->isSMTP();
            $mail->Host = $this->config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $this->config['username'];
            $mail->Password = $this->config['password'];
            $mail->Port = $this->config['port'];
            $mail->CharSet = 'UTF-8';

            if ($this->config['encryption'] === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } elseif ($this->config['encryption'] === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            }

            $mail->setFrom(
                $this->config['from_address'],
                $this->config['from_name']
            );

            $mail->addAddress(
                $this->config['admin_address'],
                $this->config['admin_name']
            );

            $mail->addReplyTo($email, $name);

            $mail->isHTML(true);
            $mail->Subject = 'پیام جدید در سایت - ' . $subject;

            $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
            $safeSubject = htmlspecialchars($subject, ENT_QUOTES, 'UTF-8');
            $safeMessage = nl2br(
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8')
            );

            $mail->Body = "
                <div dir='rtl' style='font-family:Tahoma,sans-serif'>
                    <h2>پیام جدید دریافت شد</h2>
                    <p><strong>شناسه پیام:</strong> {$messageId}</p>
                    <p><strong>نام:</strong> {$safeName}</p>
                    <p><strong>ایمیل:</strong> {$safeEmail}</p>
                    <p><strong>موضوع:</strong> {$safeSubject}</p>
                    <hr>
                    <p><strong>متن پیام:</strong></p>
                    <p>{$safeMessage}</p>
                </div>
            ";

            $mail->AltBody =
                "پیام جدید\n" .
                "شناسه: {$messageId}\n" .
                "نام: {$name}\n" .
                "ایمیل: {$email}\n" .
                "موضوع: {$subject}\n\n" .
                "متن پیام:\n{$message}";

            $mail->send();

            return true;
        } catch (\Throwable $exception) {
            error_log(
                'Mail notification failed: ' . $exception->getMessage()
            );

            return false;
        }
    }

    /**
     * بررسی کامل بودن تنظیمات ضروری SMTP.
     *
     * @return void
     * @throws \RuntimeException اگر تنظیمات ضروری ناقص باشند
     */
    private function validateConfiguration(): void
    {
        $required = [
            'host',
            'port',
            'username',
            'password',
            'from_address',
            'admin_address',
        ];

        foreach ($required as $key) {
            if (
                !isset($this->config[$key]) ||
                $this->config[$key] === ''
            ) {
                throw new \RuntimeException(
                    'Missing mail configuration: ' . $key
                );
            }
        }
    }
}
