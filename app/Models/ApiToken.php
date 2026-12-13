<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

/**
 * مدیریت توکن‌های دسترسی API مدیران.
 */
class ApiToken
{
    private PDO $database;

    /**
     * ساخت نمونه مدل و دریافت اتصال دیتابیس.
     *
     * @param PDO $database اتصال PDO
     */
    public function __construct(PDO $database)
    {
        $this->database = $database;
    }

    /**
     * ایجاد توکن جدید برای مدیر.
     *
     * توکن خام فقط در خروجی این متد برگردانده می‌شود
     * و صرفاً هش آن در دیتابیس ذخیره خواهد شد.
     *
     * @param int $adminId شناسه مدیر
     * @param string $name نام توکن
     * @param DateTimeImmutable|null $expiresAt زمان انقضا
     *
     * @return array<string, mixed> اطلاعات توکن و مقدار خام آن
     *
     * @throws InvalidArgumentException در صورت نامعتبر بودن ورودی
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function create(
        int $adminId,
        string $name,
        ?DateTimeImmutable $expiresAt = null
    ): array {
        if ($adminId <= 0) {
            throw new InvalidArgumentException(
                'شناسه مدیر معتبر نیست.'
            );
        }

        $name = trim($name);

        if ($name === '' || mb_strlen($name) > 100) {
            throw new InvalidArgumentException(
                'نام توکن باید بین ۱ تا ۱۰۰ کاراکتر باشد.'
            );
        }

        if (
            $expiresAt !== null
            && $expiresAt <= new DateTimeImmutable()
        ) {
            throw new InvalidArgumentException(
                'زمان انقضا باید در آینده باشد.'
            );
        }

        $plainToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $plainToken);

        $expiresAtValue = $expiresAt?->format('Y-m-d H:i:s');

        $sql = "
            INSERT INTO api_tokens (
                admin_id,
                name,
                token_hash,
                expires_at
            ) VALUES (
                :admin_id,
                :name,
                :token_hash,
                :expires_at
            )
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'admin_id' => $adminId,
            'name' => $name,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAtValue,
        ]);

        $tokenId = (int) $this->database->lastInsertId();

        return [
            'id' => $tokenId,
            'name' => $name,
            'token' => $plainToken,
            'expires_at' => $expiresAtValue,
        ];
    }

    /**
     * دریافت اطلاعات مدیر صاحب یک توکن معتبر.
     *
     * توکن‌های منقضی یا لغوشده پذیرفته نمی‌شوند.
     *
     * @param string $plainToken توکن خام دریافتی
     *
     * @return array<string, mixed>|null اطلاعات مدیر یا null
     *
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function findValidToken(string $plainToken): ?array
    {
        if ($plainToken === '') {
            return null;
        }

        $tokenHash = hash('sha256', $plainToken);

        $sql = "
            SELECT
                api_tokens.id AS token_id,
                api_tokens.admin_id,
                admins.name AS admin_name,
                admins.email AS admin_email
            FROM api_tokens
            INNER JOIN admins
                ON admins.id = api_tokens.admin_id
            WHERE api_tokens.token_hash = :token_hash
              AND api_tokens.revoked_at IS NULL
              AND (
                  api_tokens.expires_at IS NULL
                  OR api_tokens.expires_at > CURRENT_TIMESTAMP
              )
            LIMIT 1
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'token_hash' => $tokenHash,
        ]);

        $token = $statement->fetch(PDO::FETCH_ASSOC);

        return $token !== false ? $token : null;
    }

    /**
     * به‌روزرسانی زمان آخرین استفاده از توکن.
     *
     * @param int $tokenId
     *
     * @return bool
     *
     * @throws InvalidArgumentException
     * @throws \PDOException
     */
    public function updateLastUsedAt(int $tokenId): bool
    {
        if ($tokenId <= 0) {
            throw new InvalidArgumentException('شناسه توکن معتبر نیست.');
        }

        $sql = "
        UPDATE api_tokens
        SET last_used_at = CURRENT_TIMESTAMP
        WHERE id = :id
          AND revoked_at IS NULL
          AND (
              expires_at IS NULL
              OR expires_at > CURRENT_TIMESTAMP
          )
    ";

        $statement = $this->database->prepare($sql);
        $statement->execute([
            'id' => $tokenId,
        ]);

        if ($statement->rowCount() > 0) {
            return true;
        }

        // ممکن است توکن معتبر باشد اما مقدار timestamp تغییر نکرده باشد.
        $sql = "
        SELECT 1
        FROM api_tokens
        WHERE id = :id
          AND revoked_at IS NULL
          AND (
              expires_at IS NULL
              OR expires_at > CURRENT_TIMESTAMP
          )
        LIMIT 1
    ";

        $statement = $this->database->prepare($sql);
        $statement->execute([
            'id' => $tokenId,
        ]);

        return $statement->fetchColumn() !== false;
    }
    /**
     * لغو توکن متعلق به یک مدیر.
     *
     * @param int $tokenId شناسه توکن
     * @param int $adminId شناسه مدیر مالک توکن
     *
     * @return bool نتیجه عملیات لغو
     *
     * @throws InvalidArgumentException در صورت نامعتبر بودن شناسه‌ها
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function revoke(int $tokenId, int $adminId): bool
    {
        if ($tokenId <= 0 || $adminId <= 0) {
            throw new InvalidArgumentException(
                'شناسه توکن یا مدیر معتبر نیست.'
            );
        }

        $sql = "
            UPDATE api_tokens
            SET revoked_at = CURRENT_TIMESTAMP
            WHERE id = :token_id
              AND admin_id = :admin_id
              AND revoked_at IS NULL
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'token_id' => $tokenId,
            'admin_id' => $adminId,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * دریافت فهرست توکن‌های یک مدیر با صفحه‌بندی.
     *
     * هش و مقدار خام توکن در خروجی قرار نمی‌گیرند.
     *
     * @param int $adminId شناسه مدیر
     * @param int $page شماره صفحه
     * @param int $perPage تعداد رکورد در هر صفحه
     *
     * @return array<int, array<string, mixed>> فهرست توکن‌ها
     *
     * @throws InvalidArgumentException در صورت نامعتبر بودن شناسه
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */

    /**
     * Replace an existing token with a new token atomically.
     *
     * @param int $tokenId
     * @param int $adminId
     * @param string $name
     * @param DateTimeImmutable|null $expiresAt
     * @return array
     * @throws \Throwable
     */

    /**
     * Permanently delete an inactive token owned by an admin.
     *
     * @param int $tokenId
     * @param int $adminId
     * @return bool
     * @throws InvalidArgumentException
     */
    public function delete(int $tokenId, int $adminId): bool
    {
        if ($tokenId <= 0 || $adminId <= 0) {
            throw new InvalidArgumentException(
                'Token ID and admin ID must be positive integers.'
            );
        }

        $sql = "
            DELETE FROM api_tokens
            WHERE id = :id
              AND admin_id = :admin_id
              AND (
                  revoked_at IS NOT NULL
                  OR (
                      expires_at IS NOT NULL
                      AND expires_at <= CURRENT_TIMESTAMP
                  )
              )
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'id' => $tokenId,
            'admin_id' => $adminId,
        ]);

        return $statement->rowCount() > 0;
    }

    public function replace(
        int $tokenId,
        int $adminId,
        string $name,
        ?DateTimeImmutable $expiresAt = null
    ): array {
        if ($tokenId <= 0 || $adminId <= 0) {
            throw new InvalidArgumentException(
                'Token ID and admin ID must be positive integers.'
            );
        }

        $this->database->beginTransaction();

        try {
            $revoked = $this->revoke($tokenId, $adminId);

            if (!$revoked) {
                throw new InvalidArgumentException(
                    'The token does not exist or has already been revoked.'
                );
            }

            $newToken = $this->create(
                $adminId,
                $name,
                $expiresAt
            );

            $this->database->commit();

            return $newToken;
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }

            throw $exception;
        }
    }

    public function paginateByAdmin(
        int $adminId,
        int $page = 1,
        int $perPage = 10
    ): array {
        if ($adminId <= 0) {
            throw new InvalidArgumentException(
                'شناسه مدیر معتبر نیست.'
            );
        }

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $offset = ($page - 1) * $perPage;

        $sql = "
            SELECT
                id,
                admin_id,
                name,
                last_used_at,
                expires_at,
                revoked_at,
                created_at
            FROM api_tokens
            WHERE admin_id = :admin_id
            ORDER BY created_at DESC, id DESC
            LIMIT {$perPage} OFFSET {$offset}
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'admin_id' => $adminId,
        ]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * شمارش توکن‌های متعلق به یک مدیر.
     *
     * @param int $adminId شناسه مدیر
     *
     * @return int تعداد توکن‌ها
     *
     * @throws InvalidArgumentException در صورت نامعتبر بودن شناسه
     * @throws \PDOException در صورت بروز خطای دیتابیس
     */
    public function countByAdmin(int $adminId): int
    {
        if ($adminId <= 0) {
            throw new InvalidArgumentException(
                'شناسه مدیر معتبر نیست.'
            );
        }

        $sql = "
            SELECT COUNT(*)
            FROM api_tokens
            WHERE admin_id = :admin_id
        ";

        $statement = $this->database->prepare($sql);

        $statement->execute([
            'admin_id' => $adminId,
        ]);

        return (int) $statement->fetchColumn();
    }
}
