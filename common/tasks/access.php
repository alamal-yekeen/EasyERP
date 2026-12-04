<?php
declare(strict_types=1);

require_once __DIR__ . '/response.php';
require_once __DIR__ . '/auth.php';

/**
 * Assert the current staff may view a task.
 * Visibility rules (Phase 1):
 *   - Assignee (active assignment)
 *   - Creator
 *   - Reviewer
 *   - Anyone with SUPERVISOR or HEAD role in the same department
 *   - ADMIN
 * Fails 403 if not allowed. Returns the task row (with assignee/reviewer fields).
 */
function task_assert_can_view(PDO $conn, int $taskId, string $staffid): array
{
    $stmt = $conn->prepare(
        "SELECT t.*, 
                (SELECT ta.AssigneeStaffid FROM task_assignments ta
                 WHERE ta.TaskId = t.Id AND ta.IsActive = 1 LIMIT 1) AS assignee
         FROM tasks t WHERE t.Id = ? LIMIT 1"
    );
    $stmt->execute([$taskId]);
    $task = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$task) tasks_json_err('Task not found.', 404);

    if ($task['CreatedBy'] === $staffid) return $task;
    if ($task['ReviewerStaffid'] === $staffid) return $task;
    if ($task['assignee'] === $staffid) return $task;

    $roles = task_staff_roles($conn, $staffid);
    if (in_array(TaskRoles::ADMIN, $roles, true)) return $task;

    if (array_intersect($roles, [TaskRoles::SUPERVISOR, TaskRoles::HEAD])) {
        // Only if same department
        try {
            $myDept = task_staff_department($conn, $staffid);
            if ($myDept === $task['DepartmentCode']) return $task;
        } catch (Throwable $e) { /* no dept → deny below */ }
    }

    tasks_json_err('You do not have access to this task.', 403);
    return $task; // unreachable, satisfies static analysis
}

/**
 * Allowed transitions from a given status.
 * Used by task_assert_transition() and by the frontend to render buttons.
 */
function task_allowed_transitions(string $fromStatus, string $actorRole): array
{
    // Employees (assignees) can move a task into these states
    $assigneeMap = [
        'OPEN'        => ['IN_PROGRESS', 'ON_HOLD'],
        'IN_PROGRESS' => ['SUBMITTED', 'ON_HOLD'],
        'ON_HOLD'     => ['IN_PROGRESS'],
        'RETURNED'    => ['IN_PROGRESS', 'SUBMITTED'],
    ];
    // Reviewers (creator, supervisor, head) can do these
    $reviewerMap = [
        'SUBMITTED'   => ['UNDER_REVIEW', 'RETURNED', 'COMPLETED'],
        'UNDER_REVIEW'=> ['COMPLETED', 'RETURNED'],
    ];
    $out = $assigneeMap[$fromStatus] ?? [];
    if (in_array($actorRole, [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN], true)) {
        $out = array_merge($out, $reviewerMap[$fromStatus] ?? []);
    }
    return array_values(array_unique($out));
}

/**
 * Assert a transition is legal for this actor on this task.
 * Fails 422 if not.
 */
function task_assert_transition(PDO $conn, array $task, string $toStatus, string $staffid, string $reason = ''): void
{
    $from = (string)$task['StatusCode'];

    // Determine actor role on THIS task
    $roles = task_staff_roles($conn, $staffid);
    $isAssignee = ($task['assignee'] === $staffid);
    $isReviewer = ($task['ReviewerStaffid'] === $staffid)
                  || array_intersect($roles, [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN]);

    if ($isAssignee && !$isReviewer) {
        $allowed = ['IN_PROGRESS', 'ON_HOLD', 'SUBMITTED'];
    } elseif ($isReviewer && !$isAssignee) {
        $allowed = ['UNDER_REVIEW', 'RETURNED', 'COMPLETED', 'CANCELLED'];
    } elseif ($isAssignee && $isReviewer) {
        // Same person holds both roles — may progress as assignee, but
        // cannot approve their own submission.
        $allowed = ['IN_PROGRESS', 'ON_HOLD', 'SUBMITTED'];
    } else {
        $allowed = [];
    }

    if (!in_array($toStatus, $allowed, true)) {
        tasks_json_err("Transition from $from to $toStatus is not allowed.", 422);
    }

    if (in_array($from, ['COMPLETED', 'CANCELLED'], true)) {
        tasks_json_err('This task is in a terminal state.', 422);
    }

    // Self-approval block
    if ($toStatus === 'COMPLETED' && $task['assignee'] === $task['ReviewerStaffid']) {
        tasks_json_err('You cannot approve your own submission.', 403);
    }

    // Return requires a reason
    if ($toStatus === 'RETURNED' && trim($reason) === '') {
        tasks_json_err('A reason is required when returning a task for correction.', 422);
    }
}