<?php

declare(strict_types=1);

use App\Core\Database;


/**
 * ایجاد اولین حساب مدیر سیستم.
 *
 * اطلاعات مدیر از متغیرهای محیطی خوانده می‌شوند.
 * رمز عبور پیش از ذخیره‌سازی هش می‌شود.
 */
class AdminSeeder
{
    /**
     * اجرای Seeder و ایجاد حساب مدیر در صورت نبودن آن.
     *
     * @return void
     * @throws RuntimeException در صورت ناقص بودن تنظیمات
     */

    public function run(): void
    {
        $name = $_ENV['ADMIN_NAME'] ?? '';
        $email = $_ENV['ADMIN_EMAIL'] ?? '';
        $password = $_ENV['ADMIN_PASSWORD'] ?? '';

        if (
            $name === ''
            || $email === ''
            || $password === ''
        ) {
            throw new RuntimeException(
                'Admin configuration is incomplete.'
            );
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException(
                'ایمیل مدیر معتبر نمی باشد.'
            );
        }

        if (strlen($password) < 12) {
            throw new RuntimeException(
                'رمز عبور باید حداقل 12 کاراکتری باشد. '
            );
        }

        $database = Database::getConnection();

        $checkStatement = $database->prepare(
            'SELECT id FROM admins WHERE email = :email LIMIT 1'
        );

        $checkStatement->execute([
            'email' => $email,
        ]);

        if ($checkStatement->fetch() !== false) {
            echo 'Admin already exists. No changes were made.\n';
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $insertStatement = $database->prepare(
            'INSERT INTO admins (name, email, password) 
            VALUES (:name, :email, :password)'
        );

        $insertStatement->execute([
            'name' => $name,
            'email' => $email,
            'password' => $passwordHash,
        ]);

        echo 'اکانت ادمین با موفقیت ساخته شد!\n';
    }
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2));
$dotenv->load();

try {
    (new AdminSeeder())->run();
} catch (Throwable $exception) {
    fwrite(
        STDERR,
        'seeder failed: ' . $exception->getMessage() . PHP_EOL
    );
    exit(1);
}
