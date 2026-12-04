<?php
declare(strict_types=1);

require_once 'common/tasks/response.php';

/** Role codes used across the task module. */
final class TaskRoles
{
    public const SUPERVISOR = 'SUPERVISOR';
    public const HEAD       = 'HEAD';
    public const EMPLOYEE   = 'EMPLOYEE';
    public const ADMIN      = 'ADMIN';

    public const CREATORS   = [self::SUPERVISOR, self::HEAD];
    public const REVIEWERS  = [self::SUPERVISOR, self::HEAD];
}

/** @return string[] rolecodes held by a staff member. */
function task_staff_roles(PDO $conn, string $staffid): array
{
    $stmt = $conn->prepare("SELECT DISTINCT rolecode FROM roletousermapping WHERE staffid = ?");
    $stmt->execute([$staffid]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

/** True if staff holds at least one of the given roles. */
function task_has_any_role(PDO $conn, string $staffid, array $roles): bool
{
    if (!$roles) return false;
    return (bool)array_intersect(task_staff_roles($conn, $staffid), $roles);
}

/**
 * The staff's department. Exactly one row expected (project decision).
 * Fails 422 if none.
 */
function task_staff_department(PDO $conn, string $staffid): string
{
    $stmt = $conn->prepare(
        "SELECT DepartmentCode FROM staff_departments WHERE staffid = ? LIMIT 1"
    );
    $stmt->execute([$staffid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row['DepartmentCode'])) {
        tasks_json_err('Your account has no department assigned. Contact an administrator.', 422);
    }
    return (string)$row['DepartmentCode'];
}

function task_assert_can_create(PDO $conn, string $staffid): void
{
    if (!task_has_any_role($conn, $staffid, TaskRoles::CREATORS)) {
        tasks_json_err('You do not have permission to create tasks.', 403);
    }
}

function task_assert_can_review(PDO $conn, string $staffid): void
{
    if (!task_has_any_role($conn, $staffid, TaskRoles::REVIEWERS)) {
        tasks_json_err('You do not have permission to review tasks.', 403);
    }
}