<?php
/**
 * JobConnect - Seeker Submitted Applications Tracker
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('seeker');

$userId = currentUser()['id'];
$db = getDB();

// Fetch all applications submitted by seeker
$stmt = $db->prepare("
    SELECT a.*, j.title as job_title, j.company_name, j.location, j.job_type, j.salary_min, j.salary_max
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE a.seeker_id = :uid
    ORDER BY a.applied_at DESC
");
$stmt->execute(['uid' => $userId]);
$applications = $stmt->fetchAll();

$pageTitle = "My Applications - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-gradient-primary text-white p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="fw-bold mb-1"><i class="fas fa-paper-plane me-2"></i>Submitted Applications</h4>
                        <p class="mb-0 text-white-50">Track your job applications and status updates real-time.</p>
                    </div>
                    <span class="badge bg-white text-primary fs-6 px-3 py-2 fw-bold rounded-pill">
                        <?= count($applications) ?> Total Applications
                    </span>
                </div>

                <div class="card-body p-0">
                    <?php if (empty($applications)): ?>
                        <div class="text-center py-5 p-4">
                            <i class="fas fa-folder-open text-muted display-3 mb-3"></i>
                            <h5 class="fw-bold text-dark mb-2">No Job Applications Found</h5>
                            <p class="text-muted mb-4">You haven't submitted any job applications yet.</p>
                            <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-primary rounded-pill px-4 fw-bold">
                                <i class="fas fa-search me-1"></i> Browse Open Positions
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light fs-xs text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Job Title & Company</th>
                                        <th>Salary Range</th>
                                        <th>Applied Date</th>
                                        <th>Submitted Resume</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $app): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <h6 class="fw-bold mb-0">
                                                    <a href="<?= BASE_URL ?>/job_details.php?id=<?= $app['job_id'] ?>" class="text-dark text-decoration-none hover-primary">
                                                        <?= e($app['job_title']) ?>
                                                    </a>
                                                </h6>
                                                <small class="text-muted"><?= e($app['company_name']) ?> • <?= e($app['location']) ?></small>
                                            </td>
                                            <td class="small fw-semibold text-success"><?= formatSalary($app['salary_min'], $app['salary_max']) ?></td>
                                            <td class="small text-muted"><?= date('M d, Y', strtotime($app['applied_at'])) ?></td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/assets/uploads/resumes/<?= e($app['resume_file']) ?>" target="_blank" class="btn btn-sm btn-light border text-primary">
                                                    <i class="fas fa-file-pdf me-1 text-danger"></i> PDF Resume
                                                </a>
                                            </td>
                                            <td><?= getStatusBadge($app['status']) ?></td>
                                            <td class="text-end pe-4">
                                                <a href="<?= BASE_URL ?>/job_details.php?id=<?= $app['job_id'] ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                                    View Details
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
