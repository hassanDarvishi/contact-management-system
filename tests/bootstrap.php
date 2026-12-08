<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require_once dirname(__DIR__) . '/vendor/autoload.php';

/**
 * بارگذاری تنظیمات محیطی پروژه برای اجرای تست‌ها.
 *
 * متغیرهای محیطی که PHPUnit تعریف کرده است،
 * توسط فایل .env بازنویسی نمی‌شوند.
 */
$projectRoot = dirname(__DIR__);

if (file_exists($projectRoot . '/.env')) {
    Dotenv::createImmutable($projectRoot)->safeLoad();
}

/**
 * اطمینان از فعال بودن محیط تست و اتصال SQLite.
 */
if (($_ENV['APP_ENV'] ?? '') !== 'testing') {
    throw new RuntimeException(
        'محیط اجرای تست فعال نیست.'
    );
}

if (($_ENV['DB_CONNECTION'] ?? '') !== 'sqlite') {
    throw new RuntimeException(
        'اتصال SQLite برای اجرای تست‌ها فعال نشده است.'
    );
}
