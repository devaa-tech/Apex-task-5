<?php
/**
 * JobConnect - Forgot Password Request Handler
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$errors = [];
$successMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = "Security check failed. Please refresh and try again.";
    } else {
        $email = sanitizeInput($_POST['email'] ?? '');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid registered email address.";
        } else {
            $db = getDB();
            $stmt = $db->prepare("SELECT id, full_name FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', strtotime('+30 minutes'));

                $stmtReset = $db->prepare("
                    INSERT INTO password_resets (email, token, expires_at)
                    VALUES (:email, :token, :expires)
                ");
                $stmtReset->execute([
                    'email'   => $email,
                    'token'   => $token,
                    'expires' => $expires
                ]);

                $_SESSION['latest_reset_token'] = $token;
                $resetUrl = BASE_URL . "/auth/reset_password.php?token=" . $token;

                $successMsg = "Password reset instructions have been generated. ";
                if (DEV_MODE) {
                    $successMsg .= " <br><strong>[DEV MODE RESET LINK]:</strong> <a href='{$resetUrl}' class='fw-bold text-dark'>{$resetUrl}</a>";
                }
            } else {
                // Security practice: don't disclose whether email exists
                $successMsg = "If an account with that email exists, password reset instructions have been generated.";
            }
        }
    }
}

$pageTitle = "Forgot Password - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header bg-gradient-primary text-white p-4 text-center">
                    <h4 class="fw-bold mb-1"><i class="fas fa-key me-2"></i>Reset Password</h4>
                    <p class="mb-0 text-white-50 fs-sm">Enter your registered email to receive a recovery link</p>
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

                    <?php if (!empty($successMsg)): ?>
                        <div class="alert alert-success border-start border-4 border-success p-3">
                            <i class="fas fa-check-circle me-2"></i> <?= $successMsg ?>
                        </div>
                    <?php else: ?>
                        <form action="" method="POST">
                            <?= csrfField() ?>

                            <div class="mb-4">
                                <label for="email" class="form-label fw-semibold">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-envelope text-muted"></i></span>
                                    <input type="email" name="email" id="email" class="form-control" placeholder="yourname@example.com" required autofocus>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-bold">
                                    <i class="fas fa-paper-plane me-2"></i> Send Reset Link
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>

                <div class="card-footer bg-light p-3 text-center">
                    <a href="<?= BASE_URL ?>/auth/login.php" class="text-primary fw-semibold text-decoration-none"><i class="fas fa-arrow-left me-1"></i> Back to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
