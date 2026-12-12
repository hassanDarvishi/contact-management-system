<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Middleware\ApiAuthMiddleware;
use App\Models\ApiToken;
use DateTimeImmutable;
use PDO;
use PHPUnit\Framework\TestCase;

class ApiAuthMiddlewareTest extends TestCase
{
    private PDO $database;

    private ApiToken $apiToken;

    private ApiAuthMiddleware $middleware;

    private int $adminId;

    private ?string $originalAuthorization = null;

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

        $this->apiToken = new ApiToken($this->database);

        $this->middleware = new ApiAuthMiddleware($this->apiToken);

        $this->originalAuthorization = $_SERVER['HTTP_AUTHORIZATION'] ?? null;

        $email = bin2hex(random_bytes(8)) . '@example.com';

        $statement = $this->database->prepare("
            INSERT INTO admins (name, email, password)
            VALUES (:name, :email, :password)
        ");

        $statement->execute([
            'name' => 'API Test Admin',
            'email' => $email,
            'password' => password_hash(
                'test-password',
                PASSWORD_DEFAULT
            ),
        ]);

        $this->adminId = (int) $this->database->lastInsertId();
    }

    protected function tearDown(): void
    {
        if ($this->originalAuthorization === null) {
            unset($_SERVER['HTTP_AUTHORIZATION']);
        } else {
            $_SERVER['HTTP_AUTHORIZATION'] = $this->originalAuthorization;
        }

        parent::tearDown();
    }

    public function testRequestWithoutTokenIsRejected(): void
    {
        unset($_SERVER['HTTP_AUTHORIZATION']);

        $nextCalled = false;

        ob_start();

        try {
            $this->middleware->handle(
                function (array $token) use (&$nextCalled): void {
                    $nextCalled = true;
                }
            );

            $response = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(401, http_response_code());
        $this->assertFalse($nextCalled);

        $data = json_decode($response, true);

        $this->assertIsArray($data);
        $this->assertFalse($data['success']);
    }

    public function testMalformedTokenIsRejected(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer invalid-token';

        $nextCalled = false;

        ob_start();

        try {
            $this->middleware->handle(
                function (array $token) use (&$nextCalled): void {
                    $nextCalled = true;
                }
            );

            $response = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(401, http_response_code());
        $this->assertFalse($nextCalled);

        $data = json_decode($response, true);

        $this->assertIsArray($data);
        $this->assertFalse($data['success']);
    }

    public function testInvalidTokenIsRejected(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer '
            . str_repeat('a', 64);

        $nextCalled = false;

        ob_start();

        try {
            $this->middleware->handle(
                function (array $token) use (&$nextCalled): void {
                    $nextCalled = true;
                }
            );

            $response = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(401, http_response_code());
        $this->assertFalse($nextCalled);

        $data = json_decode($response, true);

        $this->assertIsArray($data);
        $this->assertFalse($data['success']);
    }

    public function testValidTokenAllowsRequest(): void
    {
        $createdToken = $this->apiToken->create(
            $this->adminId,
            'Integration Test Token'
        );

        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer '
            . $createdToken['token'];

        $receivedToken = null;

        $this->middleware->handle(
            function (array $token) use (&$receivedToken): void {
                $receivedToken = $token;
            }
        );

        $this->assertIsArray($receivedToken);
        $this->assertSame(
            $this->adminId,
            (int) $receivedToken['admin_id']
        );

        $this->assertSame(
            'Integration Test Token',
            $createdToken['name']
        );
    }

    public function testRevokedTokenIsRejected(): void
    {
        $createdToken = $this->apiToken->create(
            $this->adminId,
            'Revoked Test Token'
        );

        $this->apiToken->revoke(
            (int) $createdToken['id'],
            $this->adminId
        );

        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer '
            . $createdToken['token'];

        $nextCalled = false;

        ob_start();

        try {
            $this->middleware->handle(
                function (array $token) use (&$nextCalled): void {
                    $nextCalled = true;
                }
            );

            $response = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        $this->assertSame(401, http_response_code());
        $this->assertFalse($nextCalled);

        $data = json_decode($response, true);

        $this->assertIsArray($data);
        $this->assertFalse($data['success']);
    }
}
