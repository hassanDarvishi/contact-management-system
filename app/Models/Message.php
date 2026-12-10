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

    /**
     * ثبت پاسخ جدید مدیر برای یک پیام.
     *
     * پاسخ ابتدا با وضعیت pending ذخیره می‌شود تا ارسال ایمیل
     * بتواند در مرحله‌ای جداگانه انجام شود.
     *
     * @param int $messageId شناسه پیام
     * @param int $adminId شناسه مدیر
     * @param string $body متن پاسخ
     * @return int شناسه پاسخ ذخیره‌شده
     * @throws \InvalidArgumentException در صورت نامعتبر بودن اطلاعات
     * @throws \PDOException در صورت بروز خطا در دیتابیس
     */
    public function createReply(
        int $messageId,
        int $adminId,
        string $body
    ): int {
        if ($messageId <= 0 || $adminId <= 0) {
            throw new \InvalidArgumentException('شناسه پیام یا مدیر معتبر نمی باشد.');
        }
        if (trim($body) === '') {
            throw new \InvalidArgumentException('متن پاسخ نمی تواند خالی باشد.');
        }

        $sql = "
            INSERT INTO message_replies (
            message_id,
            admin_id,
            body,
            email_status
            ) VALUES (
             :message_id,
             :admin_id,
             :body,
             'pending'
            )
        ";
        $statement = $this->database->prepare($sql);

        $statement->execute([
            'message_id' => $messageId,
            'admin_id' => $adminId,
            'body' => $body
        ]);
        return (int) $this->database->lastInsertId();
    }
    /**
     * دریافت تاریخچه پاسخ‌های یک پیام به همراه نام مدیر.
     *
     * @param int $messageId شناسه پیام
     * @return array<int, array<string, mixed>> فهرست پاسخ‌ها
     * @throws \PDOException در صورت بروز خطا در دیتابیس
     */

    public function getRepliesByMessageId(int $messageId): array
    {
        $sql = "
            SELECT
                message_replies.id,
                message_replies.message_id,
                message_replies.admin_id,
                message_replies.body,
                message_replies.email_status,
                message_replies.sent_at,
                message_replies.last_error,
                message_replies.created_at,
                message_replies.updated_at,
                admins.name AS admin_name
            FROM message_replies
            INNER JOIN admins
                ON admins.id = message_replies.admin_id 
            WHERE message_replies.message_id = :message_id
            ORDER BY message_replies.created_at ASC,
                     message_replies.id ASC       
            ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'message_id' => $messageId
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * به‌روزرسانی وضعیت ارسال ایمیل یک پاسخ.
     *
     * @param int $replyId شناسه پاسخ
     * @param string $status وضعیت ارسال ایمیل
     * @param string|null $error متن خطا در صورت شکست ارسال
     * @return bool نتیجه به‌روزرسانی
     * @throws \InvalidArgumentException در صورت نامعتبر بودن وضعیت
     * @throws \PDOException در صورت بروز خطا در دیتابیس
     */


    /**
     * وضعیت ارسال ایمیل یک پاسخ را به‌روزرسانی می‌کند.
     *
     * @param int $replyId شناسه پاسخ
     * @param string $status وضعیت ارسال ایمیل (pending، sent یا failed)
     * @param string|null $error شرح خطای ارسال ایمیل
     *
     * @return bool آیا رکوردی به‌روزرسانی شده است؟
     *
     * @throws \InvalidArgumentException در صورت نامعتبر بودن شناسه یا وضعیت
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function updateReplyEmailStatus(
        int $replyId,
        string $status,
        ?string $error = null
    ): bool {
        $allowedStatuses = [
            'pending',
            'sent',
            'failed',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new \InvalidArgumentException(
                'وضعیت ارسال ایمیل معتبر نیست.'
            );
        }

        if ($replyId <= 0) {
            throw new \InvalidArgumentException(
                'شناسه پاسخ معتبر نیست.'
            );
        }

        $sentAt = $status === 'sent'
            ? date('Y-m-d H:i:s')
            : null;

        $lastError = $status === 'failed'
            ? $error
            : null;

        $sql = "
        UPDATE message_replies
        SET
            email_status = :email_status,
            sent_at = :sent_at,
            last_error = :last_error,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
    ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'email_status' => $status,
            'sent_at' => $sentAt,
            'last_error' => $lastError,
            'id' => $replyId,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * اطلاعات یک پاسخ را برای تلاش مجدد ارسال ایمیل دریافت می‌کند.
     *
     * اطلاعات پاسخ و پیام اصلی در یک کوئری دریافت می‌شوند.
     * پیام‌های حذف‌شده نرم در این جستجو لحاظ نمی‌شوند.
     *
     * @param int $replyId شناسه پاسخ
     *
     * @return array<string, mixed>|null اطلاعات پاسخ و پیام یا null
     *
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function findReplyForRetry(int $replyId): ?array
    {
        if ($replyId <= 0) {
            return null;
        }

        $sql = "
        SELECT
            message_replies.id AS reply_id,
            message_replies.message_id,
            message_replies.body AS reply_body,
            message_replies.email_status,
            messages.name,
            messages.email,
            messages.subject
        FROM message_replies
        INNER JOIN messages
            ON messages.id = message_replies.message_id
        WHERE message_replies.id = :reply_id
          AND messages.deleted_at IS NULL
        LIMIT 1
    ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'reply_id' => $replyId,
        ]);

        $reply = $statement->fetch(PDO::FETCH_ASSOC);

        return $reply !== false ? $reply : null;
    }

    /**
     * حذف نرم یک پیام.
     *
     * پیام از دیتابیس حذف نمی‌شود و فقط زمان حذف آن ثبت می‌شود.
     *
     * @param int $id شناسه پیام
     * @return bool نتیجه عملیات حذف
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function softDelete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $sql = "
        UPDATE messages
        SET
            deleted_at = CURRENT_TIMESTAMP,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
          AND deleted_at IS NULL
    ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * دریافت فهرست پیام‌های حذف‌شده با جست‌وجو و صفحه‌بندی.
     *
     * @param int $page شماره صفحه
     * @param int $perPage تعداد پیام‌ها در هر صفحه
     * @param string $search عبارت جست‌وجو
     * @return array<int, array<string, mixed>> فهرست پیام‌های حذف‌شده
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function paginateTrash(
        int $page = 1,
        int $perPage = 10,
        string $search = ''
    ): array {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $conditions = ['deleted_at IS NOT NULL'];
        $parameters = [];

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
            created_at,
            deleted_at
        FROM messages
        WHERE {$whereClause}
        ORDER BY deleted_at DESC, id DESC
        LIMIT {$perPage} OFFSET {$offset}
    ";

        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * شمارش پیام‌های موجود در سطل زباله.
     *
     * @param string $search عبارت جست‌وجو
     * @return int تعداد پیام‌های حذف‌شده
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function countTrash(string $search = ''): int
    {
        $conditions = ['deleted_at IS NOT NULL'];
        $parameters = [];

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
     * بازیابی یک پیام از سطل زباله.
     *
     * @param int $id شناسه پیام
     * @return bool نتیجه عملیات بازیابی
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function restore(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $sql = "
        UPDATE messages
        SET
            deleted_at = NULL,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = :id
          AND deleted_at IS NOT NULL
    ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * حذف دائمی یک پیام از سطل زباله.
     *
     * فقط پیام‌هایی که قبلاً حذف نرم شده‌اند قابل حذف دائمی هستند.
     * پاسخ‌های مرتبط نیز به دلیل ON DELETE CASCADE حذف خواهند شد.
     *
     * @param int $id شناسه پیام
     * @return bool نتیجه عملیات حذف دائمی
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function forceDelete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $sql = "
        DELETE FROM messages
        WHERE id = :id
          AND deleted_at IS NOT NULL
    ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'id' => $id,
        ]);

        return $statement->rowCount() > 0;
    }
}
