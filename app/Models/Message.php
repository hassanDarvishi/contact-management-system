<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

/**
 * مدیریت اطلاعات پیام‌های دریافتی از فرم تماس.
 *
 * این کلاس مسئول عملیات مربوط به جدول messages در دیتابیس است.
 */

class Message
{
    /**
     * اتصال PDO به دیتابیس.
     *
     * @var PDO
     */
    private PDO $database;

    /**
     * ساخت نمونه مدل و دریافت اتصال دیتابیس.
     *
     * @param PDO $database اتصال PDO
     *
     * @return void
     */

    public function __construct(PDO $database)
    {
        $this->database = $database;
    }
    /**
     * ذخیره پیام جدید در دیتابیس.
     *
     * @param string $name نام ارسال‌کننده
     * @param string $email ایمیل ارسال‌کننده
     * @param string $subject موضوع پیام
     * @param string $message متن پیام
     *
     * @return int شناسه پیام ذخیره‌شده
     */

    public function create(
        string $name,
        string $email,
        string $subject,
        string $message
    ): int {
        $sql = "
            INSERT INTO messages (
                name,
                email,
                subject,
                message  
            ) VALUES (
                :name,
                :email,
                :subject,
                :message
            )
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message,
        ]);

        return (int) $this->database->lastInsertId();
    }


    /**
     * دریافت فهرست پیام‌ها با جست‌وجو، فیلتر و صفحه‌بندی.
     *
     * @param int $page شماره صفحه
     * @param int $perPage تعداد پیام‌ها در هر صفحه
     * @param string $search عبارت جست‌وجو
     * @param string $status فیلتر وضعیت پیام
     * @return array<int, array<string, mixed>> فهرست پیام‌ها
     * @throws \PDOException در صورت بروز خطا در اجرای کوئری
     */
    public function paginate(
        int $page = 1,
        int $perPage = 10,
        string $search = '',
        string $status = 'all'
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $conditions = ['deleted_at IS NULL'];
        $parameters = [];

        $allowedStatuses = [
            'unread',
            'read',
            'replied',
        ];

        if (in_array($status, $allowedStatuses, true)) {
            $conditions[] = 'status = :status';
            $parameters['status'] = $status;
        }

        if ($search !== '') {
            $conditions[] = '(
            name LIKE :search_name
            OR email LIKE :search_email
            OR subject LIKE :search_subject
        )';

            $searchTerm = '%' . $search . '%';

            $parameters['search_name'] = $searchTerm;
            $parameters['search_email'] = $searchTerm;
            $parameters['search_subject'] = $searchTerm;
        }

        $whereClause = implode(' AND ', $conditions);

        $offset = ($page - 1) * $perPage;

        $sql = "
        SELECT
            id,
            name,
            email,
            subject,
            status,
            created_at
        FROM messages
        WHERE {$whereClause}
        ORDER BY created_at DESC, id DESC
        LIMIT {$perPage} OFFSET {$offset}
    ";

        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }


    /**
     * محاسبه تعداد پیام‌ها با فیلترهای جست‌وجو و وضعیت.
     *
     * @param string $search عبارت جست‌وجو
     * @param string $status فیلتر وضعیت پیام
     * @return int تعداد پیام‌های مطابق فیلتر
     * @throws \PDOException در صورت بروز خطا در اجرای کوئری
     */
    public function countMessages(
        string $search = '',
        string $status = 'all'
    ): int {
        $conditions = ['deleted_at IS NULL'];
        $parameters = [];

        $allowedStatuses = [
            'unread',
            'read',
            'replied',
        ];

        if (in_array($status, $allowedStatuses, true)) {
            $conditions[] = 'status = :status';
            $parameters['status'] = $status;
        }

        if ($search !== '') {
            $conditions[] = '(
            name LIKE :search_name
            OR email LIKE :search_email
            OR subject LIKE :search_subject
        )';

            $searchTerm = '%' . $search . '%';

            $parameters['search_name'] = $searchTerm;
            $parameters['search_email'] = $searchTerm;
            $parameters['search_subject'] = $searchTerm;
        }

        $whereClause = implode(' AND ', $conditions);

        $sql = "
        SELECT COUNT(*)
        FROM messages
        WHERE {$whereClause}
    ";

        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }


    /**
     * دریافت جزئیات یک پیام فعال بر اساس شناسه.
     *
     * پیام‌های حذف‌شده در این متد قابل دریافت نیستند.
     *
     * @param int $id شناسه پیام
     * @return array<string, mixed>|null اطلاعات پیام یا null در صورت پیدا نشدن
     * @throws \PDOException در صورت بروز خطا در اجرای کوئری
     */
    public function findById(int $id): ?array
    {
        $sql = "
            SELECT 
            id,
            name,
            email,
            subject,
            message,
            status,
            read_at,
            created_at,
            updated_at
            FROM messages
            WHERE id = :id
            AND deleted_at IS NULL
            LIMIT 1
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'id' => $id
        ]);

        $message = $statement->fetch(PDO::FETCH_ASSOC);

        return $message !== false ? $message : null;
    }

    /**
     * تغییر وضعیت یک پیام فعال.
     *
     * وضعیت‌های مجاز شامل unread، read و replied هستند.
     * برای وضعیت unread زمان خواندن پاک می‌شود و برای دو وضعیت
     * دیگر زمان فعلی در ستون read_at ثبت خواهد شد.
     *
     * @param int $id شناسه پیام
     * @param string $status وضعیت جدید پیام
     * @return bool در صورت به‌روزرسانی پیام true و در غیر این صورت false
     * @throws \InvalidArgumentException در صورت نامعتبر بودن وضعیت
     * @throws \PDOException در صورت بروز خطا در اجرای کوئری
     */

    public function updateStatus(int $id, string $status): bool
    {
        $allowedStatuses = [
            'unread',
            'read',
            'replied'
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new \InvalidArgumentException(
                'وضعیت پیام معتبر نیست.'
            );
        }
        $readAt = $status === 'unread' ? null : date('Y-m-d H:i:s');

        $sql = "
        UPDATE messages
        SET 
        status = :status,
        read_at = :read_at,
        updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
        AND deleted_at IS NULL
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'status' => $status,
            'read_at' => $readAt,
            'id' => $id
        ]);

        return $statement->rowCount() > 0;
    }
}
