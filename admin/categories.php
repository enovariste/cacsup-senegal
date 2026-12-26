<?php
/**
 * Gestion des Catégories - Administration CACSUP Sénégal
 */

include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/Category.php';

$categoryModel = new Category($pdo);

$success_msg = '';
$error_msg = '';

// Add video columns to categories table if they don't exist
$pdo->exec("ALTER TABLE categories ADD COLUMN IF NOT EXISTS video_path VARCHAR(255) NULL AFTER description");
$pdo->exec("ALTER TABLE categories ADD COLUMN IF NOT EXISTS youtube_url VARCHAR(255) NULL AFTER video_path");

// Ensure "Évènement à venir" category exists
$pdo->exec("INSERT IGNORE INTO categories (name, slug, description) VALUES ('Évènement à venir', 'evenement-a-venir', 'Catégorie pour les événements à venir affichés sur la page d\\'accueil')");

$action = $_GET['action'] ?? 'list';
$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isDeleteAction = $action === 'delete';

// Destructive actions require POST and a CSRF token.
if ($action === 'delete' && $cat_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $success_msg = $categoryModel->delete($cat_id) ? "Catégorie supprimée avec succès." : "Erreur lors de la suppression de la catégorie.";
    } else {
        $error_msg = "Jeton de sécurité invalide.";
    }
    $action = 'list';
}

// TRAITEMENT DU FORMULAIRE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isDeleteAction) {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error_msg = "Jeton CSRF invalide.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $slug_input = trim($_POST['slug'] ?? '');
        $slug = !empty($slug_input) ? slugify($slug_input) : slugify($name);
        $youtube_url = trim($_POST['youtube_url'] ?? '');
        $existing_video = trim($_POST['existing_video'] ?? '');

        // Téléversement de la vidéo si fournie
        $video_path = $existing_video;
        if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_video($_FILES['video_file'], 'videos');
            if ($upload_result['success']) {
                $video_path = $upload_result['filename'];
            } else {
                $error_msg = "Erreur de vidéo : " . $upload_result['message'];
            }
        }

        if (empty($name) || strlen($name) > 255 || strlen($description) > 5000 || $display_order < 0) {
            $error_msg = "Le nom de la catégorie et les valeurs numériques doivent respecter les limites.";
        } elseif ($youtube_url !== '' && (!filter_var($youtube_url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($youtube_url, PHP_URL_HOST)), ['youtube.com', 'www.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'], true))) {
            $error_msg = "L'URL doit être un lien YouTube valide.";
        } elseif ($existing_video !== '' && !preg_match('#^videos/[a-f0-9]{32}\\.(mp4|webm|avi|mov|mkv|flv|wmv)$#i', $existing_video)) {
            $error_msg = "Le chemin de vidéo n'est pas valide.";
        } else {
            if ($cat_id > 0) {
                if ($categoryModel->update($cat_id, $name, $slug, $description, $video_path, $youtube_url)) {
                    $success_msg = "Catégorie mise à jour avec succès !";
                    $action = 'list';
                } else {
                    $error_msg = "Erreur de mise à jour.";
                }
            } else {
                if ($categoryModel->create($name, $slug, $description, $video_path, $youtube_url)) {
                    $success_msg = "Catégorie créée avec succès !";
                    $action = 'list';
                } else {
                    $error_msg = "Erreur de création de la catégorie.";
                }
            }
        }
    }
}

$all_categories = $categoryModel->getAll();
$edit_category = ($cat_id > 0) ? $categoryModel->getById($cat_id) : null;
$csrf_token = generate_csrf_token();
?>

<!-- Alerts -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i> <?= sanitize($success_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-2"></i> <?= sanitize($error_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Formulaire d'ajout / édition (Colonne de gauche) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0 text-success">
                    <i class="fas <?= ($cat_id > 0) ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i> 
                    <?= ($cat_id > 0) ? 'Modifier la Catégorie' : 'Nouvelle Catégorie' ?>
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="<?= BASE_URL ?>admin/categories.php?action=<?= $action ?>&id=<?= $cat_id ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <input type="hidden" name="existing_video" value="<?= sanitize($edit_category['video_path'] ?? '') ?>">

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Nom de la catégorie *</label>
                        <input type="text" name="name" class="form-control" value="<?= sanitize($edit_category['name'] ?? '') ?>" required placeholder="Ex: Environnement">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Slug SEO (facultatif)</label>
                        <input type="text" name="slug" class="form-control" value="<?= sanitize($edit_category['slug'] ?? '') ?>" placeholder="environnement">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Brève description..."><?= sanitize($edit_category['description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Uploader une vidéo</label>
                        <input type="file" name="video_file" class="form-control" accept="video/*">
                        <small class="text-muted">Formats acceptés: MP4, WEBM, AVI (Max 200MB)</small>
                        <?php $safeCategoryVideo = safe_upload_path($edit_category['video_path'] ?? ''); ?>
                        <?php if ($safeCategoryVideo !== '' && file_exists(UPLOAD_DIR . $safeCategoryVideo)): ?>
                            <div class="mt-2">
                                <small class="text-muted">Vidéo actuelle :</small><br>
                                <video controls style="max-height: 80px;" class="rounded border">
                                    <source src="<?= upload_url_for($safeCategoryVideo) ?>">
                                </video>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Lien YouTube</label>
                        <input type="url" name="youtube_url" class="form-control" value="<?= sanitize($edit_category['youtube_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
                        <small class="text-muted">Collez l'URL d'une vidéo YouTube</small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <?php if ($cat_id > 0): ?>
                            <a href="<?= BASE_URL ?>admin/categories.php" class="btn btn-outline-secondary btn-sm">Annuler</a>
                        <?php else: ?>
                            <div></div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save me-1"></i> Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Liste des catégories (Colonne de droite) -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0 text-success"><i class="fas fa-tags me-2"></i> Catégories Existantes</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nom</th>
                                <th>Slug</th>
                                <th>Description</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($all_categories)): ?>
                                <?php foreach ($all_categories as $c): ?>
                                    <tr>
                                        <td class="fw-bold text-success"><i class="fas fa-folder me-2"></i> <?= sanitize($c['name']) ?></td>
                                        <td><code><?= sanitize($c['slug']) ?></code></td>
                                        <td><small class="text-muted"><?= sanitize($c['description'] ?: 'Aucune') ?></small></td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>admin/categories.php?action=edit&id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></a>
                                            <form action="<?= BASE_URL ?>admin/categories.php?action=delete&id=<?= (int)$c['id'] ?>" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette catégorie ?');"><input type="hidden" name="csrf_token" value="<?= sanitize($csrf_token) ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt"></i></button></form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Aucune catégorie trouvée.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
