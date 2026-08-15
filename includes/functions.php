<?php
/**
 * JobConnect - Helper Utility Functions
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Escape output to prevent XSS attacks
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Sanitize input text
 */
function sanitizeInput(string $input): string {
    return trim(stripslashes($input));
}

/**
 * Format salary range nicely
 */
function formatSalary(?float $min, ?float $max): string {
    if (!$min && !$max) return 'Negotiable';
    if ($min && !$max) return '$' . number_format($min) . '+ / yr';
    if (!$min && $max) return 'Up to $' . number_format($max) . ' / yr';
    return '$' . number_format($min) . ' - $' . number_format($max) . ' / yr';
}

/**
 * Render application status badge HTML
 */
function getStatusBadge(string $status): string {
    switch (strtolower($status)) {
        case 'shortlisted':
            return '<span class="badge bg-info text-dark"><i class="fas fa-star me-1"></i> Shortlisted</span>';
        case 'accepted':
            return '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Accepted</span>';
        case 'rejected':
            return '<span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i> Rejected</span>';
        case 'pending':
        default:
            return '<span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i> Pending</span>';
    }
}

/**
 * Render job status badge
 */
function getJobStatusBadge(string $status): string {
    switch (strtolower($status)) {
        case 'active':
            return '<span class="badge bg-success">Active</span>';
        case 'closed':
            return '<span class="badge bg-secondary">Closed</span>';
        case 'pending':
            return '<span class="badge bg-warning text-dark">Pending Approval</span>';
        default:
            return '<span class="badge bg-light text-dark">' . e(ucfirst($status)) . '</span>';
    }
}

/**
 * Relative time ago formatter
 */
function timeAgo(string $datetime): string {
    $time = strtotime($datetime);
    $diff = time() - $time;

    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' mins ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 2592000) return floor($diff / 86400) . ' days ago';
    if ($diff < 31536000) return floor($diff / 2592000) . ' months ago';
    return floor($diff / 31536000) . ' years ago';
}

/**
 * Secure OTP Generation
 */
function generateOTPCode(): string {
    return (string) random_int(100000, 999999);
}

/**
 * Hash OTP code for secure storage
 */
function hashOTP(string $otp): string {
    return hash('sha256', $otp);
}

/**
 * Upload file safely with validation
 * 
 * @param array $file $_FILES['input_name']
 * @param string $destinationDir Absolute target folder
 * @param array $allowedMimes Array of allowed MIME types
 * @param int $maxSizeBytes Max file size in bytes (default 5MB)
 * @return array ['success' => bool, 'filename' => string|null, 'error' => string|null]
 */
function uploadFile(array $file, string $destinationDir, array $allowedMimes, int $maxSizeBytes = 5242880): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'error' => 'Invalid file parameters.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'error' => 'No file was uploaded.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'error' => 'Exceeded file size limit.'];
        default:
            return ['success' => false, 'error' => 'Unknown file upload error.'];
    }

    if ($file['size'] > $maxSizeBytes) {
        $maxMb = round($maxSizeBytes / (1024 * 1024), 1);
        return ['success' => false, 'error' => "File size must not exceed {$maxMb}MB."];
    }

    // Verify MIME type using finfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowedMimes)) {
        return ['success' => false, 'error' => 'Invalid file format. Allowed: ' . implode(', ', array_keys($allowedMimes))];
    }

    // Ensure upload directory exists
    if (!is_dir($destinationDir)) {
        mkdir($destinationDir, 0755, true);
    }

    // Generate safe unique filename
    $extension = $allowedMimes[$mimeType] ?? pathinfo($file['name'], PATHINFO_EXTENSION);
    $newFileName = sprintf('%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(8)), strtolower($extension));
    $targetPath = rtrim($destinationDir, '/\\') . DIRECTORY_SEPARATOR . $newFileName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['success' => false, 'error' => 'Failed to save uploaded file.'];
    }

    return ['success' => true, 'filename' => $newFileName];
}
