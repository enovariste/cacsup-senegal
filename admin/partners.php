<?php
/**
 * Gestion des Partenaires - Administration CACSUP Sénégal
 */

require_once __DIR__ . '/../config.php';

// Créer la table partners si elle n'existe pas
$pdo->exec("CREATE TABLE IF NOT EXISTS partners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    logo_path VARCHAR(255) NOT NULL,
    website_url VARCHAR(255),
    display_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
try {
    $pdo->exec("CREATE INDEX idx_display_order ON partners (display_order)");
} catch (PDOException $e) {
    // Index may already exist, ignore error
}

include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/Partner.php';

$partnerModel = new Partner($pdo);

$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$partner_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// SUPPRESSION
if ($action === 'delete' && $partner_id > 0) {
    $token = $_GET['csrf_token'] ?? '';
    if (verify_csrf_token($token)) {
        if ($partnerModel->delete($partner_id)) {
            $success_msg = "Partenaire supprimé avec succès.";
        } else {
            $error_msg = "Erreur lors de la suppression du partenaire.";
        }
    } else {
        $error_msg = "Jeton de sécurité invalide.";
    }
    $action = 'list';
}

// TRAITEMENT DU FORMULAIRE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error_msg = "Jeton CSRF invalide.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $website_url = trim($_POST['website_url'] ?? '');
        $display_order = (int)($_POST['display_order'] ?? 0);
        
        // Gestion du logo
        $logo_path = '';
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_image($_FILES['logo'], 'partners');
            if ($upload_result['success']) {
                $logo_path = $upload_result['filename'];
            } else {
                $error_msg = $upload_result['message'];
            }
        } elseif ($partner_id > 0) {
            // Conserver l'ancien logo si pas de nouveau fichier
            $existing = $partnerModel->getById($partner_id);
            if ($existing) {
                $logo_path = $existing['logo_path'];
            }
        }
        
        if (empty($name)) {
            $error_msg = "Le nom du partenaire est obligatoire.";
        } elseif (empty($logo_path) && $partner_id == 0) {
            $error_msg = "Le logo est obligatoire.";
        } else {
            if ($partner_id > 0) {
                if ($partnerModel->update($partner_id, $name, $logo_path, $website_url, $display_order)) {
                    $success_msg = "Partenaire mis à jour avec succès !";
                    $action = 'list';
                } else {
                    $error_msg = "Erreur de mise à jour.";
                }
            } else {
                if ($partnerModel->create($name, $logo_path, $website_url, $display_order)) {
                    $success_msg = "Partenaire ajouté avec succès !";
                    $action = 'list';
                } else {
                    $error_msg = "Erreur de création du partenaire.";
                }
            }
        }
    }
}

$all_partners = $partnerModel->getAll();
$edit_partner = ($partner_id > 0) ? $partnerModel->getById($partner_id) : null;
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
        <h2 class="fw-bold text-success mb-1">Partenaires</h2>
        <p class="text-muted">Gestion des logos des partenaires.</p>
    </div>
</div>

<div class="row g-4">
    <!-- Formulaire d'ajout / édition (Colonne de gauche) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0 text-success">
                    <i class="fas <?= ($partner_id > 0) ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i> 
                    <?= ($partner_id > 0) ? 'Modifier le Partenaire' : 'Nouveau Partenaire' ?>
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="<?= BASE_URL ?>admin/partners.php?action=<?= $action ?>&id=<?= $partner_id ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Nom du partenaire *</label>
                        <input type="text" name="name" class="form-control" value="<?= sanitize($edit_partner['name'] ?? '') ?>" required placeholder="Ex: Université Cheikh Anta Diop">
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Logo *</label>
                        <input type="file" name="logo" class="form-control" <?= ($partner_id > 0) ? '' : 'required' ?> accept="image/*">
                        <small class="text-muted">Formats acceptés: JPG, PNG, GIF, WEBP</small>
                        <?php if ($partner_id > 0 && !empty($edit_partner['logo_path'])): ?>
                            <div class="mt-2">
                                <img src="<?= UPLOAD_URL . sanitize($edit_partner['logo_path']) ?>" alt="Logo actuel" class="img-thumbnail" style="max-height: 80px;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Site web</label>
                        <input type="url" name="website_url" class="form-control" value="<?= sanitize($edit_partner['website_url'] ?? '') ?>" placeholder="https://exemple.com">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Ordre d'affichage</label>
                        <input type="number" name="display_order" class="form-control" value="<?= sanitize($edit_partner['display_order'] ?? 0) ?>" min="0">
                        <small class="text-muted">Plus le nombre est petit, plus le partenaire apparaîtra tôt</small>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <?php if ($partner_id > 0): ?>
                            <a href="<?= BASE_URL ?>admin/partners.php" class="btn btn-outline-secondary btn-sm">Annuler</a>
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

    <!-- Liste des partenaires (Colonne de droite) -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0 text-success"><i class="fas fa-handshake me-2"></i> Partenaires Existant</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Logo</th>
                                <th>Nom</th>
                                <th>Site web</th>
                                <th>Ordre</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($all_partners)): ?>
                                <?php foreach ($all_partners as $p): ?>
                                    <tr>
                                        <td>
                                            <img src="<?= UPLOAD_URL . sanitize($p['logo_path']) ?>" alt="<?= sanitize($p['name']) ?>" class="rounded" style="width: 60px; height: 40px; object-fit: contain;">
                                        </td>
                                        <td class="fw-bold"><?= sanitize($p['name']) ?></td>
                                        <td>
                                            <?php if (!empty($p['website_url'])): ?>
                                                <a href="<?= sanitize($p['website_url']) ?>" target="_blank" class="btn btn-sm btn-outline-info"><i class="fas fa-external-link-alt"></i></a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= sanitize($p['display_order']) ?></td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>admin/partners.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></a>
                                            <a href="<?= BASE_URL ?>admin/partners.php?action=delete&id=<?= $p['id'] ?>&csrf_token=<?= $csrf_token ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ce partenaire ?');"><i class="fas fa-trash-alt"></i></a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Aucun partenaire trouvé.</td>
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
