<?php
// engine/tasks/tasksbk.php
// Backend dispatcher for the Task Management module.
//
// Context (provided by routes.php):
//   $conn    — PDO connection
//   $_SESSION['user_id'], $_SESSION['staffid'] — authenticated user
//   require_once common/functions.php has been loaded (insertRecordNoLog etc.)
//
// Helpers below are loaded here because they are task-specific.
declare(strict_types=1);

// header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once 'common/tasks/response.php';
require_once 'common/tasks/auth.php';
require_once 'common/tasks/ref.php';
require_once 'common/tasks/validate.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['staffid'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Session expired.']);
    exit;
}


$staffid = (string)$_SESSION['staffid'];
$body    = tasks_read_body();
$action  = (string)($body['action'] ?? '');




try {
    
    switch ($action) {

        // ─────────────────────────────────────────────
        // META — feeds the create form and filter dropdowns
        // ─────────────────────────────────────────────
        case 'meta': {
            $dept = task_staff_department($conn, $staffid);

            $categories = $conn->query(
                "SELECT CategoryCode AS code, CategoryName AS name, Icon AS icon
                 FROM task_categories WHERE Status = 1 ORDER BY CategoryName"
            )->fetchAll(PDO::FETCH_ASSOC);

            $priorities = $conn->query(
                "SELECT PriorityCode AS code, PriorityName AS name, Colour AS colour, SortOrder AS sort
                 FROM task_priorities WHERE Status = 1 ORDER BY SortOrder"
            )->fetchAll(PDO::FETCH_ASSOC);

            $deptStmt = $conn->prepare(
                "SELECT DepartmentCode AS code, DepartmentName AS name
                 FROM departments WHERE DepartmentCode = ? LIMIT 1"
            );
            $deptStmt->execute([$dept]);
            $department = $deptStmt->fetch(PDO::FETCH_ASSOC)
                ?: ['code' => $dept, 'name' => $dept];

            // Assignable staff in the creator's department.
            // Try to enrich with full_name if users table has it; fall back to staffid.
            try {
                $assignStmt = $conn->prepare(
                    "SELECT sd.staffid AS staffid,
                            COALESCE(u.full_name, sd.staffid) AS full_name
                     FROM staff_departments sd
                     LEFT JOIN users u ON u.staffid = sd.staffid
                     WHERE sd.DepartmentCode = ?
                     ORDER BY u.full_name, sd.staffid"
                );
                $assignStmt->execute([$dept]);
                $assignees = $assignStmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                // users table might not have full_name or might have a different shape
                $assignStmt = $conn->prepare(
                    "SELECT staffid, staffid AS full_name
                     FROM staff_departments WHERE DepartmentCode = ?
                     ORDER BY staffid"
                );
                $assignStmt->execute([$dept]);
                $assignees = $assignStmt->fetchAll(PDO::FETCH_ASSOC);
            }

            tasks_json_ok([
                'department' => $department,
                'categories' => $categories,
                'priorities' => $priorities,
                'assignees'  => $assignees,
                'can_create' => task_has_any_role($conn, $staffid, TaskRoles::CREATORS),
            ]);
        }

        // ─────────────────────────────────────────────
        // CREATE — supervisor/head creates & assigns a task
        // ─────────────────────────────────────────────
        case 'create': {
            task_assert_can_create($conn, $staffid);
            $creatorDept = task_staff_department($conn, $staffid);

            $title        = task_v_string($body, 'title', 1, 255, 'Title');
            $description  = task_v_string($body, 'description', 1, 10000, 'Description');
            $categoryCode = task_v_category($conn, (string)($body['category_code'] ?? ''));
            $priorityCode = task_v_priority($conn, (string)($body['priority_code'] ?? ''));
            $assigneeIn   = trim((string)($body['assignee'] ?? ''));
            if ($assigneeIn === '') tasks_json_err('Assignee is required.', 422);

            $startDate = task_v_date($body, 'start_date', false, 'Start date');
            $dueDate   = task_v_date($body, 'due_date',   true,  'Due date');
            if ($dueDate !== null && $dueDate < date('Y-m-d')) {
                tasks_json_err('Due date must be today or in the future.', 422);
            }
            if ($startDate !== null && $dueDate !== null && $startDate > $dueDate) {
                tasks_json_err('Start date cannot be after the due date.', 422);
            }

            $assignee = task_v_assignee($conn, $assigneeIn, $creatorDept);

            $conn->beginTransaction();

            $taskRef = task_next_ref($conn);

            $ins = $conn->prepare(
                "INSERT INTO tasks
                    (TaskRef, Title, Description, CategoryCode, PriorityCode,
                     DepartmentCode, CreatedBy, ReviewerStaffid,
                     StartDate, DueDate, StatusCode, OpenedAt)
                 VALUES
                    (:ref, :title, :descr, :cat, :prio,
                     :dept, :creator, :reviewer,
                     :start, :due, 'OPEN', NOW())"
            );
            $ins->execute([
                ':ref'      => $taskRef,
                ':title'    => $title,
                ':descr'    => $description,
                ':cat'      => $categoryCode,
                ':prio'     => $priorityCode,
                ':dept'     => $creatorDept,
                ':creator'  => $staffid,
                ':reviewer' => $staffid,   // Phase 1 default: creator reviews
                ':start'    => $startDate,
                ':due'      => $dueDate,
            ]);
            $taskId = (int)$conn->lastInsertId();

            $conn->prepare(
                "INSERT INTO task_assignments
                    (TaskId, AssigneeStaffid, AssignedBy, IsActive)
                 VALUES (?, ?, ?, 1)"
            )->execute([$taskId, $assignee, $staffid]);

            // History: CREATED + ASSIGNED (two rows so the timeline reads naturally)
            $conn->prepare(
                "INSERT INTO task_history
                    (TaskId, ActorStaffid, ActionCode, FromStatus, ToStatus, MetaJson)
                 VALUES (?, ?, 'CREATED', NULL, 'OPEN', ?)"
            )->execute([
                $taskId, $staffid,
                json_encode(['title' => $title, 'assignee' => $assignee, 'dept' => $creatorDept]),
            ]);

            $conn->prepare(
                "INSERT INTO task_history
                    (TaskId, ActorStaffid, ActionCode, FromStatus, ToStatus, MetaJson)
                 VALUES (?, ?, 'ASSIGNED', NULL, NULL, ?)"
            )->execute([$taskId, $staffid, json_encode(['assignee' => $assignee])]);

            $conn->commit();

            tasks_json_ok(['task_id' => $taskId, 'task_ref' => $taskRef]);
        }

        // ─────────────────────────────────────────────
        // LIST MY — paginated, filtered list of my assigned tasks
        // ─────────────────────────────────────────────
        case 'list_my': {
            
            $status   = trim((string)($body['status']   ?? ''));
            $priority = trim((string)($body['priority'] ?? ''));
            $overdue  = (string)($body['overdue'] ?? '') === '1';
            $q        = trim((string)($body['q'] ?? ''));
            $page     = max(1, (int)($body['page'] ?? 1));
            $perPage  = min(100, max(1, (int)($body['per_page'] ?? 20)));
            $offset   = ($page - 1) * $perPage;

            $where  = ["ta.AssigneeStaffid = :staffid", "ta.IsActive = 1"];
            $params = [':staffid' => $staffid];

            if ($status !== '') {
                $where[] = "t.StatusCode = :status";
                $params[':status'] = $status;
            }
            if ($priority !== '') {
                $where[] = "t.PriorityCode = :priority";
                $params[':priority'] = $priority;
            }
            if ($overdue) {
                $where[] = "t.DueDate < CURDATE() AND t.StatusCode NOT IN ('COMPLETED','CANCELLED')";
            }
            if ($q !== '') {
                $where[] = "t.Title LIKE :q";
                $params[':q'] = '%' . $q . '%';
            }
            $whereSql = 'WHERE ' . implode(' AND ', $where);

            $countStmt = $conn->prepare(
                "SELECT COUNT(*)
                 FROM task_assignments ta
                 JOIN tasks t ON t.Id = ta.TaskId
                 $whereSql"
            );
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $dataStmt = $conn->prepare(
                "SELECT
                    t.Id AS task_id,
                    t.TaskRef AS task_ref,
                    t.Title AS title,
                    t.StatusCode AS status,
                    t.PriorityCode AS priority,
                    tp.PriorityName AS priority_name,
                    t.CategoryCode AS category,
                    tc.CategoryName AS category_name,
                    t.DueDate AS due_date,
                    t.StartDate AS start_date,
                    t.CreatedBy AS created_by,
                    CASE WHEN t.DueDate < CURDATE()
                         AND t.StatusCode NOT IN ('COMPLETED','CANCELLED')
                         THEN 1 ELSE 0 END AS is_overdue,
                    DATEDIFF(t.DueDate, CURDATE()) AS days_to_due
                 FROM task_assignments ta
                 JOIN tasks t ON t.Id = ta.TaskId
                 LEFT JOIN task_priorities tp ON tp.PriorityCode = t.PriorityCode
                 LEFT JOIN task_categories tc ON tc.CategoryCode = t.CategoryCode
                 $whereSql
                 ORDER BY
                    is_overdue DESC,
                    t.DueDate ASC,
                    FIELD(t.PriorityCode, 'CRITICAL','HIGH','NORMAL','LOW'),
                    t.Id DESC
                 LIMIT :lim OFFSET :off"
            );
            foreach ($params as $k => $v) {
                $dataStmt->bindValue($k, $v, PDO::PARAM_STR);
            }
            $dataStmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
            $dataStmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $dataStmt->execute();
            $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

            tasks_json_ok([
                'data'     => $rows,
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => $total === 0 ? 0 : (int)ceil($total / $perPage),
            ]);
        }

                // ─────────────────────────────────────────────
        // DETAIL — full task including history + comments + current assignment
        // ─────────────────────────────────────────────
        case 'detail': {
            $taskId = (int)($body['task_id'] ?? 0);
            if ($taskId <= 0) tasks_json_err('task_id is required.', 422);

            $task = task_assert_can_view($conn, $taskId, $staffid);

            // Enrich with category/priority/dept names
            $enrich = $conn->prepare(
                "SELECT
                    t.*,
                    tp.PriorityName  AS priority_name,
                    tp.Colour        AS priority_colour,
                    tc.CategoryName  AS category_name,
                    tc.Icon          AS category_icon,
                    d.DepartmentName AS department_name,
                    (SELECT ta.AssigneeStaffid FROM task_assignments ta
                       WHERE ta.TaskId = t.Id AND ta.IsActive = 1 LIMIT 1) AS assignee,
                    (SELECT ta.AssignedAt FROM task_assignments ta
                       WHERE ta.TaskId = t.Id AND ta.IsActive = 1 LIMIT 1) AS assigned_at
                 FROM tasks t
                 LEFT JOIN task_priorities tp ON tp.PriorityCode = t.PriorityCode
                 LEFT JOIN task_categories tc ON tc.CategoryCode = t.CategoryCode
                 LEFT JOIN departments     d  ON d.DepartmentCode = t.DepartmentCode
                 WHERE t.Id = ? LIMIT 1"
            );
            $enrich->execute([$taskId]);
            $full = $enrich->fetch(PDO::FETCH_ASSOC);

            // Current reviewer display (creator by default; could be reassigned later)
            $full['reviewer'] = $full['ReviewerStaffid'];

            // Role-derived flags for the UI
            $roles = task_staff_roles($conn, $staffid);
            $isAssignee = ($full['assignee'] === $staffid);
            $isReviewer = ($full['ReviewerStaffid'] === $staffid)
                          || array_intersect($roles, [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN]);

            $full['permissions'] = [
                'is_assignee' => $isAssignee,
                'is_reviewer' => $isReviewer,
                'can_comment' => $isAssignee || $isReviewer || in_array(TaskRoles::ADMIN, $roles, true),
                'can_submit'  => $isAssignee && in_array($full['StatusCode'], ['IN_PROGRESS','RETURNED'], true),
                'can_approve' => $isReviewer && !$isAssignee
                                 && in_array($full['StatusCode'], ['SUBMITTED','UNDER_REVIEW'], true),
                'can_return'  => $isReviewer && in_array($full['StatusCode'], ['SUBMITTED','UNDER_REVIEW'], true),
                'can_start'   => $isAssignee && $full['StatusCode'] === 'OPEN',
                'can_hold'    => $isAssignee && in_array($full['StatusCode'], ['OPEN','IN_PROGRESS'], true),
            ];

            // History
            $histStmt = $conn->prepare(
                "SELECT h.Id, h.ActorStaffid, h.ActionCode, h.FromStatus, h.ToStatus,
                        h.MetaJson, h.created_at
                 FROM task_history h
                 WHERE h.TaskId = ?
                 ORDER BY h.created_at ASC, h.Id ASC"
            );
            $histStmt->execute([$taskId]);
            $history = $histStmt->fetchAll(PDO::FETCH_ASSOC);

            // Comments
            $commentStmt = $conn->prepare(
                "SELECT Id, ParentId, Staffid, Body, created_at
                 FROM task_comments WHERE TaskId = ?
                 ORDER BY created_at ASC, Id ASC"
            );
            $commentStmt->execute([$taskId]);
            $comments = $commentStmt->fetchAll(PDO::FETCH_ASSOC);

            // Review records (submission versions)
            $reviewStmt = $conn->prepare(
                "SELECT Id, SubmissionVersion, SubmittedBy, SubmittedAt, SubmissionNotes,
                        DecisionCode, ReviewedBy, ReviewedAt, ReviewComment
                 FROM task_reviews WHERE TaskId = ?
                 ORDER BY SubmissionVersion ASC, Id ASC"
            );
            $reviewStmt->execute([$taskId]);
            $reviews = $reviewStmt->fetchAll(PDO::FETCH_ASSOC);

            tasks_json_ok([
                'task'     => $full,
                'history'  => $history,
                'comments' => $comments,
                'reviews'  => $reviews,
            ]);
        }

        // ─────────────────────────────────────────────
        // COMMENT LIST — lightweight, for polling if needed
        // ─────────────────────────────────────────────
        case 'comment_list': {
            $taskId = (int)($body['task_id'] ?? 0);
            if ($taskId <= 0) tasks_json_err('task_id is required.', 422);
            task_assert_can_view($conn, $taskId, $staffid);

            $stmt = $conn->prepare(
                "SELECT Id, ParentId, Staffid, Body, created_at
                 FROM task_comments WHERE TaskId = ?
                 ORDER BY created_at ASC, Id ASC"
            );
            $stmt->execute([$taskId]);
            tasks_json_ok(['data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }

        // ─────────────────────────────────────────────
        // COMMENT ADD
        // ─────────────────────────────────────────────
        case 'comment_add': {
            $taskId = (int)($body['task_id'] ?? 0);
            $bodyTxt = trim((string)($body['body'] ?? ''));
            $parentId = isset($body['parent_id']) ? (int)$body['parent_id'] : null;

            if ($taskId <= 0) tasks_json_err('task_id is required.', 422);
            if ($bodyTxt === '') tasks_json_err('Comment cannot be empty.', 422);
            if (mb_strlen($bodyTxt) > 5000) tasks_json_err('Comment too long (5000 chars max).', 422);

            $task = task_assert_can_view($conn, $taskId, $staffid);

            // Confirm parent (if given) belongs to the same task
            if ($parentId !== null && $parentId > 0) {
                $chk = $conn->prepare(
                    "SELECT Id FROM task_comments WHERE Id = ? AND TaskId = ? LIMIT 1"
                );
                $chk->execute([$parentId, $taskId]);
                if (!$chk->fetchColumn()) tasks_json_err('Parent comment not found on this task.', 422);
            }

            $conn->beginTransaction();
            $conn->prepare(
                "INSERT INTO task_comments (TaskId, ParentId, Staffid, Body)
                 VALUES (?, ?, ?, ?)"
            )->execute([$taskId, $parentId ?: null, $staffid, $bodyTxt]);
            $commentId = (int)$conn->lastInsertId();

            $conn->prepare(
                "INSERT INTO task_history
                    (TaskId, ActorStaffid, ActionCode, MetaJson)
                 VALUES (?, ?, 'COMMENTED', ?)"
            )->execute([$taskId, $staffid, json_encode(['comment_id' => $commentId])]);

            $conn->commit();

            $row = $conn->prepare(
                "SELECT Id, ParentId, Staffid, Body, created_at
                 FROM task_comments WHERE Id = ?"
            );
            $row->execute([$commentId]);

            tasks_json_ok(['comment' => $row->fetch(PDO::FETCH_ASSOC)]);
        }

        // ─────────────────────────────────────────────
        // SUBMIT FOR VERIFICATION
        // Assignee moves IN_PROGRESS or RETURNED → SUBMITTED
        // Creates a new task_reviews row (SubmissionVersion = count + 1)
        // ─────────────────────────────────────────────
        case 'submit_for_verification': {
            $taskId  = (int)($body['task_id'] ?? 0);
            $notes   = trim((string)($body['notes'] ?? ''));
            if ($taskId <= 0) tasks_json_err('task_id is required.', 422);
            if (mb_strlen($notes) > 5000) tasks_json_err('Submission notes too long.', 422);

            $task = task_assert_can_view($conn, $taskId, $staffid);
            task_assert_transition($conn, $task, 'SUBMITTED', $staffid);

            $conn->beginTransaction();

            // Determine next version
            $ver = (int)$conn->query(
                "SELECT COALESCE(MAX(SubmissionVersion),0) FROM task_reviews WHERE TaskId = " . (int)$taskId
            )->fetchColumn() + 1;

            // Create review row (SubmittedAt=NOW, no decision yet)
            $conn->prepare(
                "INSERT INTO task_reviews
                    (TaskId, SubmissionVersion, SubmittedBy, SubmittedAt, SubmissionNotes,
                     DecisionCode, ReviewedBy, ReviewedAt, ReviewComment)
                 VALUES (?, ?, ?, NOW(), ?, '', NULL, NULL, NULL)"
            )->execute([$taskId, $ver, $staffid, $notes ?: null]);

            // Update task status + timestamp
            $conn->prepare(
                "UPDATE tasks SET StatusCode = 'SUBMITTED', SubmittedAt = NOW(),
                                  ReviewedAt = NULL WHERE Id = ?"
            )->execute([$taskId]);

            // History
            $conn->prepare(
                "INSERT INTO task_history
                    (TaskId, ActorStaffid, ActionCode, FromStatus, ToStatus, MetaJson)
                 VALUES (?, ?, 'SUBMITTED', ?, 'SUBMITTED', ?)"
            )->execute([
                $taskId, $staffid,
                $task['StatusCode'],
                json_encode(['version' => $ver, 'notes' => $notes ?: null]),
            ]);

            $conn->commit();

            tasks_json_ok(['status' => 'SUBMITTED', 'version' => $ver]);
        }

                // ─────────────────────────────────────────────
        // REVIEW QUEUE — submissions awaiting my review
        // Scoped: I am the reviewer OR (SUPERVISOR/HEAD in the same dept)
        // ─────────────────────────────────────────────
        case 'review_queue': {
            // Who am I authorized to review?
            $roles = task_staff_roles($conn, $staffid);
            $isElevated = (bool)array_intersect(
                $roles,
                [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN]
            );
            if (!$isElevated) {
                tasks_json_err('You do not have permission to view the review queue.', 403);
            }
            $myDept = task_staff_department($conn, $staffid);

            $page     = max(1, (int)($body['page'] ?? 1));
            $perPage  = min(100, max(1, (int)($body['per_page'] ?? 20)));
            $offset   = ($page - 1) * $perPage;
            $q        = trim((string)($body['q'] ?? ''));

            $where = [
                "t.StatusCode IN ('SUBMITTED','UNDER_REVIEW')",
                // Reviewer is me, OR I'm elevated in the same department
                "(t.ReviewerStaffid = :me OR t.DepartmentCode = :dept)"
            ];
            $params = [':me' => $staffid, ':dept' => $myDept];

            if ($q !== '') {
                $where[] = "(t.Title LIKE :q OR t.TaskRef LIKE :q)";
                $params[':q'] = '%' . $q . '%';
            }
            $whereSql = 'WHERE ' . implode(' AND ', $where);

            $countStmt = $conn->prepare(
                "SELECT COUNT(*) FROM tasks t $whereSql"
            );
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $dataStmt = $conn->prepare(
                "SELECT
                    t.Id AS task_id,
                    t.TaskRef AS task_ref,
                    t.Title AS title,
                    t.StatusCode AS status,
                    t.PriorityCode AS priority,
                    tp.PriorityName AS priority_name,
                    t.DueDate AS due_date,
                    t.SubmittedAt AS submitted_at,
                    t.CreatedBy AS created_by,
                    t.ReviewerStaffid AS reviewer,
                    d.DepartmentName AS department_name,
                    (SELECT ta.AssigneeStaffid FROM task_assignments ta
                       WHERE ta.TaskId = t.Id AND ta.IsActive = 1 LIMIT 1) AS assignee,
                    CASE WHEN t.DueDate < CURDATE() THEN 1 ELSE 0 END AS is_overdue
                 FROM tasks t
                 LEFT JOIN task_priorities tp ON tp.PriorityCode = t.PriorityCode
                 LEFT JOIN departments     d  ON d.DepartmentCode = t.DepartmentCode
                 $whereSql
                 ORDER BY t.SubmittedAt ASC, t.Id ASC
                 LIMIT :lim OFFSET :off"
            );
            foreach ($params as $k => $v) {
                $dataStmt->bindValue($k, $v, PDO::PARAM_STR);
            }
            $dataStmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
            $dataStmt->bindValue(':off', $offset, PDO::PARAM_INT);
            $dataStmt->execute();
            $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

            tasks_json_ok([
                'data'     => $rows,
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => $total === 0 ? 0 : (int)ceil($total / $perPage),
            ]);
        }

        // ─────────────────────────────────────────────
        // REVIEW DECISION — approve OR return in one action
        // Payload:
        //   task_id  int   required
        //   decision 'APPROVED' | 'RETURNED'
        //   comment  string  (required for RETURNED, optional for APPROVED)
        // ─────────────────────────────────────────────
        case 'review_decision': {
            $taskId   = (int)($body['task_id'] ?? 0);
            $decision = strtoupper(trim((string)($body['decision'] ?? '')));
            $comment  = trim((string)($body['comment'] ?? ''));

            if ($taskId <= 0) tasks_json_err('task_id is required.', 422);
            if (!in_array($decision, ['APPROVED', 'RETURNED'], true)) {
                tasks_json_err('Invalid decision. Must be APPROVED or RETURNED.', 422);
            }
            if ($decision === 'RETURNED' && $comment === '') {
                tasks_json_err('A reason is required when returning a task.', 422);
            }
            if (mb_strlen($comment) > 5000) tasks_json_err('Comment too long.', 422);

            $task = task_assert_can_view($conn, $taskId, $staffid);

            $toStatus = $decision === 'APPROVED' ? 'COMPLETED' : 'RETURNED';
            task_assert_transition($conn, $task, $toStatus, $staffid, $comment);

            $conn->beginTransaction();

            // Update the most recent pending review row
            $pending = $conn->prepare(
                "SELECT Id FROM task_reviews
                 WHERE TaskId = ?
                   AND (DecisionCode IS NULL OR DecisionCode = '')
                 ORDER BY SubmissionVersion DESC LIMIT 1"
            );
            $pending->execute([$taskId]);
            $reviewRowId = $pending->fetchColumn();

            if ($reviewRowId) {
                $conn->prepare(
                    "UPDATE task_reviews
                     SET DecisionCode = ?, ReviewedBy = ?, ReviewedAt = NOW(), ReviewComment = ?
                     WHERE Id = ?"
                )->execute([$decision, $staffid, $comment ?: null, $reviewRowId]);
            } else {
                // Edge: task was moved to SUBMITTED without a review row (shouldn't happen)
                // — create a synthetic row so the record stays consistent.
                $ver = (int)$conn->query(
                    "SELECT COALESCE(MAX(SubmissionVersion),0) FROM task_reviews WHERE TaskId = " . (int)$taskId
                )->fetchColumn() + 1;
                $conn->prepare(
                    "INSERT INTO task_reviews
                        (TaskId, SubmissionVersion, SubmittedBy, SubmittedAt,
                         DecisionCode, ReviewedBy, ReviewedAt, ReviewComment)
                     VALUES (?, ?, ?, NOW(), ?, ?, NOW(), ?)"
                )->execute([
                    $taskId, $ver, $task['assignee'] ?? $task['CreatedBy'],
                    $decision, $staffid, $comment ?: null,
                ]);
            }

            // Update the task
            if ($decision === 'APPROVED') {
                $conn->prepare(
                    "UPDATE tasks SET StatusCode = 'COMPLETED', CompletedAt = NOW(),
                                      ReviewedAt = NOW() WHERE Id = ?"
                )->execute([$taskId]);
            } else {
                $conn->prepare(
                    "UPDATE tasks SET StatusCode = 'RETURNED',
                                      ReviewedAt = NOW() WHERE Id = ?"
                )->execute([$taskId]);
            }

            // History
            $conn->prepare(
                "INSERT INTO task_history
                    (TaskId, ActorStaffid, ActionCode, FromStatus, ToStatus, MetaJson)
                 VALUES (?, ?, ?, ?, ?, ?)"
            )->execute([
                $taskId, $staffid,
                $decision === 'APPROVED' ? 'APPROVED' : 'RETURNED',
                $task['StatusCode'],
                $toStatus,
                json_encode([
                    'decision' => $decision,
                    'comment'  => $comment ?: null,
                ]),
            ]);

            $conn->commit();

            tasks_json_ok([
                'status'   => $toStatus,
                'decision' => $decision,
            ]);
        }

        default:
            throw new Exception('Invalid action specified.');
    }
} catch (PDOException $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    // TaskRef collision → ask user to retry
    if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'TaskRef')) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'Reference collision, please retry.']);
        exit;
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error. Please try again.']);
    error_log('[tasksbk] ' . $e->getMessage());
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}