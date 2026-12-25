<?php
declare(strict_types=1);

/**
 * Loads application configuration, ensures the database/schema exist,
 * and returns a shared PDO instance.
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

    $host = (string) ($db['host'] ?? '127.0.0.1');
    $port = (int) ($db['port'] ?? 3306);
    $name = (string) ($db['name'] ?? 'ojt_tracker');
    $user = (string) ($db['user'] ?? 'root');
    $pass = (string) ($db['pass'] ?? '');
    $charset = (string) ($db['charset'] ?? 'utf8mb4');

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Error 1049: Unknown database — create it automatically on first run
        if ((int) ($e->errorInfo[1] ?? 0) !== 1049) {
            throw $e;
        }
        $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);
        $bootstrapPdo = new PDO($serverDsn, $user, $pass, $options);
        $safeDbName = str_replace('`', '``', $name);
        $bootstrapPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo = new PDO($dsn, $user, $pass, $options);
    }

    $pdo->exec("SET time_zone = '+08:00'");
    ensure_schema_initialized($pdo);

    return $pdo;
}

function ensure_schema_initialized(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $stmt = $pdo->query("SHOW TABLES LIKE 'user'");
    if ($stmt->fetchColumn()) {
        // Ensure incremental migrations are applied if upgrading an existing DB
        $jpCheck = $pdo->query("SHOW TABLES LIKE 'journal_photos'");
        if (!$jpCheck->fetchColumn()) {
            $mig = dirname(__DIR__) . '/database/migrations/001_journal_photos.sql';
            if (is_file($mig)) {
                $migSql = (string) file_get_contents($mig);
                $migSql = preg_replace('/^--.*$/m', '', $migSql);
                if (trim((string) $migSql) !== '') {
                    $pdo->exec(trim((string) $migSql));
                }
            }
        }
        $titleCol = $pdo->query("SHOW COLUMNS FROM `journals` LIKE 'title'");
        if (!$titleCol->fetchColumn()) {
            $mig2 = dirname(__DIR__) . '/database/migrations/002_journal_title.sql';
            if (is_file($mig2)) {
                $mig2Sql = (string) file_get_contents($mig2);
                $mig2Sql = preg_replace('/^--.*$/m', '', $mig2Sql);
                if (trim((string) $mig2Sql) !== '') {
                    $pdo->exec(trim((string) $mig2Sql));
                }
            }
        }
        return;
    }

    $schemaFile = dirname(__DIR__) . '/database/schema.sql';
    if (!is_file($schemaFile)) {
        throw new RuntimeException('Missing database/schema.sql.');
    }

    $sql = file_get_contents($schemaFile);
    if ($sql === false) {
        throw new RuntimeException('Failed to read database/schema.sql.');
    }

    // Strip single-line comments and split into statements
    $lines = preg_split('/\R/', $sql) ?: [];
    $cleaned = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        $cleaned[] = $line;
    }

    $statements = array_filter(
        array_map('trim', explode(';', implode("\n", $cleaned))),
        static fn(string $s): bool => $s !== ''
    );

    foreach ($statements as $statement) {
        if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $statement)) {
            continue;
        }
        $pdo->exec($statement);
    }
}
