<?php
/**
 * JobConnect - Admin Job Categories CRUD
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole('admin');

$db = getDB();
$errors = [];

// Handle Create Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!verifyCsrfToken()) {
        $errors[] = "Security token check failed.";
    } else {
        $name = sanitizeInput($_POST['name'] ?? '');
        $icon = sanitizeInput($_POST['icon_class'] ?? 'fas fa-briefcase');
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));

        if (empty($name)) {
            $errors[] = "Category name is required.";
        } else {
            // Check duplicate
            $stmtCheck = $db->prepare("SELECT id FROM categories WHERE name = :name OR slug = :slug");
            $stmtCheck->execute(['name' => $name, 'slug' => $slug]);
            if ($stmtCheck->fetch()) {
                $errors[] = "Category already exists.";
            } else {
                $stmtAdd = $db->prepare("INSERT INTO categories (name, slug, icon_class) VALUES (:name, :slug, :icon)");
                $stmtAdd->execute(['name' => $name, 'slug' => $slug, 'icon' => $icon]);
                setFlash('success', 'Job category "' . e($name) . '" added successfully!');
                header("Location: " . BASE_URL . "/admin/categories.php");
                exit;
            }
        }
    }
}

// Handle Delete Category
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $catId = (int)$_GET['id'];
    
    // Check if jobs are using this category
    $stmtJobs = $db->prepare("SELECT COUNT(*) FROM jobs WHERE category_id = :cid");
    $stmtJobs->execute(['cid' => $catId]);
    if ($stmtJobs->fetchColumn() > 0) {
        setFlash('error', 'Cannot delete category that contains active job postings. Reassign jobs first.');
    } else {
        $stmtDel = $db->prepare("DELETE FROM categories WHERE id = :id");
        $stmtDel->execute(['id' => $catId]);
        setFlash('success', 'Category deleted successfully.');
    }
    header("Location: " . BASE_URL . "/admin/categories.php");
    exit;
}

// Fetch all categories with job counts
$categories = $db->query("
    SELECT c.*, COUNT(j.id) as job_count
    FROM categories c
    LEFT JOIN jobs j ON c.id = j.category_id
    GROUP BY c.id
    ORDER BY c.name ASC
")->fetchAll();

$pageTitle = "Job Categories - Admin Panel";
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
            <!-- Add Category Modal Trigger -->
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                <div class="card-header bg-gradient-primary text-white p-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="fw-bold mb-1"><i class="fas fa-tags me-2"></i>Job Categories Management</h4>
                        <p class="mb-0 text-white-50">Create, edit, or remove industry sectors and icon associations.</p>
                    </div>
                    <button class="btn btn-light text-primary font-heading fw-bold rounded-pill px-3 py-2" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="fas fa-plus-circle me-1"></i> Add Category
                    </button>
                </div>

                <div class="card-body p-0">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger m-3">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= e($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light fs-xs text-uppercase text-muted">
                                <tr>
                                    <th class="ps-4">Icon & Name</th>
                                    <th>Slug</th>
                                    <th>Jobs Count</th>
                                    <th>Created Date</th>
                                    <th class="text-end pe-4">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $cat): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center">
                                                <div class="category-icon-wrapper me-3 mb-0" style="width: 36px; height: 36px; font-size: 16px;">
                                                    <i class="<?= e($cat['icon_class']) ?>"></i>
                                                </div>
                                                <h6 class="fw-bold mb-0 text-dark"><?= e($cat['name']) ?></h6>
                                            </div>
                                        </td>
                                        <td class="small text-muted"><code><?= e($cat['slug']) ?></code></td>
                                        <td>
                                            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-1 rounded-pill fw-bold">
                                                <?= $cat['job_count'] ?> Jobs
                                            </span>
                                        </td>
                                        <td class="small text-muted"><?= date('M d, Y', strtotime($cat['created_at'])) ?></td>
                                        <td class="text-end pe-4">
                                            <a href="<?= BASE_URL ?>/admin/categories.php?action=delete&id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger" data-confirm="Are you sure you want to delete this category?" title="Delete">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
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

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <div class="modal-header bg-gradient-primary text-white p-4">
                <h5 class="modal-title fw-bold"><i class="fas fa-folder-plus me-2"></i>Add New Job Category</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <div class="modal-body p-4">
                    <?= csrfField() ?>
                    <input type="hidden" name="add_category" value="1">

                    <div class="mb-3">
                        <label for="cat_name" class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="cat_name" class="form-control" placeholder="e.g. Artificial Intelligence & ML" required>
                    </div>

                    <div class="mb-3">
                        <label for="icon_class" class="form-label fw-semibold">Font Awesome Icon Class</label>
                        <input type="text" name="icon_class" id="icon_class" class="form-control" placeholder="e.g. fas fa-brain" value="fas fa-briefcase">
                        <div class="form-text">Example: <code>fas fa-code</code>, <code>fas fa-chart-line</code>, <code>fas fa-paint-brush</code></div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-3">
                    <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Create Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
