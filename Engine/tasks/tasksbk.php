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
require_once 'common/tasks/access.php';
require_once 'common/tasks/auth.php';
require_once 'common/tasks/ref.php';
require_once 'common/tasks/validate.php';
require_once 'common/tasks/attachments.php';

if (empty($_SESSION['user_id']) || empty($_SESSION['staffid'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Session expired.']);
    exit;
}


$staffid = (string)$_SESSION['staffid'];
$body    = tasks_read_body();
$action  = (string)($body['action'] ?? $_GET['action'] ?? '');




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

                // ─────────────────────────────────────────────
        // DASHBOARD SUMMARY — role-aware KPI + quick lists
        // ─────────────────────────────────────────────
        case 'dashboard_summary': {
            $roles = task_staff_roles($conn, $staffid);
            $isElevated = (bool)array_intersect(
                $roles,
                [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN]
            );

            // Scope predicates
            $dept = null;
            try { $dept = task_staff_department($conn, $staffid); } catch (Throwable $e) { /* no dept */ }

            // ── My personal counts (always visible) ──
            $my = ['open'=>0,'in_progress'=>0,'returned'=>0,'submitted'=>0,'overdue'=>0,'completed_week'=>0];

            $myStmt = $conn->prepare(
                "SELECT
                    SUM(CASE WHEN t.StatusCode = 'OPEN'        THEN 1 ELSE 0 END) AS open,
                    SUM(CASE WHEN t.StatusCode = 'IN_PROGRESS' THEN 1 ELSE 0 END) AS in_progress,
                    SUM(CASE WHEN t.StatusCode = 'RETURNED'    THEN 1 ELSE 0 END) AS returned,
                    SUM(CASE WHEN t.StatusCode = 'SUBMITTED'   THEN 1 ELSE 0 END) AS submitted,
                    SUM(CASE WHEN t.DueDate < CURDATE()
                             AND t.StatusCode NOT IN ('COMPLETED','CANCELLED')
                             THEN 1 ELSE 0 END) AS overdue,
                    SUM(CASE WHEN t.StatusCode = 'COMPLETED'
                             AND t.CompletedAt >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                             THEN 1 ELSE 0 END) AS completed_week
                 FROM task_assignments ta
                 JOIN tasks t ON t.Id = ta.TaskId
                 WHERE ta.AssigneeStaffid = ? AND ta.IsActive = 1"
            );
            $myStmt->execute([$staffid]);
            $myRow = $myStmt->fetch(PDO::FETCH_ASSOC) ?: [];
            foreach ($my as $k => $_) {
                $my[$k] = (int)($myRow[$k] ?? 0);
            }

            // ── Reviewer counts (creator sees what's waiting for them) ──
            $reviewStmt = $conn->prepare(
                "SELECT COUNT(*) FROM tasks
                 WHERE ReviewerStaffid = ?
                   AND StatusCode IN ('SUBMITTED','UNDER_REVIEW')"
            );
            $reviewStmt->execute([$staffid]);
            $awaitingReview = (int)$reviewStmt->fetchColumn();

            // ── Department stats (supervisor/head only) ──
            $deptStats = null;
            if ($isElevated && $dept !== null) {
                $deptStmt = $conn->prepare(
                    "SELECT
                        COUNT(*) AS total,
                        SUM(CASE WHEN StatusCode = 'OPEN'        THEN 1 ELSE 0 END) AS open,
                        SUM(CASE WHEN StatusCode = 'IN_PROGRESS' THEN 1 ELSE 0 END) AS in_progress,
                        SUM(CASE WHEN StatusCode IN ('SUBMITTED','UNDER_REVIEW') THEN 1 ELSE 0 END) AS awaiting,
                        SUM(CASE WHEN DueDate < CURDATE()
                                 AND StatusCode NOT IN ('COMPLETED','CANCELLED')
                                 THEN 1 ELSE 0 END) AS overdue,
                        SUM(CASE WHEN StatusCode = 'COMPLETED'
                                 AND CompletedAt >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                                 THEN 1 ELSE 0 END) AS completed_week
                     FROM tasks WHERE DepartmentCode = ?"
                );
                $deptStmt->execute([$dept]);
                $deptStats = $deptStmt->fetch(PDO::FETCH_ASSOC) ?: [];
                foreach ($deptStats as $k => $v) $deptStats[$k] = (int)$v;
            }

            // ── Quick lists ──
            // My overdue (top 5)
            $overdueStmt = $conn->prepare(
                "SELECT t.Id AS task_id, t.TaskRef AS task_ref, t.Title AS title,
                        t.DueDate AS due_date, t.PriorityCode AS priority,
                        DATEDIFF(CURDATE(), t.DueDate) AS days_overdue
                 FROM task_assignments ta
                 JOIN tasks t ON t.Id = ta.TaskId
                 WHERE ta.AssigneeStaffid = ? AND ta.IsActive = 1
                   AND t.DueDate < CURDATE()
                   AND t.StatusCode NOT IN ('COMPLETED','CANCELLED')
                 ORDER BY t.DueDate ASC
                 LIMIT 5"
            );
            $overdueStmt->execute([$staffid]);
            $myOverdue = $overdueStmt->fetchAll(PDO::FETCH_ASSOC);

            // My due this week (top 5, not overdue)
            $dueWeekStmt = $conn->prepare(
                "SELECT t.Id AS task_id, t.TaskRef AS task_ref, t.Title AS title,
                        t.DueDate AS due_date, t.PriorityCode AS priority,
                        DATEDIFF(t.DueDate, CURDATE()) AS days_left
                 FROM task_assignments ta
                 JOIN tasks t ON t.Id = ta.TaskId
                 WHERE ta.AssigneeStaffid = ? AND ta.IsActive = 1
                   AND t.DueDate BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                   AND t.StatusCode NOT IN ('COMPLETED','CANCELLED')
                 ORDER BY t.DueDate ASC
                 LIMIT 5"
            );
            $dueWeekStmt->execute([$staffid]);
            $myDueThisWeek = $dueWeekStmt->fetchAll(PDO::FETCH_ASSOC);

            // Awaiting my review (top 5)
            $awaitingList = [];
            if ($awaitingReview > 0) {
                $aStmt = $conn->prepare(
                    "SELECT t.Id AS task_id, t.TaskRef AS task_ref, t.Title AS title,
                            t.SubmittedAt AS submitted_at,
                            (SELECT ta.AssigneeStaffid FROM task_assignments ta
                               WHERE ta.TaskId = t.Id AND ta.IsActive = 1 LIMIT 1) AS assignee
                     FROM tasks t
                     WHERE t.ReviewerStaffid = ?
                       AND t.StatusCode IN ('SUBMITTED','UNDER_REVIEW')
                     ORDER BY t.SubmittedAt ASC
                     LIMIT 5"
                );
                $aStmt->execute([$staffid]);
                $awaitingList = $aStmt->fetchAll(PDO::FETCH_ASSOC);
            }

            // Recent activity (my tasks + I'm reviewer on) — last 8 events
            $actStmt = $conn->prepare(
                "SELECT h.TaskId, h.ActionCode, h.FromStatus, h.ToStatus,
                        h.ActorStaffid, h.created_at, t.TaskRef, t.Title
                 FROM task_history h
                 JOIN tasks t ON t.Id = h.TaskId
                 WHERE h.ActorStaffid = ?
                    OR t.ReviewerStaffid = ?
                    OR EXISTS (SELECT 1 FROM task_assignments ta
                               WHERE ta.TaskId = t.Id AND ta.IsActive = 1
                                 AND ta.AssigneeStaffid = ?)
                 ORDER BY h.created_at DESC
                 LIMIT 8"
            );
            $actStmt->execute([$staffid, $staffid, $staffid]);
            $activity = $actStmt->fetchAll(PDO::FETCH_ASSOC);

            tasks_json_ok([
                'role' => [
                    'is_elevated' => $isElevated,
                    'roles'       => $roles,
                ],
                'department' => $dept,
                'my'         => $my,
                'awaiting_review' => $awaitingReview,
                'dept_stats'      => $deptStats,
                'lists' => [
                    'my_overdue'      => $myOverdue,
                    'my_due_this_week'=> $myDueThisWeek,
                    'awaiting_review' => $awaitingList,
                    'activity'        => $activity,
                ],
            ]);
        }

        // ─────────────────────────────────────────────
        // LIST DEPARTMENT — supervisor/head view of all dept tasks
        // ─────────────────────────────────────────────
        case 'list_department': {
            $roles = task_staff_roles($conn, $staffid);
            $isElevated = (bool)array_intersect(
                $roles,
                [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN]
            );
            if (!$isElevated) {
                tasks_json_err('You do not have permission to view department tasks.', 403);
            }
            $dept = task_staff_department($conn, $staffid);

            $status   = trim((string)($body['status']   ?? ''));
            $priority = trim((string)($body['priority'] ?? ''));
            $assignee = trim((string)($body['assignee'] ?? ''));
            $overdue  = (string)($body['overdue'] ?? '') === '1';
            $q        = trim((string)($body['q'] ?? ''));
            $page     = max(1, (int)($body['page'] ?? 1));
            $perPage  = min(100, max(1, (int)($body['per_page'] ?? 20)));
            $offset   = ($page - 1) * $perPage;

            $where  = ["t.DepartmentCode = :dept"];
            $params = [':dept' => $dept];

            if ($status !== '') {
                $where[] = "t.StatusCode = :status";
                $params[':status'] = $status;
            }
            if ($priority !== '') {
                $where[] = "t.PriorityCode = :priority";
                $params[':priority'] = $priority;
            }
            if ($assignee !== '') {
                $where[] = "EXISTS (SELECT 1 FROM task_assignments ta
                                   WHERE ta.TaskId = t.Id AND ta.IsActive = 1
                                     AND ta.AssigneeStaffid = :assignee)";
                $params[':assignee'] = $assignee;
            }
            if ($overdue) {
                $where[] = "t.DueDate < CURDATE() AND t.StatusCode NOT IN ('COMPLETED','CANCELLED')";
            }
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
                    t.CategoryCode AS category,
                    tc.CategoryName AS category_name,
                    t.DueDate AS due_date,
                    t.CreatedBy AS created_by,
                    t.SubmittedAt AS submitted_at,
                    (SELECT ta.AssigneeStaffid FROM task_assignments ta
                       WHERE ta.TaskId = t.Id AND ta.IsActive = 1 LIMIT 1) AS assignee,
                    CASE WHEN t.DueDate < CURDATE()
                         AND t.StatusCode NOT IN ('COMPLETED','CANCELLED')
                         THEN 1 ELSE 0 END AS is_overdue,
                    DATEDIFF(t.DueDate, CURDATE()) AS days_to_due
                 FROM tasks t
                 LEFT JOIN task_priorities tp ON tp.PriorityCode = t.PriorityCode
                 LEFT JOIN task_categories tc ON tc.CategoryCode = t.CategoryCode
                 $whereSql
                 ORDER BY
                    is_overdue DESC,
                    FIELD(t.StatusCode, 'SUBMITTED','UNDER_REVIEW','RETURNED','IN_PROGRESS','OPEN','ON_HOLD','COMPLETED','CANCELLED'),
                    t.DueDate ASC,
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

            // Distinct assignees in dept (for the filter dropdown)
            $assigneesStmt = $conn->prepare(
                "SELECT DISTINCT ta.AssigneeStaffid AS staffid
                 FROM task_assignments ta
                 JOIN tasks t ON t.Id = ta.TaskId
                 WHERE t.DepartmentCode = ? AND ta.IsActive = 1
                 ORDER BY ta.AssigneeStaffid"
            );
            $assigneesStmt->execute([$dept]);
            $assigneeList = $assigneesStmt->fetchAll(PDO::FETCH_COLUMN);

            tasks_json_ok([
                'data'      => $rows,
                'total'     => $total,
                'page'      => $page,
                'per_page'  => $perPage,
                'pages'     => $total === 0 ? 0 : (int)ceil($total / $perPage),
                'assignees' => $assigneeList,
            ]);
        }

                // ─────────────────────────────────────────────
        // CHANGE STATUS — start / hold / resume / cancel
        // Payload:
        //   task_id       int required
        //   to_status     'IN_PROGRESS' | 'ON_HOLD' | 'CANCELLED' | 'OPEN'  (OPEN = resume)
        //   reason        string  (required when to_status = CANCELLED or ON_HOLD)
        // ─────────────────────────────────────────────
        case 'change_status': {
            $taskId   = (int)($body['task_id'] ?? 0);
            $toStatus = strtoupper(trim((string)($body['to_status'] ?? '')));
            $reason   = trim((string)($body['reason'] ?? ''));

            if ($taskId <= 0) tasks_json_err('task_id is required.', 422);
            if (!in_array($toStatus, ['IN_PROGRESS','ON_HOLD','CANCELLED','OPEN'], true)) {
                tasks_json_err('Invalid to_status. Use IN_PROGRESS, ON_HOLD, CANCELLED or OPEN.', 422);
            }

            $task = task_assert_can_view($conn, $taskId, $staffid);

            $roles = task_staff_roles($conn, $staffid);
            $isAssignee = ($task['assignee'] === $staffid);
            $isElevated = (bool)array_intersect(
                $roles,
                [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN]
            );
            $fromStatus = (string)$task['StatusCode'];

            // Cancellation is elevated-only. Everyone else uses start/hold/resume on own tasks.
            if ($toStatus === 'CANCELLED') {
                if (!$isElevated) tasks_json_err('You cannot cancel tasks.', 403);
                if (in_array($fromStatus, ['COMPLETED','CANCELLED'], true)) {
                    tasks_json_err('Task is already in a terminal state.', 422);
                }
                if ($reason === '') tasks_json_err('A cancellation reason is required.', 422);
            } else {
                // Only the assignee can start / hold / resume their own task.
                if (!$isAssignee) {
                    tasks_json_err('Only the assignee can change this task\'s progress.', 403);
                }
                if ($toStatus === 'IN_PROGRESS' && !in_array($fromStatus, ['OPEN','ON_HOLD','RETURNED'], true)) {
                    tasks_json_err("Cannot start a task that is $fromStatus.", 422);
                }
                if ($toStatus === 'ON_HOLD' && !in_array($fromStatus, ['OPEN','IN_PROGRESS'], true)) {
                    tasks_json_err("Cannot hold a task that is $fromStatus.", 422);
                }
                if ($toStatus === 'OPEN' && $fromStatus !== 'ON_HOLD') {
                    tasks_json_err('Resume is only valid from ON_HOLD.', 422);
                }
                if ($toStatus === 'ON_HOLD' && $reason === '') {
                    tasks_json_err('A reason is required when putting a task on hold.', 422);
                }
            }

            $conn->beginTransaction();

            $historyAction = ($toStatus === 'IN_PROGRESS' && $fromStatus === 'ON_HOLD') ? 'RESUMED'
                : ($toStatus === 'IN_PROGRESS' ? 'STARTED'
                : ($toStatus === 'ON_HOLD' ? 'HELD'
                : 'CANCELLED'));

            $stampField = null;
            if ($toStatus === 'IN_PROGRESS') $stampField = 'InProgressAt';
            elseif ($toStatus === 'CANCELLED') $stampField = 'CancelledAt';

            $setParts = ['StatusCode = :s', 'ReviewedAt = ReviewedAt']; // keep reviewed_at
            $params   = [':s' => $toStatus, ':id' => $taskId];
            if ($stampField) {
                $setParts[] = "$stampField = NOW()";
            }
            if ($toStatus === 'CANCELLED') {
                $setParts[] = 'CancelledBy   = :cby';
                $setParts[] = 'CancelReason  = :cres';
                $params[':cby']  = $staffid;
                $params[':cres'] = $reason;
            }
            $conn->prepare("UPDATE tasks SET " . implode(', ', $setParts) . " WHERE Id = :id")
                 ->execute($params);

            $conn->prepare(
                "INSERT INTO task_history
                    (TaskId, ActorStaffid, ActionCode, FromStatus, ToStatus, MetaJson)
                 VALUES (?, ?, ?, ?, ?, ?)"
            )->execute([
                $taskId, $staffid, $historyAction, $fromStatus, $toStatus,
                json_encode($reason ? ['reason' => $reason] : null),
            ]);

            $conn->commit();

            tasks_json_ok(['status' => $toStatus]);
        }

        // ─────────────────────────────────────────────
        // ATTACHMENT LIST — metadata for the task detail panel
        // ─────────────────────────────────────────────
        case 'attachment_list': {
            $taskId = (int)($body['task_id'] ?? 0);
            if ($taskId <= 0) tasks_json_err('task_id is required.', 422);
            task_assert_can_view($conn, $taskId, $staffid);

            $stmt = $conn->prepare(
                "SELECT Id, UploadedBy, OriginalName, MimeType, FileSize, created_at
                 FROM task_attachments WHERE TaskId = ?
                 ORDER BY created_at ASC, Id ASC"
            );
            $stmt->execute([$taskId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            tasks_json_ok(['data' => $rows]);
        }

        // ─────────────────────────────────────────────
        // ATTACHMENT UPLOAD — multipart POST
        // File field name: "file"
        // POST field:     task_id
        // ─────────────────────────────────────────────
        case 'attachment_upload': {
            // Note: file uploads come through $_FILES, not JSON body.
            $taskId = (int)($_POST['task_id'] ?? 0);
            if ($taskId <= 0) tasks_json_err('task_id is required.', 422);
            if (empty($_FILES['file'])) tasks_json_err('No file uploaded.', 422);

            $task = task_assert_can_view($conn, $taskId, $staffid);
            $roles = task_staff_roles($conn, $staffid);
            $isAssignee = ($task['assignee'] === $staffid);
            $isElevated = (bool)array_intersect(
                $roles,
                [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN]
            );
            if (!$isAssignee && !$isElevated) {
                tasks_json_err('You do not have permission to attach files to this task.', 403);
            }

            $row = task_store_upload($_FILES['file'], $taskId, $staffid);

            $conn->beginTransaction();
            $conn->prepare(
                "INSERT INTO task_attachments
                    (TaskId, UploadedBy, OriginalName, StoredName, MimeType, FileSize, StoragePath)
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            )->execute([
                $row['TaskId'], $row['UploadedBy'], $row['OriginalName'], $row['StoredName'],
                $row['MimeType'], $row['FileSize'], $row['StoragePath'],
            ]);
            $newId = (int)$conn->lastInsertId();

            $conn->prepare(
                "INSERT INTO task_history
                    (TaskId, ActorStaffid, ActionCode, MetaJson)
                 VALUES (?, ?, 'ATTACHED', ?)"
            )->execute([
                $taskId, $staffid,
                json_encode(['attachment_id' => $newId, 'name' => $row['OriginalName']]),
            ]);

            $conn->commit();

            tasks_json_ok([
                'attachment' => [
                    'Id'           => $newId,
                    'UploadedBy'   => $staffid,
                    'OriginalName' => $row['OriginalName'],
                    'MimeType'     => $row['MimeType'],
                    'FileSize'     => $row['FileSize'],
                ]
            ]);
        }

        // ─────────────────────────────────────────────
        // ATTACHMENT DOWNLOAD — auth-checked proxy
        // GET params: id (attachment id)
        // Streams the file with proper headers.
        // ─────────────────────────────────────────────
        case 'attachment_download': {
            // Reachable via GET query string because it's a browser nav (window.open, iframe, etc.)
            $attId = (int)($_GET['id'] ?? 0);
            if ($attId <= 0) { http_response_code(422); exit('attachment id required'); }

            $stmt = $conn->prepare(
                "SELECT a.Id, a.TaskId, a.OriginalName, a.StoredName, a.MimeType,
                        a.FileSize, a.StoragePath
                 FROM task_attachments a
                 WHERE a.Id = ? LIMIT 1"
            );
            $stmt->execute([$attId]);
            $att = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$att) { http_response_code(404); exit('Attachment not found'); }

            // Authorization: caller must be able to view the parent task
            try {
                task_assert_can_view($conn, (int)$att['TaskId'], $staffid);
            } catch (Throwable $e) {
                http_response_code(403);
                exit('Access denied');
            }

            if (!is_file($att['StoragePath'])) {
                http_response_code(404); exit('File missing on disk');
            }

            // Clear JSON headers set at the top of tasksbk.php for this case
            header_remove('Content-Type');
            header('Content-Type: ' . $att['MimeType']);
            header('Content-Length: ' . filesize($att['StoragePath']));
            header('Content-Disposition: attachment; filename="' . addslashes($att['OriginalName']) . '"');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: private, max-age=0, no-store');
            readfile($att['StoragePath']);
            exit;
        }

        // ─────────────────────────────────────────────
        // ATTACHMENT DELETE
        // ─────────────────────────────────────────────
        case 'attachment_delete': {
            $attId = (int)($body['id'] ?? 0);
            if ($attId <= 0) tasks_json_err('Attachment id is required.', 422);

            $stmt = $conn->prepare(
                "SELECT a.Id, a.TaskId, a.StoragePath, a.OriginalName
                 FROM task_attachments a WHERE a.Id = ? LIMIT 1"
            );
            $stmt->execute([$attId]);
            $att = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$att) tasks_json_err('Attachment not found.', 404);

            $task = task_assert_can_view($conn, (int)$att['TaskId'], $staffid);
            $roles = task_staff_roles($conn, $staffid);
            $isUploader = ($att['StoragePath'] && $att['StoragePath'] !== '') ? false : false;
            // Simpler rule: only the uploader OR an elevated role can delete
            $ownerStmt = $conn->prepare(
                "SELECT UploadedBy FROM task_attachments WHERE Id = ?"
            );
            $ownerStmt->execute([$attId]);
            $uploader = (string)$ownerStmt->fetchColumn();
            $isElevated = (bool)array_intersect(
                $roles,
                [TaskRoles::SUPERVISOR, TaskRoles::HEAD, TaskRoles::ADMIN]
            );
            if ($uploader !== $staffid && !$isElevated) {
                tasks_json_err('You cannot delete this attachment.', 403);
            }

            $conn->beginTransaction();
            $conn->prepare("DELETE FROM task_attachments WHERE Id = ?")->execute([$attId]);
            $conn->prepare(
                "INSERT INTO task_history
                    (TaskId, ActorStaffid, ActionCode, MetaJson)
                 VALUES (?, ?, 'ATTACHMENT_REMOVED', ?)"
            )->execute([
                (int)$att['TaskId'], $staffid,
                json_encode(['attachment_id' => $attId, 'name' => $att['OriginalName']]),
            ]);
            $conn->commit();

            @unlink($att['StoragePath']);

            tasks_json_ok(['deleted' => $attId]);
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