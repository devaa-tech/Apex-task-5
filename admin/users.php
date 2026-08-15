<?php
/**
 * JobConnect - Admin User Accounts Management
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$db = getDB();
$currentAdminId = currentUser()['id'];

// Handle Toggle Active Status
if (isset($_GET['action']) && $_GET['action'] === 'toggle_active' && isset($_GET['id'])) {
    $targetId = (int)$_GET['id'];
    if ($targetId === $currentAdminId) {
        setFlash('error', 'You cannot deactivate your own admin account!');
    } else {
        $stmtFind = $db->prepare("SELECT is_active, full_name FROM users WHERE id = :id");
        $stmtFind->execute(['id' => $targetId]);
        $user = $stmtFind->fetch();

        if ($user) {
            $newStatus = ($user['is_active'] == 1) ? 0 : 1;
            $stmtUp = $db->prepare("UPDATE users SET is_active = :status WHERE id = :id");
            $stmtUp->execute(['status' => $newStatus, 'id' => $targetId]);
            setFlash('success', "Account for " . e($user['full_name']) . " " . ($newStatus ? "activated" : "deactivated") . ".");
        }
    }
    header("Location: " . BASE_URL . "/admin/users.php");
    exit;
}

// Handle Delete User Request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $targetId = (int)$_GET['id'];
    if ($targetId === $currentAdminId) {
        setFlash('error', 'You cannot delete your own admin account!');
    } else {
        $stmtDel = $db->prepare("DELETE FROM users WHERE id = :id");
        $stmtDel->execute(['id' => $targetId]);
        setFlash('success', 'User account permanently deleted.');
    }
    header("Location: " . BASE_URL . "/admin/users.php");
    exit;
}

// Handle Role Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_role'])) {
    if (verifyCsrfToken()) {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $newRole  = sanitizeInput($_POST['role'] ?? 'seeker');

        if (in_array($newRole, ['seeker', 'recruiter', 'admin']) && $targetId !== $currentAdminId) {
            $stmtUpRole = $db->prepare("UPDATE users SET role = :role WHERE id = :id");
            $stmtUpRole->execute(['role' => $newRole, 'id' => $targetId]);
            setFlash('success', 'User role updated to ' . ucfirst($newRole) . '.');
        }
    }
    header("Location: " . BASE_URL . "/admin/users.php");
    exit;
}

// Fetch All Users
$stmtUsers = $db->query("
    SELECT u.*, p.company_name, p.location
    FROM users u
    LEFT JOIN profiles p ON u.id = p.user_id
    ORDER BY u.created_at DESC
");
$users = $stmtUsers->fetchAll();

$pageTitle = "Manage Users - Admin Panel";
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
                        <h4 class="fw-bold mb-1"><i class="fas fa-users me-2"></i>User Accounts Management</h4>
                        <p class="mb-0 text-white-50">Activate/deactivate users, assign roles, and manage permissions.</p>
                    </div>
                    <span class="badge bg-white text-primary fs-6 px-3 py-2 fw-bold rounded-pill">
                        <?= count($users) ?> Total Accounts
                    </span>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light fs-xs text-uppercase text-muted">
                                <tr>
                                    <th class="ps-4">User Details</th>
                                    <th>Role</th>
                                    <th>Verified</th>
                                    <th>Active Status</th>
                                    <th>Joined Date</th>
                                    <th class="text-end pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <h6 class="fw-bold mb-0 text-dark"><?= e($u['full_name']) ?></h6>
                                            <small class="text-muted"><?= e($u['email']) ?> • <?= e($u['phone']) ?></small>
                                        </td>
                                        <td>
                                            <form action="" method="POST" class="d-inline-block">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="change_role" value="1">
                                                <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                                <select name="role" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()" <?= ($u['id'] === $currentAdminId) ? 'disabled' : '' ?>>
                                                    <option value="seeker" <?= ($u['role'] === 'seeker') ? 'selected' : '' ?>>Seeker</option>
                                                    <option value="recruiter" <?= ($u['role'] === 'recruiter') ? 'selected' : '' ?>>Recruiter</option>
                                                    <option value="admin" <?= ($u['role'] === 'admin') ? 'selected' : '' ?>>Admin</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td>
                                            <?php if ($u['is_verified']): ?>
                                                <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Verified</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i> Unverified</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($u['is_active']): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Deactivated</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small text-muted"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                        <td class="text-end pe-4">
                                            <?php if ($u['id'] !== $currentAdminId): ?>
                                                <a href="<?= BASE_URL ?>/admin/users.php?action=toggle_active&id=<?= $u['id'] ?>" class="btn btn-sm <?= $u['is_active'] ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="Toggle Active State">
                                                    <i class="fas <?= $u['is_active'] ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                                                </a>
                                                <a href="<?= BASE_URL ?>/admin/users.php?action=delete&id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Are you sure you want to permanently delete this user account?" title="Delete User">
                                                    <i class="fas fa-trash-alt"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted">You</span>
                                            <?php endif; ?>
                                        </td>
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
