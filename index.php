<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';

try {
    start_app_session();
    if (!has_user_account()) {
        redirect('pages/setup.php');
    }
    if (!is_logged_in()) {
        redirect('pages/login.php');
    }
    redirect('pages/dashboard.php');
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>OJT Tracker — Error</title></head><body style="font-family:system-ui;background:#0A0F1F;color:#E6EAF5;padding:32px;">';
    echo '<h1>Database Not Ready</h1>';
    echo '<p>Ensure MySQL is running in XAMPP and <code>database/schema.sql</code> has been imported.</p>';
    echo '<pre style="color:#FCA5A5;">' . e($e->getMessage()) . '</pre>';
    echo '</body></html>';
}
