<?php
/**
 * JobConnect - Job Application Submission Handler
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Enforce Seeker Role
requireRole('seeker');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: " . BASE_URL . "/jobs.php");
    exit;
}

if (!verifyCsrfToken()) {
    setFlash('error', 'Security verification failed. Please try again.');
    header("Location: " . BASE_URL . "/jobs.php");
    exit;
}

$seekerId    = currentUser()['id'];
$jobId       = !empty($_POST['job_id']) ? (int)$_POST['job_id'] : 0;
$coverLetter = sanitizeInput($_POST['cover_letter'] ?? '');

if ($jobId <= 0) {
    setFlash('error', 'Invalid job post specified.');
    header("Location: " . BASE_URL . "/jobs.php");
    exit;
}

$db = getDB();

// 1. Verify Job exists and is active
$stmtJob = $db->prepare("SELECT id, title, deadline, status FROM jobs WHERE id = :id");
$stmtJob->execute(['id' => $jobId]);
$job = $stmtJob->fetch();

if (!$job || $job['status'] !== 'active' || date('Y-m-d') > $job['deadline']) {
    setFlash('error', 'This job posting is no longer active or the application deadline has passed.');
    header("Location: " . BASE_URL . "/job_details.php?id=" . $jobId);
    exit;
}

// 2. Duplicate Application Check
$stmtCheck = $db->prepare("SELECT id FROM applications WHERE job_id = :jid AND seeker_id = :sid");
$stmtCheck->execute(['jid' => $jobId, 'sid' => $seekerId]);
if ($stmtCheck->fetch()) {
    setFlash('warning', 'You have already applied for this job!');
    header("Location: " . BASE_URL . "/job_details.php?id=" . $jobId);
    exit;
}

// 3. Handle Resume File
$resumeFileName = null;
$allowedMimes = [
    'application/pdf'   => 'pdf',
    'application/msword' => 'doc',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'
];

if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
    $uploadResult = uploadFile($_FILES['resume'], RESUME_DIR, $allowedMimes, 5242880); // 5MB limit
    if (!$uploadResult['success']) {
        setFlash('error', 'Resume upload error: ' . $uploadResult['error']);
        header("Location: " . BASE_URL . "/job_details.php?id=" . $jobId);
        exit;
    }
    $resumeFileName = $uploadResult['filename'];

    // Also update seeker profile default resume
    $stmtUpProf = $db->prepare("UPDATE profiles SET resume_file = :resume WHERE user_id = :uid");
    $stmtUpProf->execute(['resume' => $resumeFileName, 'uid' => $seekerId]);

} else {
    // Check if seeker already has a default profile resume
    $stmtProf = $db->prepare("SELECT resume_file FROM profiles WHERE user_id = :uid");
    $stmtProf->execute(['uid' => $seekerId]);
    $prof = $stmtProf->fetch();

    if ($prof && !empty($prof['resume_file'])) {
        $resumeFileName = $prof['resume_file'];
    } else {
        setFlash('error', 'Please upload a PDF or Word document resume to apply.');
        header("Location: " . BASE_URL . "/job_details.php?id=" . $jobId);
        exit;
    }
}

// 4. Insert Application Record
try {
    $stmtInsert = $db->prepare("
        INSERT INTO applications (job_id, seeker_id, resume_file, cover_letter, status)
        VALUES (:jid, :sid, :resume, :cover, 'pending')
    ");
    $stmtInsert->execute([
        'jid'    => $jobId,
        'sid'    => $seekerId,
        'resume' => $resumeFileName,
        'cover'  => $coverLetter
    ]);

    setFlash('success', 'Your application for "' . e($job['title']) . '" was submitted successfully!');
    header("Location: " . BASE_URL . "/seeker/applications.php");
    exit;

} catch (PDOException $e) {
    if ($e->getCode() == 23000) { // Integrity constraint violation (duplicate key)
        setFlash('warning', 'You have already applied for this job!');
    } else {
        setFlash('error', 'Failed to process application. Please try again.');
    }
    header("Location: " . BASE_URL . "/job_details.php?id=" . $jobId);
    exit;
}
