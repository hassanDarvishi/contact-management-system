<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Controllers\Api\ApiMessageController;
use App\Models\Message;
use PDO;
use PHPUnit\Framework\TestCase;

class ApiMessageControllerTest extends TestCase
{
    private PDO $database;

    private ApiMessageController $controller;

    private array $originalGet = [];

    protected function setUp(): void
    {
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

        $this->controller = new ApiMessageController(
            new Message($this->database)
        );

        $this->originalGet = $_GET;

        http_response_code(200);
    }

    protected function tearDown(): void
    {
        $_GET = $this->originalGet;

        parent::tearDown();
    }

    public function testShowReturnsMessageSuccessfully(): void
    {
        $messageId = $this->createMessage();

        $_GET['id'] = (string) $messageId;

        $response = $this->callShow();

        $this->assertSame(200, http_response_code());
        $this->assertTrue($response['success']);
        $this->assertSame(
            $messageId,
            (int) $response['data']['id']
        );
        $this->assertSame(
            'Test Subject',
            $response['data']['subject']
        );
    }

    public function testShowRejectsMissingId(): void
    {
        unset($_GET['id']);

        $response = $this->callShow();

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testShowRejectsInvalidId(): void
    {
        $_GET['id'] = 'invalid';

        $response = $this->callShow();

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testShowRejectsZeroId(): void
    {
        $_GET['id'] = '0';

        $response = $this->callShow();

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testShowReturns404WhenMessageDoesNotExist(): void
    {
        $_GET['id'] = '999999';

        $response = $this->callShow();

        $this->assertSame(404, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testShowDoesNotReturnDeletedMessage(): void
    {
        $messageId = $this->createMessage(
            deletedAt: '2026-12-11 10:00:00'
        );

        $_GET['id'] = (string) $messageId;

        $response = $this->callShow();

        $this->assertSame(404, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testUpdateStatusChangesMessageSuccessfully(): void
    {
        $messageId = $this->createMessage();

        $response = $this->callUpdateStatus([
            'id' => $messageId,
            'status' => 'read',
        ]);

        $this->assertSame(200, http_response_code());
        $this->assertTrue($response['success']);
        $this->assertSame($messageId, $response['data']['id']);
        $this->assertSame('read', $response['data']['status']);

        $statement = $this->database->prepare(
            'SELECT status, read_at FROM messages WHERE id = :id'
        );

        $statement->execute(['id' => $messageId]);

        $message = $statement->fetch();

        $this->assertSame('read', $message['status']);
        $this->assertNotNull($message['read_at']);
    }

    public function testUpdateStatusCanSetMessageAsUnread(): void
    {
        $messageId = $this->createMessage();

        $this->database->prepare(
            'UPDATE messages SET status = :status, read_at = :read_at WHERE id = :id'
        )->execute([
            'status' => 'read',
            'read_at' => '2026-12-11 10:00:00',
            'id' => $messageId,
        ]);

        $response = $this->callUpdateStatus([
            'id' => $messageId,
            'status' => 'unread',
        ]);

        $this->assertSame(200, http_response_code());
        $this->assertTrue($response['success']);

        $statement = $this->database->prepare(
            'SELECT status, read_at FROM messages WHERE id = :id'
        );

        $statement->execute(['id' => $messageId]);

        $message = $statement->fetch();

        $this->assertSame('unread', $message['status']);
        $this->assertNull($message['read_at']);
    }

    public function testUpdateStatusRejectsInvalidJson(): void
    {
        $response = $this->callUpdateStatus(
            rawInput: '{"id":'
        );

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testUpdateStatusRejectsMissingId(): void
    {
        $response = $this->callUpdateStatus([
            'status' => 'read',
        ]);

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testUpdateStatusRejectsInvalidId(): void
    {
        $response = $this->callUpdateStatus([
            'id' => 'invalid',
            'status' => 'read',
        ]);

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testUpdateStatusRejectsZeroId(): void
    {
        $response = $this->callUpdateStatus([
            'id' => 0,
            'status' => 'read',
        ]);

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testUpdateStatusRejectsInvalidStatus(): void
    {
        $messageId = $this->createMessage();

        $response = $this->callUpdateStatus([
            'id' => $messageId,
            'status' => 'pending',
        ]);

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testUpdateStatusRejectsMissingStatus(): void
    {
        $messageId = $this->createMessage();

        $response = $this->callUpdateStatus([
            'id' => $messageId,
        ]);

        $this->assertSame(422, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testUpdateStatusReturns404WhenMessageDoesNotExist(): void
    {
        $response = $this->callUpdateStatus([
            'id' => 999999,
            'status' => 'read',
        ]);

        $this->assertSame(404, http_response_code());
        $this->assertFalse($response['success']);
    }

    public function testUpdateStatusDoesNotUpdateDeletedMessage(): void
    {
        $messageId = $this->createMessage(
            deletedAt: '2026-12-11 10:00:00'
        );

        $response = $this->callUpdateStatus([
            'id' => $messageId,
            'status' => 'read',
        ]);

        $this->assertSame(404, http_response_code());
        $this->assertFalse($response['success']);
    }

    private function callUpdateStatus(
        ?array $payload = null,
        ?string $rawInput = null
    ): array {
        if ($rawInput === null) {
            $rawInput = json_encode(
                $payload,
                JSON_THROW_ON_ERROR
            );
        }

        ob_start();

        try {
            $this->controller->updateStatus($rawInput);

            $response = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $data = json_decode($response, true);

        $this->assertIsArray($data);

        return $data;
    }

    private function createMessage(?string $deletedAt = null): int
    {
        $sql = "
            INSERT INTO messages (
                name,
                email,
                subject,
                message,
                status,
                deleted_at
            ) VALUES (
                :name,
                :email,
                :subject,
                :message,
                :status,
                :deleted_at
            )
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'subject' => 'Test Subject',
            'message' => 'This is a test message.',
            'status' => 'unread',
            'deleted_at' => $deletedAt,
        ]);

        return (int) $this->database->lastInsertId();
    }

    private function callShow(): array
    {
        ob_start();

        try {
            $this->controller->show();

            $response = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $data = json_decode($response, true);

        $this->assertIsArray($data);

        return $data;
    }
}
