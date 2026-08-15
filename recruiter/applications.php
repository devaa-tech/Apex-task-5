<?php
/**
 * JobConnect - Recruiter Candidate Applications Portal & Review
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('recruiter');

$recruiterId = currentUser()['id'];
$db = getDB();

// Handle Application Status Update POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (verifyCsrfToken()) {
        $appId     = (int)($_POST['application_id'] ?? 0);
        $newStatus = sanitizeInput($_POST['status'] ?? 'pending');

        if (in_array($newStatus, ['pending', 'shortlisted', 'accepted', 'rejected'])) {
            // Ensure application belongs to one of this recruiter's jobs
            $stmtAuth = $db->prepare("
                SELECT a.id FROM applications a 
                JOIN jobs j ON a.job_id = j.id 
                WHERE a.id = :aid AND j.recruiter_id = :rid
            ");
            $stmtAuth->execute(['aid' => $appId, 'rid' => $recruiterId]);
            
            if ($stmtAuth->fetch()) {
                $stmtUp = $db->prepare("UPDATE applications SET status = :status WHERE id = :aid");
                $stmtUp->execute(['status' => $newStatus, 'aid' => $appId]);
                setFlash('success', "Candidate application status updated to " . ucfirst($newStatus) . ".");
            } else {
                setFlash('error', "Unauthorized status modification.");
            }
        }
    }
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}

// Filters
$filterJobId = !empty($_GET['job_id']) ? (int)$_GET['job_id'] : 0;
$filterStatus = sanitizeInput($_GET['status'] ?? '');

$where = ["j.recruiter_id = :rid"];
$params = ['rid' => $recruiterId];

if ($filterJobId > 0) {
    $where[] = "a.job_id = :jid";
    $params['jid'] = $filterJobId;
}

if (!empty($filterStatus)) {
    $where[] = "a.status = :status";
    $params['status'] = $filterStatus;
}

$whereClause = implode(' AND ', $where);

// Fetch Applications
$sql = "
    SELECT 
        a.*, 
        j.title as job_title, j.company_name,
        u.full_name as seeker_name, u.email as seeker_email, u.phone as seeker_phone,
        p.skills, p.education, p.experience, p.location as seeker_location, p.headline
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN users u ON a.seeker_id = u.id
    LEFT JOIN profiles p ON u.id = p.user_id
    WHERE {$whereClause}
    ORDER BY a.applied_at DESC
";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$applications = $stmt->fetchAll();

// Fetch recruiter jobs for filter dropdown
$recruiterJobs = $db->prepare("SELECT id, title FROM jobs WHERE recruiter_id = :rid ORDER BY title ASC");
$recruiterJobs->execute(['rid' => $recruiterId]);
$jobOptions = $recruiterJobs->fetchAll();

$pageTitle = "Candidate Applications - Recruiter Portal";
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
                <div class="card-header bg-gradient-primary text-white p-4">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
                        <div>
                            <h4 class="fw-bold mb-1"><i class="fas fa-users-config me-2"></i>Candidate Applications Portal</h4>
                            <p class="mb-0 text-white-50">Review candidate qualifications, view resumes, and update hiring statuses.</p>
                        </div>
                        <span class="badge bg-white text-primary fs-6 px-3 py-2 fw-bold rounded-pill mt-2 mt-md-0">
                            <?= count($applications) ?> Candidates
                        </span>
                    </div>
                </div>

                <!-- Filter Bar -->
                <div class="card-body bg-light border-bottom p-3">
                    <form method="GET" class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <select name="job_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Filter by All Posted Jobs</option>
                                <?php foreach ($jobOptions as $jOpt): ?>
                                    <option value="<?= $jOpt['id'] ?>" <?= ($filterJobId == $jOpt['id']) ? 'selected' : '' ?>>
                                        <?= e($jOpt['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">Filter by All Statuses</option>
                                <option value="pending" <?= ($filterStatus === 'pending') ? 'selected' : '' ?>>Pending</option>
                                <option value="shortlisted" <?= ($filterStatus === 'shortlisted') ? 'selected' : '' ?>>Shortlisted</option>
                                <option value="accepted" <?= ($filterStatus === 'accepted') ? 'selected' : '' ?>>Accepted</option>
                                <option value="rejected" <?= ($filterStatus === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                            </select>
                        </div>
                        <div class="col-md-3 text-end">
                            <a href="<?= BASE_URL ?>/recruiter/applications.php" class="btn btn-sm btn-outline-secondary w-100">Reset Filters</a>
                        </div>
                    </form>
                </div>

                <div class="card-body p-0">
                    <?php if (empty($applications)): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-user-slash text-muted display-4 mb-3"></i>
                            <h5 class="fw-bold text-dark">No Candidate Applications Found</h5>
                            <p class="text-muted">No candidate submissions match your selected filter criteria.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light fs-xs text-uppercase text-muted">
                                    <tr>
                                        <th class="ps-4">Candidate Information</th>
                                        <th>Applied Position</th>
                                        <th>Applied Date</th>
                                        <th>Resume</th>
                                        <th>Status</th>
                                        <th class="text-end pe-4">Update Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $app): ?>
                                        <tr>
                                            <td class="ps-4">
                                                <h6 class="fw-bold mb-0 text-dark"><?= e($app['seeker_name']) ?></h6>
                                                <small class="text-muted d-block"><?= e($app['headline'] ?? 'Job Seeker') ?></small>
                                                <small class="text-muted"><i class="fas fa-envelope me-1"></i><?= e($app['seeker_email']) ?> • <i class="fas fa-phone me-1"></i><?= e($app['seeker_phone']) ?></small>
                                            </td>
                                            <td class="small fw-semibold text-dark"><?= e($app['job_title']) ?></td>
                                            <td class="small text-muted"><?= date('M d, Y', strtotime($app['applied_at'])) ?></td>
                                            <td>
                                                <a href="<?= BASE_URL ?>/assets/uploads/resumes/<?= e($app['resume_file']) ?>" target="_blank" class="btn btn-sm btn-light border text-primary">
                                                    <i class="fas fa-file-pdf me-1 text-danger"></i> PDF Resume
                                                </a>
                                            </td>
                                            <td><?= getStatusBadge($app['status']) ?></td>
                                            <td class="text-end pe-4">
                                                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#reviewModal<?= $app['id'] ?>">
                                                    <i class="fas fa-sliders-h me-1"></i> Review Candidate
                                                </button>

                                                <!-- Candidate Review Modal -->
                                                <div class="modal fade text-start" id="reviewModal<?= $app['id'] ?>" tabindex="-1" aria-hidden="true">
                                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                                        <div class="modal-content border-0 shadow-lg rounded-4">
                                                            <div class="modal-header bg-gradient-primary text-white p-4">
                                                                <h5 class="modal-title fw-bold">
                                                                    Candidate Profile: <?= e($app['seeker_name']) ?>
                                                                </h5>
                                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                            </div>
                                                            
                                                            <div class="modal-body p-4">
                                                                <div class="row g-3 mb-4">
                                                                    <div class="col-md-6">
                                                                        <strong class="text-muted d-block small">Applied Position</strong>
                                                                        <span class="fs-6 fw-bold text-dark"><?= e($app['job_title']) ?></span>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <strong class="text-muted d-block small">Contact Details</strong>
                                                                        <span class="small text-dark"><?= e($app['seeker_email']) ?> | <?= e($app['seeker_phone']) ?></span>
                                                                    </div>
                                                                    <div class="col-12">
                                                                        <strong class="text-muted d-block small">Location</strong>
                                                                        <span class="small text-dark"><?= e($app['seeker_location'] ?? 'Not specified') ?></span>
                                                                    </div>
                                                                    <div class="col-12">
                                                                        <strong class="text-muted d-block small">Key Skills</strong>
                                                                        <span class="badge bg-light text-dark fs-6"><?= e($app['skills'] ?? 'Not listed') ?></span>
                                                                    </div>
                                                                    <div class="col-12">
                                                                        <strong class="text-muted d-block small">Cover Letter / Application Note</strong>
                                                                        <div class="p-3 bg-light rounded text-secondary small border">
                                                                            <?= !empty($app['cover_letter']) ? nl2br(e($app['cover_letter'])) : '<em>No cover letter submitted.</em>' ?>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                <hr>

                                                                <!-- Status Change Form -->
                                                                <form action="" method="POST">
                                                                    <?= csrfField() ?>
                                                                    <input type="hidden" name="update_status" value="1">
                                                                    <input type="hidden" name="application_id" value="<?= $app['id'] ?>">

                                                                    <label for="status_select_<?= $app['id'] ?>" class="form-label fw-bold">Update Application Decision</label>
                                                                    <div class="input-group">
                                                                        <select name="status" id="status_select_<?= $app['id'] ?>" class="form-select">
                                                                            <option value="pending" <?= ($app['status'] === 'pending') ? 'selected' : '' ?>>Pending Review</option>
                                                                            <option value="shortlisted" <?= ($app['status'] === 'shortlisted') ? 'selected' : '' ?>>Shortlisted</option>
                                                                            <option value="accepted" <?= ($app['status'] === 'accepted') ? 'selected' : '' ?>>Accepted / Hired</option>
                                                                            <option value="rejected" <?= ($app['status'] === 'rejected') ? 'selected' : '' ?>>Rejected</option>
                                                                        </select>
                                                                        <button type="submit" class="btn btn-success fw-bold">Save Status Update</button>
                                                                    </div>
                                                                </form>
                                                            </div>

                                                            <div class="modal-footer bg-light p-3">
                                                                <a href="<?= BASE_URL ?>/assets/uploads/resumes/<?= e($app['resume_file']) ?>" target="_blank" class="btn btn-outline-primary rounded-pill">
                                                                    <i class="fas fa-file-pdf text-danger me-1"></i> Open Resume PDF
                                                                </a>
                                                                <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Close</button>
                                                            </div>
                                                        </div>
                                                    </div>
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
