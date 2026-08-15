<?php
/**
 * JobConnect - Seeker Dashboard
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('seeker');

$userId = currentUser()['id'];
$db = getDB();

// 1. Fetch Profile Data & Calculate Completion %
$stmtProf = $db->prepare("SELECT * FROM profiles WHERE user_id = :uid");
$stmtProf->execute(['uid' => $userId]);
$profile = $stmtProf->fetch();

$fieldsToTrack = ['headline', 'bio', 'profile_pic', 'resume_file', 'skills', 'education', 'experience', 'location'];
$filledFields = 0;
foreach ($fieldsToTrack as $field) {
    if (!empty($profile[$field])) {
        $filledFields++;
    }
}
$profileCompletion = round(($filledFields / count($fieldsToTrack)) * 100);

// 2. Fetch Application Stat Counts
$stmtStats = $db->prepare("
    SELECT 
        COUNT(*) as total_apps,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_apps,
        SUM(CASE WHEN status = 'shortlisted' THEN 1 ELSE 0 END) as shortlisted_apps,
        SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted_apps,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_apps
    FROM applications
    WHERE seeker_id = :uid
");
$stmtStats->execute(['uid' => $userId]);
$stats = $stmtStats->fetch();

// 3. Saved Jobs Count
$stmtSavedCount = $db->prepare("SELECT COUNT(*) FROM saved_jobs WHERE user_id = :uid");
$stmtSavedCount->execute(['uid' => $userId]);
$savedJobsCount = (int)$stmtSavedCount->fetchColumn();

// 4. Fetch Recent Applications (Limit 5)
$stmtRecentApps = $db->prepare("
    SELECT a.*, j.title as job_title, j.company_name, j.location, j.job_type
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    WHERE a.seeker_id = :uid
    ORDER BY a.applied_at DESC
    LIMIT 5
");
$stmtRecentApps->execute(['uid' => $userId]);
$recentApplications = $stmtRecentApps->fetchAll();

// 5. Fetch Recommended Jobs (Active jobs not yet applied to)
$stmtRecJobs = $db->prepare("
    SELECT j.*, c.name as category_name
    FROM jobs j
    JOIN categories c ON j.category_id = c.id
    WHERE j.status = 'active' 
      AND j.deadline >= CURDATE()
      AND j.id NOT IN (SELECT job_id FROM applications WHERE seeker_id = :uid)
    ORDER BY j.created_at DESC
    LIMIT 3
");
$stmtRecJobs->execute(['uid' => $userId]);
$recommendedJobs = $stmtRecJobs->fetchAll();

$pageTitle = "Seeker Dashboard - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <div class="row">
        <!-- Sidebar Column -->
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <!-- Main Content Area -->
        <div class="col-lg-9">
            <!-- Welcome Header -->
            <div class="card border-0 bg-gradient-primary text-white p-4 rounded-4 shadow-sm mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div>
                        <h3 class="fw-bold mb-1">Welcome back, <?= e(currentUser()['name']) ?>! 👋</h3>
                        <p class="mb-0 text-white-50">Here's your career search dashboard and recent activity overview.</p>
                    </div>
                    <div class="mt-3 mt-md-0">
                        <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-light fw-bold rounded-pill text-primary px-3 py-2">
                            <i class="fas fa-search me-1"></i> Browse Jobs
                        </a>
                    </div>
                </div>
            </div>

            <!-- Profile Completion Progress Widget -->
            <div class="card border-0 shadow-sm rounded-4 mb-4 p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="fas fa-user-check text-primary me-2"></i>Profile & Resume Completion
                    </h6>
                    <span class="fw-bold text-primary"><?= $profileCompletion ?>%</span>
                </div>
                <div class="progress rounded-pill mb-2" style="height: 10px;">
                    <div class="progress-bar bg-primary progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= $profileCompletion ?>%;" aria-valuenow="<?= $profileCompletion ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
                <div class="d-flex justify-content-between align-items-center small text-muted">
                    <span><?= $profileCompletion < 100 ? 'Complete your profile to increase recruiter response rate.' : 'Awesome! Your profile is 100% complete.' ?></span>
                    <a href="<?= BASE_URL ?>/seeker/profile.php" class="fw-bold text-primary text-decoration-none">Edit Profile <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>

            <!-- Dashboard Metric Stat Cards -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-primary fs-3 mb-1"><i class="fas fa-paper-plane"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($stats['total_apps']) ?></h4>
                        <small class="text-muted fw-medium">Total Applied</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-warning fs-3 mb-1"><i class="fas fa-clock"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($stats['pending_apps']) ?></h4>
                        <small class="text-muted fw-medium">Pending Review</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-success fs-3 mb-1"><i class="fas fa-check-circle"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($stats['accepted_apps'] + $stats['shortlisted_apps']) ?></h4>
                        <small class="text-muted fw-medium">Accepted / Shortlisted</small>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-info fs-3 mb-1"><i class="fas fa-bookmark"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($savedJobsCount) ?></h4>
                        <small class="text-muted fw-medium">Saved Bookmarks</small>
                    </div>
                </div>
            </div>

            <!-- Recent Applications Section -->
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white p-4 border-0 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-history me-2 text-primary"></i>My Recent Applications</h5>
                    <a href="<?= BASE_URL ?>/seeker/applications.php" class="btn btn-sm btn-outline-primary rounded-pill">View All</a>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($recentApplications)): ?>
                        <div class="text-center p-4">
                            <p class="text-muted mb-0">You haven't submitted any job applications yet.</p>
                            <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-primary btn-sm rounded-pill mt-2">Explore Openings</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light fs-xs text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Job Title & Company</th>
                                        <th>Applied Date</th>
                                        <th>Job Type</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentApplications as $app): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <h6 class="fw-bold mb-0"><?= e($app['job_title']) ?></h6>
                                                <small class="text-muted"><?= e($app['company_name']) ?> • <?= e($app['location']) ?></small>
                                            </td>
                                            <td class="small text-muted"><?= date('M d, Y', strtotime($app['applied_at'])) ?></td>
                                            <td><span class="badge badge-soft-primary"><?= e($app['job_type']) ?></span></td>
                                            <td><?= getStatusBadge($app['status']) ?></td>
                                            <td class="text-end pe-4">
                                                <a href="<?= BASE_URL ?>/job_details.php?id=<?= $app['job_id'] ?>" class="btn btn-sm btn-light border rounded-pill">View Job</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recommended Jobs Widget -->
            <div class="card border-0 shadow-sm rounded-4 p-4">
                <h5 class="fw-bold mb-3 text-dark"><i class="fas fa-lightbulb text-warning me-2"></i>Recommended Opportunities For You</h5>
                <div class="row g-3">
                    <?php foreach ($recommendedJobs as $rJob): ?>
                        <div class="col-md-4">
                            <div class="card border rounded-3 p-3 h-100 shadow-hover d-flex flex-column justify-content-between">
                                <div>
                                    <span class="badge badge-soft-primary mb-2"><?= e($rJob['job_type']) ?></span>
                                    <h6 class="fw-bold mb-1 text-truncate"><?= e($rJob['title']) ?></h6>
                                    <small class="text-muted d-block mb-2"><?= e($rJob['company_name']) ?></small>
                                </div>
                                <div class="pt-2 border-top d-flex justify-content-between align-items-center">
                                    <span class="fw-semibold text-success small"><?= formatSalary($rJob['salary_min'], $rJob['salary_max']) ?></span>
                                    <a href="<?= BASE_URL ?>/job_details.php?id=<?= $rJob['id'] ?>" class="btn btn-sm btn-outline-primary rounded-circle"><i class="fas fa-arrow-right"></i></a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
