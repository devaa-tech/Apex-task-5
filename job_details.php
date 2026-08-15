<?php
/**
 * JobConnect - Detailed Job View & Application Portal
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$jobId = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
if ($jobId <= 0) {
    setFlash('error', 'Invalid job request.');
    header("Location: " . BASE_URL . "/jobs.php");
    exit;
}

$db = getDB();

// Fetch job details with category & recruiter information
$stmt = $db->prepare("
    SELECT j.*, c.name as category_name, c.icon_class, u.full_name as recruiter_name, u.email as recruiter_email
    FROM jobs j
    JOIN categories c ON j.category_id = c.id
    JOIN users u ON j.recruiter_id = u.id
    WHERE j.id = :id
");
$stmt->execute(['id' => $jobId]);
$job = $stmt->fetch();

if (!$job) {
    setFlash('error', 'Job posting not found or has been removed.');
    header("Location: " . BASE_URL . "/jobs.php");
    exit;
}

// Check if logged in user has already applied
$user = currentUser();
$existingApplication = null;
$userProfile = null;

if ($user && $user['role'] === 'seeker') {
    $stmtApp = $db->prepare("SELECT * FROM applications WHERE job_id = :jid AND seeker_id = :sid");
    $stmtApp->execute(['jid' => $jobId, 'sid' => $user['id']]);
    $existingApplication = $stmtApp->fetch();

    $stmtProf = $db->prepare("SELECT * FROM profiles WHERE user_id = :uid");
    $stmtProf->execute(['uid' => $user['id']]);
    $userProfile = $stmtProf->fetch();
}

$pageTitle = e($job['title']) . " at " . e($job['company_name']) . " - JobConnect";
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/jobs.php">Jobs</a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= e($job['title']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <!-- Main Job Body -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-start mb-4 pb-4 border-bottom">
                    <div class="d-flex align-items-center mb-3 mb-md-0">
                        <div class="company-logo-placeholder me-3" style="width: 72px; height: 72px; font-size: 28px;">
                            <?= strtoupper(substr($job['company_name'], 0, 1)) ?>
                        </div>
                        <div>
                            <h3 class="fw-bold text-dark mb-1"><?= e($job['title']) ?></h3>
                            <div class="text-muted fw-medium">
                                <span class="text-primary fw-bold me-2"><?= e($job['company_name']) ?></span>
                                <span><i class="fas fa-map-marker-alt text-danger me-1"></i><?= e($job['location']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <?php if ($existingApplication): ?>
                            <div class="text-end">
                                <span class="d-block mb-1">Status: <?= getStatusBadge($existingApplication['status']) ?></span>
                                <small class="text-muted">Applied on <?= date('M d, Y', strtotime($existingApplication['applied_at'])) ?></small>
                            </div>
                        <?php else: ?>
                            <?php if ($user && $user['role'] === 'seeker'): ?>
                                <button type="button" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#applyJobModal">
                                    <i class="fas fa-paper-plane me-2"></i> Apply Now
                                </button>
                            <?php elseif ($user): ?>
                                <button disabled class="btn btn-secondary btn-lg rounded-pill px-4 fw-bold">
                                    Recruiter/Admin Account
                                </button>
                            <?php else: ?>
                                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold">
                                    Log In to Apply
                                </a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Job Quick Key Tags -->
                <div class="row g-3 mb-4 text-center">
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block mb-1">Job Type</small>
                            <span class="fw-bold text-primary"><?= e($job['job_type']) ?></span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block mb-1">Salary Range</small>
                            <span class="fw-bold text-success"><?= formatSalary($job['salary_min'], $job['salary_max']) ?></span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block mb-1">Experience</small>
                            <span class="fw-bold text-info"><?= e($job['experience_level']) ?></span>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 bg-light rounded-3">
                            <small class="text-muted d-block mb-1">Deadline</small>
                            <span class="fw-bold text-danger"><?= date('M d, Y', strtotime($job['deadline'])) ?></span>
                        </div>
                    </div>
                </div>

                <!-- Job Description Section -->
                <h5 class="fw-bold text-dark mb-3"><i class="fas fa-align-left me-2 text-primary"></i>Job Overview & Description</h5>
                <div class="text-secondary mb-4 lh-lg">
                    <?= nl2br(e($job['description'])) ?>
                </div>

                <?php if (!empty($job['responsibilities'])): ?>
                    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-tasks me-2 text-info"></i>Key Responsibilities</h5>
                    <div class="text-secondary mb-4 lh-lg">
                        <?= nl2br(e($job['responsibilities'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($job['requirements'])): ?>
                    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-user-check me-2 text-warning"></i>Requirements & Qualifications</h5>
                    <div class="text-secondary mb-4 lh-lg">
                        <?= nl2br(e($job['requirements'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($job['benefits'])): ?>
                    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-gift me-2 text-success"></i>Perks & Benefits</h5>
                    <div class="text-secondary mb-4 lh-lg">
                        <?= nl2br(e($job['benefits'])) ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($job['skills_required'])): ?>
                    <h5 class="fw-bold text-dark mb-3"><i class="fas fa-tools me-2 text-primary"></i>Required Skills</h5>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach (explode(',', $job['skills_required']) as $skill): ?>
                            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 rounded-pill fs-6 fw-medium">
                                <?= e(trim($skill)) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar Column -->
        <div class="col-lg-4">
            <!-- Company & Posting Meta Card -->
            <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3">Job Posting Details</h5>
                <ul class="list-group list-group-flush small">
                    <li class="list-group-item d-flex justify-content-between px-0 py-2.5">
                        <span class="text-muted"><i class="fas fa-folder me-2 text-primary"></i> Category</span>
                        <span class="fw-semibold text-dark"><?= e($job['category_name']) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2.5">
                        <span class="text-muted"><i class="fas fa-calendar-alt me-2 text-info"></i> Posted Date</span>
                        <span class="fw-semibold text-dark"><?= date('M d, Y', strtotime($job['created_at'])) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2.5">
                        <span class="text-muted"><i class="fas fa-clock me-2 text-warning"></i> Application Deadline</span>
                        <span class="fw-semibold text-danger"><?= date('M d, Y', strtotime($job['deadline'])) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between px-0 py-2.5">
                        <span class="text-muted"><i class="fas fa-user me-2 text-success"></i> Posted By</span>
                        <span class="fw-semibold text-dark"><?= e($job['recruiter_name']) ?></span>
                    </li>
                </ul>
            </div>

            <!-- Share & Action Box -->
            <div class="card border-0 bg-primary text-white shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-2">Interested in this role?</h5>
                <p class="small text-white-50 mb-3">Don't miss out on this opportunity. Apply today or save it to your bookmarks.</p>
                
                <?php if ($user && $user['role'] === 'seeker' && !$existingApplication): ?>
                    <button type="button" class="btn btn-light btn-lg w-100 rounded-pill fw-bold text-primary mb-2" data-bs-toggle="modal" data-bs-target="#applyJobModal">
                        <i class="fas fa-paper-plane me-2"></i> Submit Application
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Job Application Modal -->
<?php if ($user && $user['role'] === 'seeker' && !$existingApplication): ?>
<div class="modal fade" id="applyJobModal" tabindex="-1" aria-labelledby="applyJobModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-gradient-primary text-white p-4">
                <h5 class="modal-title fw-bold" id="applyJobModalLabel">
                    <i class="fas fa-paper-plane me-2"></i> Apply for <?= e($job['title']) ?>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="<?= BASE_URL ?>/apply.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <?= csrfField() ?>
                    <input type="hidden" name="job_id" value="<?= $job['id'] ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Applicant Name</label>
                        <input type="text" class="form-control" value="<?= e($user['name']) ?>" disabled>
                    </div>

                    <!-- Resume Upload Selection -->
                    <div class="mb-3">
                        <label for="resume" class="form-label fw-semibold">Upload Resume (PDF, DOC, DOCX - Max 5MB) <span class="text-danger">*</span></label>
                        
                        <?php if (!empty($userProfile['resume_file'])): ?>
                            <div class="alert alert-info py-2 px-3 small d-flex justify-content-between align-items-center mb-2">
                                <span><i class="fas fa-file-pdf text-danger me-2"></i> Existing Profile Resume: <strong><?= e($userProfile['resume_file']) ?></strong></span>
                                <span class="badge bg-secondary">Saved in Profile</span>
                            </div>
                        <?php endif; ?>

                        <input type="file" name="resume" id="resume" class="form-control" accept=".pdf,.doc,.docx" <?= empty($userProfile['resume_file']) ? 'required' : '' ?>>
                        <div class="form-text">Uploading a new file will override your profile resume for this application.</div>
                    </div>

                    <!-- Cover Letter -->
                    <div class="mb-3">
                        <label for="cover_letter" class="form-label fw-semibold">Cover Letter / Note to Recruiter</label>
                        <textarea name="cover_letter" id="cover_letter" rows="5" class="form-control" placeholder="Introduce yourself and explain why you're a great fit for this position..."></textarea>
                    </div>
                </div>

                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="fas fa-check-circle me-1"></i> Submit Application
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
