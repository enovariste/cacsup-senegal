<?php
/**
 * Paramètres du Site - Administration CACSUP Sénégal
 * Gestion du Nom, Slogan, Logo, Favicon dynamique, Email de contact
 */

include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/Setting.php';

$settingModel = new Setting($pdo);
$settings = $settingModel->get();

$success_msg = '';
$error_msg = '';

// Add home_video_url column to settings table if it doesn't exist
$column_check = $pdo->query("SHOW COLUMNS FROM settings LIKE 'home_video_url'");
if ($column_check->rowCount() == 0) {
    $pdo->exec("ALTER TABLE settings ADD COLUMN home_video_url VARCHAR(255) NULL AFTER contact_email");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error_msg = "Formulaire expiré ou jeton CSRF invalide.";
    } else {
        $site_name = trim($_POST['site_name'] ?? '');
        $site_slogan = trim($_POST['site_slogan'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? '');
        $home_video_url = trim($_POST['home_video_url'] ?? '');
        
        $site_logo = safe_upload_path($_POST['existing_logo'] ?? '') ?: 'logo.png';
        $favicon_path = safe_upload_path($_POST['existing_favicon'] ?? '') ?: 'favicon.png';

        // Upload Logo
        if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] === UPLOAD_ERR_OK) {
            $upload_logo = upload_image($_FILES['logo_file']);
            if ($upload_logo['success']) {
                $site_logo = $upload_logo['filename'];
            } else {
                $error_msg .= "Erreur Logo : " . $upload_logo['message'] . " ";
            }
        }

        // Upload Favicon
        if (isset($_FILES['favicon_file']) && $_FILES['favicon_file']['error'] === UPLOAD_ERR_OK) {
            $upload_fav = upload_image($_FILES['favicon_file']);
            if ($upload_fav['success']) {
                $favicon_path = $upload_fav['filename'];
            } else {
                $error_msg .= "Erreur Favicon : " . $upload_fav['message'] . " ";
            }
        }

        if (empty($error_msg)) {
            if ($settingModel->update($site_name, $site_slogan, $site_logo, $favicon_path, $contact_email, $home_video_url)) {
                $success_msg = "Paramètres du site mis à jour avec succès !";
                // Recharger les paramètres
                $settings = $settingModel->get();
            } else {
                $error_msg = "Erreur lors de la mise à jour des paramètres.";
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>

<!-- Alerts -->
<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check-circle me-2"></i> <?= sanitize($success_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (!empty($error_msg)): ?>
    <div class="alert alert-danger alert-dismissible fade show"><i class="fas fa-exclamation-triangle me-2"></i> <?= sanitize($error_msg) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold m-0 text-success"><i class="fas fa-cog me-2"></i> Paramètres Généraux du Site</h5>
    </div>
    <div class="card-body p-4">
        <form action="<?= BASE_URL ?>admin/settings.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="existing_logo" value="<?= sanitize($settings['site_logo'] ?? 'logo.png') ?>">
            <input type="hidden" name="existing_favicon" value="<?= sanitize($settings['favicon_path'] ?? 'favicon.png') ?>">

            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Nom du site *</label>
                    <input type="text" name="site_name" class="form-control" value="<?= sanitize($settings['site_name'] ?? 'CACSUP Sénégal') ?>" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Email de contact *</label>
                    <input type="email" name="contact_email" class="form-control" value="<?= sanitize($settings['contact_email'] ?? 'contact@cacsup-senegal.org') ?>" required>
                </div>

                <div class="col-12">
                    <label class="form-label font-weight-bold">Slogan du site *</label>
                    <input type="text" name="site_slogan" class="form-control" value="<?= sanitize($settings['site_slogan'] ?? '') ?>" required>
                </div>

                <div class="col-12">
                    <label class="form-label font-weight-bold">Lien vidéo YouTube (Accueil)</label>
                    <input type="url" name="home_video_url" class="form-control" value="<?= sanitize($settings['home_video_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
                    <small class="text-muted">Collez l'URL d'une vidéo YouTube pour l'afficher sur la page d'accueil (section droite)</small>
                </div>

                <!-- Logo du site -->
                <div class="col-md-6">
                    <div class="border rounded p-3 bg-light">
                        <label class="form-label font-weight-bold">Logo du site</label>
                        <input type="file" name="logo_file" class="form-control mb-2" accept="image/*">
                        <small class="text-muted d-block mb-2">Aperçu du logo actuel :</small>
                        <?php $safeSettingsLogo = safe_upload_path($settings['site_logo'] ?? ''); ?>
                        <?php if ($safeSettingsLogo !== '' && file_exists(UPLOAD_DIR . $safeSettingsLogo)): ?>
                            <img src="<?= upload_url_for($safeSettingsLogo) ?>" alt="Logo actuel" style="max-height: 70px;" class="p-2 bg-white rounded border">
                        <?php else: ?>
                            <span class="badge bg-secondary">Logo par défaut</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Favicon du site -->
                <div class="col-md-6">
                    <div class="border rounded p-3 bg-light">
                        <label class="form-label font-weight-bold">Favicon (icône du navigateur)</label>
                        <input type="file" name="favicon_file" class="form-control mb-2" accept="image/*">
                        <small class="text-muted d-block mb-2">Aperçu de la favicon actuelle (s'affiche dans le &lt;head&gt;) :</small>
                        <?php $safeSettingsFavicon = safe_upload_path($settings['favicon_path'] ?? ''); ?>
                        <?php if ($safeSettingsFavicon !== '' && file_exists(UPLOAD_DIR . $safeSettingsFavicon)): ?>
                            <img src="<?= upload_url_for($safeSettingsFavicon) ?>" alt="Favicon actuelle" style="width: 32px; height: 32px;" class="p-1 bg-white rounded border">
                        <?php else: ?>
                            <span class="badge bg-secondary">Favicon par défaut</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-12 text-end mt-4">
                    <button type="submit" class="btn btn-success px-4 py-2">
                        <i class="fas fa-save me-2"></i> Enregistrer les Paramètres
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
