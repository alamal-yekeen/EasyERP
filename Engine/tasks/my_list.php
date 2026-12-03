<?php
declare(strict_types=1);

/**
 * Engine/tasks/list_my.php
 *
 * GET params (all optional):
 *   status   = OPEN|IN_PROGRESS|RETURNED|SUBMITTED|...
 *   priority = LOW|NORMAL|HIGH|CRITICAL
 *   overdue  = 1  (only overdue)
 *   q        = search term in title
 *   page     = 1..N  (default 1)
 *   per_page = 1..100 (default 20)
 */

require_once __DIR__ . '/../../common/connectserver.php';
require_once __DIR__ . '/../../common/auth.php';
require_once __DIR__ . '/../../common/tasks/response.php';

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
    $status    = trim((string)($_GET['status']    ?? ''));
    $priority  = trim((string)($_GET['priority']  ?? ''));
    $overdue   = (string)($_GET['overdue'] ?? '') === '1';
    $q         = trim((string)($_GET['q'] ?? ''));
    $page      = max(1, (int)($_GET['page'] ?? 1));
    $perPage   = min(100, max(1, (int)($_GET['per_page'] ?? 20)));
    $offset    = ($page - 1) * $perPage;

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

    // Count total
    $countSql = "
        SELECT COUNT(*)
        FROM task_assignments ta
        JOIN tasks t ON t.Id = ta.TaskId
        $whereSql
    ";
    $countStmt = $pdo->prepare($countSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    // Fetch page
    $dataSql = "
        SELECT
            t.Id               AS task_id,
            t.TaskRef          AS task_ref,
            t.Title            AS title,
            t.StatusCode       AS status,
            t.PriorityCode     AS priority,
            tp.PriorityName    AS priority_name,
            tp.Colour          AS priority_colour,
            t.CategoryCode     AS category,
            tc.CategoryName    AS category_name,
            t.DueDate          AS due_date,
            t.StartDate        AS start_date,
            t.OpenedAt         AS opened_at,
            t.CreatedBy        AS created_by,
            CASE
                WHEN t.DueDate < CURDATE()
                 AND t.StatusCode NOT IN ('COMPLETED','CANCELLED')
                THEN 1 ELSE 0
            END AS is_overdue,
            DATEDIFF(t.DueDate, CURDATE()) AS days_to_due
        FROM task_assignments ta
        JOIN tasks t            ON t.Id = ta.TaskId
        LEFT JOIN task_priorities tp ON tp.PriorityCode = t.PriorityCode
        LEFT JOIN task_categories tc ON tc.CategoryCode = t.CategoryCode
        $whereSql
        ORDER BY
            is_overdue DESC,
            t.DueDate ASC,
            FIELD(t.PriorityCode, 'CRITICAL','HIGH','NORMAL','LOW'),
            t.Id DESC
        LIMIT :limit OFFSET :offset
    ";
    $dataStmt = $pdo->prepare($dataSql);
    foreach ($params as $k => $v) {
        $dataStmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $dataStmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $dataStmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $dataStmt->execute();
    $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

    tasks_json_ok([
        'data'     => $rows,
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'pages'    => $total === 0 ? 0 : (int)ceil($total / $perPage),
    ]);
} catch (PDOException $e) {
    tasks_fail_pdo($e, 'tasks/list_my');
}