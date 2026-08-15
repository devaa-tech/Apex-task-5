<?php
/**
 * JobConnect - Common Header
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? SITE_NAME . ' - ' . SITE_TAGLINE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    
    <!-- Meta tags for SEO -->
    <meta name="description" content="JobConnect is a modern recruitment portal connecting top talent with career opportunities. Real-time search, instant application tracking, and recruiter dashboards.">
    <meta name="keywords" content="jobs, recruitment, career, employment, job search, hiring, portal">
    <meta name="author" content="JobConnect Team">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- Google Fonts: Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap" rel="stylesheet">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">

<!-- Global Navigation Bar -->
<?php include __DIR__ . '/navbar.php'; ?>

<!-- Flash Message Notifications -->
<div class="container mt-3">
    <?php displayFlash(); ?>
</div>
