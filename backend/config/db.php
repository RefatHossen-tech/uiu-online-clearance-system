<?php
/**
 * Database connection.
 *
 * Reads connection params from environment variables first (so you can
 * deploy without a .env), then falls back to dev defaults for `php -S localhost:8000`.
 *
 *   DB_HOST     default 127.0.0.1
 *   DB_PORT     default 3306
 *   DB_NAME     default uiu_clearance
 *   DB_USER     default uiu_app
 *   DB_PASS     default devpass
 *   DB_CHARSET  default utf8mb4
 */

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host    = getenv('DB_HOST')    ?: '127.0.0.1';
    $port    = getenv('DB_PORT')    ?: '3306';
    $name    = getenv('DB_NAME')    ?: 'uiu_clearance';
    $user    = getenv('DB_USER')    ?: 'uiu_app';
    $pass    = getenv('DB_PASS')    ?: 'devpass';
    $charset = getenv('DB_CHARSET') ?: 'utf8mb4';

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Don't leak credentials in the error message shown to the user.
        http_response_code(500);
        exit('Database connection failed. Check backend/README.md for setup steps.');
    }

    return $pdo;
}
