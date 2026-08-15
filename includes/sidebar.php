<?php
/**
 * JobConnect - Dashboard Sidebar Navigation Component
 */
$user = currentUser();
$currentScript = basename($_SERVER['PHP_SELF']);
$currentDir = basename(dirname($_SERVER['PHP_SELF']));
?>
<div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4 sidebar-card">
    <div class="card-header bg-gradient-primary text-white p-3">
        <div class="d-flex align-items-center">
            <div class="avatar-circle bg-white text-primary rounded-circle me-3 d-flex align-items-center justify-content-center fw-bold fs-5 shadow-sm" style="width: 48px; height: 48px;">
                <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="text-truncate">
                <h6 class="mb-0 fw-bold text-white"><?= e($user['name'] ?? 'User') ?></h6>
                <small class="text-white-50 text-uppercase fs-xs fw-medium"><?= e($user['role'] ?? 'seeker') ?></small>
            </div>
        </div>
    </div>
    <div class="list-group list-group-flush py-2">
        <?php if ($user['role'] === 'seeker'): ?>
            <a href="<?= BASE_URL ?>/seeker/dashboard.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'dashboard.php') ? 'active' : '' ?>">
                <i class="fas fa-chart-pie me-2 text-primary"></i> Dashboard
            </a>
            <a href="<?= BASE_URL ?>/seeker/profile.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'profile.php') ? 'active' : '' ?>">
                <i class="fas fa-user-circle me-2 text-info"></i> My Profile & Resume
            </a>
            <a href="<?= BASE_URL ?>/seeker/applications.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'applications.php') ? 'active' : '' ?>">
                <i class="fas fa-paper-plane me-2 text-success"></i> Applications
            </a>
            <a href="<?= BASE_URL ?>/seeker/saved_jobs.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'saved_jobs.php') ? 'active' : '' ?>">
                <i class="fas fa-bookmark me-2 text-warning"></i> Saved Jobs
            </a>
            <a href="<?= BASE_URL ?>/jobs.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5">
                <i class="fas fa-search me-2 text-secondary"></i> Browse Open Jobs
            </a>

        <?php elseif ($user['role'] === 'recruiter'): ?>
            <a href="<?= BASE_URL ?>/recruiter/dashboard.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'dashboard.php') ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt me-2 text-primary"></i> Recruiter Dashboard
            </a>
            <a href="<?= BASE_URL ?>/recruiter/add_job.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'add_job.php') ? 'active' : '' ?>">
                <i class="fas fa-plus-circle me-2 text-success"></i> Post New Job
            </a>
            <a href="<?= BASE_URL ?>/recruiter/jobs.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'jobs.php' || $currentScript == 'edit_job.php') ? 'active' : '' ?>">
                <i class="fas fa-briefcase me-2 text-info"></i> Manage Posted Jobs
            </a>
            <a href="<?= BASE_URL ?>/recruiter/applications.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'applications.php') ? 'active' : '' ?>">
                <i class="fas fa-users-config me-2 text-warning"></i> Candidate Applications
            </a>

        <?php elseif ($user['role'] === 'admin'): ?>
            <a href="<?= BASE_URL ?>/admin/dashboard.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'dashboard.php') ? 'active' : '' ?>">
                <i class="fas fa-chart-bar me-2 text-primary"></i> Analytics Dashboard
            </a>
            <a href="<?= BASE_URL ?>/admin/users.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'users.php') ? 'active' : '' ?>">
                <i class="fas fa-users me-2 text-info"></i> User Accounts
            </a>
            <a href="<?= BASE_URL ?>/admin/jobs.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'jobs.php') ? 'active' : '' ?>">
                <i class="fas fa-briefcase me-2 text-warning"></i> Moderation / Jobs
            </a>
            <a href="<?= BASE_URL ?>/admin/categories.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'categories.php') ? 'active' : '' ?>">
                <i class="fas fa-tags me-2 text-success"></i> Job Categories
            </a>
            <a href="<?= BASE_URL ?>/admin/applications.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 <?= ($currentScript == 'applications.php') ? 'active' : '' ?>">
                <i class="fas fa-file-invoice me-2 text-danger"></i> All Applications
            </a>
        <?php endif; ?>
        
        <div class="dropdown-divider my-2"></div>
        <a href="<?= BASE_URL ?>/auth/logout.php" class="list-group-item list-group-item-action border-0 px-3 py-2.5 text-danger">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>
</div>
