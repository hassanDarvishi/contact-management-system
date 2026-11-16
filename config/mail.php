<?php

declare(strict_types=1);

/**
 * تنظیمات سرویس ایمیل پروژه.
 */

return [
    'host' => $_ENV['MAIL_HOST'] ?? '',
    'port' => (int) ($_ENV['MAIL_PORT'] ?? 2525),
    'username' => $_ENV['MAIL_USERNAME'] ?? '',
    'password' => $_ENV['MAIL_PASSWORD'] ?? '',
    'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',

    'from_address' => $_ENV['MAIL_FROM_ADDRESS'] ?? '',
    'from_name' => $_ENV['MAIL_FROM_NAME'] ?? 'Contact Management System',

    'admin_address' => $_ENV['MAIL_ADMIN_ADDRESS'] ?? '',
    'admin_name' => $_ENV['MAIL_ADMIN_NAME'] ?? 'مدیر سایت',
];
