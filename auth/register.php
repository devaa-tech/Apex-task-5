<?php
/**
 * JobConnect - User Registration Handler & View
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    $role = currentUser()['role'];
    header("Location: " . BASE_URL . "/" . ($role === 'admin' ? 'admin' : ($role === 'recruiter' ? 'recruiter' : 'seeker')) . "/dashboard.php");
    exit;
}

$errors = [];
$formData = [
    'full_name' => '',
    'email'     => '',
    'phone'     => '',
    'role'      => $_GET['role'] ?? 'seeker'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = "Security check failed. Please refresh and try again.";
    } else {
        $formData['full_name'] = sanitizeInput($_POST['full_name'] ?? '');
        $formData['email']     = sanitizeInput($_POST['email'] ?? '');
        $formData['phone']     = sanitizeInput($_POST['phone'] ?? '');
        $formData['role']      = sanitizeInput($_POST['role'] ?? 'seeker');
        $password              = $_POST['password'] ?? '';
        $confirm_password      = $_POST['confirm_password'] ?? '';

        // Validation rules
        if (empty($formData['full_name'])) {
            $errors[] = "Full Name is required.";
        }
        if (empty($formData['email']) || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Valid email address is required.";
        }
        if (empty($formData['phone'])) {
            $errors[] = "Phone number is required.";
        }
        if (!in_array($formData['role'], ['seeker', 'recruiter'])) {
            $errors[] = "Invalid user role selected.";
        }
        if (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        }
        if ($password !== $confirm_password) {
            $errors[] = "Passwords do not match.";
        }

        // Database checks
        if (empty($errors)) {
            $db = getDB();
            
            // Check if email already registered
            $stmt = $db->prepare("SELECT id FROM users WHERE email = :email");
            $stmt->execute(['email' => $formData['email']]);
            if ($stmt->fetch()) {
                $errors[] = "This email address is already registered. Please sign in instead.";
            } else {
                // Insert User Record
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare("
                    INSERT INTO users (full_name, email, password_hash, phone, role, is_verified, is_active) 
                    VALUES (:name, :email, :pass, :phone, :role, 0, 1)
                ");
                
                $stmt->execute([
                    'name'  => $formData['full_name'],
                    'email' => $formData['email'],
                    'pass'  => $passwordHash,
                    'phone' => $formData['phone'],
                    'role'  => $formData['role']
                ]);

                $userId = $db->lastInsertId();

                // Create initial profile record
                $stmtProfile = $db->prepare("INSERT INTO profiles (user_id) VALUES (:user_id)");
                $stmtProfile->execute(['user_id' => $userId]);

                // Generate 6-Digit OTP
                $otpCode = generateOTPCode();
                $otpHash = hashOTP($otpCode);
                $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

                $stmtOtp = $db->prepare("
                    INSERT INTO otp_verification (user_id, otp_code, otp_hash, attempts, expires_at)
                    VALUES (:user_id, :code, :hash, 0, :expires)
                ");
                $stmtOtp->execute([
                    'user_id' => $userId,
                    'code'    => $otpCode,
                    'hash'    => $otpHash,
                    'expires' => $expiresAt
                ]);

                // Store user session state for OTP verification stage
                $_SESSION['pending_otp_user_id'] = $userId;
                $_SESSION['pending_otp_email']   = $formData['email'];
                $_SESSION['latest_dev_otp']      = $otpCode; // For local dev display banner

                setFlash('success', 'Account created! Please enter the 6-digit OTP sent to your email to activate your account.');
                header("Location: " . BASE_URL . "/auth/verify_otp.php");
                exit;
            }
        }
    }
}

$pageTitle = "Create Account - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header bg-gradient-primary text-white p-4 text-center">
                    <h3 class="fw-bold mb-1"><i class="fas fa-user-plus me-2"></i>Join JobConnect</h3>
                    <p class="mb-0 text-white-50">Create your account to unlock career & recruitment tools</p>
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

                    <form action="" method="POST" class="needs-validation" novalidate>
                        <?= csrfField() ?>

                        <!-- Role Selector Tabs -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">I am joining as a:</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="role" id="role_seeker" value="seeker" <?= ($formData['role'] === 'seeker') ? 'checked' : '' ?>>
                                <label class="btn btn-outline-primary py-2.5 fw-semibold" for="role_seeker">
                                    <i class="fas fa-user-graduate me-2"></i>Job Seeker
                                </label>

                                <input type="radio" class="btn-check" name="role" id="role_recruiter" value="recruiter" <?= ($formData['role'] === 'recruiter') ? 'checked' : '' ?>>
                                <label class="btn btn-outline-primary py-2.5 fw-semibold" for="role_recruiter">
                                    <i class="fas fa-building me-2"></i>Recruiter / Employer
                                </label>
                            </div>
                        </div>

                        <!-- Full Name -->
                        <div class="mb-3">
                            <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-user text-muted"></i></span>
                                <input type="text" name="full_name" id="full_name" class="form-control" placeholder="e.g. Alex Morgan" value="<?= e($formData['full_name']) ?>" required>
                            </div>
                        </div>

                        <!-- Email Address -->
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email Address <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-envelope text-muted"></i></span>
                                <input type="email" name="email" id="email" class="form-control" placeholder="alex@example.com" value="<?= e($formData['email']) ?>" required>
                            </div>
                        </div>

                        <!-- Phone Number -->
                        <div class="mb-3">
                            <label for="phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fas fa-phone text-muted"></i></span>
                                <input type="tel" name="phone" id="phone" class="form-control" placeholder="+1 234 567 8900" value="<?= e($formData['phone']) ?>" required>
                            </div>
                        </div>

                        <!-- Password -->
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-lock text-muted"></i></span>
                                    <input type="password" name="password" id="password" class="form-control" placeholder="Min. 6 chars" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="confirm_password" class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="fas fa-check-double text-muted"></i></span>
                                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter password" required>
                                </div>
                            </div>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg rounded-3 fw-bold">
                                <i class="fas fa-arrow-right me-2"></i> Register & Send OTP
                            </button>
                        </div>
                    </form>
                </div>
                
                <div class="card-footer bg-light p-3 text-center">
                    <p class="mb-0 text-muted">Already have an account? <a href="<?= BASE_URL ?>/auth/login.php" class="fw-bold text-primary text-decoration-none">Sign In Here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
