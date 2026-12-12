<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\Message;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * تست یکپارچگی مدل پیام با پایگاه داده SQLite.
 *
 * این کلاس عملیات واقعی مدل Message را روی دیتابیس آزمایشی بررسی می‌کند.
 */
class MessageModelTest extends TestCase
{
    /**
     * اتصال SQLite مورد استفاده در تست‌ها.
     *
     * @var PDO
     */
    private PDO $database;

    /**
     * نمونه مدل پیام.
     *
     * @var Message
     */
    private Message $messageModel;

    /**
     * آماده‌سازی دیتابیس پیش از اجرای هر تست.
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

        $this->database->exec('PRAGMA foreign_keys = ON');

        $this->database->exec(
            'DELETE FROM message_replies'
        );

        $this->database->exec(
            'DELETE FROM messages'
        );

        $this->messageModel = new Message($this->database);
    }

    /**
     * بستن اتصال دیتابیس پس از هر تست.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        unset($this->messageModel, $this->database);

        parent::tearDown();
    }

    /**
     * بررسی ذخیره پیام جدید در دیتابیس.
     *
     * @return void
     */
    public function testCanCreateMessage(): void
    {
        $messageId = $this->messageModel->create(
            'علی رضایی',
            'ali@example.com',
            'موضوع آزمایشی',
            'این یک پیام آزمایشی است.'
        );

        $this->assertGreaterThan(0, $messageId);

        $statement = $this->database->prepare(
            'SELECT * FROM messages WHERE id = :id'
        );

        $statement->execute([
            'id' => $messageId,
        ]);

        $message = $statement->fetch();

        $this->assertIsArray($message);
        $this->assertSame('علی رضایی', $message['name']);
        $this->assertSame('ali@example.com', $message['email']);
        $this->assertSame('موضوع آزمایشی', $message['subject']);
        $this->assertSame(
            'این یک پیام آزمایشی است.',
            $message['message']
        );
        $this->assertSame('unread', $message['status']);
        $this->assertNull($message['deleted_at']);
    }

    /**
     * ایجاد پیام آزمایشی با وضعیت دلخواه.
     *
     * @param string $name نام فرستنده
     * @param string $status وضعیت پیام
     * @return int شناسه پیام ایجادشده
     */

    private function createTestMessage(
        string $name,
        string $status = 'unread'
    ): int {
        $statement = $this->database->prepare(
            "INSERT INTO messages (
            name,
            email,
            subject,
            message,
            status
        ) VALUES (
            :name,
            :email,
            :subject,
            :message,
            :status
        )"
        );
        $statement->execute([
            'name' => $name,
            'email' => strtolower(str_replace(' ', '', $name)) . '@example.com',
            'subject' => 'موضوع آزمایشی ' . $name,
            'message' => 'متن پیام آزمایشی',
            'status' => $status,
        ]);

        return (int) $this->database->lastInsertId();
    }

    /**
     * بررسی شمارش تمام پیام‌های فعال.
     *
     * @return void
     */

    public function testCanCountAllMessages(): void
    {
        $this->createTestMessage('علی', 'unread');
        $this->createTestMessage('رضا', 'read');
        $this->createTestMessage('حسن', 'replied');

        $count = $this->messageModel->countMessages();

        $this->assertSame(3, $count);
    }
    /**
     * بررسی شمارش پیام‌های خوانده‌نشده.
     *
     * @return void
     */
    public function testCanCountUnreadMessages(): void
    {
        $this->createTestMessage('علی', 'unread');
        $this->createTestMessage('رضا', 'unread');
        $this->createTestMessage('حسن', 'replied');

        $count = $this->messageModel->countMessages(
            status: 'unread'
        );

        $this->assertSame(2, $count);
    }
    /**
     * بررسی شمارش پیام‌های پاسخ داده شده.
     *
     * @return void
     */
    public function testCanCountRepliedMessages(): void
    {
        $this->createTestMessage('علی', 'replied');
        $this->createTestMessage('رضا', 'read');
        $this->createTestMessage('حسن', 'replied');

        $count = $this->messageModel->countMessages(
            status: 'replied'
        );

        $this->assertSame(2, $count);
    }
    /**
     * بررسی فیلتر پیام‌ها بر اساس وضعیت.
     *
     * @return void
     */

    public function testPaginateFilterMessagesByStatus(): void
    {
        $this->createTestMessage('علی', 'unread');
        $this->createTestMessage('رضا', 'read');
        $this->createTestMessage('حسن', 'unread');
        $this->createTestMessage('مهدی', 'replied');

        $messages = $this->messageModel->paginate(
            status: 'unread'
        );

        $this->assertCount(2, $messages);

        foreach ($messages as $message) {
            $this->assertSame('unread', $message['status']);
        }
    }

    /**
     * بررسی جست‌وجوی پیام بر اساس نام فرستنده.
     *
     * @return void
     */
    public function testPaginateSearchesMessagesByName(): void
    {
        $this->createTestMessage('علی رضایی');
        $this->createTestMessage('رضا احمدی');
        $this->createTestMessage('علی محمدی');

        $messages = $this->messageModel->paginate(
            search: 'علی'
        );

        $this->assertCount(2, $messages);

        foreach ($messages as $message) {
            $this->assertStringContainsString(
                'علی',
                $message['name']
            );
        }
    }

    /**
     * بررسی جست‌وجوی پیام بر اساس ایمیل.
     *
     * @return void
     */

    public function testPaginateFilterMessagesByEmail(): void
    {
        $this->createTestMessage('علی رضایی');
        $this->createTestMessage('رضا احمدی');

        $messages = $this->messageModel->paginate(
            search: 'علیرضایی@example.com'
        );

        $this->assertCount(1, $messages);
        $this->assertSame(
            'علی رضایی',
            $messages[0]['name']
        );
    }
    /**
     * بررسی جست‌وجوی پیام بر اساس موضوع.
     *
     * @return void
     */
    public function testPaginateSearchesMessagesBySubject(): void
    {
        $this->createTestMessage('علی');
        $this->createTestMessage('رضا');
        $this->createTestMessage('حسن');

        $messages = $this->messageModel->paginate(
            search: 'موضوع آزمایشی رضا'
        );
        $this->assertCount(1, $messages);
        $this->assertSame('رضا', $messages[0]['name']);
    }
    /**
     * بررسی صفحه‌بندی فهرست پیام‌ها.
     *
     * @return void
     */

    public function testPaginateReturnsCorrectPage(): void
    {
        $firstId = $this->createTestMessage('پیام اول');
        $secondId = $this->createTestMessage('پیام دوم');
        $thirdId = $this->createTestMessage('پیام سوم');
        $fourthId = $this->createTestMessage('پیام چهارم');
        $fifthId = $this->createTestMessage('پیام پنجم');

        $messages = $this->messageModel->paginate(
            page: 2,
            perPage: 2
        );

        $this->assertCount(2, $messages);

        $this->assertSame(
            [$thirdId, $secondId],
            array_column($messages, 'id')
        );
    }
    /**
     * بررسی عدم نمایش پیام حذف نرم شده در فهرست عادی.
     *
     * @return void
     */

    public function testPaginateExcludesoftDeletedMessages(): void
    {
        $activeId = $this->createTestMessage('پیام فعال');
        $deletedId = $this->createTestMessage('پیام حذف شده');

        $statement = $this->database->prepare(
            'UPDATE messages SET deleted_at = :deleted_at WHERE id= :id'
        );

        $statement->execute([
            'deleted_at' => date('Y-m-d H:i:s'),
            'id' => $deletedId
        ]);

        $messages = $this->messageModel->paginate();

        $this->assertCount(1, $messages);
        $this->assertSame($activeId, $messages[0]['id']);
        $this->assertSame(1, $this->messageModel->countMessages());
    }

    /**
     * بررسی تغییر وضعیت پیام به خوانده‌شده.
     *
     * @return void
     */
    public function testCanUpdateMessageStatusToRead(): void
    {
        $messageId = $this->createTestMessage('پیام آزمایشی');

        $result = $this->messageModel->updateStatus(
            $messageId,
            'read'
        );

        $this->assertTrue($result);

        $message = $this->messageModel->findById($messageId);

        $this->assertIsArray($message);
        $this->assertSame('read', $message['status']);
        $this->assertNotNull($message['read_at']);
    }

    /**
     * بررسی تغییر وضعیت پیام به پاسخ‌داده‌شده.
     *
     * @return void
     */
    public function testCanUpdateMessageStatusToReplied(): void
    {
        $messageId = $this->createTestMessage('پیام آزمایشی');

        $result = $this->messageModel->updateStatus(
            $messageId,
            'replied'
        );

        $this->assertTrue($result);

        $message = $this->messageModel->findById($messageId);

        $this->assertIsArray($message);
        $this->assertSame('replied', $message['status']);
        $this->assertNotNull($message['read_at']);
    }
    /**
     * بررسی بازگرداندن پیام به وضعیت خوانده‌نشده.
     *
     * @return void
     */ 
    public function testCanUpdateMessageStatusToUnread(): void
    {
        $messageId = $this->createTestMessage('پیام آزمایشی', 'read');

        $result = $this->messageModel->updateStatus($messageId, 'unread');

        $this->assertTrue($result);

        $message = $this->messageModel->findById($messageId);

        $this->assertIsArray($message);
        $this->assertSame('unread', $message['status']);
        $this->assertNull($message['read_at']);
    }

    /**
     * بررسی رد وضعیت نامعتبر پیام.
     *
     * @return void
     */
    public function testUpdateStatusRejectsInvalidStatus(): void
    {
        $messageId = $this->createTestMessage('پیام آزمایشی');

        $this->expectException(\InvalidArgumentException::class);

        $this->messageModel->updateStatus(
            $messageId,
            'invalid-status'
        );
    }
}
