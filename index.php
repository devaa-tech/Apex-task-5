<?php
/**
 * JobConnect - Homepage Landing View
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDB();

// Fetch Popular Categories with job counts
$stmtCats = $db->query("
    SELECT c.*, COUNT(j.id) as job_count
    FROM categories c
    LEFT JOIN jobs j ON c.id = j.category_id AND j.status = 'active' AND j.deadline >= CURDATE()
    GROUP BY c.id
    ORDER BY job_count DESC
    LIMIT 6
");
$categories = $stmtCats->fetchAll();

// Fetch Featured Recent Active Jobs
$stmtJobs = $db->query("
    SELECT j.*, c.name as category_name, c.icon_class
    FROM jobs j
    JOIN categories c ON j.category_id = c.id
    WHERE j.status = 'active' AND j.deadline >= CURDATE()
    ORDER BY j.created_at DESC
    LIMIT 6
");
$featuredJobs = $stmtJobs->fetchAll();

// Platform Summary Metrics
$totalJobsCount = $db->query("SELECT COUNT(*) FROM jobs WHERE status = 'active'")->fetchColumn();
$totalSeekersCount = $db->query("SELECT COUNT(*) FROM users WHERE role = 'seeker'")->fetchColumn();
$totalRecruitersCount = $db->query("SELECT COUNT(*) FROM users WHERE role = 'recruiter'")->fetchColumn();
$totalAppsCount = $db->query("SELECT COUNT(*) FROM applications")->fetchColumn();

$pageTitle = "JobConnect - Find Your Dream Career Opportunity";
include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section text-white position-relative">
    <div class="container py-4 position-relative z-1">
        <div class="row align-items-center justify-content-center text-center">
            <div class="col-lg-10 col-xl-9">
                <span class="badge bg-primary bg-opacity-25 text-primary border border-primary border-opacity-25 rounded-pill px-3 py-2 mb-3 fw-semibold">
                    <i class="fas fa-sparkles me-1"></i> #1 Next-Gen Recruitment Portal
                </span>
                <h1 class="display-4 fw-extrabold text-white mb-3 tracking-tight">
                    Find The Perfect Job That Fits <span class="text-primary">Your Passion</span>
                </h1>
                <p class="lead text-white-50 mb-5 px-lg-5">
                    Connect directly with top hiring managers, apply with 1-click verified resumes, and track your applications in real time.
                </p>

                <!-- Hero Job Search Bar -->
                <form action="<?= BASE_URL ?>/jobs.php" method="GET" class="hero-search-box shadow-lg mb-4">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group input-group-lg border-0">
                                <span class="input-group-text bg-transparent border-0 text-muted"><i class="fas fa-search"></i></span>
                                <input type="text" name="keyword" class="form-control border-0 shadow-none fs-6" placeholder="Job title, skill, or company..." required>
                            </div>
                        </div>
                        <div class="col-md-4 border-start-md">
                            <div class="input-group input-group-lg border-0">
                                <span class="input-group-text bg-transparent border-0 text-muted"><i class="fas fa-map-marker-alt text-danger"></i></span>
                                <input type="text" name="location" class="form-control border-0 shadow-none fs-6" placeholder="City, state, or Remote">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill fw-bold py-3 fs-6">
                                <i class="fas fa-search me-1"></i> Search Jobs
                            </button>
                        </div>
                    </div>
                </form>

                <div class="d-flex flex-wrap justify-content-center gap-3 text-white-50 fs-sm">
                    <span>Popular Searches:</span>
                    <a href="<?= BASE_URL ?>/jobs.php?keyword=PHP" class="text-white text-decoration-underline">PHP Engineer</a>
                    <a href="<?= BASE_URL ?>/jobs.php?keyword=Developer" class="text-white text-decoration-underline">Full-Stack Dev</a>
                    <a href="<?= BASE_URL ?>/jobs.php?keyword=Data" class="text-white text-decoration-underline">Data Analyst</a>
                    <a href="<?= BASE_URL ?>/jobs.php?job_type=Remote" class="text-white text-decoration-underline">Remote Jobs</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Popular Categories Section -->
<section class="py-5 bg-white">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-5">
            <div>
                <span class="text-primary fw-bold text-uppercase fs-xs tracking-wider">Explore By Sector</span>
                <h2 class="fw-bold text-dark mb-0">Popular Job Categories</h2>
            </div>
            <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-outline-primary rounded-pill fw-semibold mt-3 mt-md-0">
                View All Categories <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($categories as $cat): ?>
                <div class="col-md-6 col-lg-4">
                    <a href="<?= BASE_URL ?>/jobs.php?category=<?= $cat['id'] ?>" class="category-card shadow-hover">
                        <div class="d-flex align-items-center">
                            <div class="category-icon-wrapper me-3 mb-0">
                                <i class="<?= e($cat['icon_class']) ?>"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-1"><?= e($cat['name']) ?></h5>
                                <span class="text-muted small"><i class="fas fa-briefcase me-1 text-primary"></i> <?= $cat['job_count'] ?> Active Jobs</span>
                            </div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Featured Jobs Section -->
<section class="py-5 bg-light">
    <div class="container py-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-5">
            <div>
                <span class="text-primary fw-bold text-uppercase fs-xs tracking-wider">Recent Opportunities</span>
                <h2 class="fw-bold text-dark mb-0">Featured Job Openings</h2>
            </div>
            <a href="<?= BASE_URL ?>/jobs.php" class="btn btn-primary rounded-pill fw-semibold mt-3 mt-md-0">
                Browse All Openings <i class="fas fa-briefcase ms-1"></i>
            </a>
        </div>

        <div class="row g-4">
            <?php foreach ($featuredJobs as $job): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card job-card h-100 border-0 shadow-sm p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex align-items-center">
                                    <div class="company-logo-placeholder me-3">
                                        <?= strtoupper(substr($job['company_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-truncate" style="max-width: 160px;"><?= e($job['company_name']) ?></h6>
                                        <small class="text-muted"><i class="fas fa-map-marker-alt me-1 text-danger"></i><?= e($job['location']) ?></small>
                                    </div>
                                </div>
                                <span class="badge badge-soft-primary"><?= e($job['job_type']) ?></span>
                            </div>

                            <h5 class="fw-bold mb-2">
                                <a href="<?= BASE_URL ?>/job_details.php?id=<?= $job['id'] ?>" class="text-dark text-decoration-none hover-primary">
                                    <?= e($job['title']) ?>
                                </a>
                            </h5>

                            <div class="mb-3">
                                <span class="badge bg-light text-dark me-1"><i class="<?= e($job['icon_class']) ?> me-1"></i><?= e($job['category_name']) ?></span>
                                <span class="badge badge-soft-info"><?= e($job['experience_level']) ?></span>
                            </div>

                            <p class="text-muted small mb-3">
                                <?= e(substr(strip_tags($job['description']), 0, 110)) ?>...
                            </p>
                        </div>

                        <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold text-success fs-6"><?= formatSalary($job['salary_min'], $job['salary_max']) ?></span>
                                <div class="text-muted fs-xs"><?= timeAgo($job['created_at']) ?></div>
                            </div>
                            <a href="<?= BASE_URL ?>/job_details.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                Apply Now
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="py-5 bg-white">
    <div class="container py-4">
        <div class="text-center mb-5">
            <span class="text-primary fw-bold text-uppercase fs-xs tracking-wider">Simple Process</span>
            <h2 class="fw-bold text-dark">How JobConnect Works</h2>
            <p class="text-muted mx-auto" style="max-width: 600px;">Three easy steps to accelerate your career or hire top tech talent seamlessly.</p>
        </div>

        <div class="row g-4 text-center">
            <div class="col-md-4">
                <div class="p-4 rounded-4 bg-light h-100">
                    <div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 72px; height: 72px;">
                        <i class="fas fa-user-plus fs-2"></i>
                    </div>
                    <h5 class="fw-bold mb-2">1. Create & Verify Account</h5>
                    <p class="text-muted small">Register as a job seeker or recruiter, verify your email with secure 6-digit OTP, and complete your professional profile.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-4 rounded-4 bg-light h-100">
                    <div class="rounded-circle bg-success text-white d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 72px; height: 72px;">
                        <i class="fas fa-search-dollar fs-2"></i>
                    </div>
                    <h5 class="fw-bold mb-2">2. Search & Apply with AJAX</h5>
                    <p class="text-muted small">Search thousands of jobs in real-time with instant AJAX filters, upload your PDF resume, and submit applications effortlessly.</p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-4 rounded-4 bg-light h-100">
                    <div class="rounded-circle bg-info text-white d-inline-flex align-items-center justify-content-center mb-4 shadow-sm" style="width: 72px; height: 72px;">
                        <i class="fas fa-chart-line fs-2"></i>
                    </div>
                    <h5 class="fw-bold mb-2">3. Track Status & Get Hired</h5>
                    <p class="text-muted small">Monitor application statuses live (Pending, Shortlisted, Accepted) and review candidate dashboards powered by Chart.js.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Live Platform Stats counter -->
<section class="py-5 bg-dark text-white position-relative">
    <div class="container py-3">
        <div class="row g-4 text-center">
            <div class="col-6 col-md-3">
                <h2 class="display-5 fw-extrabold text-primary mb-1"><?= number_format($totalJobsCount) ?>+</h2>
                <p class="text-white-50 mb-0 fw-medium">Active Jobs</p>
            </div>
            <div class="col-6 col-md-3">
                <h2 class="display-5 fw-extrabold text-success mb-1"><?= number_format($totalSeekersCount) ?>+</h2>
                <p class="text-white-50 mb-0 fw-medium">Job Seekers</p>
            </div>
            <div class="col-6 col-md-3">
                <h2 class="display-5 fw-extrabold text-info mb-1"><?= number_format($totalRecruitersCount) ?>+</h2>
                <p class="text-white-50 mb-0 fw-medium">Verified Employers</p>
            </div>
            <div class="col-6 col-md-3">
                <h2 class="display-5 fw-extrabold text-warning mb-1"><?= number_format($totalAppsCount) ?>+</h2>
                <p class="text-white-50 mb-0 fw-medium">Applications Sent</p>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
