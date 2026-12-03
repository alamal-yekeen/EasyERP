<?php
declare(strict_types=1);

/**
 * Engine/tasks/create.php
 *
 * POST body (JSON or form):
 *   title          string   required 1..255
 *   description    string   required 1..10000
 *   category_code  string   required (must exist & active)
 *   priority_code  string   required (must exist & active)
 *   assignee       string   required (staffid, must be in my department)
 *   start_date     Y-m-d    optional
 *   due_date       Y-m-d    required, >= today (calendar days, Phase 1)
 *
 * On success: { ok:true, task_id, task_ref }
 */

require_once __DIR__ . '/../../common/connectserver.php';
require_once __DIR__ . '/../../common/auth.php';
require_once __DIR__ . '/../../common/tasks/response.php';
require_once __DIR__ . '/../../common/tasks/auth.php';
require_once __DIR__ . '/../../common/tasks/validate.php';
require_once __DIR__ . '/../../common/tasks/ref.php';

$cfg = require __DIR__ . '/../../common/config.php';
secureSessionStart($cfg);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    tasks_json_err('Method not allowed', 405);
}

$staffid = (string)($_SESSION['staffid'] ?? '');
if ($staffid === '') {
    tasks_json_err('Not authenticated', 401);
}

try {
    // 1. Authorization
    task_assert_can_create($pdo, $staffid);
    $creatorDept = task_staff_department($pdo, $staffid);

    // 2. Parse + validate payload
    $body          = tasks_read_body();
    $title         = task_v_string($body, 'title', 1, 255, 'Title');
    $description   = task_v_string($body, 'description', 1, 10000, 'Description');
    $categoryCode  = task_v_category($pdo, (string)($body['category_code'] ?? ''));
    $priorityCode  = task_v_priority($pdo, (string)($body['priority_code'] ?? ''));
    $assigneeIn    = (string)($body['assignee'] ?? '');
    if ($assigneeIn === '') {
        tasks_json_err('Assignee is required.', 422);
    }

    $startDate = task_v_date($body, 'start_date', false, 'Start date');
    $dueDate   = task_v_date($body, 'due_date', true, 'Due date');
    if ($dueDate !== null && $dueDate < date('Y-m-d')) {
        tasks_json_err('Due date must be today or in the future.', 422);
    }
    if ($startDate !== null && $dueDate !== null && $startDate > $dueDate) {
        tasks_json_err('Start date cannot be after the due date.', 422);
    }

    // 3. Department scope on assignee
    [$assigneeStaffid, ] = task_v_assignee($pdo, $assigneeIn, $creatorDept);

    // 4. Write everything in one transaction
    $pdo->beginTransaction();

    $taskRef = task_next_ref($pdo);

    $ins = $pdo->prepare(
        "INSERT INTO tasks
            (TaskRef, Title, Description, CategoryCode, PriorityCode,
             DepartmentCode, CreatedBy, ReviewerStaffid,
             StartDate, DueDate, StatusCode, OpenedAt)
         VALUES
            (:ref, :title, :desc, :cat, :prio,
             :dept, :creator, :reviewer,
             :start, :due, 'OPEN', NOW())"
    );
    $ins->execute([
        ':ref'      => $taskRef,
        ':title'    => $title,
        ':desc'     => $description,
        ':cat'      => $categoryCode,
        ':prio'     => $priorityCode,
        ':dept'     => $creatorDept,
        ':creator'  => $staffid,
        ':reviewer' => $staffid,          // Phase 1 default: creator reviews
        ':start'    => $startDate,
        ':due'      => $dueDate,
    ]);

    $taskId = (int)$pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO task_assignments
            (TaskId, AssigneeStaffid, AssignedBy, IsActive)
         VALUES (?, ?, ?, 1)"
    )->execute([$taskId, $assigneeStaffid, $staffid]);

    // Initial history: CREATED
    $pdo->prepare(
        "INSERT INTO task_history
            (TaskId, ActorStaffid, ActionCode, FromStatus, ToStatus, MetaJson)
         VALUES (?, ?, 'CREATED', NULL, 'OPEN', ?)"
    )->execute([
        $taskId, $staffid,
        json_encode([
            'title'    => $title,
            'assignee' => $assigneeStaffid,
            'dept'     => $creatorDept,
        ]),
    ]);

    // Second history row: ASSIGNED (so the timeline reads naturally)
    $pdo->prepare(
        "INSERT INTO task_history
            (TaskId, ActorStaffid, ActionCode, FromStatus, ToStatus, MetaJson)
         VALUES (?, ?, 'ASSIGNED', NULL, NULL, ?)"
    )->execute([
        $taskId, $staffid,
        json_encode(['assignee' => $assigneeStaffid]),
    ]);

    $pdo->commit();

    tasks_json_ok([
        'task_id'  => $taskId,
        'task_ref' => $taskRef,
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Concurrent TaskRef collision → one retry
    if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'TaskRef')) {
        tasks_json_err('Reference collision, please retry.', 409);
    }
    tasks_fail_pdo($e, 'tasks/create');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('[tasks/create] ' . $e->getMessage());
    tasks_json_err('Server error. Please try again.', 500);
}