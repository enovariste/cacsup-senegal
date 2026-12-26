<?php
// Inclusion automatique de la configuration globale
require_once __DIR__ . '/../config.php';

// Définition dynamique des titres et métas SEO
$page_title = $page_title ?? $site_settings['site_name'];
$meta_description = $meta_description ?? $site_settings['site_slogan'];
$active_menu = $active_menu ?? 'accueil';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= sanitize($meta_description) ?>">
    <title><?= sanitize($page_title) ?> | <?= sanitize($site_settings['site_name']) ?></title>

    <!-- Favicon Dynamique -->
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
    <!-- Lightbox2 CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css" rel="stylesheet">
    
    <!-- CSS Personnalisé -->
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>

<div class="main-wrapper">
    <!-- Header Statique : Logo & Slogan Centrés -->
    <header class="top-header text-center">
        <div class="container">
            <a href="<?= BASE_URL ?>" class="text-decoration-none">
                <?php $safeSiteLogo = safe_upload_path($site_settings['site_logo'] ?? ''); ?>
                <?php if ($safeSiteLogo !== '' && file_exists(UPLOAD_DIR . $safeSiteLogo)): ?>
                    <img src="<?= upload_url_for($safeSiteLogo) ?>" alt="<?= sanitize($site_settings['site_name']) ?>" class="site-logo-img mb-2">
                <?php else: ?>
                    <h1 class="site-title"><?= sanitize($site_settings['site_name']) ?></h1>
                <?php endif; ?>
            </a>
            <p class="site-slogan"><?= sanitize($site_settings['site_slogan']) ?></p>
        </div>
    </header>

    <!-- Barre de Navigation Verte Full-Width (#2E7D32) -->
    <nav class="navbar navbar-expand-lg main-navbar sticky-top">
        <div class="container">
            <button class="navbar-toggler my-2 ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#oceanNav" aria-controls="oceanNav" aria-expanded="false" aria-label="Basculer la navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-center" id="oceanNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link <?= ($active_menu === 'accueil') ? 'active' : '' ?>" href="<?= BASE_URL ?>">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($active_menu === 'mot-du-president') ? 'active' : '' ?>" href="<?= BASE_URL ?>page/mot-du-president">Mot du Président</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($active_menu === 'mot-du-president-d-honneur') ? 'active' : '' ?>" href="<?= BASE_URL ?>page/mot-du-president-d-honneur">Mot du président d'honneur</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($active_menu === 'nos-activites') ? 'active' : '' ?>" href="<?= BASE_URL ?>page/nos-activites">Nos activités</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($active_menu === 'qui-sommes-nous') ? 'active' : '' ?>" href="<?= BASE_URL ?>page/qui-sommes-nous">Qui sommes-nous?</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($active_menu === 'mediatheque') ? 'active' : '' ?>" href="<?= BASE_URL ?>mediatheque.php">Médiathèque</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($active_menu === 'seminaires-formations') ? 'active' : '' ?>" href="<?= BASE_URL ?>seminaires-formations">Séminaires & Formations</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($active_menu === 'contact') ? 'active' : '' ?>" href="<?= BASE_URL ?>page/contact">Contact</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
