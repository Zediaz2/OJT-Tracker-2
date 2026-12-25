<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function documents_seed_if_empty(): void
{
    $pdo = db();
    if ((int) $pdo->query('SELECT COUNT(*) FROM `documents`')->fetchColumn() > 0) {
        return;
    }

    $integrationChecklist = json_encode([
        ['label' => 'Company Profile', 'done' => false],
        ['label' => 'Summary (max 3 pages)', 'done' => false],
        ['label' => 'Assessment A-E', 'done' => false],
        ['label' => 'Appendices A-G', 'done' => false],
    ]);

    $items = [
        // Pre-OJT
        ['FT-CRD-135-01', 'Endorsement Letter', 'pre_ojt', 1, 'always', '', null],
        ['FT-CRD-137-01', 'Application Letter', 'pre_ojt', 1, 'always', '', null],
        ['', 'Resume / CV', 'pre_ojt', 1, 'always', '', null],
        ['FT-CRD-138-01', 'Student Consent, with fee', 'pre_ojt', 1, 'adult_fee', 'For adult trainee with training fee', null],
        ['FT-CRD-139-01', 'Student Consent, without fee', 'pre_ojt', 1, 'adult_no_fee', 'For adult trainee without training fee', null],
        ['FT-CRD-130-00', 'Parent Consent, with fee', 'pre_ojt', 1, 'minor_fee', 'For minor trainee with training fee', null],
        ['FT-CRD-131-00', 'Parent Consent, without fee', 'pre_ojt', 1, 'minor_no_fee', 'For minor trainee without training fee', null],
        ['', 'Consent form notarized', 'pre_ojt', 1, 'always', 'Policy requirement', null],
        ['', 'Medical Certificate', 'pre_ojt', 1, 'always', 'Physical and psychological, DOH-accredited, max 2 years old', null],
        ['FT-CRD-128-01', 'Notarized MOA', 'pre_ojt', 1, 'always', '', null],
        ['', 'Orientation attended', 'pre_ojt', 1, 'always', '', null],
        ['FT-CRD-175-00 / 176-00', 'Approved Training Plan', 'pre_ojt', 1, 'always', 'FT-CRD-175-00 (BSCpE) or FT-CRD-176-00 (BSIT/BSCS/BSIS/ACT/ITP)', null],
        ['FT-CRD-133-02', 'Performance Appraisal form given to supervisor', 'pre_ojt', 1, 'always', '', null],
        ['FT-CRD-134-01', 'Proposal Letter (optional)', 'pre_ojt', 0, 'always', 'Signed by Program Head (optional)', null],
        // During
        ['', 'Daily Time Record, certified by supervisor', 'during', 1, 'always', '', null],
        ['FT-CRD-167-00', 'Weekly Journals', 'during', 1, 'always', 'Auto-counted from Weekly Journal module', null],
        ['FT-CRD-133-02', 'Performance Appraisal Q1', 'during', 1, 'always', '', null],
        ['FT-CRD-133-02', 'Performance Appraisal Q2', 'during', 1, 'always', '', null],
        ['FT-CRD-133-02', 'Performance Appraisal Q3', 'during', 1, 'always', '', null],
        ['FT-CRD-133-02', 'Performance Appraisal Q4', 'during', 1, 'always', '', null],
        // After
        ['', 'Exit interview', 'after', 1, 'always', '', null],
        ['', 'Certificate of Completion', 'after', 1, 'always', 'From the host company', null],
        ['FT-CRD-127-01', 'Integration Paper', 'after', 1, 'always', '', $integrationChecklist],
        ['', 'Company brochure / pamphlet', 'after', 1, 'always', 'Integration Paper appendix', null],
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO `documents` (code, name, category, required, applies_when, notes, sub_checklist, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    foreach ($items as $idx => $item) {
        $stmt->execute([
            $item[0],
            $item[1],
            $item[2],
            $item[3],
            $item[4],
            $item[5],
            $item[6],
            ($idx + 1) * 10,
        ]);
    }
}

function document_applies(string $appliesWhen, bool $isMinor, bool $hasFee): bool
{
    return match ($appliesWhen) {
        'adult_fee'    => !$isMinor && $hasFee,
        'adult_no_fee' => !$isMinor && !$hasFee,
        'minor_fee'    => $isMinor && $hasFee,
        'minor_no_fee' => $isMinor && !$hasFee,
        default        => true,
    };
}

function documents_fetch_all(bool $includeHidden = false): array
{
    documents_seed_if_empty();
    $pdo = db();

    $settings = $pdo->query('SELECT is_minor, has_training_fee, program FROM `settings` WHERE id = 1 LIMIT 1')->fetch() ?: [];
    $isMinor = !empty($settings['is_minor']);
    $hasFee = !empty($settings['has_training_fee']);

    $journalCount = (int) $pdo->query('SELECT COUNT(*) FROM `journals`')->fetchColumn();
    $signedJournalCount = (int) $pdo->query("SELECT COUNT(*) FROM `journals` WHERE status = 'signed'")->fetchColumn();

    $sql = 'SELECT * FROM `documents`';
    if (!$includeHidden) {
        $sql .= ' WHERE is_hidden = 0';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';

    $rows = $pdo->query($sql)->fetchAll();
    $applicableCount = 0;
    $completedCount = 0;
    $items = [];

    foreach ($rows as $row) {
        $applies = document_applies((string) $row['applies_when'], $isMinor, $hasFee);
        $isHidden = !empty($row['is_hidden']);
        $subChecklist = [];
        if (!empty($row['sub_checklist'])) {
            $decoded = json_decode((string) $row['sub_checklist'], true);
            if (is_array($decoded)) {
                $subChecklist = $decoded;
            }
        }

        $item = [
            'id'             => (int) $row['id'],
            'code'           => (string) $row['code'],
            'name'           => (string) $row['name'],
            'category'       => (string) $row['category'],
            'required'       => (bool) $row['required'],
            'applies_when'   => (string) $row['applies_when'],
            'applies'        => $applies,
            'status'         => (string) $row['status'],
            'due_date'       => $row['due_date'],
            'completed_date' => $row['completed_date'],
            'has_file'       => !empty($row['file_path']),
            'file_url'       => !empty($row['file_path']) ? base_url('api/file.php?type=document&id=' . (int) $row['id']) : '',
            'notes'          => (string) ($row['notes'] ?? ''),
            'sub_checklist'  => $subChecklist,
            'is_hidden'      => $isHidden,
            'sort_order'     => (int) $row['sort_order'],
        ];

        if ($row['name'] === 'Weekly Journals') {
            $item['auto_meta'] = "{$journalCount} saved ({$signedJournalCount} signed)";
        }

        if ($applies && !$isHidden && $row['status'] !== 'na') {
            $applicableCount++;
            if ($row['status'] === 'completed') {
                $completedCount++;
            }
        }

        $items[] = $item;
    }

    $percent = $applicableCount > 0 ? (int) round(($completedCount / $applicableCount) * 100) : 0;

    return [
        'items'            => $items,
        'applicable_count' => $applicableCount,
        'completed_count'  => $completedCount,
        'percent'          => $percent,
    ];
}
