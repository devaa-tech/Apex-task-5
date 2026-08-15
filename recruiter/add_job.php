<?php
/**
 * JobConnect - Recruiter Job Creation Form
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('recruiter');

$recruiterId = currentUser()['id'];
$db = getDB();

// Fetch categories dropdown
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Fetch recruiter company name default
$stmtProf = $db->prepare("SELECT company_name FROM profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $recruiterId]);
$companyDefault = $stmtProf->fetchColumn() ?: '';

$errors = [];
$formData = [
    'title'            => '',
    'category_id'      => '',
    'company_name'     => $companyDefault,
    'location'         => '',
    'job_type'         => 'Full-Time',
    'experience_level' => 'Mid Level',
    'salary_min'       => '',
    'salary_max'       => '',
    'description'      => '',
    'responsibilities' => '',
    'requirements'     => '',
    'benefits'         => '',
    'skills_required'  => '',
    'deadline'         => date('Y-m-d', strtotime('+30 days'))
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = "Security verification failed. Please try again.";
    } else {
        $formData['title']            = sanitizeInput($_POST['title'] ?? '');
        $formData['category_id']      = (int)($_POST['category_id'] ?? 0);
        $formData['company_name']     = sanitizeInput($_POST['company_name'] ?? '');
        $formData['location']         = sanitizeInput($_POST['location'] ?? '');
        $formData['job_type']         = sanitizeInput($_POST['job_type'] ?? 'Full-Time');
        $formData['experience_level'] = sanitizeInput($_POST['experience_level'] ?? 'Mid Level');
        $formData['salary_min']       = !empty($_POST['salary_min']) ? (float)$_POST['salary_min'] : null;
        $formData['salary_max']       = !empty($_POST['salary_max']) ? (float)$_POST['salary_max'] : null;
        $formData['description']      = sanitizeInput($_POST['description'] ?? '');
        $formData['responsibilities'] = sanitizeInput($_POST['responsibilities'] ?? '');
        $formData['requirements']     = sanitizeInput($_POST['requirements'] ?? '');
        $formData['benefits']         = sanitizeInput($_POST['benefits'] ?? '');
        $formData['skills_required']  = sanitizeInput($_POST['skills_required'] ?? '');
        $formData['deadline']         = sanitizeInput($_POST['deadline'] ?? '');

        // Validation
        if (empty($formData['title'])) {
            $errors[] = "Job Title is required.";
        }
        if ($formData['category_id'] <= 0) {
            $errors[] = "Please select a Job Category.";
        }
        if (empty($formData['company_name'])) {
            $errors[] = "Company Name is required.";
        }
        if (empty($formData['location'])) {
            $errors[] = "Job Location is required.";
        }
        if (empty($formData['description'])) {
            $errors[] = "Job Description is required.";
        }
        if (empty($formData['deadline'])) {
            $errors[] = "Application Deadline is required.";
        }

        if (empty($errors)) {
            $stmtInsert = $db->prepare("
                INSERT INTO jobs (
                    recruiter_id, category_id, title, company_name, location, job_type, 
                    experience_level, salary_min, salary_max, description, responsibilities, 
                    requirements, benefits, skills_required, deadline, status
                ) VALUES (
                    :rid, :cid, :title, :cname, :loc, :jtype, 
                    :exp, :smin, :smax, :desc, :resp, 
                    :req, :ben, :skills, :deadline, 'active'
                )
            ");

            $stmtInsert->execute([
                'rid'      => $recruiterId,
                'cid'      => $formData['category_id'],
                'title'    => $formData['title'],
                'cname'    => $formData['company_name'],
                'loc'      => $formData['location'],
                'jtype'    => $formData['job_type'],
                'exp'      => $formData['experience_level'],
                'smin'     => $formData['salary_min'],
                'smax'     => $formData['salary_max'],
                'desc'     => $formData['description'],
                'resp'     => $formData['responsibilities'],
                'req'      => $formData['requirements'],
                'ben'      => $formData['benefits'],
                'skills'   => $formData['skills_required'],
                'deadline' => $formData['deadline']
            ]);

            setFlash('success', 'Job posting "' . e($formData['title']) . '" created successfully!');
            header("Location: " . BASE_URL . "/recruiter/jobs.php");
            exit;
        }
    }
}

$pageTitle = "Post New Job - Recruiter Portal";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <!-- Form Column -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-gradient-primary text-white p-4">
                    <h4 class="fw-bold mb-1"><i class="fas fa-plus-circle me-2"></i>Post New Job Opening</h4>
                    <p class="mb-0 text-white-50">Publish a new job position to attract qualified applicants.</p>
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
                                <label for="title" class="form-label fw-semibold">Job Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="title" class="form-control" placeholder="e.g. Senior PHP / Web Application Engineer" value="<?= e($formData['title']) ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label for="category_id" class="form-label fw-semibold">Job Category <span class="text-danger">*</span></label>
                                <select name="category_id" id="category_id" class="form-select" required>
                                    <option value="">Select Category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= $cat['id'] ?>" <?= ($formData['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                            <?= e($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label for="company_name" class="form-label fw-semibold">Company Name <span class="text-danger">*</span></label>
                                <input type="text" name="company_name" id="company_name" class="form-control" placeholder="e.g. TechCorp Solutions" value="<?= e($formData['company_name']) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="location" class="form-label fw-semibold">Location <span class="text-danger">*</span></label>
                                <input type="text" name="location" id="location" class="form-control" placeholder="e.g. San Francisco, CA or Remote" value="<?= e($formData['location']) ?>" required>
                            </div>

                            <div class="col-md-4">
                                <label for="job_type" class="form-label fw-semibold">Job Type</label>
                                <select name="job_type" id="job_type" class="form-select">
                                    <option value="Full-Time" <?= ($formData['job_type'] === 'Full-Time') ? 'selected' : '' ?>>Full-Time</option>
                                    <option value="Part-Time" <?= ($formData['job_type'] === 'Part-Time') ? 'selected' : '' ?>>Part-Time</option>
                                    <option value="Remote" <?= ($formData['job_type'] === 'Remote') ? 'selected' : '' ?>>Remote</option>
                                    <option value="Contract" <?= ($formData['job_type'] === 'Contract') ? 'selected' : '' ?>>Contract</option>
                                    <option value="Internship" <?= ($formData['job_type'] === 'Internship') ? 'selected' : '' ?>>Internship</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="experience_level" class="form-label fw-semibold">Experience Level</label>
                                <select name="experience_level" id="experience_level" class="form-select">
                                    <option value="Entry Level" <?= ($formData['experience_level'] === 'Entry Level') ? 'selected' : '' ?>>Entry Level</option>
                                    <option value="Mid Level" <?= ($formData['experience_level'] === 'Mid Level') ? 'selected' : '' ?>>Mid Level</option>
                                    <option value="Senior Level" <?= ($formData['experience_level'] === 'Senior Level') ? 'selected' : '' ?>>Senior Level</option>
                                    <option value="Lead / Executive" <?= ($formData['experience_level'] === 'Lead / Executive') ? 'selected' : '' ?>>Lead / Executive</option>
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label for="deadline" class="form-label fw-semibold">Application Deadline <span class="text-danger">*</span></label>
                                <input type="date" name="deadline" id="deadline" class="form-control" value="<?= e($formData['deadline']) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="salary_min" class="form-label fw-semibold">Minimum Salary ($/year)</label>
                                <input type="number" step="500" name="salary_min" id="salary_min" class="form-control" placeholder="e.g. 70000" value="<?= e($formData['salary_min']) ?>">
                            </div>

                            <div class="col-md-6">
                                <label for="salary_max" class="form-label fw-semibold">Maximum Salary ($/year)</label>
                                <input type="number" step="500" name="salary_max" id="salary_max" class="form-control" placeholder="e.g. 95000" value="<?= e($formData['salary_max']) ?>">
                            </div>

                            <div class="col-12">
                                <label for="skills_required" class="form-label fw-semibold">Required Skills (Comma Separated)</label>
                                <input type="text" name="skills_required" id="skills_required" class="form-control" placeholder="PHP, MySQL, REST API, Git, OOP" value="<?= e($formData['skills_required']) ?>">
                            </div>

                            <div class="col-12">
                                <label for="description" class="form-label fw-semibold">Job Overview & Description <span class="text-danger">*</span></label>
                                <textarea name="description" id="description" rows="4" class="form-control" placeholder="Provide a detailed introduction to the job role..." required><?= e($formData['description']) ?></textarea>
                            </div>

                            <div class="col-12">
                                <label for="responsibilities" class="form-label fw-semibold">Key Responsibilities</label>
                                <textarea name="responsibilities" id="responsibilities" rows="3" class="form-control" placeholder="• Bullet point responsibilities..."><?= e($formData['responsibilities']) ?></textarea>
                            </div>

                            <div class="col-12">
                                <label for="requirements" class="form-label fw-semibold">Qualifications & Requirements</label>
                                <textarea name="requirements" id="requirements" rows="3" class="form-control" placeholder="• Bullet point requirements..."><?= e($formData['requirements']) ?></textarea>
                            </div>

                            <div class="col-12">
                                <label for="benefits" class="form-label fw-semibold">Perks & Benefits</label>
                                <textarea name="benefits" id="benefits" rows="2" class="form-control" placeholder="Health insurance, 401(k), Remote flexibility..."><?= e($formData['benefits']) ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="<?= BASE_URL ?>/recruiter/jobs.php" class="btn btn-outline-secondary rounded-pill px-4">Cancel</a>
                            <button type="submit" class="btn btn-primary btn-lg rounded-pill px-4 fw-bold">
                                <i class="fas fa-paper-plane me-2"></i> Publish Job Post
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
