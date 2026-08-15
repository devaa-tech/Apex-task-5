<?php
/**
 * JobConnect - System Configuration
 */

// Environment settings
define('DEV_MODE', true); // Displays OTP on verify screen & detailed debug info in dev mode

// Site Info
define('SITE_NAME', 'JobConnect');
define('SITE_TAGLINE', 'Connecting Talent with Opportunity');

// Dynamic Base URL detection (Defaults to http://localhost/Task%205)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $protocol . '://' . $host . '/Task%205');

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'job_portal');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

// Security & Uploads
define('CSRF_TOKEN_NAME', 'csrf_token');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/');
define('PROFILE_PIC_DIR', UPLOAD_DIR . 'profile/');
define('RESUME_DIR', UPLOAD_DIR . 'resumes/');

// Pagination Defaults
define('JOBS_PER_PAGE', 6);
define('ITEMS_PER_PAGE', 10);

// Set default timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting control based on DEV_MODE
if (DEV_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
