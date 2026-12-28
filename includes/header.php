<?php
// Inclusion automatique de la configuration globale
require_once __DIR__ . '/../config.php';

// Définition dynamique des titres et métas SEO
$page_title = $page_title ?? $site_settings['site_name'];
$meta_description = $meta_description ?? $site_settings['site_slogan'];
$active_menu = $active_menu ?? 'accueil';

// URL canonique auto-référentielle (sans query string)
$canonical_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$canonical_url = rtrim(BASE_URL, '/') . '/' . ltrim($canonical_path, '/');
if ($canonical_url !== rtrim(BASE_URL, '/') . '/') {
    $canonical_url = rtrim($canonical_url, '/');
}

// Image Open Graph : logo du site si configuré, sinon logo par défaut
$og_image_url = '';
$safeOgLogo = safe_upload_path($site_settings['site_logo'] ?? '');
if ($safeOgLogo !== '' && file_exists(UPLOAD_DIR . $safeOgLogo)) {
    $og_image_url = upload_url_for($safeOgLogo);
} elseif (file_exists(UPLOAD_DIR . 'logo.png')) {
    $og_image_url = UPLOAD_URL . 'logo.png';
}

$site_name_safe = sanitize($site_settings['site_name']);
$site_email = $site_settings['contact_email'] ?? 'contact@cacsup-senegal.org';
$jsonld_graph = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Organization',
            '@id' => rtrim(BASE_URL, '/') . '/#organization',
            'name' => $site_settings['site_name'],
            'url' => rtrim(BASE_URL, '/') . '/',
            'logo' => $og_image_url !== '' ? $og_image_url : null,
            'email' => $site_email,
            'telephone' => '+221771449475',
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => 'ICAGI Amadou Mahtar MBOW, Nord Foire',
                'addressLocality' => 'Dakar',
                'addressCountry' => 'SN',
            ],
        ],
        [
            '@type' => 'WebSite',
            '@id' => rtrim(BASE_URL, '/') . '/#website',
            'url' => rtrim(BASE_URL, '/') . '/',
            'name' => $site_settings['site_name'],
            'description' => $site_settings['site_slogan'],
            'inLanguage' => 'fr-SN',
            'publisher' => ['@id' => rtrim(BASE_URL, '/') . '/#organization'],
        ],
    ],
];
// Retirer les champs vides
$jsonld_graph['@graph'] = array_map(function ($node) {
    return array_filter($node, function ($v) { return $v !== null && $v !== ''; });
}, $jsonld_graph['@graph']);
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

    <!-- SEO : canonical, Open Graph, Twitter Card -->
    <link rel="canonical" href="<?= sanitize($canonical_url) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= $site_name_safe ?>">
    <meta property="og:title" content="<?= sanitize($page_title) ?> | <?= $site_name_safe ?>">
    <meta property="og:description" content="<?= sanitize($meta_description) ?>">
    <meta property="og:url" content="<?= sanitize($canonical_url) ?>">
    <?php if ($og_image_url !== ''): ?>
    <meta property="og:image" content="<?= sanitize($og_image_url) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:image" content="<?= sanitize($og_image_url) ?>">
    <?php else: ?>
    <meta name="twitter:card" content="summary">
    <?php endif; ?>
    <meta name="twitter:title" content="<?= sanitize($page_title) ?> | <?= $site_name_safe ?>">
    <meta name="twitter:description" content="<?= sanitize($meta_description) ?>">

    <!-- Données structurées schema.org (Organization + WebSite) -->
    <script type="application/ld+json"><?= json_encode($jsonld_graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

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
                    <p class="site-title"><?= sanitize($site_settings['site_name']) ?></p>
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
