<?php
declare(strict_types=1);

/**
 * Loads application configuration and returns a shared PDO instance.
 */

function app_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $configPath = dirname(__DIR__) . '/config/config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Missing config/config.php. Copy config/config.example.php to config/config.php.');
    }

    $loaded = require $configPath;
    if (!is_array($loaded)) {
        throw new RuntimeException('Invalid config/config.php format.');
    }

    $tz = $loaded['app']['timezone'] ?? 'Asia/Manila';
    date_default_timezone_set($tz);

    $config = $loaded;
    return $config;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $config = app_config();
    $db = $config['db'];

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'] ?? '127.0.0.1',
        (int) ($db['port'] ?? 3306),
        $db['name'] ?? 'ojt_tracker',
        $db['charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO(
        $dsn,
        $db['user'] ?? 'root',
        $db['pass'] ?? '',
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );

    $pdo->exec("SET time_zone = '+08:00'");

    return $pdo;
}
