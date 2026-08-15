<?php
/**
 * JobConnect - Seeker Profile & Resume Editor
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('seeker');

$userId = currentUser()['id'];
$db = getDB();
$errors = [];

// Fetch existing user and profile data
$stmtUser = $db->prepare("SELECT full_name, email, phone FROM users WHERE id = :uid");
$stmtUser->execute(['uid' => $userId]);
$userData = $stmtUser->fetch();

$stmtProf = $db->prepare("SELECT * FROM profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $userId]);
$profData = $stmtProf->fetch();

if (!$profData) {
    $db->prepare("INSERT INTO profiles (user_id) VALUES (:uid)")->execute(['uid' => $userId]);
    $stmtProf->execute(['uid' => $userId]);
    $profData = $stmtProf->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = "Security token error. Please refresh and try again.";
    } else {
        $fullName   = sanitizeInput($_POST['full_name'] ?? '');
        $phone      = sanitizeInput($_POST['phone'] ?? '');
        $headline   = sanitizeInput($_POST['headline'] ?? '');
        $location   = sanitizeInput($_POST['location'] ?? '');
        $bio        = sanitizeInput($_POST['bio'] ?? '');
        $skills     = sanitizeInput($_POST['skills'] ?? '');
        $education  = sanitizeInput($_POST['education'] ?? '');
        $experience = sanitizeInput($_POST['experience'] ?? '');

        if (empty($fullName)) {
            $errors[] = "Full Name cannot be empty.";
        }

        // Handle Profile Picture Upload
        $profilePicName = $profData['profile_pic'];
        if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $allowedImages = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];
            $upResult = uploadFile($_FILES['profile_pic'], PROFILE_PIC_DIR, $allowedImages, 2097152); // 2MB limit
            if ($upResult['success']) {
                $profilePicName = $upResult['filename'];
            } else {
                $errors[] = "Profile Image Upload: " . $upResult['error'];
            }
        }

        // Handle Resume Upload
        $resumeFileName = $profData['resume_file'];
        if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
            $allowedResumes = [
                'application/pdf'   => 'pdf',
                'application/msword' => 'doc',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'
            ];
            $upResultRes = uploadFile($_FILES['resume'], RESUME_DIR, $allowedResumes, 5242880); // 5MB limit
            if ($upResultRes['success']) {
                $resumeFileName = $upResultRes['filename'];
            } else {
                $errors[] = "Resume Upload: " . $upResultRes['error'];
            }
        }

        if (empty($errors)) {
            // 1. Update Users Table
            $stmtUpUser = $db->prepare("UPDATE users SET full_name = :name, phone = :phone WHERE id = :uid");
            $stmtUpUser->execute(['name' => $fullName, 'phone' => $phone, 'uid' => $userId]);
            $_SESSION['user_name'] = $fullName;

            // 2. Update Profiles Table
            $stmtUpProf = $db->prepare("
                UPDATE profiles SET 
                    headline = :headline,
                    bio = :bio,
                    profile_pic = :pic,
                    resume_file = :resume,
                    skills = :skills,
                    education = :edu,
                    experience = :exp,
                    location = :loc
                WHERE user_id = :uid
            ");
            $stmtUpProf->execute([
                'headline' => $headline,
                'bio'      => $bio,
                'pic'      => $profilePicName,
                'resume'   => $resumeFileName,
                'skills'   => $skills,
                'edu'      => $education,
                'exp'      => $experience,
                'loc'      => $location,
                'uid'      => $userId
            ]);

            setFlash('success', 'Your profile and resume details have been updated successfully!');
            header("Location: " . BASE_URL . "/seeker/profile.php");
            exit;
        }
    }
}

$pageTitle = "My Profile & Resume - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <!-- Form Area -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-gradient-primary text-white p-4">
                    <h4 class="fw-bold mb-1"><i class="fas fa-user-edit me-2"></i>My Profile & Resume</h4>
                    <p class="mb-0 text-white-50">Keep your professional credentials up to date for recruiters.</p>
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

                    <form action="" method="POST" enctype="multipart/form-data">
                        <?= csrfField() ?>

                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" id="full_name" class="form-control" value="<?= e($userData['full_name']) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Email Address (Primary)</label>
                                <input type="email" class="form-control bg-light" value="<?= e($userData['email']) ?>" readonly>
                            </div>

                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-semibold">Phone Number</label>
                                <input type="tel" name="phone" id="phone" class="form-control" value="<?= e($userData['phone']) ?>">
                            </div>

                            <div class="col-md-6">
                                <label for="location" class="form-label fw-semibold">Current Location / City</label>
                                <input type="text" name="location" id="location" class="form-control" placeholder="e.g. Austin, TX or Remote" value="<?= e($profData['location']) ?>">
                            </div>

                            <div class="col-12">
                                <label for="headline" class="form-label fw-semibold">Professional Title / Headline</label>
                                <input type="text" name="headline" id="headline" class="form-control" placeholder="e.g. Senior Full-Stack PHP & MySQL Engineer" value="<?= e($profData['headline']) ?>">
                            </div>

                            <div class="col-12">
                                <label for="bio" class="form-label fw-semibold">Professional Bio & Summary</label>
                                <textarea name="bio" id="bio" rows="4" class="form-control" placeholder="Describe your technical background, passions, and career aspirations..."><?= e($profData['bio']) ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-graduation-cap me-2 text-primary"></i>Skills, Education & Experience</h5>

                        <div class="row g-4 mb-4">
                            <div class="col-12">
                                <label for="skills" class="form-label fw-semibold">Key Skills (Comma Separated)</label>
                                <input type="text" name="skills" id="skills" class="form-control" placeholder="PHP, MySQL, JavaScript, Bootstrap 5, AJAX, REST API" value="<?= e($profData['skills']) ?>">
                                <div class="form-text">Example: PHP, MySQL, JavaScript, Bootstrap, Git</div>
                            </div>

                            <div class="col-md-6">
                                <label for="education" class="form-label fw-semibold">Education History</label>
                                <textarea name="education" id="education" rows="3" class="form-control" placeholder="e.g. B.S. in Computer Science - University of Texas (2020-2024)"><?= e($profData['education']) ?></textarea>
                            </div>

                            <div class="col-md-6">
                                <label for="experience" class="form-label fw-semibold">Work Experience</label>
                                <textarea name="experience" id="experience" rows="3" class="form-control" placeholder="e.g. 2 Years Full Stack Developer at WebTech Inc."><?= e($profData['experience']) ?></textarea>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-file-upload me-2 text-success"></i>Upload Documents</h5>

                        <div class="row g-4 mb-4">
                            <!-- Resume Upload -->
                            <div class="col-md-6">
                                <label for="resume" class="form-label fw-semibold">Resume / CV (PDF, DOC, DOCX - Max 5MB)</label>
                                <input type="file" name="resume" id="resume" class="form-control" accept=".pdf,.doc,.docx">
                                
                                <?php if (!empty($profData['resume_file'])): ?>
                                    <div class="mt-2 p-2 bg-light rounded border d-flex justify-content-between align-items-center">
                                        <span class="small text-truncate"><i class="fas fa-file-pdf text-danger me-1"></i> <?= e($profData['resume_file']) ?></span>
                                        <a href="<?= BASE_URL ?>/assets/uploads/resumes/<?= e($profData['resume_file']) ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-download me-1"></i> View File
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Profile Picture Upload -->
                            <div class="col-md-6">
                                <label for="profile_pic" class="form-label fw-semibold">Profile Photo (JPG, PNG, WEBP)</label>
                                <input type="file" name="profile_pic" id="profile_pic" class="form-control" accept="image/*">
                                
                                <?php if (!empty($profData['profile_pic'])): ?>
                                    <div class="mt-2 d-flex align-items-center">
                                        <img src="<?= BASE_URL ?>/assets/uploads/profile/<?= e($profData['profile_pic']) ?>" alt="Avatar" class="rounded-circle me-2" style="width: 40px; height: 40px; object-fit: cover;">
                                        <small class="text-muted">Current photo saved</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold">
                                <i class="fas fa-save me-2"></i> Save Profile Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
