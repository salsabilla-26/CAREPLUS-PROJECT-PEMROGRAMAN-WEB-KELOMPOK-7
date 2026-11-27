<?php
declare(strict_types=1);

function db_connection(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('CAREPLUS_DB_HOST') ?: '127.0.0.1';
    $port = getenv('CAREPLUS_DB_PORT') ?: '3306';
    $database = getenv('CAREPLUS_DB_NAME') ?: 'careplus';
    $username = getenv('CAREPLUS_DB_USER') ?: 'root';
    $password = getenv('CAREPLUS_DB_PASSWORD') ?: '';
    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

    try {
        $connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $exception) {
        error_log('CARE+ database connection failed: ' . $exception->getMessage());
        http_response_code(500);
        echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>CARE+ - Database belum siap</title><body style="font:16px system-ui;max-width:680px;margin:12vh auto;padding:24px;color:#152c50"><h1>Database CARE+ belum siap</h1><p>Pastikan MySQL aktif di XAMPP, lalu import <code>database.sql</code> melalui phpMyAdmin. Jika memakai pengaturan database berbeda, atur variabel CAREPLUS_DB_HOST, CAREPLUS_DB_PORT, CAREPLUS_DB_NAME, CAREPLUS_DB_USER, dan CAREPLUS_DB_PASSWORD.</p></body></html>';
        exit;
    }

    return $connection;
}
