<?php
/**
 * JobConnect - AJAX Bookmark / Save Job Handler
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode([
        'success'  => false,
        'redirect' => BASE_URL . '/auth/login.php',
        'message'  => 'Please sign in to save jobs.'
    ]);
    exit;
}

$userId = currentUser()['id'];
$jobId  = !empty($_POST['job_id']) ? (int)$_POST['job_id'] : 0;

if ($jobId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid Job ID.']);
    exit;
}

$db = getDB();

// Check if already saved
$stmt = $db->prepare("SELECT id FROM saved_jobs WHERE user_id = :uid AND job_id = :jid");
$stmt->execute(['uid' => $userId, 'jid' => $jobId]);
$existing = $stmt->fetch();

if ($existing) {
    // Remove bookmark
    $stmtDel = $db->prepare("DELETE FROM saved_jobs WHERE id = :id");
    $stmtDel->execute(['id' => $existing['id']]);
    echo json_encode(['success' => true, 'saved' => false, 'message' => 'Job removed from saved items.']);
} else {
    // Add bookmark
    $stmtAdd = $db->prepare("INSERT INTO saved_jobs (user_id, job_id) VALUES (:uid, :jid)");
    $stmtAdd->execute(['uid' => $userId, 'jid' => $jobId]);
    echo json_encode(['success' => true, 'saved' => true, 'message' => 'Job saved to your bookmarks!']);
}
