<?php
/**
 * JobConnect - Authentication & Session Helper Functions
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';

/**
 * Check if a user is currently logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Get current logged in user details array
 */
function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'id'        => $_SESSION['user_id'],
        'name'      => $_SESSION['user_name'] ?? 'User',
        'email'     => $_SESSION['user_email'] ?? '',
        'role'      => $_SESSION['user_role'] ?? 'seeker',
        'verified'  => $_SESSION['user_verified'] ?? false
    ];
}

/**
 * Enforce user login. Redirects to login page if unauthenticated.
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = "Please log in to access this page.";
        header("Location: " . BASE_URL . "/auth/login.php");
        exit;
    }
}

/**
 * Enforce role-based access control.
 * @param array|string $allowedRoles Allowed role(s) ('seeker', 'recruiter', 'admin')
 */
function requireRole($allowedRoles): void {
    requireLogin();
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    $currentRole = $_SESSION['user_role'] ?? '';

    if (!in_array($currentRole, $roles)) {
        $_SESSION['flash_error'] = "Unauthorized access! You do not have permission for this section.";
        
        // Redirect to appropriate dashboard based on role
        if ($currentRole === 'admin') {
            header("Location: " . BASE_URL . "/admin/dashboard.php");
        } elseif ($currentRole === 'recruiter') {
            header("Location: " . BASE_URL . "/recruiter/dashboard.php");
        } else {
            header("Location: " . BASE_URL . "/seeker/dashboard.php");
        }
        exit;
    }
}

/**
 * Generate CSRF Token and return input field HTML
 */
function csrfField(): string {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . $_SESSION[CSRF_TOKEN_NAME] . '">';
}

/**
 * Verify CSRF Token from POST request
 */
function verifyCsrfToken(): bool {
    if (!isset($_POST[CSRF_TOKEN_NAME]) || !isset($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $_POST[CSRF_TOKEN_NAME]);
}

/**
 * Set flash alert message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash_' . $type] = $message;
}

/**
 * Display flash alerts HTML and clear session flash keys
 */
function displayFlash(): void {
    $types = ['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'];
    foreach ($types as $key => $bsClass) {
        if (!empty($_SESSION['flash_' . $key])) {
            echo '<div class="alert alert-' . $bsClass . ' alert-dismissible fade show" role="alert">';
            echo htmlspecialchars($_SESSION['flash_' . $key]);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            echo '</div>';
            unset($_SESSION['flash_' . $key]);
        }
    }
}
