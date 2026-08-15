<?php
/**
 * JobConnect - Reset Password Execution Handler
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$token = trim($_GET['token'] ?? '');
$errors = [];
$validToken = false;
$email = '';

$db = getDB();

if ($token) {
    $stmt = $db->prepare("SELECT * FROM password_resets WHERE token = :token ORDER BY id DESC LIMIT 1");
    $stmt->execute(['token' => $token]);
    $reset = $stmt->fetch();

    if ($reset) {
        $now = date('Y-m-d H:i:s');
        if ($now <= $reset['expires_at']) {
            $validToken = true;
            $email = $reset['email'];
        } else {
            $errors[] = "Password reset link has expired. Please request a new one.";
        }
    } else {
        $errors[] = "Invalid reset token provided.";
    }
} else {
    $errors[] = "No reset token supplied.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $validToken) {
    if (!verifyCsrfToken()) {
        $errors[] = "Security token mismatch. Please try again.";
    } else {
        $password        = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (strlen($password) < 6) {
            $errors[] = "New password must be at least 6 characters long.";
        }
        if ($password !== $confirmPassword) {
            $errors[] = "Passwords do not match.";
        }

        if (empty($errors)) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            
            // Update user password
            $stmtUpdate = $db->prepare("UPDATE users SET password_hash = :hash WHERE email = :email");
            $stmtUpdate->execute(['hash' => $newHash, 'email' => $email]);

            // Clear reset token
            $stmtDel = $db->prepare("DELETE FROM password_resets WHERE email = :email");
            $stmtDel->execute(['email' => $email]);

            setFlash('success', 'Your password has been successfully reset! Please log in with your new password.');
            header("Location: " . BASE_URL . "/auth/login.php");
            exit;
        }
    }
}

$pageTitle = "Set New Password - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header bg-gradient-primary text-white p-4 text-center">
                    <h4 class="fw-bold mb-1"><i class="fas fa-lock me-2"></i>Set New Password</h4>
                    <p class="mb-0 text-white-50 fs-sm">Create a strong password for <strong><?= e($email) ?></strong></p>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($validToken): ?>
                        <form action="" method="POST">
                            <?= csrfField() ?>

                            <div class="mb-3">
                                <label for="password" class="form-label fw-semibold">New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Min 6 characters" required autofocus>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="confirm_password" class="form-label fw-semibold">Confirm New Password</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-check-double text-muted"></i></span>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter password" required>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-bold">
                                    <i class="fas fa-save me-2"></i> Update Password
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="text-center py-3">
                            <a href="<?= BASE_URL ?>/auth/forgot_password.php" class="btn btn-outline-primary fw-bold">Request New Reset Link</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
