<?php

declare(strict_types=1);

use App\Core\Database;
use App\Models\ApiToken;
use Dotenv\Dotenv;

if (PHP_SAPI !== 'cli') {
    exit("This script can only run from the command line.\n");
}

require_once dirname(__DIR__) . '/vendor/autoload.php';

Dotenv::createImmutable(dirname(__DIR__))->safeLoad();

try {
    $database = Database::getConnection();

    $statement = $database->query(
        'SELECT id, name FROM admins ORDER BY id ASC'
    );

    $admins = $statement->fetchAll();

    if ($admins === []) {
        exit("No administrators were found.\n");
    }

    echo "Available administrators:\n\n";

    foreach ($admins as $admin) {
        printf(
            "ID: %d | Name: %s\n",
            $admin['id'],
            $admin['name']
        );
    }

    echo "\nEnter administrator ID: ";

    $adminId = filter_var(
        trim((string) fgets(STDIN)),
        FILTER_VALIDATE_INT
    );

    if ($adminId === false || $adminId < 1) {
        exit("Invalid administrator ID.\n");
    }

    $adminExists = false;

    foreach ($admins as $admin) {
        if ((int) $admin['id'] === $adminId) {
            $adminExists = true;
            break;
        }
    }

    if (!$adminExists) {
        exit("Administrator not found.\n");
    }

    $apiToken = new ApiToken($database);

    $result = $apiToken->create(
        $adminId,
        'Postman Local Testing',
        new DateTimeImmutable('+7 days')
    );

    echo "\nAPI token created successfully.\n";
    echo "Token name: " . $result['name'] . "\n";
    echo "Expires at: " . $result['expires_at'] . "\n";
    echo "\nYour API token (shown only once):\n\n";
    echo $result['token'] . "\n";

    echo "\nKeep this token secret.\n";
} catch (Throwable $exception) {
    error_log($exception->getMessage());

    echo "An error occurred while creating the API token.\n";
    exit(1);
}
