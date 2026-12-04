<?php
declare(strict_types=1);

/**
 * Generates TSK-YYYY-NNNNNN. Concurrency is handled by the
 * UNIQUE constraint on tasks.TaskRef; the caller catches the 23000
 * and asks the user to retry.
 */
function task_next_ref(PDO $conn): string
{
    $year   = date('Y');
    $prefix = "TSK-$year-";
    $stmt   = $conn->prepare(
        "SELECT TaskRef FROM tasks WHERE TaskRef LIKE :p ORDER BY TaskRef DESC LIMIT 1"
    );
    $stmt->execute([':p' => $prefix . '%']);
    $last = $stmt->fetchColumn();

    $next = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) {
        $next = (int)$m[1] + 1;
    }
    return $prefix . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
}