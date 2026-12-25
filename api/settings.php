<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_guard.php';

require_auth(true);
ensure_settings_row();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function fetch_settings_row(): array
{
    $stmt = db()->query('SELECT * FROM `settings` WHERE id = 1 LIMIT 1');
    $row = $stmt->fetch();
    return $row ?: [];
}

if ($method === 'GET') {
    $settings = fetch_settings_row();
    $settings['logo_url'] = !empty($settings['logo_path']) ? base_url((string) $settings['logo_path']) : '';
    json_ok(['settings' => $settings]);
}

if ($method !== 'POST') {
    json_error('Method not allowed.', 405);
}

$isMultipart = isset($_FILES['logo']) || (isset($_SERVER['CONTENT_TYPE']) && str_contains((string) $_SERVER['CONTENT_TYPE'], 'multipart/form-data'));
$body = $isMultipart ? $_POST : read_json_body();
if (empty($body) && !$isMultipart) {
    $body = $_POST;
}

require_csrf(true, isset($body['csrf_token']) ? (string) $body['csrf_token'] : null);

$action = (string) ($body['action'] ?? 'save');

switch ($action) {
    case 'save':
        $company = trim((string) ($body['company'] ?? ''));
        $department = trim((string) ($body['department'] ?? ''));
        $supervisorName = trim((string) ($body['supervisor_name'] ?? ''));
        $supervisorDesignation = trim((string) ($body['supervisor_designation'] ?? ''));
        $term = trim((string) ($body['term'] ?? ''));

        $requiredHoursRaw = $body['required_hours'] ?? 486;
        if (!is_numeric($requiredHoursRaw)) {
            json_error('Required hours must be a valid number.');
        }
        $requiredHours = round((float) $requiredHoursRaw, 2);
        if ($requiredHours <= 0 || $requiredHours > 5000) {
            json_error('Required hours must be between 1 and 5000.');
        }

        $startDate = trim((string) ($body['start_date'] ?? ''));
        $targetEndDate = trim((string) ($body['target_end_date'] ?? ''));
        $validateDate = static function (string $d, string $label): ?string {
            if ($d === '') {
                return null;
            }
            $dt = DateTimeImmutable::createFromFormat('Y-m-d', $d);
            if (!$dt || $dt->format('Y-m-d') !== $d) {
                json_error("{$label} must be a valid date (YYYY-MM-DD).");
            }
            return $d;
        };
        $startDateVal = $validateDate($startDate, 'Start date');
        $targetEndDateVal = $validateDate($targetEndDate, 'Target end date');
        if ($startDateVal !== null && $targetEndDateVal !== null && $targetEndDateVal < $startDateVal) {
            json_error('Target end date cannot be earlier than start date.');
        }

        $rawWorkDays = $body['work_days'] ?? ['1', '2', '3', '4', '5'];
        if (is_string($rawWorkDays)) {
            $rawWorkDays = array_filter(array_map('trim', explode(',', $rawWorkDays)));
        }
        if (!is_array($rawWorkDays)) {
            json_error('Invalid work days selection.');
        }
        $validDays = [];
        foreach ($rawWorkDays as $d) {
            $di = (int) $d;
            if ($di >= 1 && $di <= 7) {
                $validDays[$di] = (string) $di;
            }
        }
        ksort($validDays);
        if (empty($validDays)) {
            json_error('Select at least one work day.');
        }
        $workDaysStr = implode(',', $validDays);

        $campus = trim((string) ($body['campus'] ?? ''));
        $program = trim((string) ($body['program'] ?? ''));
        $yearLevel = trim((string) ($body['year_level'] ?? ''));
        $section = trim((string) ($body['section'] ?? ''));
        $journalTitle = trim((string) ($body['journal_title'] ?? ''));
        if ($journalTitle === '') {
            $journalTitle = 'WEEKLY JOURNAL';
        }

        $isMinor = !empty($body['is_minor']) ? 1 : 0;
        $hasTrainingFee = !empty($body['has_training_fee']) ? 1 : 0;

        $theme = (string) ($body['theme'] ?? 'dark');
        if (!in_array($theme, ['dark', 'light'], true)) {
            $theme = 'dark';
        }

        $accentColor = trim((string) ($body['accent_color'] ?? '#3B82F6'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            json_error('Accent color must be a valid hex color (e.g. #3B82F6).');
        }

        $reduceMotion = !empty($body['reduce_motion']) ? 1 : 0;

        $stmt = db()->prepare(
            'UPDATE `settings` SET
                campus = ?, program = ?, year_level = ?, section = ?,
                company = ?, department = ?, supervisor_name = ?, supervisor_designation = ?,
                required_hours = ?, start_date = ?, target_end_date = ?, work_days = ?,
                journal_title = ?, is_minor = ?, has_training_fee = ?, term = ?,
                theme = ?, accent_color = ?, reduce_motion = ?
             WHERE id = 1'
        );
        $stmt->execute([
            $campus, $program, $yearLevel, $section,
            $company, $department, $supervisorName, $supervisorDesignation,
            $requiredHours, $startDateVal, $targetEndDateVal, $workDaysStr,
            $journalTitle, $isMinor, $hasTrainingFee, $term,
            $theme, $accentColor, $reduceMotion,
        ]);

        $updated = fetch_settings_row();
        $updated['logo_url'] = !empty($updated['logo_path']) ? base_url((string) $updated['logo_path']) : '';

        json_ok([
            'message'  => 'Settings saved.',
            'settings' => $updated,
        ]);

    case 'upload_logo':
        if (empty($_FILES['logo'])) {
            json_error('Please select a logo image file.');
        }

        $file = $_FILES['logo'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            json_error('Logo upload failed.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            json_error('Invalid upload source.');
        }

        $dimensions = @getimagesize($tmpPath);
        if ($dimensions === false) {
            json_error('Uploaded file is not a valid image.');
        }
        [$width, $height] = $dimensions;
        if ($width < 200 || $height < 80) {
            json_error("Logo must be at least 200×80 px (uploaded image is {$width}×{$height} px).");
        }

        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
        ];

        try {
            $newPath = save_uploaded_file($file, 'logos', $allowed, 2 * 1024 * 1024);
        } catch (RuntimeException $e) {
            json_error($e->getMessage(), 400);
        }

        $current = fetch_settings_row();
        $oldPath = (string) ($current['logo_path'] ?? '');
        if ($oldPath !== '' && str_starts_with($oldPath, 'uploads/logos/')) {
            $fullOld = dirname(__DIR__) . '/' . $oldPath;
            if (is_file($fullOld)) {
                @unlink($fullOld);
            }
        }

        $stmt = db()->prepare('UPDATE `settings` SET logo_path = ? WHERE id = 1');
        $stmt->execute([$newPath]);

        json_ok([
            'message'   => 'Logo updated.',
            'logo_path' => $newPath,
            'logo_url'  => base_url($newPath),
        ]);

    case 'remove_logo':
        $current = fetch_settings_row();
        $oldPath = (string) ($current['logo_path'] ?? '');
        if ($oldPath !== '' && str_starts_with($oldPath, 'uploads/logos/')) {
            $fullOld = dirname(__DIR__) . '/' . $oldPath;
            if (is_file($fullOld)) {
                @unlink($fullOld);
            }
        }

        $stmt = db()->prepare('UPDATE `settings` SET logo_path = NULL WHERE id = 1');
        $stmt->execute();

        json_ok(['message' => 'Logo removed.']);

    default:
        json_error('Unknown action.', 400);
}
