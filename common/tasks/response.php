<?php
declare(strict_types=1);

/**
 * common/tasks/response.php
 *
 * Unified JSON responses + a request-body reader that accepts
 * both application/json and form-encoded payloads.
 */

function tasks_json_ok(array $payload = [], int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => true] + $payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function tasks_json_err(string $message, int $code = 400, array $extra = []): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => false, 'error' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Read the request body as an associative array.
 * Supports both application/json and application/x-www-form-urlencoded.
 */
function tasks_read_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === '' || $raw === false) {
        return $_POST ?: [];
    }
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return $decoded;
    }
    // Fallback: form-encoded body when content-type isn't json
    if (!empty($_POST)) {
        return $_POST;
    }
    return [];
}

/** Convert a PDO exception into a safe 500 without leaking internals. */
function tasks_fail_pdo(PDOException $e, string $context): void
{
    error_log("[$context] " . $e->getMessage());
    tasks_json_err('Server error. Please try again.', 500);
}