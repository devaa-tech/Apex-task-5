<?php
/**
 * JobConnect - Admin Platform Jobs Moderation
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$db = getDB();

// Delete Job
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $jobId = (int)$_GET['id'];
    $stmtDel = $db->prepare("DELETE FROM jobs WHERE id = :id");
    $stmtDel->execute(['id' => $jobId]);
    setFlash('success', 'Job posting removed permanently.');
    header("Location: " . BASE_URL . "/admin/jobs.php");
    exit;
}

// Toggle Status
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    $jobId = (int)$_GET['id'];
    $stmtFind = $db->prepare("SELECT status FROM jobs WHERE id = :id");
    $stmtFind->execute(['id' => $jobId]);
    $status = $stmtFind->fetchColumn();

    if ($status) {
        $newStatus = ($status === 'active') ? 'closed' : 'active';
        $stmtUp = $db->prepare("UPDATE jobs SET status = :status WHERE id = :id");
        $stmtUp->execute(['status' => $newStatus, 'id' => $jobId]);
        setFlash('success', "Job status updated to " . ucfirst($newStatus) . ".");
    }
    header("Location: " . BASE_URL . "/admin/jobs.php");
    exit;
}

// Fetch All Platform Jobs
$stmtJobs = $db->query("
    SELECT j.*, c.name as category_name, u.full_name as recruiter_name, u.email as recruiter_email, COUNT(a.id) as application_count
    FROM jobs j
    JOIN categories c ON j.category_id = c.id
    JOIN users u ON j.recruiter_id = u.id
    LEFT JOIN applications a ON j.id = a.job_id
    GROUP BY j.id
    ORDER BY j.created_at DESC
");
$jobs = $stmtJobs->fetchAll();

$pageTitle = "Moderate Platform Jobs - Admin Panel";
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
                        <h4 class="fw-bold mb-1"><i class="fas fa-briefcase me-2"></i>Platform Job Moderation</h4>
                        <p class="mb-0 text-white-50">Approve, deactivate, or remove job listings across all employers.</p>
                    </div>
                    <span class="badge bg-white text-primary fs-6 px-3 py-2 fw-bold rounded-pill">
                        <?= count($jobs) ?> Total Jobs
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light fs-xs text-uppercase text-muted">
                                <tr>
                                    <th class="ps-4">Job Title & Employer</th>
                                    <th>Category</th>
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
                                            <small class="text-muted"><?= e($job['company_name']) ?> (by <?= e($job['recruiter_name']) ?>)</small>
                                        </td>
                                        <td class="small"><?= e($job['category_name']) ?></td>
                                        <td class="small text-muted"><?= date('M d, Y', strtotime($job['deadline'])) ?></td>
                                        <td>
                                            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill fw-bold">
                                                <?= $job['application_count'] ?> Applicants
                                            </span>
                                        </td>
                                        <td><?= getJobStatusBadge($job['status']) ?></td>
                                        <td class="text-end pe-4">
                                            <a href="<?= BASE_URL ?>/admin/jobs.php?action=toggle_status&id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-warning" title="Toggle Status">
                                                <i class="fas fa-power-off"></i>
                                            </a>
                                            <a href="<?= BASE_URL ?>/admin/jobs.php?action=delete&id=<?= $job['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Are you sure you want to permanently delete this job listing?" title="Delete Job">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
