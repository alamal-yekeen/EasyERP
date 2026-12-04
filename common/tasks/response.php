<?php
declare(strict_types=1);

/**
 * common/tasks/response.php
 *
 * JSON output helpers specific to the tasks module.
 * (route.php already established $conn, session, and generic helpers.)
 */

function tasks_json_ok(array $payload = [], int $code = 200): void
{
    http_response_code($code);
    echo json_encode(['ok' => true] + $payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function tasks_json_err(string $message, int $code = 400, array $extra = []): void
{
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Read JSON body (or form-encoded fallback), always returns an array. */
function tasks_read_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== '' && $raw !== false) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) return $decoded;
    }
    return $_POST ?: [];
}