<?php
declare(strict_types=1);

/**
 * common/tasks/auth.php
 *
 * Authorization primitives for the Task Management module.
 *
 * Design:
 *   - Roles come from roletousermapping (a user may have many).
 *   - Department membership comes from staff_departments.
 *   - Exactly one row per staff (your confirmed model).
 *
 * All checks are server-side and throw a JSON error on failure.
 * Callers are expected to have already run requireLogin().
 */

require_once __DIR__ . '/response.php';

/** Role codes used across the module. Adjust here only. */
final class TaskRoles
{
    public const SUPERVISOR = 'SUPERVISOR';
    public const HEAD       = 'HEAD';
    public const EMPLOYEE   = 'EMPLOYEE';
    public const ADMIN      = 'ADMIN';

    /** Roles that can create / assign tasks. */
    public const CREATORS   = [self::SUPERVISOR, self::HEAD];

    /** Roles that can approve / return submissions (Phase 1c). */
    public const REVIEWERS  = [self::SUPERVISOR, self::HEAD];
}

/**
 * Return the set of rolecodes currently assigned to a staff member.
 * @return string[]
 */
function task_staff_roles(PDO $pdo, string $staffid): array
{
    $stmt = $pdo->prepare(
        "SELECT DISTINCT rolecode FROM roletousermapping WHERE staffid = ?"
    );
    $stmt->execute([$staffid]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

/** True if the staff holds at least one of the given roles. */
function task_has_any_role(PDO $pdo, string $staffid, array $roles): bool
{
    if (!$roles) return false;
    $held = task_staff_roles($pdo, $staffid);
    return (bool)array_intersect($held, $roles);
}

/**
 * The staff's department code. Exactly one row is expected.
 * Fails (422) if none — per project decision.
 */
function task_staff_department(PDO $pdo, string $staffid): string
{
    $stmt = $pdo->prepare(
        "SELECT DepartmentCode FROM staff_departments WHERE staffid = ? LIMIT 1"
    );
    $stmt->execute([$staffid]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || empty($row['DepartmentCode'])) {
        tasks_json_err('Your account has no department assigned. Contact an administrator.', 422);
    }
    return (string)$row['DepartmentCode'];
}

/** Abort unless the caller can create tasks. */
function task_assert_can_create(PDO $pdo, string $staffid): void
{
    if (!task_has_any_role($pdo, $staffid, TaskRoles::CREATORS)) {
        tasks_json_err('You do not have permission to create tasks.', 403);
    }
}

/** Abort unless the caller can review tasks (used in Phase 1c). */
function task_assert_can_review(PDO $pdo, string $staffid): void
{
    if (!task_has_any_role($pdo, $staffid, TaskRoles::REVIEWERS)) {
        tasks_json_err('You do not have permission to review tasks.', 403);
    }
}