<?php
/**
 * Affichage d'un article - CACSUP Sénégal
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/models/Article.php';

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

$articleModel = new Article($pdo);
$article = $articleModel->getBySlug($slug);

if (!$article) {
    header("HTTP/1.0 404 Not Found");
    $page_title = "Article non trouvé";
    include __DIR__ . '/includes/header.php';
    echo '<div class="container my-5 text-center"><h2>Article non trouvé</h2><p>L\'article que vous recherchez n\'existe pas ou a été déplacé.</p><a href="' . BASE_URL . '" class="btn btn-success">Retour à l\'accueil</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$page_title = $article['title'];
$meta_description = mb_strimwidth(strip_tags($article['excerpt'] ?: $article['content']), 0, 150, '...');

include __DIR__ . '/includes/header.php';

$article_url = rtrim(BASE_URL, '/') . '/article/' . rawurlencode($article['slug']);
$article_jsonld = [
    '@context' => 'https://schema.org',
    '@type' => 'Article',
    'headline' => $article['title'],
    'description' => mb_strimwidth(strip_tags($article['excerpt'] ?: $article['content']), 0, 300, '...'),
    'url' => $article_url,
    'datePublished' => !empty($article['date_published']) ? date('c', strtotime($article['date_published'])) : null,
    'dateModified' => !empty($article['date_published']) ? date('c', strtotime($article['date_published'])) : null,
    'inLanguage' => 'fr-SN',
    'author' => ['@type' => 'Organization', 'name' => $site_settings['site_name'], 'url' => rtrim(BASE_URL, '/') . '/'],
    'publisher' => ['@id' => rtrim(BASE_URL, '/') . '/#organization'],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $article_url],
];
$article_jsonld = array_filter($article_jsonld, function ($v) { return $v !== null && $v !== ''; });
?>
<script type="application/ld+json"><?= json_encode($article_jsonld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Navigation breadcrumb -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Accueil</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= sanitize($article['category_name']) ?></li>
                </ol>
            </nav>

            <article class="bg-white p-4 p-md-5 border rounded-3 shadow-sm">
                <!-- En-tête de l'article -->
                <div class="mb-4">
                    <span class="badge bg-success mb-2"><?= sanitize($article['category_name']) ?></span>
                    <h1 class="fw-bold display-6 text-success"><?= sanitize($article['title']) ?></h1>
                    
                    <div class="d-flex flex-wrap gap-4 text-muted border-bottom pb-3 mt-3">
                        <span><i class="far fa-calendar-alt me-1"></i> Publié le <?= date('d/m/Y', strtotime($article['date_published'])) ?></span>
                        <span><i class="far fa-user me-1"></i> Par <?= sanitize($article['author']) ?></span>
                    </div>
                </div>

                <!-- Image mise en avant -->
                <?php if (($safeImagePath = safe_upload_path($article['featured_image'] ?? '')) !== '' && file_exists(UPLOAD_DIR . $safeImagePath)): ?>
                    <div class="text-center mb-4">
                        <img src="<?= upload_url_for($safeImagePath) ?>" alt="<?= sanitize($article['title']) ?>" class="img-fluid rounded-3 shadow-sm" style="max-height: 450px; width: 100%; object-fit: cover;">
                    </div>
                <?php endif; ?>

                <!-- Contenu de l'article avec TEXTE JUSTIFIÉ -->
                <div class="article-content justified-text" style="text-align: justify;">
                    <?= sanitize_rich_html($article['content']) ?>
                </div>

                <!-- Vidéo uploadée -->
                <?php if (($safeVideoPath = safe_upload_path($article['video_path'] ?? '')) !== '' && file_exists(UPLOAD_DIR . $safeVideoPath)): ?>
                    <div class="mt-5 pt-4 border-top">
                        <h3 class="fw-bold text-success mb-3"><i class="fas fa-video me-2"></i> Vidéo associée</h3>
                        <div class="ratio ratio-16x9">
                            <video controls class="rounded shadow-sm">
                                <source src="<?= upload_url_for($safeVideoPath) ?>">
                                Votre navigateur ne supporte pas la lecture vidéo.
                            </video>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Vidéo YouTube -->
                <?php if (!empty($article['youtube_url'])): ?>
                    <?php
                    $youtube_id = '';
                    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $article['youtube_url'], $matches)) {
                        $youtube_id = $matches[1];
                    }
                    ?>
                    <?php if ($youtube_id): ?>
                        <div class="mt-5 pt-4 border-top">
                            <h3 class="fw-bold text-success mb-3"><i class="fab fa-youtube me-2"></i> Vidéo YouTube</h3>
                            <div class="ratio ratio-16x9">
                                <iframe src="https://www.youtube.com/embed/<?= $youtube_id ?>" title="YouTube video" allowfullscreen></iframe>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Bouton Retour -->
                <div class="mt-5 pt-3 border-top d-flex justify-content-between align-items-center">
                    <a href="<?= BASE_URL ?>" class="btn btn-outline-success">
                        <i class="fas fa-arrow-left me-2"></i> Retour aux articles
                    </a>
                </div>
            </article>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
