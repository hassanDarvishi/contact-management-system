<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * مدیریت اطلاعات مدیران سیستم.
 *
 * این کلاس مسئول دریافت اطلاعات مدیران از جدول admins است.
 */
class Admin
{
    /**
     * اتصال به پایگاه داده.
     *
     * @var PDO
     */
    private PDO $database;

    /**
     * ساخت نمونه مدل مدیر.
     *
     * @param PDO $database اتصال PDO به پایگاه داده
     * @return void
     */
    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    /**
     * پیدا کردن مدیر بر اساس ایمیل.
     *
     * از این متد هنگام ورود مدیر استفاده می‌کنیم.
     *
     * @param string $email ایمیل مدیر
     * @return array<string, mixed>|null اطلاعات مدیر یا null در صورت پیدا نشدن
     */
    public function findByEmail(string $email): ?array
    {
        $sql = "
            SELECT
                id,
                name,
                email,
                password,
                created_at,
                updated_at
            FROM admins
            WHERE email = :email
            LIMIT 1
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'email' => $email,
        ]);

        $admin = $statement->fetch();

        return $admin !== false ? $admin : null;
    }

    /**
     * پیدا کردن مدیر بر اساس شناسه.
     *
     * @param int $id شناسه مدیر
     * @return array<string, mixed>|null اطلاعات مدیر یا null در صورت پیدا نشدن
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT
                id,
                name,
                email,
                created_at,
                updated_at
            FROM admins
            WHERE id = :id
            LIMIT 1
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        $admin = $statement->fetch();

        return $admin !== false ? $admin : null;
    }
}
