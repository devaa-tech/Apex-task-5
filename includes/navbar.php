<?php
/**
 * JobConnect - Responsive Navbar
 */
$user = currentUser();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top shadow-sm main-navbar">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>/index.php">
            <div class="brand-icon me-2">
                <i class="fas fa-briefcase text-primary"></i>
            </div>
            <span class="fw-bold tracking-tight text-white fs-4">Job<span class="text-primary">Connect</span></span>
        </a>
        
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">
                        <i class="fas fa-home me-1"></i> Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= (basename($_SERVER['PHP_SELF']) == 'jobs.php') ? 'active' : '' ?>" href="<?= BASE_URL ?>/jobs.php">
                        <i class="fas fa-search me-1"></i> Browse Jobs
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center">
                <?php if ($user): ?>
                    <!-- Role-Specific Action Button -->
                    <?php if ($user['role'] === 'recruiter'): ?>
                        <li class="nav-item me-lg-2">
                            <a class="btn btn-outline-primary btn-sm rounded-pill px-3 my-1 my-lg-0" href="<?= BASE_URL ?>/recruiter/add_job.php">
                                <i class="fas fa-plus-circle me-1"></i> Post a Job
                            </a>
                        </li>
                    <?php endif; ?>

                    <!-- User Dropdown Menu -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center text-white" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="avatar-circle bg-primary text-white rounded-circle me-2 d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 14px;">
                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                            </div>
                            <span><?= e($user['name']) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="userDropdown">
                            <li class="dropdown-header text-uppercase fs-xs fw-semibold text-muted">
                                Role: <?= e(ucfirst($user['role'])) ?>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            
                            <?php if ($user['role'] === 'admin'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/dashboard.php"><i class="fas fa-tachometer-alt me-2 text-primary"></i> Admin Panel</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/users.php"><i class="fas fa-users me-2 text-info"></i> Manage Users</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/jobs.php"><i class="fas fa-tasks me-2 text-warning"></i> Moderate Jobs</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/categories.php"><i class="fas fa-tags me-2 text-success"></i> Categories</a></li>
                            <?php elseif ($user['role'] === 'recruiter'): ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/recruiter/dashboard.php"><i class="fas fa-chart-line me-2 text-primary"></i> Recruiter Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/recruiter/jobs.php"><i class="fas fa-briefcase me-2 text-info"></i> My Job Listings</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/recruiter/applications.php"><i class="fas fa-file-invoice me-2 text-success"></i> Candidate Applications</a></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seeker/dashboard.php"><i class="fas fa-columns me-2 text-primary"></i> Seeker Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seeker/profile.php"><i class="fas fa-user-edit me-2 text-info"></i> Edit Profile & Resume</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seeker/applications.php"><i class="fas fa-paper-plane me-2 text-success"></i> My Applications</a></li>
                                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seeker/saved_jobs.php"><i class="fas fa-bookmark me-2 text-warning"></i> Saved Jobs</a></li>
                            <?php endif; ?>
                            
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= BASE_URL ?>/auth/login.php"><i class="fas fa-sign-in-alt me-1"></i> Sign In</a>
                    </li>
                    <li class="nav-item ms-lg-2">
                        <a class="btn btn-primary btn-sm rounded-pill px-3 my-1 my-lg-0 fw-semibold" href="<?= BASE_URL ?>/auth/register.php">
                            <i class="fas fa-user-plus me-1"></i> Register
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
