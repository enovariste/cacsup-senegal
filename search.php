<?php
/**
 * Page de Résultats de Recherche - CACSUP Sénégal
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/models/Article.php';

$query = isset($_GET['q']) ? trim($_GET['q']) : '';

$articleModel = new Article($pdo);
$searchResults = [];

if (!empty($query)) {
    $searchResults = $articleModel->search($query);
}

$page_title = "Résultats de recherche pour '" . sanitize($query) . "'";
include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="mb-4">
        <h1 class="fw-bold text-success border-bottom pb-3">
            <i class="fas fa-search me-2"></i> Résultats de recherche
        </h1>
        <p class="text-muted">
            Recherche effectuée pour : <strong>"<?= sanitize($query) ?>"</strong> (<?= count($searchResults) ?> résultat(s) trouvé(s))
        </p>
    </div>

    <!-- Re-search bar -->
    <div class="row mb-5">
        <div class="col-md-8">
            <form action="<?= BASE_URL ?>search.php" method="GET" class="d-flex gap-2">
                <input type="text" name="q" class="form-control" value="<?= sanitize($query) ?>" placeholder="Rechercher..." required>
                <button type="submit" class="btn btn-success"><i class="fas fa-search"></i> Rechercher</button>
            </form>
        </div>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php if (!empty($searchResults)): ?>
            <?php foreach ($searchResults as $article): ?>
                <div class="col">
                    <div class="card-article">
                        <div class="card-article-img-wrapper">
                            <span class="badge-category"><?= sanitize($article['category_name']) ?></span>
                            <?php 
                            $safeArticleImage = safe_upload_path($article['featured_image'] ?? '');
                            $img_path = ($safeArticleImage !== '' && file_exists(UPLOAD_DIR . $safeArticleImage))
                                ? upload_url_for($safeArticleImage)
                                : UPLOAD_URL . 'default-article.jpg';
                            ?>
                            <img src="<?= $img_path ?>" alt="<?= sanitize($article['title']) ?>" class="card-article-img">
                        </div>
                        <div class="card-article-body">
                            <div class="card-article-date">
                                <i class="far fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($article['date_published'])) ?>
                            </div>
                            <h3 class="card-article-title">
                                <a href="<?= BASE_URL ?>article/<?= sanitize($article['slug']) ?>"><?= sanitize($article['title']) ?></a>
                            </h3>
                            <div class="card-article-excerpt justified-text" style="text-align: justify;">
                                <?= sanitize(mb_strimwidth(strip_tags($article['excerpt'] ?: $article['content']), 0, 110, '...')) ?>
                            </div>
                            <a href="<?= BASE_URL ?>article/<?= sanitize($article['slug']) ?>" class="btn-read-more">
                                Lire la suite <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i> Aucun article ne correspond à votre recherche. Veuillez essayer avec d'autres termes.
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
