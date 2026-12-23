<?php
declare(strict_types=1);

/**
 * Copy this file to config/config.php and update with your local DB credentials.
 * config/config.php is git-ignored and blocked from browser access via .htaccess.
 */
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'ojt_tracker',
        'user' => 'root',
        'pass' => '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'timezone' => 'Asia/Manila',
        'base_path' => '/OJT-Tracker-2',
    ],
];
