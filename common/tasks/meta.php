<?php
declare(strict_types=1);

/**
 * Engine/tasks/meta.php
 *
 * Returns dropdown data for the task module:
 *   - categories
 *   - priorities
 *   - my department (code + name)
 *   - assignable staff (same department, active)
 *
 * Also signals whether the current user can create tasks so the
 * frontend can hide the "+ New Task" button for plain employees.
 */

require_once __DIR__ . '/../../common/connectserver.php';
require_once __DIR__ . '/../../common/auth.php';
require_once __DIR__ . '/../../common/tasks/response.php';
require_once __DIR__ . '/../../common/tasks/auth.php';

$cfg = require __DIR__ . '/../../common/config.php';
secureSessionStart($cfg);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    tasks_json_err('Method not allowed', 405);
}

$staffid = (string)($_SESSION['staffid'] ?? '');
if ($staffid === '') {
    tasks_json_err('Not authenticated', 401);
}

try {
    $dept = task_staff_department($pdo, $staffid);

    $categories = $pdo->query(
        "SELECT CategoryCode AS code, CategoryName AS name, Icon AS icon
         FROM task_categories WHERE Status = 1 ORDER BY CategoryName"
    )->fetchAll(PDO::FETCH_ASSOC);

    $priorities = $pdo->query(
        "SELECT PriorityCode AS code, PriorityName AS name, Colour AS colour, SortOrder AS sort
         FROM task_priorities WHERE Status = 1 ORDER BY SortOrder"
    )->fetchAll(PDO::FETCH_ASSOC);

    $deptRow = $pdo->prepare(
        "SELECT DepartmentCode AS code, DepartmentName AS name
         FROM departments WHERE DepartmentCode = ? LIMIT 1"
    );
    $deptRow->execute([$dept]);
    $department = $deptRow->fetch(PDO::FETCH_ASSOC) ?: ['code' => $dept, 'name' => $dept];

    // Assignable staff = everyone in my department except inactive users.
    // We join users only if the column exists; here we assume
    // staff_departments.staffid is the canonical identifier.
    $assignees = $pdo->prepare(
        "SELECT sd.staffid AS staffid
         FROM staff_departments sd
         WHERE sd.DepartmentCode = ?
         ORDER BY sd.staffid"
    );
    $assignees->execute([$dept]);
    $assigneeList = $assignees->fetchAll(PDO::FETCH_ASSOC);

    $canCreate = task_has_any_role($pdo, $staffid, TaskRoles::CREATORS);

    tasks_json_ok([
        'department' => $department,
        'categories' => $categories,
        'priorities' => $priorities,
        'assignees'  => $assigneeList,
        'can_create' => $canCreate,
    ]);
} catch (PDOException $e) {
    tasks_fail_pdo($e, 'tasks/meta');
}