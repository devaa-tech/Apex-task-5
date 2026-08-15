<?php
/**
 * JobConnect - Manage Recruiter Posted Jobs
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('recruiter');

$recruiterId = currentUser()['id'];
$db = getDB();

// Handle Delete Request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $jobId = (int)$_GET['id'];
    $stmtDel = $db->prepare("DELETE FROM jobs WHERE id = :id AND recruiter_id = :rid");
    $stmtDel->execute(['id' => $jobId, 'rid' => $recruiterId]);
    setFlash('success', 'Job posting deleted successfully.');
    header("Location: " . BASE_URL . "/recruiter/jobs.php");
    exit;
}

// Handle Status Toggle Request (Active/Closed)
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $jobId = (int)$_GET['id'];
    $stmtFind = $db->prepare("SELECT status FROM jobs WHERE id = :id AND recruiter_id = :rid");
    $stmtFind->execute(['id' => $jobId, 'rid' => $recruiterId]);
    $currentStatus = $stmtFind->fetchColumn();

    if ($currentStatus) {
        $newStatus = ($currentStatus === 'active') ? 'closed' : 'active';
        $stmtToggle = $db->prepare("UPDATE jobs SET status = :status WHERE id = :id AND recruiter_id = :rid");
        $stmtToggle->execute(['status' => $newStatus, 'id' => $jobId, 'rid' => $recruiterId]);
        setFlash('success', "Job status changed to " . ucfirst($newStatus) . ".");
    }
    header("Location: " . BASE_URL . "/recruiter/jobs.php");
    exit;
}

// Fetch all jobs posted by recruiter
$stmt = $db->prepare("
    SELECT j.*, c.name as category_name, COUNT(a.id) as application_count
    FROM jobs j
    JOIN categories c ON j.category_id = c.id
    LEFT JOIN applications a ON j.id = a.job_id
    WHERE j.recruiter_id = :rid
    GROUP BY j.id
    ORDER BY j.created_at DESC
");
$stmt->execute(['rid' => $recruiterId]);
$jobs = $stmt->fetchAll();

$pageTitle = "Manage My Jobs - Recruiter Portal";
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
                <div class="card-header bg-gradient-primary text-white p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="fw-bold mb-1"><i class="fas fa-briefcase me-2"></i>My Job Listings</h4>
                        <p class="mb-0 text-white-50">View, edit, toggle active state, or manage applicants.</p>
                    </div>
                    <a href="<?= BASE_URL ?>/recruiter/add_job.php" class="btn btn-light text-primary font-heading fw-bold rounded-pill px-3 py-2">
                        <i class="fas fa-plus-circle me-1"></i> Post New Job
                    </a>
                </div>

                <div class="card-body p-0">
                    <?php if (empty($jobs)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-briefcase text-muted display-3 mb-3"></i>
                            <h5 class="fw-bold text-dark mb-2">No Jobs Posted Yet</h5>
                            <p class="text-muted mb-4">Post a new job opening to start receiving applicant resumes.</p>
                            <a href="<?= BASE_URL ?>/recruiter/add_job.php" class="btn btn-primary rounded-pill px-4 fw-bold">
                                Create First Job Posting
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light fs-xs text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Job Title & Category</th>
                                        <th>Location / Type</th>
                                        <th>Deadline</th>
                                        <th>Applications</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($jobs as $job): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <h6 class="fw-bold mb-0">
                                                    <a href="<?= BASE_URL ?>/job_details.php?id=<?= $job['id'] ?>" class="text-dark text-decoration-none hover-primary">
                                                        <?= e($job['title']) ?>
                                                    </a>
                                                </h6>
                                                <small class="text-muted"><?= e($job['category_name']) ?> • Created <?= date('M d, Y', strtotime($job['created_at'])) ?></small>
                                            </td>
                                            <td class="small">
                                                <div><?= e($job['location']) ?></div>
                                                <span class="badge badge-soft-primary"><?= e($job['job_type']) ?></span>
                                            </td>
                                            <td class="small text-muted"><?= date('M d, Y', strtotime($job['deadline'])) ?></td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/recruiter/applications.php?job_id=<?= $job['id'] ?>" class="badge bg-primary bg-opacity-10 text-primary text-decoration-none px-3 py-1.5 rounded-pill fw-bold">
                                                    <i class="fas fa-users me-1"></i> <?= $job['application_count'] ?> Applicants
                                                </a>
                                            </td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/recruiter/jobs.php?action=toggle_status&id=<?= $job['id'] ?>" class="text-decoration-none" title="Click to Toggle Status">
                                                    <?= getJobStatusBadge($job['status']) ?>
                                                </a>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="btn-group btn-group-sm">
                                                    <a href="<?= BASE_URL ?>/recruiter/applications.php?job_id=<?= $job['id'] ?>" class="btn btn-outline-primary" title="View Applicants">
                                                        <i class="fas fa-users"></i>
                                                    </a>
                                                    <a href="<?= BASE_URL ?>/recruiter/edit_job.php?id=<?= $job['id'] ?>" class="btn btn-outline-secondary" title="Edit Job">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="<?= BASE_URL ?>/recruiter/jobs.php?action=delete&id=<?= $job['id'] ?>" class="btn btn-outline-danger" data-confirm="Are you sure you want to delete this job posting? All candidate applications will also be permanently deleted." title="Delete Job">
                                                        <i class="fas fa-trash-alt"></i>
                                                    </a>
                                                </div>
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
