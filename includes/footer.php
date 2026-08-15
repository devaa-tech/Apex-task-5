<?php
/**
 * JobConnect - Global Footer Component
 */
?>
<footer class="bg-dark text-white mt-auto py-5 border-top border-secondary">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="d-flex align-items-center mb-3">
                    <i class="fas fa-briefcase text-primary fs-3 me-2"></i>
                    <span class="fw-bold fs-4 text-white">Job<span class="text-primary">Connect</span></span>
                </div>
                <p class="text-white-50 small mb-3">
                    JobConnect is a premium, full-stack recruitment portal bridging job seekers and recruiters with real-time job matching, secure application tracking, and automated candidate evaluation.
                </p>
                <div class="d-flex gap-2">
                    <a href="#" class="btn btn-outline-light btn-sm rounded-circle" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm rounded-circle" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm rounded-circle" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm rounded-circle" aria-label="GitHub"><i class="fab fa-github"></i></a>
                </div>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="text-white fw-bold mb-3">For Job Seekers</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="<?= BASE_URL ?>/jobs.php" class="text-white-50 text-decoration-none">Browse Jobs</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/auth/register.php?role=seeker" class="text-white-50 text-decoration-none">Create Account</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/seeker/dashboard.php" class="text-white-50 text-decoration-none">Dashboard</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/seeker/saved_jobs.php" class="text-white-50 text-decoration-none">Saved Jobs</a></li>
                </ul>
            </div>

            <div class="col-lg-2 col-md-6">
                <h6 class="text-white fw-bold mb-3">For Recruiters</h6>
                <ul class="list-unstyled small">
                    <li class="mb-2"><a href="<?= BASE_URL ?>/recruiter/add_job.php" class="text-white-50 text-decoration-none">Post a Job</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/auth/register.php?role=recruiter" class="text-white-50 text-decoration-none">Employer Register</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/recruiter/dashboard.php" class="text-white-50 text-decoration-none">Recruiter Portal</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>/recruiter/applications.php" class="text-white-50 text-decoration-none">Candidates</a></li>
                </ul>
            </div>

            <div class="col-lg-4 col-md-6">
                <h6 class="text-white fw-bold mb-3">Project Capstone Info</h6>
                <p class="text-white-50 small mb-2"><i class="fas fa-university me-2 text-primary"></i> Internship Task 5 Final Project</p>
                <p class="text-white-50 small mb-2"><i class="fas fa-code me-2 text-info"></i> Core PHP 8, MySQL (PDO), AJAX, Bootstrap 5</p>
                <p class="text-white-50 small mb-0"><i class="fas fa-shield-alt me-2 text-success"></i> OTP Authentication & Role-Based Control</p>
            </div>
        </div>

        <hr class="my-4 border-secondary">

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center small text-white-50">
            <p class="mb-0">&copy; <?= date('Y') ?> JobConnect Portal. All rights reserved.</p>
            <p class="mb-0">Designed & Developed for Internship Task 5 Capstone.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Chart.js CDN for Analytics -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
