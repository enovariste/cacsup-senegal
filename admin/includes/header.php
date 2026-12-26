<?php
/**
 * Back-Office Administration - En-tête / Header
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../models/User.php';

// Vérification de la session administrateur
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ' . BASE_URL . 'admin/login.php');
    exit;
}

$admin_user = $_SESSION['admin_username'] ?? 'admin';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration | <?= sanitize($site_settings['site_name']) ?></title>

    <!-- Favicon -->
    <?php 
    $safeFaviconPath = safe_upload_path($site_settings['favicon_path'] ?? '');
    $favicon_url = ($safeFaviconPath !== '' && file_exists(UPLOAD_DIR . $safeFaviconPath))
        ? upload_url_for($safeFaviconPath)
        : BASE_URL . 'assets/img/favicon.png';
    ?>
    <link rel="icon" type="image/x-icon" href="<?= $favicon_url ?>">

    <!-- Bootstrap 5 CSS CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    
    <!-- TinyMCE WYSIWYG CDN -->
    <script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>

    <style>
        :root {
            --admin-green: #0F2A4A;
            --admin-dark: #07192E;
        }
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .admin-sidebar {
            background-color: var(--admin-dark);
            min-height: 100vh;
            color: #ffffff;
        }
        .admin-sidebar .nav-link {
            color: #c2c7d0;
            padding: 12px 20px;
            font-weight: 500;
            border-radius: 5px;
            margin-bottom: 4px;
            transition: all 0.2s;
        }
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            color: #ffffff;
            background-color: var(--admin-green);
        }
        .admin-header {
            background-color: #ffffff;
            border-bottom: 1px solid #e3e6f0;
            padding: 15px 30px;
        }
        .tox-tinymce {
            border-radius: 8px !important;
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigation -->
        <div class="col-md-3 col-lg-2 admin-sidebar p-3 d-flex flex-column">
            <div class="text-center py-3 border-bottom border-secondary mb-4">
                <a href="<?= BASE_URL ?>admin/index.php" class="text-white text-decoration-none fw-bold fs-5">
                    <i class="fas fa-leaf text-success me-2"></i> ADMIN CACSUP
                </a>
            </div>

            <ul class="nav nav-pills flex-column mb-auto">
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/index.php" class="nav-link <?= ($current_page === 'index.php') ? 'active' : '' ?>">
                        <i class="fas fa-tachometer-alt me-2"></i> Tableau de bord
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/articles.php" class="nav-link <?= ($current_page === 'articles.php') ? 'active' : '' ?>">
                        <i class="fas fa-newspaper me-2"></i> Gérer les Articles
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/pages.php" class="nav-link <?= ($current_page === 'pages.php') ? 'active' : '' ?>">
                        <i class="fas fa-file-alt me-2"></i> Pages Fixes
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/categories.php" class="nav-link <?= ($current_page === 'categories.php') ? 'active' : '' ?>">
                        <i class="fas fa-tags me-2"></i> Catégories
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/gallery.php" class="nav-link <?= ($current_page === 'gallery.php') ? 'active' : '' ?>">
                        <i class="fas fa-images me-2"></i> Galerie Photos
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/mediatheque.php" class="nav-link <?= ($current_page === 'mediatheque.php') ? 'active' : '' ?>">
                        <i class="fas fa-video me-2"></i> Médiathèque
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/partners.php" class="nav-link <?= ($current_page === 'partners.php') ? 'active' : '' ?>">
                        <i class="fas fa-handshake me-2"></i> Partenaires
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/events.php" class="nav-link <?= ($current_page === 'events.php') ? 'active' : '' ?>">
                        <i class="fas fa-calendar-alt me-2"></i> Événements
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/recommendations.php" class="nav-link <?= ($current_page === 'recommendations.php') ? 'active' : '' ?>">
                        <i class="fas fa-graduation-cap me-2"></i> Recommandations
                    </a>
                </li>
                <li class="nav-item">
                    <a href="<?= BASE_URL ?>admin/settings.php" class="nav-link <?= ($current_page === 'settings.php') ? 'active' : '' ?>">
                        <i class="fas fa-cog me-2"></i> Paramètres du Site
                    </a>
                </li>
            </ul>

            <hr class="text-secondary">
            
            <div class="d-flex flex-column gap-2 mb-3">
                <a href="<?= BASE_URL ?>admin/profile.php" class="nav-link text-warning px-2">
                    <i class="fas fa-user-shield me-2"></i> Profil Admin
                </a>
                <a href="<?= BASE_URL ?>" target="_blank" class="nav-link text-info px-2">
                    <i class="fas fa-external-link-alt me-2"></i> Voir le site Front
                </a>
                <form action="<?= BASE_URL ?>admin/logout.php" method="POST" class="mt-2">
                    <input type="hidden" name="csrf_token" value="<?= sanitize(generate_csrf_token()) ?>">
                    <button type="submit" class="btn btn-danger btn-sm text-start w-100"><i class="fas fa-sign-out-alt me-2"></i> Déconnexion</button>
                </form>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="col-md-9 col-lg-10 p-0">
            <div class="admin-header d-flex justify-content-between align-items-center">
                <h4 class="m-0 text-secondary">Espace de Gestion Back-Office</h4>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-success py-2 px-3"><i class="fas fa-user me-1"></i> Connecté en tant que: <strong><?= sanitize($admin_user) ?></strong></span>
                </div>
            </div>
            <div class="p-4">
