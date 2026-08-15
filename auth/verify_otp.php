<?php
/**
 * JobConnect - 6-Digit OTP Verification Handler & View
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$userId = $_SESSION['pending_otp_user_id'] ?? null;
$email  = $_SESSION['pending_otp_email'] ?? '';

if (!$userId) {
    setFlash('error', 'No pending OTP verification session found. Please log in or register.');
    header("Location: " . BASE_URL . "/auth/login.php");
    exit;
}

$errors = [];
$devOtpCode = $_SESSION['latest_dev_otp'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = "Security token invalid. Please try again.";
    } else {
        $inputOtp = trim($_POST['otp_code'] ?? '');

        if (empty($inputOtp) || !preg_match('/^[0-9]{6}$/', $inputOtp)) {
            $errors[] = "Please enter a valid 6-digit numeric OTP code.";
        } else {
            $db = getDB();
            
            // Fetch OTP record for user
            $stmt = $db->prepare("
                SELECT * FROM otp_verification 
                WHERE user_id = :user_id 
                ORDER BY id DESC LIMIT 1
            ");
            $stmt->execute(['user_id' => $userId]);
            $otpRecord = $stmt->fetch();

            if (!$otpRecord) {
                $errors[] = "No active OTP found. Please request a new OTP.";
            } else {
                $now = date('Y-m-d H:i:s');

                // 1. Check max attempts limit
                if ($otpRecord['attempts'] >= 3) {
                    $errors[] = "Maximum OTP verification attempts exceeded (3/3). Please click 'Resend OTP' to generate a new code.";
                } 
                // 2. Check expiration
                elseif ($now > $otpRecord['expires_at']) {
                    $errors[] = "OTP has expired. Please click 'Resend OTP' to request a fresh code.";
                } 
                // 3. Verify OTP Match
                else {
                    $inputHash = hashOTP($inputOtp);
                    
                    if ($inputHash === $otpRecord['otp_hash'] || $inputOtp === $otpRecord['otp_code']) {
                        // Success! Activate user account
                        $stmtUpdate = $db->prepare("UPDATE users SET is_verified = 1 WHERE id = :user_id");
                        $stmtUpdate->execute(['user_id' => $userId]);

                        // Fetch user details for session login
                        $stmtUser = $db->prepare("SELECT id, full_name, email, role, is_verified FROM users WHERE id = :user_id");
                        $stmtUser->execute(['user_id' => $userId]);
                        $user = $stmtUser->fetch();

                        // Set Login Session
                        $_SESSION['user_id']       = $user['id'];
                        $_SESSION['user_name']     = $user['full_name'];
                        $_SESSION['user_email']    = $user['email'];
                        $_SESSION['user_role']     = $user['role'];
                        $_SESSION['user_verified'] = true;

                        // Clear OTP temporary session data
                        unset($_SESSION['pending_otp_user_id']);
                        unset($_SESSION['pending_otp_email']);
                        unset($_SESSION['latest_dev_otp']);

                        // Clean up OTP record
                        $stmtDel = $db->prepare("DELETE FROM otp_verification WHERE user_id = :user_id");
                        $stmtDel->execute(['user_id' => $userId]);

                        setFlash('success', 'Email verified successfully! Welcome to JobConnect.');
                        
                        // Redirect according to user role
                        if ($user['role'] === 'admin') {
                            header("Location: " . BASE_URL . "/admin/dashboard.php");
                        } elseif ($user['role'] === 'recruiter') {
                            header("Location: " . BASE_URL . "/recruiter/dashboard.php");
                        } else {
                            header("Location: " . BASE_URL . "/seeker/dashboard.php");
                        }
                        exit;
                    } else {
                        // Increment failed attempts counter
                        $newAttempts = $otpRecord['attempts'] + 1;
                        $stmtInc = $db->prepare("UPDATE otp_verification SET attempts = :attempts WHERE id = :id");
                        $stmtInc->execute(['attempts' => $newAttempts, 'id' => $otpRecord['id']]);

                        $remaining = 3 - $newAttempts;
                        if ($remaining > 0) {
                            $errors[] = "Incorrect OTP code entered. You have {$remaining} attempt(s) remaining.";
                        } else {
                            $errors[] = "Maximum OTP verification attempts reached. Please request a new OTP.";
                        }
                    }
                }
            }
        }
    }
}

$pageTitle = "Verify Email OTP - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            
            <!-- Local Developer Preview Mode Banner -->
            <?php if (DEV_MODE && $devOtpCode): ?>
                <div class="alert alert-warning border-start border-4 border-warning shadow-sm mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-flask text-warning fs-3 me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1">Local Dev Mode Banner</h6>
                            <p class="mb-0 small">
                                Testing OTP Code: <strong class="fs-5 text-dark tracking-wide ms-1"><?= e($devOtpCode) ?></strong>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header bg-gradient-primary text-white p-4 text-center">
                    <div class="rounded-circle bg-white text-primary d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                        <i class="fas fa-shield-alt fs-3"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Email Verification</h4>
                    <p class="mb-0 text-white-50 fs-sm">We sent a 6-digit code to <strong><?= e($email) ?></strong></p>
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

                    <form action="" method="POST">
                        <?= csrfField() ?>

                        <div class="mb-4 text-center">
                            <label for="otp_code" class="form-label fw-bold">Enter 6-Digit OTP Code</label>
                            <input type="text" name="otp_code" id="otp_code" class="form-control form-control-lg text-center fw-bold fs-3 tracking-widest" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required autofocus autocomplete="off">
                            <div class="form-text mt-2">Code is valid for 10 minutes (max 3 attempts).</div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-bold">
                                <i class="fas fa-check-circle me-2"></i> Verify & Activate Account
                            </button>
                        </div>
                    </form>
                </div>

                <div class="card-footer bg-light p-3 text-center d-flex justify-content-between align-items-center">
                    <span class="text-muted small">Didn't get the code?</span>
                    <a href="<?= BASE_URL ?>/auth/resend_otp.php" class="btn btn-sm btn-outline-secondary fw-semibold">
                        <i class="fas fa-sync-alt me-1"></i> Resend OTP
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
