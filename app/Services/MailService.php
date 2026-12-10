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
    /**
     * ارسال پاسخ مدیر به ایمیل کاربر.
     *
     * @param int $messageId شناسه پیام اصلی
     * @param string $name نام دریافت‌کننده
     * @param string $email ایمیل دریافت‌کننده
     * @param string $subject موضوع پیام اصلی
     * @param string $reply متن پاسخ مدیر
     * @return bool نتیجه ارسال ایمیل
     * @throws \RuntimeException در صورت ناقص بودن تنظیمات SMTP
     */
    public function sendReplyToUser(
        int $messageId,
        string $name,
        string $email,
        string $subject,
        string $reply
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
            $mail->addAddress($email, $name);

            $mail->addReplyTo(
                $this->config['admin_address'],
                $this->config['admin_name']
            );
            $mail->isHTML(true);
            $mail->Subject = 'پاسخ به پیام شما' . $subject;

            $safeName = htmlspecialchars(
                $name,
                ENT_QUOTES,
                'UTF-8'
            );
            $safeSubject = htmlspecialchars(
                $subject,
                ENT_QUOTES,
                'UTF-8'
            );

            $safeReply = nl2br(
                htmlspecialchars($reply, ENT_QUOTES, 'UTF-8')
            );
            $mail->Body = "
                <div dir='rtl' style='font-family:Tahoma,sans-serif'>
                    <h2>پاسخ به پیام شما</h2>

                    <p>سلام {$safeName}،</p>

                    <p>
                        در پاسخ به پیام شما با موضوع
                        <strong>{$safeSubject}</strong>:
                    </p>
                                        <hr>

                    <p><strong>پاسخ مدیر:</strong></p>
                    <p>{$safeReply}</p>

                    <hr>

                    <p>شناسه پیام: {$messageId}</p>

                    <p>با احترام،<br>تیم پشتیبانی</p>
                </div>
            ";
            $mail->AltBody =
                "سلام {$name}\n\n" .
                "پاسخ به پیام شما با موضوع: {$subject}\n\n" .
                "پاسخ مدیر:\n{$reply}\n\n" .
                "شناسه پیام: {$messageId}\n\n" .
                "با احترام، تیم پشتیبانی";

            $mail->send();

            return true;
        } catch (\Throwable $exception) {
            error_log(
                'Mail reply failed: ' .
                    $exception->getMessage() .
                    ' | PHPMailer Error: ' .
                    $mail->ErrorInfo
            );

            return false;
        }
    }
}
