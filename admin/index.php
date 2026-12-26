<?php
/**
 * Tableau de Bord Administrateur - CACSUP Sénégal
 */

include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Page.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Gallery.php';

$articleModel = new Article($pdo);
$pageModel = new Page($pdo);
$categoryModel = new Category($pdo);
$galleryModel = new Gallery($pdo);

$total_articles = $articleModel->count();
$total_pages = count($pageModel->getAll());
$total_categories = count($categoryModel->getAll());
$total_gallery = count($galleryModel->getAll(100));

$recent_articles = $articleModel->getLatest(5, 0);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-success mb-1">Tableau de Bord</h2>
        <p class="text-muted">Aperçu rapide de l'activité du site CACSUP Sénégal.</p>
    </div>
    <a href="<?= BASE_URL ?>admin/articles.php?action=add" class="btn btn-success">
        <i class="fas fa-plus me-1"></i> Nouvel Article
    </a>
</div>

<!-- Cartes Statistiques -->
<div class="row g-4 mb-5">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-success text-white">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase fw-bold mb-1">Articles</h6>
                    <h2 class="display-6 fw-bold m-0"><?= $total_articles ?></h2>
                </div>
                <i class="fas fa-newspaper fa-3x opacity-50"></i>
            </div>
            <div class="card-footer bg-dark bg-opacity-25 border-0 text-end">
                <a href="<?= BASE_URL ?>admin/articles.php" class="text-white text-decoration-none small">Gérer <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-primary text-white">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase fw-bold mb-1">Pages Fixes</h6>
                    <h2 class="display-6 fw-bold m-0"><?= $total_pages ?></h2>
                </div>
                <i class="fas fa-file-alt fa-3x opacity-50"></i>
            </div>
            <div class="card-footer bg-dark bg-opacity-25 border-0 text-end">
                <a href="<?= BASE_URL ?>admin/pages.php" class="text-white text-decoration-none small">Éditer <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-warning text-dark">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-dark-50 text-uppercase fw-bold mb-1">Catégories</h6>
                    <h2 class="display-6 fw-bold m-0"><?= $total_categories ?></h2>
                </div>
                <i class="fas fa-tags fa-3x opacity-50"></i>
            </div>
            <div class="card-footer bg-dark bg-opacity-10 border-0 text-end">
                <a href="<?= BASE_URL ?>admin/categories.php" class="text-dark text-decoration-none small fw-bold">Gérer <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card border-0 shadow-sm bg-info text-white">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase fw-bold mb-1">Images Galerie</h6>
                    <h2 class="display-6 fw-bold m-0"><?= $total_gallery ?></h2>
                </div>
                <i class="fas fa-images fa-3x opacity-50"></i>
            </div>
            <div class="card-footer bg-dark bg-opacity-25 border-0 text-end">
                <a href="<?= BASE_URL ?>admin/gallery.php" class="text-white text-decoration-none small">Gérer <i class="fas fa-arrow-right ms-1"></i></a>
            </div>
        </div>
    </div>
</div>

<!-- Tableau des derniers articles -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold m-0 text-success"><i class="fas fa-history me-2"></i> Derniers Articles Publiés</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light">
                    <tr>
                        <th>Titre</th>
                        <th>Catégorie</th>
                        <th>Auteur</th>
                        <th>Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($recent_articles)): ?>
                        <?php foreach ($recent_articles as $art): ?>
                            <tr>
                                <td class="fw-bold"><?= sanitize($art['title']) ?></td>
                                <td><span class="badge bg-success"><?= sanitize($art['category_name']) ?></span></td>
                                <td><?= sanitize($art['author']) ?></td>
                                <td><?= date('d/m/Y', strtotime($art['date_published'])) ?></td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL ?>article/<?= sanitize($art['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-info me-1"><i class="fas fa-eye"></i></a>
                                    <a href="<?= BASE_URL ?>admin/articles.php?action=edit&id=<?= $art['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-edit"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Aucun article enregistré.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
