<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Models\ApiToken;
use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use PHPUnit\Framework\TestCase;

class ApiTokenModelTest extends TestCase
{
    private PDO $database;

    private ApiToken $apiTokenModel;

    private int $adminId;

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

        $this->apiTokenModel = new ApiToken($this->database);

        $this->adminId = $this->createTestAdmin();
    }

    protected function tearDown(): void
    {
        unset(
            $this->apiTokenModel,
            $this->database
        );

        parent::tearDown();
    }

    private function createTestAdmin(): int
    {
        $statement = $this->database->prepare(
            'INSERT INTO admins (name, email, password)
             VALUES (:name, :email, :password)'
        );

        $statement->execute([
            'name' => 'مدیر آزمایشی',
            'email' => bin2hex(random_bytes(8)) . '@example.com',
            'password' => password_hash(
                'test-password',
                PASSWORD_DEFAULT
            ),
        ]);

        return (int) $this->database->lastInsertId();
    }

    public function testCanCreateApiToken(): void
    {
        $token = $this->apiTokenModel->create(
            $this->adminId,
            'Postman Token'
        );

        $this->assertGreaterThan(0, $token['id']);
        $this->assertSame('Postman Token', $token['name']);
        $this->assertIsString($token['token']);
        $this->assertSame(64, strlen($token['token']));
        $this->assertNull($token['expires_at']);
    }

    public function testStoresTokenHashInsteadOfPlainToken(): void
    {
        $token = $this->apiTokenModel->create(
            $this->adminId,
            'Security Test Token'
        );

        $statement = $this->database->prepare(
            'SELECT token_hash
             FROM api_tokens
             WHERE id = :id'
        );

        $statement->execute([
            'id' => $token['id'],
        ]);

        $storedHash = $statement->fetchColumn();

        $this->assertNotSame($token['token'], $storedHash);

        $this->assertSame(
            hash('sha256', $token['token']),
            $storedHash
        );
    }

    public function testCreateRejectsInvalidAdminId(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->apiTokenModel->create(
            0,
            'Invalid Token'
        );
    }

    public function testCreateRejectsEmptyTokenName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->apiTokenModel->create(
            $this->adminId,
            '   '
        );
    }

    public function testCreateRejectsTokenNameLongerThan100Characters(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->apiTokenModel->create(
            $this->adminId,
            str_repeat('a', 101)
        );
    }

    public function testCreateRejectsPastExpirationDate(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->apiTokenModel->create(
            $this->adminId,
            'Expired Token',
            new DateTimeImmutable('-1 day')
        );
    }

    public function testCanFindValidToken(): void
    {
        $createdToken = $this->apiTokenModel->create(
            $this->adminId,
            'Valid Token'
        );

        $token = $this->apiTokenModel->findValidToken(
            $createdToken['token']
        );

        $this->assertIsArray($token);
        $this->assertSame(
            $this->adminId,
            (int) $token['admin_id']
        );
        $this->assertSame(
            'مدیر آزمایشی',
            $token['admin_name']
        );
        $this->assertArrayHasKey('token_id', $token);
        $this->assertArrayHasKey('admin_email', $token);
    }

    public function testFindValidTokenReturnsNullForInvalidToken(): void
    {
        $token = $this->apiTokenModel->findValidToken(
            'invalid-token'
        );

        $this->assertNull($token);
    }

    public function testFindValidTokenReturnsNullForEmptyToken(): void
    {
        $token = $this->apiTokenModel->findValidToken('');

        $this->assertNull($token);
    }

    public function testCanUpdateLastUsedAt(): void
    {
        $createdToken = $this->apiTokenModel->create(
            $this->adminId,
            'Last Used Test'
        );

        $result = $this->apiTokenModel->updateLastUsedAt(
            $createdToken['id']
        );

        $this->assertTrue($result);

        $statement = $this->database->prepare(
            'SELECT last_used_at
             FROM api_tokens
             WHERE id = :id'
        );

        $statement->execute([
            'id' => $createdToken['id'],
        ]);

        $lastUsedAt = $statement->fetchColumn();

        $this->assertNotFalse($lastUsedAt);
        $this->assertNotNull($lastUsedAt);
    }

    public function testUpdateLastUsedAtRejectsInvalidTokenId(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->apiTokenModel->updateLastUsedAt(0);
    }

    public function testCanRevokeToken(): void
    {
        $createdToken = $this->apiTokenModel->create(
            $this->adminId,
            'Token To Revoke'
        );

        $result = $this->apiTokenModel->revoke(
            $createdToken['id'],
            $this->adminId
        );

        $this->assertTrue($result);

        $token = $this->apiTokenModel->findValidToken(
            $createdToken['token']
        );

        $this->assertNull($token);
    }

    public function testCannotRevokeTokenOwnedByAnotherAdmin(): void
    {
        $createdToken = $this->apiTokenModel->create(
            $this->adminId,
            'Protected Token'
        );

        $anotherAdminId = $this->createTestAdmin();

        $result = $this->apiTokenModel->revoke(
            $createdToken['id'],
            $anotherAdminId
        );

        $this->assertFalse($result);

        $token = $this->apiTokenModel->findValidToken(
            $createdToken['token']
        );

        $this->assertIsArray($token);
    }

    public function testRevokeRejectsInvalidIds(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->apiTokenModel->revoke(
            0,
            $this->adminId
        );
    }

    public function testCanReplaceExistingToken(): void
    {
        $oldToken = $this->apiTokenModel->create(
            $this->adminId,
            'Original Token'
        );

        $newToken = $this->apiTokenModel->replace(
            $oldToken['id'],
            $this->adminId,
            'Replacement Token'
        );

        $this->assertNotSame(
            $oldToken['token'],
            $newToken['token']
        );

        $this->assertSame(
            'Replacement Token',
            $newToken['name']
        );

        $this->assertNull(
            $this->apiTokenModel->findValidToken(
                $oldToken['token']
            )
        );

        $this->assertIsArray(
            $this->apiTokenModel->findValidToken(
                $newToken['token']
            )
        );
    }

    public function testCannotReplaceTokenOwnedByAnotherAdmin(): void
    {
        $oldToken = $this->apiTokenModel->create(
            $this->adminId,
            'Protected Token'
        );

        $anotherAdminId = $this->createTestAdmin();

        try {
            $this->apiTokenModel->replace(
                $oldToken['id'],
                $anotherAdminId,
                'Unauthorized Replacement'
            );

            $this->fail('Expected InvalidArgumentException was not thrown.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame(
                'The token does not exist or has already been revoked.',
                $exception->getMessage()
            );
        }

        $this->assertIsArray(
            $this->apiTokenModel->findValidToken(
                $oldToken['token']
            )
        );
    }

    public function testReplaceRollsBackWhenNewTokenCreationFails(): void
    {
        $oldToken = $this->apiTokenModel->create(
            $this->adminId,
            'Original Token'
        );

        try {
            $this->apiTokenModel->replace(
                $oldToken['id'],
                $this->adminId,
                'Replacement Token',
                new DateTimeImmutable('-1 day')
            );

            $this->fail('Expected InvalidArgumentException was not thrown.');
        } catch (InvalidArgumentException) {
            // Expected validation failure.
        }

        $this->assertIsArray(
            $this->apiTokenModel->findValidToken(
                $oldToken['token']
            )
        );
    }

    public function testCanPermanentlyDeleteRevokedToken(): void
    {
        $token = $this->apiTokenModel->create(
            $this->adminId,
            'Token To Delete'
        );

        $this->apiTokenModel->revoke(
            $token['id'],
            $this->adminId
        );

        $result = $this->apiTokenModel->delete(
            $token['id'],
            $this->adminId
        );

        $this->assertTrue($result);

        $statement = $this->database->prepare(
            'SELECT COUNT(*) FROM api_tokens WHERE id = :id'
        );

        $statement->execute(['id' => $token['id']]);

        $this->assertSame(0, (int) $statement->fetchColumn());
    }

    public function testCannotDeleteActiveToken(): void
    {
        $token = $this->apiTokenModel->create(
            $this->adminId,
            'Active Token'
        );

        $result = $this->apiTokenModel->delete(
            $token['id'],
            $this->adminId
        );

        $this->assertFalse($result);

        $this->assertIsArray(
            $this->apiTokenModel->findValidToken($token['token'])
        );
    }

    public function testCannotDeleteTokenOwnedByAnotherAdmin(): void
    {
        $token = $this->apiTokenModel->create(
            $this->adminId,
            'Protected Token'
        );

        $this->apiTokenModel->revoke(
            $token['id'],
            $this->adminId
        );

        $anotherAdminId = $this->createTestAdmin();

        $result = $this->apiTokenModel->delete(
            $token['id'],
            $anotherAdminId
        );

        $this->assertFalse($result);
    }

    public function testDeleteRejectsInvalidIds(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->apiTokenModel->delete(
            0,
            $this->adminId
        );
    }

    public function testCanPaginateTokensByAdmin(): void
    {
        $this->apiTokenModel->create(
            $this->adminId,
            'First Token'
        );

        $this->apiTokenModel->create(
            $this->adminId,
            'Second Token'
        );

        $tokens = $this->apiTokenModel->paginateByAdmin(
            $this->adminId
        );

        $this->assertCount(2, $tokens);

        foreach ($tokens as $token) {
            $this->assertArrayNotHasKey('token_hash', $token);
            $this->assertArrayNotHasKey('token', $token);
            $this->assertSame(
                $this->adminId,
                (int) $token['admin_id']
            );
        }
    }

    public function testPaginateReturnsOnlyTokensOfRequestedAdmin(): void
    {
        $this->apiTokenModel->create(
            $this->adminId,
            'First Admin Token'
        );

        $anotherAdminId = $this->createTestAdmin();

        $this->apiTokenModel->create(
            $anotherAdminId,
            'Second Admin Token'
        );

        $tokens = $this->apiTokenModel->paginateByAdmin(
            $this->adminId
        );

        $this->assertCount(1, $tokens);
        $this->assertSame(
            $this->adminId,
            (int) $tokens[0]['admin_id']
        );
    }
}
