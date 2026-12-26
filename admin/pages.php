<?php
/**
 * Édition des Pages Fixes - Administration CACSUP Sénégal
 * Édition WYSIWYG TinyMCE avec formatage automatique text-align: justify
 */

require_once __DIR__ . '/../config.php';
include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/Page.php';


// Add new columns to pages table if they don't exist
$columns = $pdo->query("SHOW COLUMNS FROM pages")->fetchAll();
$column_names = array_column($columns, 'Field');

if (!in_array('featured_image', $column_names)) {
    $pdo->exec("ALTER TABLE pages ADD COLUMN featured_image VARCHAR(255) DEFAULT NULL");
}
if (!in_array('end_media_type', $column_names)) {
    $pdo->exec("ALTER TABLE pages ADD COLUMN end_media_type ENUM('photo', 'video', 'youtube') DEFAULT NULL");
}
if (!in_array('end_media_url', $column_names)) {
    $pdo->exec("ALTER TABLE pages ADD COLUMN end_media_url VARCHAR(255) DEFAULT NULL");
}

$pageModel = new Page($pdo);

$success_msg = '';
$error_msg = '';

$page_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error_msg = "Session expirée ou jeton CSRF invalide.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $content = sanitize_rich_html((string) ($_POST['content'] ?? ''));
        $featured_image = safe_upload_path($_POST['featured_image'] ?? '') ?: null;
        $end_media_type = $_POST['end_media_type'] ?? null;
        $end_media_url = trim($_POST['end_media_url'] ?? '');
        
        // Handle featured image upload
        if (isset($_FILES['featured_image_file']) && $_FILES['featured_image_file']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_image($_FILES['featured_image_file'], 'pages');
            if ($upload_result['success']) {
                $featured_image = $upload_result['filename'];
            } else {
                $error_msg = $upload_result['message'];
            }
        }
        
        // Handle end media upload (if photo)
        if ($end_media_type === 'photo' && isset($_FILES['end_media_file']) && $_FILES['end_media_file']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_image($_FILES['end_media_file'], 'pages');
            if ($upload_result['success']) {
                $end_media_url = $upload_result['filename'];
            } else {
                $error_msg = $upload_result['message'];
            }
        }

        if (empty($title) || empty($content) || strlen($title) > 255 || !in_array($end_media_type, [null, '', 'photo', 'video', 'youtube'], true)) {
            $error_msg = "Le titre, le contenu et le type de média doivent être valides.";
        } elseif ($end_media_type === 'youtube' && (!filter_var($end_media_url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($end_media_url, PHP_URL_HOST)), ['youtube.com', 'www.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'], true))) {
            $error_msg = "L'URL doit être une vidéo YouTube valide.";
        } elseif ($end_media_type === 'video' && (!filter_var($end_media_url, FILTER_VALIDATE_URL) || strtolower((string) parse_url($end_media_url, PHP_URL_SCHEME)) !== 'https')) {
            $error_msg = "L'URL vidéo doit utiliser HTTPS.";
        } else {
            if ($pageModel->update($page_id, $title, $content, $featured_image, $end_media_type, $end_media_url)) {
                $success_msg = "Page mise à jour avec succès ! Le contenu est configuré pour s'afficher en texte justifié.";
                $action = 'list';
            } else {
                $error_msg = "Erreur lors de la mise à jour de la page.";
            }
        }
    }
}

$all_pages = $pageModel->getAll();
$current_page_data = ($page_id > 0) ? $pageModel->getById($page_id) : null;
$csrf_token = generate_csrf_token();
?>

<!-- Message feedback -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i> <?= sanitize($success_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-2"></i> <?= sanitize($error_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<?php if ($action === 'edit' && $current_page_data): ?>

    <!-- FORMULAIRE D'ÉDITION DE PAGE -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold m-0 text-success">
                <i class="fas fa-edit me-2"></i> Édition de la page : <strong><?= sanitize($current_page_data['title']) ?></strong>
            </h5>
            <a href="<?= BASE_URL ?>admin/pages.php" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i> Retour</a>
        </div>
        <div class="card-body p-4">
            <form action="<?= BASE_URL ?>admin/pages.php?action=edit&id=<?= $page_id ?>" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <input type="hidden" name="featured_image" value="<?= sanitize($current_page_data['featured_image'] ?? '') ?>">

                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label font-weight-bold">Titre de la page *</label>
                        <input type="text" name="title" class="form-control" value="<?= sanitize($current_page_data['title']) ?>" required>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label font-weight-bold">Image mise en avant</label>
                        <input type="file" name="featured_image_file" class="form-control" accept="image/*">
                        <small class="text-muted">Cette image s'affichera au début du contenu de la page. Formats acceptés: JPG, PNG, GIF, WEBP</small>
                        <?php $safePageImage = safe_upload_path($current_page_data['featured_image'] ?? ''); ?>
                        <?php if ($safePageImage !== '' && file_exists(UPLOAD_DIR . $safePageImage)): ?>
                            <div class="mt-2">
                                <img src="<?= upload_url_for($safePageImage) ?>" alt="Image actuelle" class="img-thumbnail" style="max-height: 150px;">
                                <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="document.querySelector('[name=featured_image]').value=''; this.parentElement.querySelector('img').remove();">Supprimer</button>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <div class="alert alert-info py-2">
                            <small><i class="fas fa-align-justify me-2"></i> Conforme au cahier des charges : Le texte saisi ici sera automatiquement mis en forme avec le style <code>text-align: justify</code> sur le site public.</small>
                        </div>
                        <label class="form-label font-weight-bold">Contenu de la page (WYSIWYG TinyMCE) *</label>
                        <textarea name="content" class="form-control tinymce-editor"><?= htmlspecialchars($current_page_data['content']) ?></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label font-weight-bold">Type de média de fin</label>
                        <select name="end_media_type" class="form-select" onchange="toggleEndMediaFields()">
                            <option value="">Aucun</option>
                            <option value="photo" <?= ($current_page_data['end_media_type'] ?? '') === 'photo' ? 'selected' : '' ?>>Photo</option>
                            <option value="video" <?= ($current_page_data['end_media_type'] ?? '') === 'video' ? 'selected' : '' ?>>Vidéo</option>
                            <option value="youtube" <?= ($current_page_data['end_media_type'] ?? '') === 'youtube' ? 'selected' : '' ?>>YouTube</option>
                        </select>
                    </div>

                    <div class="col-md-8" id="end_media_url_field">
                        <label class="form-label font-weight-bold">URL du média</label>
                        <input type="text" name="end_media_url" class="form-control" value="<?= sanitize($current_page_data['end_media_url'] ?? '') ?>" placeholder="URL de la vidéo ou lien YouTube">
                        <small class="text-muted" id="end_media_help">Pour YouTube, collez l'URL complète de la vidéo</small>
                    </div>

                    <div class="col-md-12" id="end_media_file_field" style="display: none;">
                        <label class="form-label font-weight-bold">Fichier photo</label>
                        <input type="file" name="end_media_file" class="form-control" accept="image/*">
                        <small class="text-muted">Upload une photo pour le média de fin</small>
                    </div>

                    <div class="col-12 text-end mt-4">
                        <button type="submit" class="btn btn-success px-4 py-2">
                            <i class="fas fa-save me-2"></i> Enregistrer les modifications
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

<?php else: ?>

    <!-- LISTE DES PAGES FIXES -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fw-bold m-0 text-success"><i class="fas fa-file-alt me-2"></i> Gestion des Pages Fixes du Site</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle m-0">
                    <thead class="table-light">
                        <tr>
                            <th>Titre de la Page</th>
                            <th>Slug / Lien</th>
                            <th>Dernière modification</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_pages as $p): ?>
                            <tr>
                                <td class="fw-bold text-success">
                                    <i class="fas fa-file me-2 text-muted"></i> <?= sanitize($p['title']) ?>
                                </td>
                                <td><code>/page/<?= sanitize($p['slug']) ?></code></td>
                                <td><?= date('d/m/Y H:i', strtotime($p['updated_at'])) ?></td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL ?>page/<?= sanitize($p['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-info me-1" title="Voir le rendu public"><i class="fas fa-eye"></i> Aperçu</a>
                                    <a href="<?= BASE_URL ?>admin/pages.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Éditer avec TinyMCE"><i class="fas fa-edit"></i> Éditer</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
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
    content_style: 'body { text-align: justify; font-family: Arial, sans-serif; font-size: 16px; }'
  });

  function toggleEndMediaFields() {
    const mediaType = document.querySelector('[name=end_media_type]').value;
    const urlField = document.getElementById('end_media_url_field');
    const fileField = document.getElementById('end_media_file_field');
    const helpText = document.getElementById('end_media_help');
    
    if (mediaType === 'photo') {
      urlField.style.display = 'none';
      fileField.style.display = 'block';
    } else if (mediaType === 'video' || mediaType === 'youtube') {
      urlField.style.display = 'block';
      fileField.style.display = 'none';
      helpText.textContent = mediaType === 'youtube' ? 'Pour YouTube, collez l\'URL complète de la vidéo' : 'URL de la vidéo (mp4, webm, etc.)';
    } else {
      urlField.style.display = 'none';
      fileField.style.display = 'none';
    }
  }

  // Initialize on page load
  document.addEventListener('DOMContentLoaded', function() {
    toggleEndMediaFields();
  });
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
