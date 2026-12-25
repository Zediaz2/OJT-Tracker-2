<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';

require_auth(true);
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$tables = ['user', 'settings', 'dtr_days', 'dtr_breaks', 'journals', 'journal_photos', 'documents', 'appraisals'];
$allowedUploadExts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];

if ($method === 'GET' && ($_GET['action'] ?? '') === 'download') {
    $dump = [
        'version'     => 1,
        'exported_at' => (new DateTimeImmutable('now', new DateTimeZone('Asia/Manila')))->format(DateTimeInterface::ATOM),
        'tables'      => [],
    ];

    foreach ($tables as $t) {
        $dump['tables'][$t] = $pdo->query("SELECT * FROM `{$t}`")->fetchAll();
    }

    $tmpBase = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ojt_backup_' . bin2hex(random_bytes(8));
    $zipPath = $tmpBase . '.zip';

    $uploadsRoot = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    $uploadFiles = [];
    if (is_dir($uploadsRoot)) {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($uploadsRoot, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            /** @var SplFileInfo $file */
            if (!$file->isFile()) {
                continue;
            }
            $name = $file->getFilename();
            if ($name === '.htaccess' || $name === '.gitkeep') {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($uploadsRoot) + 1));
            $uploadFiles[$file->getPathname()] = 'uploads/' . $rel;
        }
    }

    $jsonPayload = json_encode($dump, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            json_error('Failed to create backup archive.', 500);
        }
        $zip->addFromString('backup.json', (string) $jsonPayload);
        foreach ($uploadFiles as $abs => $rel) {
            $zip->addFile($abs, $rel);
        }
        $zip->close();
    } else {
        $phar = new PharData($zipPath, 0, null, Phar::ZIP);
        $phar->addFromString('backup.json', (string) $jsonPayload);
        foreach ($uploadFiles as $abs => $rel) {
            $phar->addFile($abs, $rel);
        }
        unset($phar);
    }

    $filename = 'ojt-tracker-backup-' . date('Ymd-His') . '.zip';
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . (string) filesize($zipPath));
    readfile($zipPath);
    @unlink($zipPath);
    exit;
}

if ($method !== 'POST') {
    json_error('Method not allowed.', 405);
}

require_csrf(true, isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null);

if (($_POST['action'] ?? '') !== 'restore' || empty($_FILES['backup_zip'])) {
    json_error('Please select a backup ZIP file.');
}

$file = $_FILES['backup_zip'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_error('Backup upload failed.');
}

$tmpZip = (string) ($file['tmp_name'] ?? '');
if ($tmpZip === '' || !is_uploaded_file($tmpZip)) {
    json_error('Invalid upload source.');
}

$extractDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ojt_restore_' . bin2hex(random_bytes(8));
mkdir($extractDir, 0755, true);

try {
    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($tmpZip) !== true) {
            throw new RuntimeException('Invalid ZIP archive.');
        }
        $zip->extractTo($extractDir);
        $zip->close();
    } else {
        $copyZip = $extractDir . '.zip';
        copy($tmpZip, $copyZip);
        $phar = new PharData($copyZip);
        $phar->extractTo($extractDir, null, true);
        unset($phar);
        @unlink($copyZip);
    }

    $jsonFile = $extractDir . DIRECTORY_SEPARATOR . 'backup.json';
    if (!is_file($jsonFile)) {
        throw new RuntimeException('backup.json not found in archive.');
    }

    $decoded = json_decode((string) file_get_contents($jsonFile), true);
    if (!is_array($decoded) || empty($decoded['tables']) || !is_array($decoded['tables'])) {
        throw new RuntimeException('Invalid backup.json structure.');
    }

    $pdo->beginTransaction();
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

    // Clear tables in reverse dependency order
    foreach (array_reverse($tables) as $t) {
        $pdo->exec("DELETE FROM `{$t}`");
    }

    foreach ($tables as $t) {
        $rows = $decoded['tables'][$t] ?? [];
        if (!is_array($rows) || empty($rows)) {
            continue;
        }
        foreach ($rows as $row) {
            if (!is_array($row) || empty($row)) {
                continue;
            }
            $cols = array_keys($row);
            $colSql = implode(', ', array_map(static fn(string $c): string => '`' . str_replace('`', '', $c) . '`', $cols));
            $placeholders = implode(', ', array_fill(0, count($cols), '?'));
            $stmt = $pdo->prepare("INSERT INTO `{$t}` ({$colSql}) VALUES ({$placeholders})");
            $stmt->execute(array_values($row));
        }
    }

    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    $pdo->commit();

    // Restore safe upload files
    $extractedUploads = $extractDir . DIRECTORY_SEPARATOR . 'uploads';
    $targetUploads = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (is_dir($extractedUploads)) {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($extractedUploads, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $item) {
            /** @var SplFileInfo $item */
            if (!$item->isFile()) {
                continue;
            }
            $ext = strtolower($item->getExtension());
            if (!in_array($ext, $allowedUploadExts, true)) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($item->getPathname(), strlen($extractedUploads) + 1));
            if (str_contains($rel, '..')) {
                continue;
            }
            $dest = $targetUploads . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $destDir = dirname($dest);
            if (!is_dir($destDir)) {
                mkdir($destDir, 0755, true);
            }
            copy($item->getPathname(), $dest);
        }
    }

    json_ok(['message' => 'Backup restored successfully.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
    json_error($e->getMessage() ?: 'Restore failed.', 400);
} finally {
    // Cleanup temp extract dir
    if (is_dir($extractDir)) {
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($extractDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($extractDir);
    }
}
