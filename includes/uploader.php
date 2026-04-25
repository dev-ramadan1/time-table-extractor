<?php
/**
 * SmartTimetable Extractor - File Upload Handler
 * Validates, stores and cleans uploaded PDF files securely
 */

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10 MB

/**
 * Ensure the uploads directory exists with correct permissions
 */
function ensureUploadDir(): void {
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
}

/**
 * Validate a single uploaded file entry from $_FILES
 * Returns ['ok'=>bool, 'error'=>string|null, 'path'=>string|null]
 */
function validateAndStore(array $file, string $prefix): array {
    ensureUploadDir();

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errorMessages = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server maximum size.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form maximum size.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary directory.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension blocked the upload.',
        ];
        return ['ok' => false, 'error' => $errorMessages[$file['error']] ?? 'Unknown upload error.', 'path' => null];
    }

    // Check size
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['ok' => false, 'error' => 'File is too large. Maximum size is 10 MB.', 'path' => null];
    }

    // Check MIME type (belt + suspenders)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        return ['ok' => false, 'error' => 'Only PDF files are accepted. Got: ' . htmlspecialchars($mime), 'path' => null];
    }

    // Check PDF magic bytes
    $handle = fopen($file['tmp_name'], 'rb');
    $header = fread($handle, 5);
    fclose($handle);
    if ($header !== '%PDF-') {
        return ['ok' => false, 'error' => 'File does not appear to be a valid PDF.', 'path' => null];
    }

    // Store with unique name
    $uniqueName = $prefix . '_' . bin2hex(random_bytes(8)) . '.pdf';
    $destPath   = UPLOAD_DIR . $uniqueName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Could not save uploaded file. Check server permissions.', 'path' => null];
    }

    return ['ok' => true, 'error' => null, 'path' => $destPath];
}

/**
 * Delete a file safely (only files inside UPLOAD_DIR)
 */
function safeDelete(string $path): bool {
    $realPath = realpath($path);
    $realDir  = realpath(UPLOAD_DIR);
    if ($realPath && $realDir && str_starts_with($realPath, $realDir)) {
        return unlink($realPath);
    }
    return false;
}
