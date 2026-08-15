<?php
/**
 * JobConnect - Seeker Saved / Bookmarked Jobs Page
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('seeker');

$userId = currentUser()['id'];
$db = getDB();

// Fetch saved jobs for user
$stmt = $db->prepare("
    SELECT sj.id as saved_id, sj.created_at as saved_at, j.*, c.name as category_name, c.icon_class
    FROM saved_jobs sj
    JOIN jobs j ON sj.job_id = j.id
    JOIN categories c ON j.category_id = c.id
    WHERE sj.user_id = :uid
    ORDER BY sj.created_at DESC
");
$stmt->execute(['uid' => $userId]);
$savedJobs = $stmt->fetchAll();

$pageTitle = "Saved Jobs - JobConnect";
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
                        <h4 class="fw-bold mb-1"><i class="fas fa-bookmark me-2 text-warning"></i>Saved Job Bookmarks</h4>
                        <p class="mb-0 text-white-50">Review and apply to positions you saved for later.</p>
                    </div>
                    <span class="badge bg-white text-primary fs-6 px-3 py-2 fw-bold rounded-pill">
                        <?= count($savedJobs) ?> Saved Positions
                    </span>
                </div>

                <div class="card-body p-4">
                    <?php if (empty($savedJobs)): ?>
                        <div class="text-center py-5">
                            <i class="far fa-bookmark text-muted display-3 mb-3"></i>
                            <h5 class="fw-bold text-dark mb-2">No Saved Jobs</h5>
                            <p class="text-muted mb-4">Click the bookmark icon on any job listing to save it to your bookmarks.</p>
                            <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-primary rounded-pill px-4 fw-bold">
                                Browse Open Positions
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="row g-4">
                            <?php foreach ($savedJobs as $job): ?>
                                <div class="col-md-6">
                                    <div class="card job-card h-100 border p-4 d-flex flex-column justify-content-between shadow-sm">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div class="d-flex align-items-center">
                                                    <div class="company-logo-placeholder me-3">
                                                        <?= strtoupper(substr($job['company_name'], 0, 1)) ?>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-0"><?= e($job['company_name']) ?></h6>
                                                        <small class="text-muted"><i class="fas fa-map-marker-alt me-1 text-danger"></i><?= e($job['location']) ?></small>
                                                    </div>
                                                </div>
                                                <button class="btn btn-sm btn-save-job text-warning" data-job-id="<?= $job['id'] ?>" title="Remove Bookmark">
                                                    <i class="fas fa-bookmark fs-5"></i>
                                                </button>
                                            </div>

                                            <h5 class="fw-bold mb-2">
                                                <a href="<?= BASE_URL ?>/job_details.php?id=<?= $job['id'] ?>" class="text-dark text-decoration-none hover-primary">
                                                    <?= e($job['title']) ?>
                                                </a>
                                            </h5>

                                            <div class="mb-3">
                                                <span class="badge badge-soft-primary me-1"><?= e($job['job_type']) ?></span>
                                                <span class="badge bg-light text-dark"><i class="<?= e($job['icon_class']) ?> me-1"></i><?= e($job['category_name']) ?></span>
                                            </div>
                                        </div>

                                        <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-success small"><?= formatSalary($job['salary_min'], $job['salary_max']) ?></span>
                                            <a href="<?= BASE_URL ?>/job_details.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                                View & Apply
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
