<?php
declare(strict_types=1);

/**
 * common/tasks/ref.php
 *
 * Generates human-readable task references: TSK-YYYY-NNNNNN
 *
 * Concurrency:
 *   Uses a single SELECT MAX() inside the caller's transaction,
 *   relying on the UNIQUE constraint on tasks.TaskRef to catch
 *   the (rare) race and retry. Simpler than a dedicated counter
 *   table for Phase 1 scale.
 */
function task_next_ref(PDO $pdo): string
{
    $year = date('Y');
    $prefix = "TSK-$year-";

    $stmt = $pdo->prepare(
        "SELECT TaskRef FROM tasks
         WHERE TaskRef LIKE :prefix
         ORDER BY TaskRef DESC
         LIMIT 1"
    );
    $stmt->execute([':prefix' => $prefix . '%']);
    $last = $stmt->fetchColumn();

    $next = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) {
        $next = (int)$m[1] + 1;
    }
    return $prefix . str_pad((string)$next, 6, '0', STR_PAD_LEFT);
}