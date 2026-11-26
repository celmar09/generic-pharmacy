<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('PHARMACY_DB_HOST') ?: '127.0.0.1';
    $port = getenv('PHARMACY_DB_PORT') ?: '3306';
    $name = getenv('PHARMACY_DB_NAME') ?: 'generic_pharmacy_db';
    $user = getenv('PHARMACY_DB_USER') ?: 'root';
    $pass = getenv('PHARMACY_DB_PASSWORD') ?: '';
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    // Seed only a truly empty installation. The account must change its password at first sign-in.
    $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        $seed = $pdo->prepare(
            'INSERT IGNORE INTO users (username, password_hash, full_name, role, must_change_password, is_active)
             VALUES (?, ?, ?, ?, 1, 1)'
        );
        $seed->execute([
            'admin',
            password_hash('Admin@123!', PASSWORD_DEFAULT),
            'System Administrator',
            'admin',
        ]);
    }

    return $pdo;
}
