<?php
/**
 * JobConnect - Dynamic Chart.js Analytics Data API (Real MySQL Queries)
 */
header('Content-Type: application/json');

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Only Admin & Recruiters can view analytics data
if (!isLoggedIn() || !in_array(currentUser()['role'], ['admin', 'recruiter'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized access']);
    exit;
}

try {
    $db = getDB();

    // 1. Applications Per Day (Last 7 Days)
    $stmtAppsDay = $db->query("
        SELECT DATE_FORMAT(applied_at, '%b %d') as date_label, COUNT(*) as count 
        FROM applications 
        WHERE applied_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(applied_at)
        ORDER BY applied_at ASC
    ");
    $appsPerDayData = $stmtAppsDay->fetchAll();
    
    $appsDayLabels = array_column($appsPerDayData, 'date_label');
    $appsDayCounts = array_map('intval', array_column($appsPerDayData, 'count'));

    // 2. Jobs Posted by Category
    $stmtCategory = $db->query("
        SELECT c.name as category_name, COUNT(j.id) as job_count
        FROM categories c
        LEFT JOIN jobs j ON c.id = j.category_id
        GROUP BY c.id
        ORDER BY job_count DESC
    ");
    $catData = $stmtCategory->fetchAll();
    $catLabels = array_column($catData, 'category_name');
    $catCounts = array_map('intval', array_column($catData, 'job_count'));

    // 3. Applications by Status
    $stmtStatus = $db->query("
        SELECT status, COUNT(*) as count
        FROM applications
        GROUP BY status
    ");
    $statusData = $stmtStatus->fetchAll();
    $statusLabels = array_map('ucfirst', array_column($statusData, 'status'));
    $statusCounts = array_map('intval', array_column($statusData, 'count'));

    // 4. Users Breakdown by Role
    $stmtRoles = $db->query("
        SELECT role, COUNT(*) as count
        FROM users
        GROUP BY role
    ");
    $roleData = $stmtRoles->fetchAll();
    $roleLabels = array_map('ucfirst', array_column($roleData, 'role'));
    $roleCounts = array_map('intval', array_column($roleData, 'count'));

    // 5. New User Registrations by Month (Current Year)
    $stmtRegs = $db->query("
        SELECT DATE_FORMAT(created_at, '%b') as month_label, COUNT(*) as count
        FROM users
        WHERE YEAR(created_at) = YEAR(CURDATE())
        GROUP BY MONTH(created_at)
        ORDER BY MONTH(created_at) ASC
    ");
    $regData = $stmtRegs->fetchAll();
    $regLabels = array_column($regData, 'month_label');
    $regCounts = array_map('intval', array_column($regData, 'count'));

    echo json_encode([
        'success' => true,
        'applications_per_day' => [
            'labels' => !empty($appsDayLabels) ? $appsDayLabels : ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'data'   => !empty($appsDayCounts) ? $appsDayCounts : [0, 0, 0, 0, 0, 0, 0]
        ],
        'jobs_by_category' => [
            'labels' => $catLabels,
            'data'   => $catCounts
        ],
        'applications_by_status' => [
            'labels' => !empty($statusLabels) ? $statusLabels : ['Pending', 'Shortlisted', 'Accepted', 'Rejected'],
            'data'   => !empty($statusCounts) ? $statusCounts : [0, 0, 0, 0]
        ],
        'users_by_role' => [
            'labels' => $roleLabels,
            'data'   => $roleCounts
        ],
        'registrations_by_month' => [
            'labels' => !empty($regLabels) ? $regLabels : [date('M')],
            'data'   => !empty($regCounts) ? $regCounts : [count($roleData)]
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
