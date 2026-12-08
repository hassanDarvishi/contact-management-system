<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Admin;
use Override;
use PDO;
use PHPUnit\Framework\TestCase;

class AdminModelTest extends TestCase
{
    private PDO $database;

    private Admin $adminModel;

    /**
     * آماده‌سازی اتصال دیتابیس و مدل مدیر برای هر تست.
     *
     * @return void
     */

    protected function setUp(): void
    {
        parent::setUp();

        $databasePath = dirname(__DIR__, 2)
            . '/database/testing/test.sqlite';

        $this->database = new PDO('sqlite:' . $databasePath);

        $this->database->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $this->database->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );

        $this->database->exec('PRAGMA Forien_keys = ON');

        $this->database->exec('Delete From api_tokens');
        $this->database->exec('Delete From message_replies');
        $this->database->exec('Delete From messages');
        $this->database->exec('Delete From admins');

        $this->adminModel = new Admin($this->database);
    }

    /**
     * آزادسازی منابع پس از اجرای هر تست.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->adminModel, $this->database);

        parent::tearDown();
    }
    /**
     * ایجاد مدیر آزمایشی در دیتابیس.
     *
     * @param string $name نام مدیر
     * @param string $email ایمیل مدیر
     * @return int شناسه مدیر ایجادشده
     */

    private function createTestAdmin(
    string $name = 'مدیر آزمایشی',
    string $email = 'admin@example.com'
    ): int {
        $statement = $this->database->prepare(
            "INSERT INTO admins (name, Email, password)
                    VALUES (:name, :email, :password)"
        );

        $statement->execute([
            'name' => $name,
            'email' => $email,
            'password' => password_hash(
                'TestPassword123',
                PASSWORD_DEFAULT
            )
        ]);
        return (int) $this->database->lastInsertId();
    }
    /**
     * بررسی پیدا کردن مدیر با ایمیل معتبر.
     *
     * @return void
     */

    public function testCanFindAdminByEmail(): void
    {
        $this->createTestAdmin();

        $admin = $this->adminModel->findByEmail(
            "admin@example.com"
        );

        $this->assertNotNull($admin);
        $this->assertSame('مدیر آزمایشی', $admin['name']);
        $this->assertSame('admin@example.com', $admin['email']);
        $this->assertArrayHasKey('password', $admin);
    }
    /**
     * بررسی برگرداندن null برای ایمیل ثبت‌نشده.
     *
     * @return void
     */
    public function testReturnsNullWhenAdminEmailDoesNotExist(): void
    {
        $admin = $this->adminModel->findByEmail(
            'unknown@example.com'
        );

        $this->assertNull($admin);
    }
    /**
     * بررسی پیدا کردن مدیر با شناسه معتبر.
     *
     * @return void
     */

    public function testCanFindAdminById(): void
    {
        $adminId = $this->createTestAdmin();

        $admin = $this->adminModel->findById($adminId);

        $this->assertNotNull($admin);
        $this->assertSame($adminId, (int) $admin['id']);
        $this->assertSame('مدیر آزمایشی', $admin['name']);
        $this->assertSame('admin@example.com', $admin['email']);
        $this->assertArrayNotHasKey('password', $admin);
    }
    /**
     * بررسی برگرداندن null برای شناسه ثبت‌نشده.
     *
     * @return void
     */

    public function testReturnsNullWhenAdminIdDoesNotExist(): void
    {
        $admin = $this->adminModel->findById(999999);

        $this->assertNull($admin);
    }
}
