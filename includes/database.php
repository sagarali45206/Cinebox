<?php
declare(strict_types=1);

function cineboxDatabase(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $name = getenv('DB_NAME');
    $username = getenv('DB_USERNAME');
    $password = getenv('DB_PASSWORD');

    if (!is_string($host) || !preg_match('/^[a-zA-Z0-9.-]+$/', $host) ||
        !is_string($port) || !ctype_digit($port) ||
        !is_string($name) || !preg_match('/^[a-zA-Z0-9_$-]+$/', $name) ||
        !is_string($username) || $username === '' ||
        !is_string($password) || $password === '') {
        throw new RuntimeException('MySQL environment variables are missing or invalid.');
    }

    $connection = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $connection->exec("SET time_zone = '+00:00'");

    return $connection;
}
