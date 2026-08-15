<?php
/**
 * JobConnect - Admin System-wide Applications Overview
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$db = getDB();

// Fetch System Wide Applications
$stmt = $db->query("
    SELECT 
        a.*, 
        j.title as job_title, j.company_name,
        u.full_name as seeker_name, u.email as seeker_email,
        r.full_name as recruiter_name
    FROM applications a
    JOIN jobs j ON a.job_id = j.id
    JOIN users u ON a.seeker_id = u.id
    JOIN users r ON j.recruiter_id = r.id
    ORDER BY a.applied_at DESC
");
$applications = $stmt->fetchAll();

$pageTitle = "System Applications - Admin Panel";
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
                        <h4 class="fw-bold mb-1"><i class="fas fa-file-invoice me-2"></i>System Applications Overview</h4>
                        <p class="mb-0 text-white-50">Global view of all submitted job applications across the platform.</p>
                    </div>
                    <span class="badge bg-white text-primary fs-6 px-3 py-2 fw-bold rounded-pill">
                        <?= count($applications) ?> Total Applications
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light fs-xs text-uppercase text-muted">
                                <tr>
                                    <th class="ps-4">Applicant</th>
                                    <th>Job & Employer</th>
                                    <th>Applied Date</th>
                                    <th>Resume</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($applications as $app): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <h6 class="fw-bold mb-0 text-dark"><?= e($app['seeker_name']) ?></h6>
                                            <small class="text-muted"><?= e($app['seeker_email']) ?></small>
                                        </td>
                                        <td>
                                            <h6 class="fw-bold mb-0 text-dark"><?= e($app['job_title']) ?></h6>
                                            <small class="text-muted"><?= e($app['company_name']) ?> (Recruiter: <?= e($app['recruiter_name']) ?>)</small>
                                        </td>
                                        <td class="small text-muted"><?= date('M d, Y', strtotime($app['applied_at'])) ?></td>
                                        <td>
                                            <a href="<?= BASE_URL ?>/assets/uploads/resumes/<?= e($app['resume_file']) ?>" target="_blank" class="btn btn-sm btn-light border text-primary">
                                                <i class="fas fa-file-pdf me-1 text-danger"></i> View PDF
                                            </a>
                                        </td>
                                        <td><?= getStatusBadge($app['status']) ?></td>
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
