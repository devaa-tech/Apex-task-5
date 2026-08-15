<?php
/**
 * JobConnect - Recruiter Portal Dashboard
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('recruiter');

$recruiterId = currentUser()['id'];
$db = getDB();

// 1. Recruiter Summary Metrics
$stmtMetrics = $db->prepare("
    SELECT 
        COUNT(DISTINCT j.id) as total_jobs,
        SUM(CASE WHEN j.status = 'active' AND j.deadline >= CURDATE() THEN 1 ELSE 0 END) as active_jobs,
        COUNT(DISTINCT a.id) as total_apps,
        SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending_apps
    FROM jobs j
    LEFT JOIN applications a ON j.id = a.job_id
    WHERE j.recruiter_id = :rid
");
$stmtMetrics->execute(['rid' => $recruiterId]);
$metrics = $stmtMetrics->fetch();

// 2. Recent Jobs Posted
$stmtJobs = $db->prepare("
    SELECT j.*, c.name as category_name, COUNT(a.id) as application_count
    FROM jobs j
    JOIN categories c ON j.category_id = c.id
    LEFT JOIN applications a ON j.id = a.job_id
    WHERE j.recruiter_id = :rid
    GROUP BY j.id
    ORDER BY j.created_at DESC
    LIMIT 5
");
$stmtJobs->execute(['rid' => $recruiterId]);
$recentJobs = $stmtJobs->fetchAll();

// 3. Recent Candidate Applications
$stmtRecentApps = $db->prepare("
    SELECT a.*, j.title as job_title, u.full_name as seeker_name, u.email as seeker_email
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN users u ON a.seeker_id = u.id
    WHERE j.recruiter_id = :rid
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$stmtRecentApps->execute(['rid' => $recruiterId]);
$recentApplications = $stmtRecentApps->fetchAll();

$pageTitle = "Recruiter Dashboard - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Sidebar Column -->
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <!-- Main Content Column -->
        <div class="col-lg-9">
            <!-- Header Banner -->
            <div class="card border-0 bg-gradient-primary text-white p-4 rounded-4 shadow-sm mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div>
                        <h3 class="fw-bold mb-1">Employer Dashboard 🏢</h3>
                        <p class="mb-0 text-white-50">Manage your job openings, track applicants, and schedule candidate reviews.</p>
                    </div>
                    <div class="mt-3 mt-md-0">
                        <a href="<?= BASE_URL ?>/recruiter/add_job.php" class="btn btn-light text-primary font-heading fw-bold rounded-pill px-4 py-2">
                            <i class="fas fa-plus-circle me-1"></i> Post New Job
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recruiter Stat Metrics -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-primary fs-3 mb-1"><i class="fas fa-briefcase"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($metrics['total_jobs']) ?></h4>
                        <small class="text-muted fw-medium">Total Jobs Posted</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-success fs-3 mb-1"><i class="fas fa-check-double"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($metrics['active_jobs']) ?></h4>
                        <small class="text-muted fw-medium">Active Openings</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-info fs-3 mb-1"><i class="fas fa-users"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($metrics['total_apps']) ?></h4>
                        <small class="text-muted fw-medium">Total Applications</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-warning fs-3 mb-1"><i class="fas fa-user-clock"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($metrics['pending_apps']) ?></h4>
                        <small class="text-muted fw-medium">Pending Review</small>
                    </div>
                </div>
            </div>

            <!-- Recent Jobs Posted Table -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white p-4 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-list me-2 text-primary"></i>My Recent Job Postings</h5>
                    <a href="<?= BASE_URL ?>/recruiter/jobs.php" class="btn btn-sm btn-outline-primary rounded-pill">Manage All Jobs</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentJobs)): ?>
                        <div class="text-center p-4">
                            <p class="text-muted mb-0">No job postings created yet.</p>
                            <a href="<?= BASE_URL ?>/recruiter/add_job.php" class="btn btn-primary btn-sm rounded-pill mt-2">Post Your First Job</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light fs-xs text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Job Title</th>
                                        <th>Category</th>
                                        <th>Deadline</th>
                                        <th>Applications</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentJobs as $j): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <h6 class="fw-bold mb-0">
                                                    <a href="<?= BASE_URL ?>/job_details.php?id=<?= $j['id'] ?>" class="text-dark text-decoration-none hover-primary">
                                                        <?= e($j['title']) ?>
                                                    </a>
                                                </h6>
                                                <small class="text-muted"><?= e($j['location']) ?> • <?= e($j['job_type']) ?></small>
                                            </td>
                                            <td class="small"><?= e($j['category_name']) ?></td>
                                            <td class="small text-muted"><?= date('M d, Y', strtotime($j['deadline'])) ?></td>
                                            <td>
                                                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1.5 rounded-pill fw-bold">
                                                    <?= $j['application_count'] ?> Applicants
                                                </span>
                                            </td>
                                            <td><?= getJobStatusBadge($j['status']) ?></td>
                                            <td class="text-end pe-4">
                                                <a href="<?= BASE_URL ?>/recruiter/applications.php?job_id=<?= $j['id'] ?>" class="btn btn-sm btn-light border text-primary" title="View Applicants">
                                                    <i class="fas fa-users me-1"></i> Applicants
                                                </a>
                                                <a href="<?= BASE_URL ?>/recruiter/edit_job.php?id=<?= $j['id'] ?>" class="btn btn-sm btn-light border text-dark" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Applications Received -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white p-4 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-user-tag me-2 text-success"></i>Recent Candidate Applications</h5>
                    <a href="<?= BASE_URL ?>/recruiter/applications.php" class="btn btn-sm btn-outline-primary rounded-pill">View Applications Portal</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentApplications)): ?>
                        <div class="text-center p-4 text-muted">No candidate applications received yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light fs-xs text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Candidate Name</th>
                                        <th>Applied Position</th>
                                        <th>Applied Date</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Review</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentApplications as $app): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <h6 class="fw-bold mb-0"><?= e($app['seeker_name']) ?></h6>
                                                <small class="text-muted"><?= e($app['seeker_email']) ?></small>
                                            </td>
                                            <td class="small fw-medium text-dark"><?= e($app['job_title']) ?></td>
                                            <td class="small text-muted"><?= date('M d, Y', strtotime($app['applied_at'])) ?></td>
                                            <td><?= getStatusBadge($app['status']) ?></td>
                                            <td class="text-end pe-4">
                                                <a href="<?= BASE_URL ?>/recruiter/applications.php?app_id=<?= $app['id'] ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                                                    Review
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
