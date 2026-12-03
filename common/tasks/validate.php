<?php
declare(strict_types=1);

require_once __DIR__ . '/response.php';

function task_v_string(array $body, string $key, int $min, int $max, string $label): string
{
    $v = isset($body[$key]) ? trim((string)$body[$key]) : '';
    if (mb_strlen($v) < $min) {
        tasks_json_err("$label is required.", 422);
    }
    if (mb_strlen($v) > $max) {
        tasks_json_err("$label must be at most $max characters.", 422);
    }
    return $v;
}

function task_v_date(array $body, string $key, bool $required, string $label): ?string
{
    $v = isset($body[$key]) ? trim((string)$body[$key]) : '';
    if ($v === '') {
        if ($required) tasks_json_err("$label is required.", 422);
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $v);
    if (!$dt || $dt->format('Y-m-d') !== $v) {
        tasks_json_err("$label must be a valid date (YYYY-MM-DD).", 422);
    }
    return $v;
}

function task_v_category(PDO $pdo, string $code): string
{
    $stmt = $pdo->prepare(
        "SELECT CategoryCode FROM task_categories WHERE CategoryCode = ? AND Status = 1"
    );
    $stmt->execute([$code]);
    if (!$stmt->fetchColumn()) {
        tasks_json_err('Selected category does not exist or is inactive.', 422);
    }
    return $code;
}

function task_v_priority(PDO $pdo, string $code): string
{
    $stmt = $pdo->prepare(
        "SELECT PriorityCode FROM task_priorities WHERE PriorityCode = ? AND Status = 1"
    );
    $stmt->execute([$code]);
    if (!$stmt->fetchColumn()) {
        tasks_json_err('Selected priority does not exist or is inactive.', 422);
    }
    return $code;
}

/**
 * Verify the assignee exists and belongs to the same department as the creator.
 * Returns [staffid, department] on success.
 */
function task_v_assignee(PDO $pdo, string $assigneeStaffid, string $creatorDept): array
{
    $stmt = $pdo->prepare(
        "SELECT sd.staffid, sd.DepartmentCode
         FROM staff_departments sd
         WHERE sd.staffid = ?
         LIMIT 1"
    );
    $stmt->execute([$assigneeStaffid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        tasks_json_err('Selected assignee does not exist.', 422);
    }
    if ($row['DepartmentCode'] !== $creatorDept) {
        tasks_json_err(
            'You can only assign tasks to staff within your own department.',
            422
        );
    }
    return [(string)$row['staffid'], (string)$row['DepartmentCode']];
}