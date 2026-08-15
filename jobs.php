<?php
/**
 * JobConnect - Real-Time AJAX Searchable Job Listing Page
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$db = getDB();

// Fetch categories for filter dropdown
$categories = $db->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Get search params from query string if passed from homepage
$initialKeyword  = sanitizeInput($_GET['keyword'] ?? '');
$initialLocation = sanitizeInput($_GET['location'] ?? '');
$initialCategory = !empty($_GET['category']) ? (int)$_GET['category'] : 0;
$initialJobType  = sanitizeInput($_GET['job_type'] ?? '');

$pageTitle = "Browse Jobs - Real-Time Search - JobConnect";
include __DIR__ . '/includes/header.php';
?>

<div class="container py-4">
    <!-- Header Title Banner -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0 bg-gradient-primary text-white p-4 rounded-4 shadow-sm">
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                    <div>
                        <h2 class="fw-bold mb-1"><i class="fas fa-search me-2"></i>Explore Career Opportunities</h2>
                        <p class="mb-0 text-white-50">Filter jobs dynamically in real-time with zero full page reloads.</p>
                    </div>
                    <div class="mt-3 mt-md-0 text-md-end">
                        <span class="badge bg-white text-primary fs-6 px-3 py-2 fw-bold shadow-sm">
                            <span id="totalJobCount">...</span> Jobs Available
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Sidebar Filter Form Column -->
        <div class="col-lg-3 mb-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 sticky-top" style="top: 90px; z-index: 100;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0"><i class="fas fa-sliders-h text-primary me-2"></i>Filter Jobs</h5>
                    <a href="<?= BASE_URL ?>/jobs.php" class="text-decoration-none small text-muted">Clear All</a>
                </div>

                <form id="jobSearchForm" onsubmit="return false;">
                    <!-- Keyword Search -->
                    <div class="mb-3">
                        <label for="filter_keyword" class="form-label fw-semibold small">Keyword / Title</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" id="filter_keyword" class="form-control ajax-filter-text" placeholder="e.g. Developer, PHP..." value="<?= e($initialKeyword) ?>">
                        </div>
                    </div>

                    <!-- Location Filter -->
                    <div class="mb-3">
                        <label for="filter_location" class="form-label fw-semibold small">Location</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="fas fa-map-marker-alt text-danger"></i></span>
                            <input type="text" id="filter_location" class="form-control ajax-filter-text" placeholder="City or Remote" value="<?= e($initialLocation) ?>">
                        </div>
                    </div>

                    <!-- Category Dropdown -->
                    <div class="mb-3">
                        <label for="filter_category" class="form-label fw-semibold small">Category</label>
                        <select id="filter_category" class="form-select form-select-sm ajax-filter-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= ($initialCategory == $cat['id']) ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Job Type -->
                    <div class="mb-3">
                        <label for="filter_job_type" class="form-label fw-semibold small">Job Type</label>
                        <select id="filter_job_type" class="form-select form-select-sm ajax-filter-select">
                            <option value="">All Job Types</option>
                            <option value="Full-Time" <?= ($initialJobType === 'Full-Time') ? 'selected' : '' ?>>Full-Time</option>
                            <option value="Part-Time" <?= ($initialJobType === 'Part-Time') ? 'selected' : '' ?>>Part-Time</option>
                            <option value="Remote" <?= ($initialJobType === 'Remote') ? 'selected' : '' ?>>Remote</option>
                            <option value="Contract" <?= ($initialJobType === 'Contract') ? 'selected' : '' ?>>Contract</option>
                            <option value="Internship" <?= ($initialJobType === 'Internship') ? 'selected' : '' ?>>Internship</option>
                        </select>
                    </div>

                    <!-- Experience Level -->
                    <div class="mb-3">
                        <label for="filter_experience" class="form-label fw-semibold small">Experience Level</label>
                        <select id="filter_experience" class="form-select form-select-sm ajax-filter-select">
                            <option value="">Any Experience</option>
                            <option value="Entry Level">Entry Level</option>
                            <option value="Mid Level">Mid Level</option>
                            <option value="Senior Level">Senior Level</option>
                            <option value="Lead / Executive">Lead / Executive</option>
                        </select>
                    </div>

                    <!-- Min Salary -->
                    <div class="mb-3">
                        <label for="filter_salary_min" class="form-label fw-semibold small">Minimum Salary ($/yr)</label>
                        <select id="filter_salary_min" class="form-select form-select-sm ajax-filter-select">
                            <option value="">Any Salary</option>
                            <option value="30000">$30,000+</option>
                            <option value="60000">$60,000+</option>
                            <option value="90000">$90,000+</option>
                            <option value="120000">$120,000+</option>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Main Results Column -->
        <div class="col-lg-9">
            <!-- Loader Spinner Indicator -->
            <div id="ajaxSearchLoader" class="text-center py-3 d-none">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading matching jobs...</span>
                </div>
                <div class="text-muted small mt-2">Filtering job catalog in real time...</div>
            </div>

            <!-- Job Results Container (Dynamic AJAX Inject) -->
            <div id="jobsResultsContainer" class="row">
                <!-- Initial Server-Side Fallback Load (Will be updated by ajax_search.js) -->
                <div class="col-12 text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">Fetching matching jobs...</p>
                </div>
            </div>

            <!-- Pagination Container -->
            <div id="paginationContainer" class="mt-4"></div>
        </div>
    </div>
</div>

<!-- AJAX Search JS -->
<script src="<?= BASE_URL ?>/assets/js/ajax_search.js"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
