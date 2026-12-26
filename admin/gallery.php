<?php
/**
 * Gestion de la Galerie (4 images pour la colonne de droite)
 * Administration CACSUP Sénégal
 */

include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/Gallery.php';

$galleryModel = new Gallery($pdo);

$success_msg = '';
$error_msg = '';

// Traitement de l'upload/modification d'une image de la galerie
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error_msg = "Formulaire expiré ou jeton CSRF invalide.";
    } else {
        $item_id = (int)($_POST['item_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $display_order = (int)($_POST['display_order'] ?? 1);
        $existing_image = safe_upload_path($_POST['existing_image'] ?? '');

        $image_path = $existing_image;

        if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $upload_res = upload_image($_FILES['image_file']);
            if ($upload_res['success']) {
                $image_path = $upload_res['filename'];
            } else {
                $error_msg = "Erreur de téléversement : " . $upload_res['message'];
            }
        }

        if (empty($error_msg)) {
            if ($item_id > 0) {
                // Mise à jour
                if ($galleryModel->update($item_id, $title, $image_path, $display_order)) {
                    $success_msg = "Image n°$display_order de la galerie mise à jour avec succès !";
                } else {
                    $error_msg = "Erreur lors de la mise à jour.";
                }
            } else {
                // Création
                if ($galleryModel->create($title, $image_path, $display_order)) {
                    $success_msg = "Image ajoutée à la galerie !";
                } else {
                    $error_msg = "Erreur lors de la création.";
                }
            }
        }
    }
}

// Assurons-nous d'avoir au moins 4 slots d'images pour la galerie
$gallery_items = $galleryModel->getAll(4);
$csrf_token = generate_csrf_token();
?>

<!-- Alerts -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i> <?= sanitize($success_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-2"></i> <?= sanitize($error_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-success mb-1"><i class="fas fa-images me-2"></i> Gestion de la Galerie (4 Images)</h2>
        <p class="text-muted">Gérez les 4 images qui s'affichent dans la colonne de droite sur la page d'accueil.</p>
    </div>
</div>

<div class="row g-4">
    <?php for ($order = 1; $order <= 4; $order++): ?>
        <?php 
        // Recherche si un élément existe pour la position $order
        $item = null;
        foreach ($gallery_items as $g) {
            if ($g['display_order'] == $order) {
                $item = $g;
                break;
            }
        }
        if (!$item && isset($gallery_items[$order - 1])) {
            $item = $gallery_items[$order - 1];
        }
        ?>
        <div class="col-md-6 col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-success text-white py-2 text-center font-weight-bold">
                    Emplacement Image #<?= $order ?>
                </div>
                <div class="card-body p-3 d-flex flex-column justify-content-between">
                    <div class="text-center mb-3">
                        <?php 
                        $safeGalleryImage = safe_upload_path($item['image_path'] ?? '');
                        $img_src = ($safeGalleryImage !== '' && file_exists(UPLOAD_DIR . $safeGalleryImage))
                            ? upload_url_for($safeGalleryImage)
                            : UPLOAD_URL . 'gallery' . $order . '.jpg';
                        ?>
                        <img src="<?= $img_src ?>" alt="Aperçu" class="img-fluid rounded border shadow-sm" style="height: 140px; width: 100%; object-fit: cover;">
                    </div>

                    <form action="<?= BASE_URL ?>admin/gallery.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="item_id" value="<?= $item['id'] ?? 0 ?>">
                        <input type="hidden" name="display_order" value="<?= $order ?>">
                        <input type="hidden" name="existing_image" value="<?= sanitize($item['image_path'] ?? 'gallery' . $order . '.jpg') ?>">

                        <div class="mb-2">
                            <label class="form-label small font-weight-bold">Titre / Légende</label>
                            <input type="text" name="title" class="form-control form-control-sm" value="<?= sanitize($item['title'] ?? 'Action Écologique ' . $order) ?>" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small font-weight-bold">Remplacer l'image</label>
                            <input type="file" name="image_file" class="form-control form-control-sm" accept="image/*">
                        </div>

                        <button type="submit" class="btn btn-success btn-sm w-100">
                            <i class="fas fa-upload me-1"></i> Mettre à jour Image #<?= $order ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endfor; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
