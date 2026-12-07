<?php
declare(strict_types=1);

// require_once __DIR__ . 'response.php';

/**
 * Storage root for task attachments.
 * Kept outside the web root so nothing is directly reachable by URL —
 * every download goes through attachment_download() which enforces ACL.
 */
function task_storage_root(): string
{
    // __DIR__ = /common/tasks
    // dirname(__DIR__) = /common
    // dirname(dirname(__DIR__)) = web root
    $root = dirname(__DIR__, 2) . '/storage/tasks';
    if (!is_dir($root)) {
        if (!mkdir($root, 0755, true) && !is_dir($root)) {
            tasks_json_err('Storage directory could not be created. Contact administrator.', 500);
        }
    }
    return $root;
}

/**
 * Allowed mime types → extension fallback map.
 * Keep the list tight; admins can extend later via sys-config.
 */
function task_allowed_mimes(): array
{
    return [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/gif'       => 'gif',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
        'text/plain'      => 'txt',
        'text/csv'        => 'csv',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/zip' => 'zip',
    ];
}

const TASK_ATTACHMENT_MAX_BYTES = 10 * 1024 * 1024;   // 10 MB

/**
 * Store an uploaded file for a task. Returns the row to insert into
 * task_attachments (already populated with size, mime, path, etc.).
 *
 * @throws via tasks_json_err on any validation failure
 */
function task_store_upload(array $file, int $taskId, string $staffid): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        tasks_json_err('Upload failed (upload error).', 422);
    }
    if ($file['size'] > TASK_ATTACHMENT_MAX_BYTES) {
        tasks_json_err('File too large (max 10 MB).', 422);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']) ?: 'application/octet-stream';
    $allowed = task_allowed_mimes();
    if (!isset($allowed[$mime])) {
        tasks_json_err('File type not allowed: ' . $mime, 422);
    }

    $ext  = $allowed[$mime];
    $orig = mb_substr($file['name'], 0, 255);
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;

    $taskDir = task_storage_root() . '/' . $taskId;
    if (!is_dir($taskDir) && !mkdir($taskDir, 0755, true) && !is_dir($taskDir)) {
        tasks_json_err('Storage could not be prepared.', 500);
    }

    $destPath = $taskDir . '/' . $stored;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        tasks_json_err('File could not be saved.', 500);
    }

    return [
        'TaskId'       => $taskId,
        'UploadedBy'   => $staffid,
        'OriginalName' => $orig,
        'StoredName'   => $stored,
        'MimeType'     => $mime,
        'FileSize'     => (int)$file['size'],
        'StoragePath'  => $destPath,
    ];
}