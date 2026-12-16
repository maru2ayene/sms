<?php
// Database connection (XAMPP defaults: user "root", empty password).
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $host = '127.0.0.1';
    $name = 'sms_db';
    $user = 'root';
    $pass = '';
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
    try {
        if ($test = getenv('SMS_TEST_DSN')) {       // used only by the automated tests
            $pdo = new PDO($test, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, $options);
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit('Database connection failed. Start MySQL in XAMPP and import database/schema.sql and database/seed.sql (see README).');
    }
    return $pdo;
}
