<?php
/**
 * Gestion CRUD des Articles - Administration CACSUP Sénégal
 * Édition avec TinyMCE WYSIWYG
 */

include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/Article.php';
require_once __DIR__ . '/../models/Category.php';

// Add new columns to articles table if they don't exist
$columns = $pdo->query("SHOW COLUMNS FROM articles")->fetchAll();
$column_names = array_column($columns, 'Field');

if (!in_array('video_path', $column_names)) {
    $pdo->exec("ALTER TABLE articles ADD COLUMN video_path VARCHAR(255) DEFAULT NULL");
}
if (!in_array('youtube_url', $column_names)) {
    $pdo->exec("ALTER TABLE articles ADD COLUMN youtube_url VARCHAR(255) DEFAULT NULL");
}

$articleModel = new Article($pdo);
$categoryModel = new Category($pdo);

$categories = $categoryModel->getAll();

$action = $_GET['action'] ?? 'list';
$article_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isDeleteAction = $action === 'delete';

$success_msg = '';
$error_msg = '';

// Generate CSRF token BEFORE processing POST
$csrf_token = generate_csrf_token();

// --- TRAITEMENT DES ACTIONS ---

// Destructive actions require POST and a CSRF token.
if ($action === 'delete' && $article_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $success_msg = $articleModel->delete($article_id) ? "Article supprimé avec succès." : "Erreur lors de la suppression de l'article.";
    } else {
        $error_msg = "Jeton de sécurité CSRF invalide.";
    }
    $action = 'list';
}

// ENREGISTREMENT (AJOUT / MODIFICATION)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isDeleteAction) {
    $token = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($token)) {
        $error_msg = "Formulaire expiré ou jeton de sécurité invalide.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $content = sanitize_rich_html((string) ($_POST['content'] ?? ''));
        $excerpt = trim($_POST['excerpt'] ?? '');
        $author = trim($_POST['author'] ?? 'Administration');
        $date_published = $_POST['date_published'] ?? date('Y-m-d');
        $existing_image = $_POST['existing_image'] ?? 'default-article.jpg';
        $youtube_url = trim($_POST['youtube_url'] ?? '');
        $existing_video = $_POST['existing_video'] ?? '';

        // Génération automatique du slug
        $slug_input = trim($_POST['slug'] ?? '');
        $slug = !empty($slug_input) ? slugify($slug_input) : slugify($title);

        if (empty($title) || empty($content) || $category_id <= 0) {
            $error_msg = "Veuillez remplir les champs obligatoires (Titre, Catégorie, Contenu).";
        } elseif (strlen($title) > 255 || strlen($excerpt) > 1000 || strlen($author) > 255 || !DateTime::createFromFormat('Y-m-d', $date_published) || DateTime::createFromFormat('Y-m-d', $date_published)->format('Y-m-d') !== $date_published) {
            $error_msg = "Vérifiez les limites de longueur et le format de la date.";
        } elseif ($youtube_url !== '' && (!filter_var($youtube_url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($youtube_url, PHP_URL_HOST)), ['youtube.com', 'www.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'], true))) {
            $error_msg = "L'URL vidéo doit être une URL YouTube valide.";
        } else {
            // Téléversement de l'image mise en avant si fournie
            $featured_image = $existing_image;
            if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
                $upload_result = upload_image($_FILES['featured_image']);
                if ($upload_result['success']) {
                    $featured_image = $upload_result['filename'];
                } else {
                    $error_msg = "Erreur d'image : " . $upload_result['message'];
                }
            }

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

            if (empty($error_msg)) {
                if ($article_id > 0) {
                    // Modification
                    if ($articleModel->update($article_id, $title, $slug, $category_id, $content, $excerpt, $featured_image, $author, $date_published, $video_path, $youtube_url)) {
                        $success_msg = "Article mis à jour avec succès !";
                        $action = 'list';
                    } else {
                        $error_msg = "Erreur lors de la mise à jour de l'article en base de données.";
                    }
                } else {
                    // Création
                    if ($articleModel->create($title, $slug, $category_id, $content, $excerpt, $featured_image, $author, $date_published, $video_path, $youtube_url)) {
                        $success_msg = "Article créé avec succès !";
                        $action = 'list';
                    } else {
                        $error_msg = "Erreur lors de la création de l'article.";
                    }
                }
            }
        }
    }
}

// Données de l'article pour édition
$current_article = null;
if (($action === 'edit' || $action === 'add') && $article_id > 0) {
    $current_article = $articleModel->getById($article_id);
}

$all_articles = $articleModel->getAll();
?>

<!-- Alerts -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i> <?= sanitize($success_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-2"></i> <?= sanitize($error_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if ($action === 'add' || $action === 'edit'): ?>

    <!-- FORMULAIRE DE CRÉATION / ÉDITION -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold m-0 text-success">
                <i class="fas <?= ($article_id > 0) ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i> 
                <?= ($article_id > 0) ? 'Modifier l\'Article' : 'Ajouter un Nouvel Article' ?>
            </h5>
            <a href="<?= BASE_URL ?>admin/articles.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Annuler</a>
        </div>
        <div class="card-body p-4">
            <form action="<?= BASE_URL ?>admin/articles.php?action=<?= $action ?>&id=<?= $article_id ?>" method="POST" enctype="multipart/form-data" onsubmit="tinymce.triggerSave();">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="existing_image" value="<?= sanitize($current_article['featured_image'] ?? 'default-article.jpg') ?>">
                <input type="hidden" name="existing_video" value="<?= sanitize($current_article['video_path'] ?? '') ?>">

                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label font-weight-bold">Titre de l'article *</label>
                        <input type="text" name="title" class="form-control" value="<?= sanitize($current_article['title'] ?? '') ?>" required placeholder="Ex: Lancement de la nouvelle campagne...">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Catégorie *</label>
                        <select name="category_id" class="form-select" required>
                            <option value="">-- Sélectionner une catégorie --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (isset($current_article['category_id']) && $current_article['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= sanitize($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Slug SEO (facultatif)</label>
                        <input type="text" name="slug" class="form-control" value="<?= sanitize($current_article['slug'] ?? '') ?>" placeholder="généré-automatiquement-si-vide">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Auteur</label>
                        <input type="text" name="author" class="form-control" value="<?= sanitize($current_article['author'] ?? 'Administration') ?>">
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">Date de publication</label>
                        <input type="date" name="date_published" class="form-control" value="<?= sanitize($current_article['date_published'] ?? date('Y-m-d')) ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Image mise en avant</label>
                        <input type="file" name="featured_image" class="form-control" accept="image/*">
                        <?php if (!empty($current_article['featured_image'])): ?>
                            <div class="mt-2">
                                <small class="text-muted">Image actuelle :</small><br>
                                <?php $safeCurrentImage = safe_upload_path($current_article['featured_image']); ?>
                                <?php if ($safeCurrentImage !== '' && file_exists(UPLOAD_DIR . $safeCurrentImage)): ?><img src="<?= upload_url_for($safeCurrentImage) ?>" alt="Aperçu" style="max-height: 80px;" class="rounded border"><?php endif; ?>
                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="document.querySelector('[name=existing_image]').value=''; this.parentElement.querySelector('img').remove();">Supprimer</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Uploader une vidéo</label>
                        <input type="file" name="video_file" class="form-control" accept="video/*">
                        <small class="text-muted">Formats acceptés: MP4, WEBM, AVI (Max 50MB)</small>
                        <?php $safeCurrentVideo = safe_upload_path($current_article['video_path'] ?? ''); ?>
                        <?php if ($safeCurrentVideo !== '' && file_exists(UPLOAD_DIR . $safeCurrentVideo)): ?>
                            <div class="mt-2">
                                <small class="text-muted">Vidéo actuelle :</small><br>
                                <video controls style="max-height: 80px;" class="rounded border">
                                    <source src="<?= upload_url_for($safeCurrentVideo) ?>">
                                </video>
                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="document.querySelector('[name=existing_video]').value=''; this.parentElement.querySelector('video').remove();">Supprimer</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Lien YouTube</label>
                        <input type="text" name="youtube_url" class="form-control" value="<?= sanitize($current_article['youtube_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
                        <small class="text-muted">Collez l'URL complète de la vidéo YouTube</small>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Extrait (résumé court)</label>
                        <textarea name="excerpt" class="form-control" rows="2" placeholder="Brève introduction..."><?= sanitize($current_article['excerpt'] ?? '') ?></textarea>
                    </div>

                    <!-- Éditeur TinyMCE WYSIWYG -->
                    <div class="col-12">
                        <label class="form-label font-weight-bold">Contenu de l'article * (WYSIWYG TinyMCE)</label>
                        <textarea name="content" class="form-control tinymce-editor"><?= htmlspecialchars($current_article['content'] ?? '') ?></textarea>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn btn-success px-4 py-2">
                            <i class="fas fa-save me-2"></i> Enregistrer l'article
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>

    <!-- LISTE DES ARTICLES -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold m-0 text-success"><i class="fas fa-newspaper me-2"></i> Liste des Articles</h5>
            <a href="<?= BASE_URL ?>admin/articles.php?action=add" class="btn btn-success">
                <i class="fas fa-plus me-1"></i> Ajouter un Article
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0">
                    <thead class="table-light">
                        <tr>
                            <th>Image</th>
                            <th>Titre</th>
                            <th>Catégorie</th>
                            <th>Date</th>
                            <th>Auteur</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($all_articles)): ?>
                            <?php foreach ($all_articles as $art): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        $safeArticleImage = safe_upload_path($art['featured_image'] ?? '');
                                        $img = ($safeArticleImage !== '' && file_exists(UPLOAD_DIR . $safeArticleImage))
                                            ? upload_url_for($safeArticleImage)
                                            : UPLOAD_URL . 'default-article.jpg';
                                        ?>
                                        <img src="<?= $img ?>" alt="" style="width: 50px; height: 40px; object-fit: cover;" class="rounded">
                                    </td>
                                    <td class="fw-bold"><?= sanitize($art['title']) ?></td>
                                    <td><span class="badge bg-success"><?= sanitize($art['category_name']) ?></span></td>
                                    <td><?= date('d/m/Y', strtotime($art['date_published'])) ?></td>
                                    <td><?= sanitize($art['author']) ?></td>
                                    <td class="text-end">
                                        <a href="<?= BASE_URL ?>article/<?= sanitize($art['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-info me-1" title="Voir"><i class="fas fa-eye"></i></a>
                                        <a href="<?= BASE_URL ?>admin/articles.php?action=edit&id=<?= $art['id'] ?>" class="btn btn-sm btn-outline-primary me-1" title="Modifier"><i class="fas fa-edit"></i></a>
                                        <form action="<?= BASE_URL ?>admin/articles.php?action=delete&id=<?= (int)$art['id'] ?>" method="POST" class="d-inline" onsubmit="return confirm('Confirmez-vous la suppression de cet article ?');"><input type="hidden" name="csrf_token" value="<?= sanitize($csrf_token) ?>"><button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="fas fa-trash-alt"></i></button></form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Aucun article enregistré.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php endif; ?>

<!-- Script TinyMCE -->
<script src="https://cdn.tiny.cloud/1/9gqyvgjdpvpwkciuutu2g9ant1s35s37ljcx5y80lhrxey4f/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
  tinymce.init({
    selector: 'textarea.tinymce-editor',
    height: 400,
    menubar: false,
    plugins: 'anchor autolink lists link image table wordcount',
    toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright alignjustify | bullist numlist | link image | removeformat',
    content_style: 'body { font-family: Arial, sans-serif; font-size: 16px; }',
    images_upload_url: '<?= BASE_URL ?>admin/upload_image.php',
    imagesUploadBasePath: '<?= UPLOAD_URL ?>',
    automatic_uploads: true,
    images_reuse_filename: true,
    images_upload_handler: function (blobInfo, success, failure) {
      var xhr, formData;
      xhr = new XMLHttpRequest();
      xhr.withCredentials = false;
      xhr.open('POST', '<?= BASE_URL ?>admin/upload_image.php');
      xhr.onload = function() {
        var json;
        if (xhr.status != 200) {
          failure('HTTP Error: ' + xhr.status);
          return;
        }
        json = JSON.parse(xhr.responseText);
        if (!json || typeof json.location != 'string') {
          failure('Invalid JSON: ' + xhr.responseText);
          return;
        }
        success(json.location);
      };
      formData = new FormData();
      formData.append('csrf_token', <?= json_encode($csrf_token) ?>);
      formData.append('file', blobInfo.blob(), blobInfo.filename());
      xhr.send(formData);
    }
  });
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
