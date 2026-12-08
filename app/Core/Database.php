<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * مدیریت اتصال مرکزی برنامه به پایگاه داده.
 *
 * این کلاس از الگوی Singleton استفاده می‌کند تا در هر درخواست
 * فقط یک اتصال PDO ایجاد شود.
 *
 * نوع اتصال از متغیر محیطی DB_CONNECTION خوانده می‌شود.
 * اتصال اصلی برنامه MySQL و اتصال محیط تست SQLite است.
 */
class Database
{
    /**
     * اتصال فعال PDO.
     *
     * @var PDO|null
     */
    private static ?PDO $connection = null;

    /**
     * جلوگیری از ساخت مستقیم نمونه کلاس.
     *
     * @return void
     */
    private function __construct() {}

    /**
     * دریافت اتصال فعال پایگاه داده.
     *
     * اگر اتصال قبلاً ساخته شده باشد، همان اتصال بازگردانده می‌شود.
     * در غیر این صورت، براساس DB_CONNECTION اتصال جدید ساخته می‌شود.
     *
     * @return PDO اتصال برقرارشده به پایگاه داده
     *
     * @throws RuntimeException اگر نوع اتصال یا تنظیمات ناقص باشند
     * @throws PDOException اگر اتصال به پایگاه داده برقرار نشود
     */
    public static function getConnection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $connection = $_ENV['DB_CONNECTION'] ?? 'mysql';

        if ($connection === 'sqlite') {
            self::$connection = self::createSqliteConnection();

            return self::$connection;
        }

        if ($connection === 'mysql') {
            self::$connection = self::createMysqlConnection();

            return self::$connection;
        }

        throw new RuntimeException(
            'نوع اتصال پایگاه داده پشتیبانی نمی‌شود.'
        );
    }

    /**
     * ایجاد اتصال به پایگاه داده MySQL.
     *
     * تنظیمات اتصال از متغیرهای محیطی خوانده می‌شوند.
     *
     * @return PDO اتصال MySQL
     *
     * @throws RuntimeException اگر تنظیمات ضروری ناقص باشند
     * @throws PDOException اگر اتصال برقرار نشود
     */
    private static function createMysqlConnection(): PDO
    {
        $host = $_ENV['DB_HOST'] ?? '';
        $port = $_ENV['DB_PORT'] ?? '';
        $database = $_ENV['DB_DATABASE'] ?? '';
        $username = $_ENV['DB_USERNAME'] ?? '';
        $password = $_ENV['DB_PASSWORD'] ?? '';

        if (
            $host === ''
            || $port === ''
            || $database === ''
            || $username === ''
        ) {
            throw new RuntimeException(
                'تنظیمات اتصال به MySQL کامل نیستند.'
            );
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $database
        );

        return new PDO(
            $dsn,
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    /**
     * ایجاد اتصال به پایگاه داده SQLite.
     *
     * مسیر فایل دیتابیس از DB_DATABASE خوانده می‌شود.
     * مسیرهای نسبی نسبت به ریشه پروژه محاسبه می‌شوند.
     *
     * @return PDO اتصال SQLite
     *
     * @throws RuntimeException اگر مسیر دیتابیس تنظیم نشده باشد
     * @throws PDOException اگر اتصال برقرار نشود
     */
    private static function createSqliteConnection(): PDO
    {
        $database = $_ENV['DB_DATABASE'] ?? '';

        if ($database === '') {
            throw new RuntimeException(
                'مسیر پایگاه داده SQLite مشخص نشده است.'
            );
        }

        if ($database !== ':memory:') {
            $projectRoot = dirname(__DIR__, 2);

            $isAbsolutePath =
                str_starts_with($database, DIRECTORY_SEPARATOR)
                || preg_match('/^[A-Za-z]:[\\\\\/]/', $database) === 1;

            $databasePath = $isAbsolutePath
                ? $database
                : $projectRoot . DIRECTORY_SEPARATOR . $database;

            $directory = dirname($databasePath);

            if (
                !is_dir($directory)
                && !mkdir($directory, 0775, true)
                && !is_dir($directory)
            ) {
                throw new RuntimeException(
                    'ساخت پوشه پایگاه داده SQLite امکان‌پذیر نیست.'
                );
            }

            $database = $databasePath;
        }

        $connection = new PDO(
            'sqlite:' . $database,
            null,
            null,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        $connection->exec('PRAGMA foreign_keys = ON');

        return $connection;
    }

    /**
     * بستن اتصال فعلی و آماده‌سازی برای ایجاد اتصال جدید.
     *
     * این متد در تست‌ها برای جداسازی اتصال‌ها کاربرد دارد.
     *
     * @return void
     */
    public static function disconnect(): void
    {
        self::$connection = null;
    }
}
