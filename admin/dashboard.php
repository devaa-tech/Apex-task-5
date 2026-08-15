<?php
/**
 * JobConnect - Admin Panel & Analytics Dashboard
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$db = getDB();

// Aggregated System Stat Cards
$totalUsersCount      = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalSeekersCount    = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'seeker'")->fetchColumn();
$totalRecruitersCount = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'recruiter'")->fetchColumn();
$totalJobsCount       = (int)$db->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
$activeJobsCount      = (int)$db->query("SELECT COUNT(*) FROM jobs WHERE status = 'active'")->fetchColumn();
$totalAppsCount       = (int)$db->query("SELECT COUNT(*) FROM applications")->fetchColumn();

$pageTitle = "Admin Analytics Dashboard - JobConnect";
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4" id="analyticsDashboard">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-3">
            <?php include __DIR__ . '/../includes/sidebar.php'; ?>
        </div>

        <!-- Main Analytics Column -->
        <div class="col-lg-9">
            <!-- Header Banner -->
            <div class="card border-0 bg-gradient-primary text-white p-4 rounded-4 shadow-sm mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div>
                        <h3 class="fw-bold mb-1"><i class="fas fa-shield-alt me-2"></i>Platform Analytics & Administration</h3>
                        <p class="mb-0 text-white-50">Real-time system health metrics driven directly by database queries.</p>
                    </div>
                    <div class="mt-3 mt-md-0">
                        <span class="badge bg-white text-primary fs-6 px-3 py-2 fw-bold rounded-pill shadow-sm">
                            System Live
                        </span>
                    </div>
                </div>
            </div>

            <!-- System Metrics Cards Grid -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-primary fs-3 mb-1"><i class="fas fa-users"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($totalUsersCount) ?></h4>
                        <small class="text-muted fs-xs fw-semibold">Total Users</small>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-success fs-3 mb-1"><i class="fas fa-user-graduate"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($totalSeekersCount) ?></h4>
                        <small class="text-muted fs-xs fw-semibold">Job Seekers</small>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-info fs-3 mb-1"><i class="fas fa-building"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($totalRecruitersCount) ?></h4>
                        <small class="text-muted fs-xs fw-semibold">Recruiters</small>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-warning fs-3 mb-1"><i class="fas fa-briefcase"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($totalJobsCount) ?></h4>
                        <small class="text-muted fs-xs fw-semibold">Total Jobs</small>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-primary fs-3 mb-1"><i class="fas fa-check-circle"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($activeJobsCount) ?></h4>
                        <small class="text-muted fs-xs fw-semibold">Active Jobs</small>
                    </div>
                </div>
                <div class="col-6 col-md-4 col-lg-2">
                    <div class="card border-0 shadow-sm rounded-3 p-3 text-center bg-white h-100">
                        <div class="text-danger fs-3 mb-1"><i class="fas fa-file-alt"></i></div>
                        <h4 class="fw-extrabold mb-0"><?= number_format($totalAppsCount) ?></h4>
                        <small class="text-muted fs-xs fw-semibold">Applications</small>
                    </div>
                </div>
            </div>

            <!-- Chart.js Visualization Grid (4 Real Data Graphs) -->
            <div class="row g-4 mb-4">
                <!-- 1. Applications Per Day Line Chart -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-chart-line text-primary me-2"></i>Applications Received (Last 7 Days)</h5>
                        <canvas id="chartAppsPerDay" height="220"></canvas>
                    </div>
                </div>

                <!-- 2. Jobs Posted by Category Doughnut Chart -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-chart-pie text-success me-2"></i>Jobs Posted by Category</h5>
                        <canvas id="chartJobsCategory" height="220"></canvas>
                    </div>
                </div>

                <!-- 3. Applications Status Breakdown Pie Chart -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-tasks text-warning me-2"></i>Application Status Breakdown</h5>
                        <canvas id="chartAppStatus" height="220"></canvas>
                    </div>
                </div>

                <!-- 4. Users Breakdown by Role Bar Chart -->
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm rounded-4 p-4 h-100">
                        <h5 class="fw-bold text-dark mb-3"><i class="fas fa-users text-info me-2"></i>User Distribution by Role</h5>
                        <canvas id="chartUsersRole" height="220"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Analytics Script -->
<script src="<?= BASE_URL ?>/assets/js/analytics.js"></script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
