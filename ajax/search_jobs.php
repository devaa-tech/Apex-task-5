<?php
/**
 * JobConnect - Real-Time AJAX Job Search & Filtering Endpoint
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

try {
    $db = getDB();

    $keyword    = sanitizeInput($_GET['keyword'] ?? '');
    $location   = sanitizeInput($_GET['location'] ?? '');
    $categoryId = !empty($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
    $jobType    = sanitizeInput($_GET['job_type'] ?? '');
    $experience = sanitizeInput($_GET['experience'] ?? '');
    $salaryMin  = !empty($_GET['salary_min']) ? (float)$_GET['salary_min'] : 0;
    
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = JOBS_PER_PAGE;
    $offset = ($page - 1) * $limit;

    // Build SQL Conditions
    $where = ["j.status = 'active'", "j.deadline >= CURDATE()"];
    $params = [];

    if (!empty($keyword)) {
        $where[] = "(j.title LIKE :kw OR j.company_name LIKE :kw OR j.description LIKE :kw OR j.skills_required LIKE :kw)";
        $params['kw'] = "%{$keyword}%";
    }

    if (!empty($location)) {
        $where[] = "j.location LIKE :loc";
        $params['loc'] = "%{$location}%";
    }

    if ($categoryId > 0) {
        $where[] = "j.category_id = :cat_id";
        $params['cat_id'] = $categoryId;
    }

    if (!empty($jobType)) {
        $where[] = "j.job_type = :job_type";
        $params['job_type'] = $jobType;
    }

    if (!empty($experience)) {
        $where[] = "j.experience_level = :exp_level";
        $params['exp_level'] = $experience;
    }

    if ($salaryMin > 0) {
        $where[] = "j.salary_max >= :sal_min";
        $params['sal_min'] = $salaryMin;
    }

    $whereClause = implode(' AND ', $where);

    // 1. Count Total Matching Jobs
    $countSql = "SELECT COUNT(*) FROM jobs j WHERE {$whereClause}";
    $stmtCount = $db->prepare($countSql);
    $stmtCount->execute($params);
    $totalJobs = (int)$stmtCount->fetchColumn();

    $totalPages = ceil($totalJobs / $limit);

    // 2. Fetch Paginated Job Results
    $sql = "
        SELECT j.*, c.name as category_name, c.icon_class
        FROM jobs j
        JOIN categories c ON j.category_id = c.id
        WHERE {$whereClause}
        ORDER BY j.created_at DESC
        LIMIT :limit OFFSET :offset
    ";
    
    $stmt = $db->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue(":{$key}", $val);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    
    $jobs = $stmt->fetchAll();

    // Check saved status if logged in
    $savedJobIds = [];
    if (isLoggedIn()) {
        $userId = currentUser()['id'];
        $stmtSaved = $db->prepare("SELECT job_id FROM saved_jobs WHERE user_id = :uid");
        $stmtSaved->execute(['uid' => $userId]);
        $savedJobIds = $stmtSaved->fetchAll(PDO::FETCH_COLUMN);
    }

    // Render HTML Cards
    ob_start();
    if (empty($jobs)): ?>
        <div class="col-12 text-center py-5">
            <div class="card border-0 shadow-sm p-5 rounded-4 bg-white">
                <i class="fas fa-search-minus text-muted display-4 mb-3"></i>
                <h4 class="fw-bold text-dark mb-2">No Jobs Found Matching Your Criteria</h4>
                <p class="text-muted mb-4">Try clearing filters or searching for another job title, skill, or location.</p>
            </div>
        </div>
    <?php else:
        foreach ($jobs as $job):
            $isSaved = in_array($job['id'], $savedJobIds);
    ?>
        <div class="col-md-6 col-lg-4 mb-4">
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
                        <button class="btn btn-sm text-secondary btn-save-job <?= $isSaved ? 'text-warning' : '' ?>" data-job-id="<?= $job['id'] ?>" title="Save Job">
                            <i class="<?= $isSaved ? 'fas' : 'far' ?> fa-bookmark fs-5"></i>
                        </button>
                    </div>

                    <h5 class="fw-bold mb-2">
                        <a href="<?= BASE_URL ?>/job_details.php?id=<?= $job['id'] ?>" class="text-dark text-decoration-none hover-primary">
                            <?= e($job['title']) ?>
                        </a>
                    </h5>

                    <div class="d-flex flex-wrap gap-1 mb-3">
                        <span class="badge badge-soft-primary"><?= e($job['job_type']) ?></span>
                        <span class="badge badge-soft-info"><?= e($job['experience_level']) ?></span>
                        <span class="badge bg-light text-dark"><i class="<?= e($job['icon_class']) ?> me-1"></i><?= e($job['category_name']) ?></span>
                    </div>

                    <p class="text-muted small line-clamp-2 mb-3">
                        <?= e(substr(strip_tags($job['description']), 0, 120)) ?>...
                    </p>
                </div>

                <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                    <div>
                        <span class="fw-bold text-success fs-6"><?= formatSalary($job['salary_min'], $job['salary_max']) ?></span>
                        <div class="text-muted fs-xs"><?= timeAgo($job['created_at']) ?></div>
                    </div>
                    <a href="<?= BASE_URL ?>/job_details.php?id=<?= $job['id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                        View Details
                    </a>
                </div>
            </div>
        </div>
    <?php 
        endforeach;
    endif;
    $jobsHtml = ob_get_clean();

    // Render Pagination HTML
    ob_start();
    if ($totalPages > 1): ?>
        <nav aria-label="Job Search Pagination">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                    <a class="page-link" href="#" data-page="<?= $page - 1 ?>" aria-label="Previous">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                        <a class="page-link" href="#" data-page="<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                    <a class="page-link" href="#" data-page="<?= $page + 1 ?>" aria-label="Next">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
    <?php endif;
    $paginationHtml = ob_get_clean();

    echo json_encode([
        'success'         => true,
        'total_jobs'      => $totalJobs,
        'page'            => $page,
        'total_pages'     => $totalPages,
        'html'            => $jobsHtml,
        'pagination_html' => $paginationHtml
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}
