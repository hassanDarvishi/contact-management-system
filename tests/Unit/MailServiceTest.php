<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\MailService;
use PHPUnit\Framework\TestCase;

/**
 * تست واحد سرویس ارسال ایمیل.
 */
class MailServiceTest extends TestCase
{
    /**
     * بررسی مدیریت تنظیمات ناقص SMTP.
     *
     * @return void
     */
    public function testSendAdminNotificationReturnsFalseWithInvalidConfig(): void
    {
        $mailService = new MailService([]);

        $result = $mailService->sendAdminNotification(
            1,
            'Ali Rezaei',
            'ali@example.com',
            'Test subject',
            'Test message'
        );

        $this->assertFalse($result);
    }
}
