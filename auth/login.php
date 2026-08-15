<?php
/**
 * JobConnect - User Login Handler & View
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (isLoggedIn()) {
    $role = currentUser()['role'];
    header("Location: " . BASE_URL . "/" . ($role === 'admin' ? 'admin' : ($role === 'recruiter' ? 'recruiter' : 'seeker')) . "/dashboard.php");
    exit;
}

$errors = [];
$email  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = "Security check failed. Please refresh and try again.";
    } else {
        $email    = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Please enter a valid email address.";
        }
        if (empty($password)) {
            $errors[] = "Please enter your password.";
        }

        if (empty($errors)) {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $errors[] = "Invalid email or password credentials.";
            } elseif ($user['is_active'] == 0) {
                $errors[] = "Your account has been deactivated by an administrator. Please contact support.";
            } elseif ($user['is_verified'] == 0) {
                // Account unverified - generate OTP and redirect to verification screen
                $_SESSION['pending_otp_user_id'] = $user['id'];
                $_SESSION['pending_otp_email']   = $user['email'];
                
                // Generate OTP if missing or expired
                $otpCode = generateOTPCode();
                $otpHash = hashOTP($otpCode);
                $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                $stmtDel = $db->prepare("DELETE FROM otp_verification WHERE user_id = :user_id");
                $stmtDel->execute(['user_id' => $user['id']]);

                $stmtOtp = $db->prepare("
                    INSERT INTO otp_verification (user_id, otp_code, otp_hash, attempts, expires_at)
                    VALUES (:user_id, :code, :hash, 0, :expires)
                ");
                $stmtOtp->execute([
                    'user_id' => $user['id'],
                    'code'    => $otpCode,
                    'hash'    => $otpHash,
                    'expires' => $expiresAt
                ]);

                $_SESSION['latest_dev_otp'] = $otpCode;
                setFlash('warning', 'Your email is not verified yet. Please enter the OTP sent to your email.');
                header("Location: " . BASE_URL . "/auth/verify_otp.php");
                exit;
            } else {
                // Successful Login!
                $_SESSION['user_id']       = $user['id'];
                $_SESSION['user_name']     = $user['full_name'];
                $_SESSION['user_email']    = $user['email'];
                $_SESSION['user_role']     = $user['role'];
                $_SESSION['user_verified'] = true;

                setFlash('success', 'Welcome back, ' . e($user['full_name']) . '!');

                if ($user['role'] === 'admin') {
                    header("Location: " . BASE_URL . "/admin/dashboard.php");
                } elseif ($user['role'] === 'recruiter') {
                    header("Location: " . BASE_URL . "/recruiter/dashboard.php");
                } else {
                    header("Location: " . BASE_URL . "/seeker/dashboard.php");
                }
                exit;
            }
        }
    }
}

$pageTitle = "Sign In - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header bg-gradient-primary text-white p-4 text-center">
                    <h4 class="fw-bold mb-1"><i class="fas fa-sign-in-alt me-2"></i>Sign In to JobConnect</h4>
                    <p class="mb-0 text-white-50">Access your dashboard & application portal</p>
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

                        <!-- Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" name="email" id="email" class="form-control" placeholder="yourname@example.com" value="<?= e($email) ?>" required autofocus>
                            </div>
                        </div>

                        <!-- Password -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label fw-semibold mb-0">Password</label>
                                <a href="<?= BASE_URL ?>/auth/forgot_password.php" class="text-decoration-none small text-primary">Forgot Password?</a>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                                <input type="password" name="password" id="password" class="form-control" placeholder="••••••••" required>
                            </div>
                        </div>

                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-bold">
                                <i class="fas fa-sign-in-alt me-2"></i> Log In
                            </button>
                        </div>
                    </form>
                </div>

                <div class="card-footer bg-light p-3 text-center">
                    <p class="mb-0 text-muted">Don't have an account yet? <a href="<?= BASE_URL ?>/auth/register.php" class="fw-bold text-primary text-decoration-none">Create Account</a></p>
                </div>
            </div>

            <!-- Test Accounts Quick Info Box for Demo Evaluation -->
            <div class="card border-0 shadow-sm rounded-3 mt-4 bg-white">
                <div class="card-body p-3">
                    <h6 class="fw-bold text-dark mb-2"><i class="fas fa-key me-2 text-warning"></i>Default Test Credentials (for Capstone Review):</h6>
                    <div class="row g-2 text-muted small">
                        <div class="col-4"><strong>Admin:</strong> admin@jobconnect.com</div>
                        <div class="col-4"><strong>Recruiter:</strong> recruiter@techcorp.com</div>
                        <div class="col-4"><strong>Seeker:</strong> seeker@example.com</div>
                    </div>
                    <div class="mt-1 text-muted small">Password for all test accounts: <code>password123</code></div>
                </div>
            </div>

        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
