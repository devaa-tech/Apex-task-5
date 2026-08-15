<?php
/**
 * JobConnect - Recruiter Edit Job Handler
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('recruiter');

$recruiterId = currentUser()['id'];
$jobId = !empty($_GET['id']) ? (int)$_GET['id'] : 0;
$db = getDB();

// Fetch job post ensuring ownership
$stmt = $db->prepare("SELECT * FROM jobs WHERE id = :id AND recruiter_id = :rid");
$stmt->execute(['id' => $jobId, 'rid' => $recruiterId]);
$job = $stmt->fetch();

if (!$job) {
    setFlash('error', 'Job posting not found or unauthorized access.');
    header("Location: " . BASE_URL . "/recruiter/jobs.php");
    exit;
}

$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = "Security check failed. Please refresh and try again.";
    } else {
        $title            = sanitizeInput($_POST['title'] ?? '');
        $categoryId       = (int)($_POST['category_id'] ?? 0);
        $companyName      = sanitizeInput($_POST['company_name'] ?? '');
        $location         = sanitizeInput($_POST['location'] ?? '');
        $jobType          = sanitizeInput($_POST['job_type'] ?? 'Full-Time');
        $experienceLevel  = sanitizeInput($_POST['experience_level'] ?? 'Mid Level');
        $salaryMin        = !empty($_POST['salary_min']) ? (float)$_POST['salary_min'] : null;
        $salaryMax        = !empty($_POST['salary_max']) ? (float)$_POST['salary_max'] : null;
        $description       = sanitizeInput($_POST['description'] ?? '');
        $responsibilities  = sanitizeInput($_POST['responsibilities'] ?? '');
        $requirements      = sanitizeInput($_POST['requirements'] ?? '');
        $benefits          = sanitizeInput($_POST['benefits'] ?? '');
        $skillsRequired   = sanitizeInput($_POST['skills_required'] ?? '');
        $deadline          = sanitizeInput($_POST['deadline'] ?? '');
        $status            = sanitizeInput($_POST['status'] ?? 'active');

        if (empty($title)) $errors[] = "Title is required.";
        if ($categoryId <= 0) $errors[] = "Category is required.";
        if (empty($companyName)) $errors[] = "Company name is required.";
        if (empty($description)) $errors[] = "Description is required.";

        if (empty($errors)) {
            $stmtUpdate = $db->prepare("
                UPDATE jobs SET 
                    category_id = :cid, title = :title, company_name = :cname, location = :loc,
                    job_type = :jtype, experience_level = :exp, salary_min = :smin, salary_max = :smax,
                    description = :desc, responsibilities = :resp, requirements = :req, benefits = :ben,
                    skills_required = :skills, deadline = :deadline, status = :status
                WHERE id = :id AND recruiter_id = :rid
            ");

            $stmtUpdate->execute([
                'cid'      => $categoryId,
                'title'    => $title,
                'cname'    => $companyName,
                'loc'      => $location,
                'jtype'    => $jobType,
                'exp'      => $experienceLevel,
                'smin'     => $salaryMin,
                'smax'     => $salaryMax,
                'desc'     => $description,
                'resp'     => $responsibilities,
                'req'      => $requirements,
                'ben'      => $benefits,
                'skills'   => $skillsRequired,
                'deadline' => $deadline,
                'status'   => $status,
                'id'       => $jobId,
                'rid'      => $recruiterId
            ]);

            setFlash('success', 'Job posting updated successfully!');
            header("Location: " . BASE_URL . "/recruiter/jobs.php");
            exit;
        }
    }
}

$pageTitle = "Edit Job - " . e($job['title']);
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <!-- Main Column -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-gradient-primary text-white p-4">
                    <h4 class="fw-bold mb-1"><i class="fas fa-edit me-2"></i>Edit Job Opening</h4>
                    <p class="mb-0 text-white-50">Modify position details and requirements.</p>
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

                        <div class="row g-3 mb-4">
                            <div class="col-md-8">
                                <label for="title" class="form-label fw-semibold">Job Title</label>
                                <input type="text" name="title" id="title" class="form-control" value="<?= e($job['title']) ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label for="category_id" class="form-label fw-semibold">Job Category</label>
                                <select name="category_id" id="category_id" class="form-select" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= ($job['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                            <?= e($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="company_name" class="form-label fw-semibold">Company Name</label>
                                <input type="text" name="company_name" id="company_name" class="form-control" value="<?= e($job['company_name']) ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label for="location" class="form-label fw-semibold">Location</label>
                                <input type="text" name="location" id="location" class="form-control" value="<?= e($job['location']) ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label for="status" class="form-label fw-semibold">Posting Status</label>
                                <select name="status" id="status" class="form-select">
                                    <option value="active" <?= ($job['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                    <option value="closed" <?= ($job['status'] === 'closed') ? 'selected' : '' ?>>Closed</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="job_type" class="form-label fw-semibold">Job Type</label>
                                <select name="job_type" id="job_type" class="form-select">
                                    <option value="Full-Time" <?= ($job['job_type'] === 'Full-Time') ? 'selected' : '' ?>>Full-Time</option>
                                    <option value="Part-Time" <?= ($job['job_type'] === 'Part-Time') ? 'selected' : '' ?>>Part-Time</option>
                                    <option value="Remote" <?= ($job['job_type'] === 'Remote') ? 'selected' : '' ?>>Remote</option>
                                    <option value="Contract" <?= ($job['job_type'] === 'Contract') ? 'selected' : '' ?>>Contract</option>
                                    <option value="Internship" <?= ($job['job_type'] === 'Internship') ? 'selected' : '' ?>>Internship</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="experience_level" class="form-label fw-semibold">Experience Level</label>
                                <select name="experience_level" id="experience_level" class="form-select">
                                    <option value="Entry Level" <?= ($job['experience_level'] === 'Entry Level') ? 'selected' : '' ?>>Entry Level</option>
                                    <option value="Mid Level" <?= ($job['experience_level'] === 'Mid Level') ? 'selected' : '' ?>>Mid Level</option>
                                    <option value="Senior Level" <?= ($job['experience_level'] === 'Senior Level') ? 'selected' : '' ?>>Senior Level</option>
                                    <option value="Lead / Executive" <?= ($job['experience_level'] === 'Lead / Executive') ? 'selected' : '' ?>>Lead / Executive</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="deadline" class="form-label fw-semibold">Application Deadline</label>
                                <input type="date" name="deadline" id="deadline" class="form-control" value="<?= e($job['deadline']) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="salary_min" class="form-label fw-semibold">Minimum Salary ($)</label>
                                <input type="number" step="500" name="salary_min" id="salary_min" class="form-control" value="<?= e($job['salary_min']) ?>">
                            </div>

                            <div class="col-md-6">
                                <label for="salary_max" class="form-label fw-semibold">Maximum Salary ($)</label>
                                <input type="number" step="500" name="salary_max" id="salary_max" class="form-control" value="<?= e($job['salary_max']) ?>">
                            </div>

                            <div class="col-12">
                                <label for="skills_required" class="form-label fw-semibold">Required Skills</label>
                                <input type="text" name="skills_required" id="skills_required" class="form-control" value="<?= e($job['skills_required']) ?>">
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label fw-semibold">Job Description</label>
                                <textarea name="description" id="description" rows="4" class="form-control" required><?= e($job['description']) ?></textarea>
                            </div>

                            <div class="col-12">
                                <label for="responsibilities" class="form-label fw-semibold">Responsibilities</label>
                                <textarea name="responsibilities" id="responsibilities" rows="3" class="form-control"><?= e($job['responsibilities']) ?></textarea>
                            </div>

                            <div class="col-12">
                                <label for="requirements" class="form-label fw-semibold">Requirements</label>
                                <textarea name="requirements" id="requirements" rows="3" class="form-control"><?= e($job['requirements']) ?></textarea>
                            </div>

                            <div class="col-12">
                                <label for="benefits" class="form-label fw-semibold">Benefits</label>
                                <textarea name="benefits" id="benefits" rows="2" class="form-control"><?= e($job['benefits']) ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="<?= BASE_URL ?>/recruiter/jobs.php" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold">
                                <i class="fas fa-save me-2"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
