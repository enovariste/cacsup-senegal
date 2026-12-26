<?php
/**
 * Gestion des Événements - Administration CACSUP Sénégal
 */

require_once __DIR__ . '/../config.php';
include __DIR__ . '/includes/header.php';

// Créer la table events si elle n'existe pas
$pdo->exec("CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    event_date DATE NOT NULL,
    location VARCHAR(255),
    image_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
try {
    $pdo->exec("CREATE INDEX idx_event_date ON events (event_date)");
} catch (PDOException $e) {
    // Index may already exist, ignore error
}

require_once __DIR__ . '/../models/Event.php';

$eventModel = new Event($pdo);

$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$event_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isDeleteAction = $action === 'delete';

// Destructive actions require POST and a CSRF token.
if ($action === 'delete' && $event_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $success_msg = $eventModel->delete($event_id) ? "Événement supprimé avec succès." : "Erreur lors de la suppression de l'événement.";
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
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $event_date = trim($_POST['event_date'] ?? '');
        $location = trim($_POST['location'] ?? '');
        
        // Gestion de l'image
        $image_path = '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_image($_FILES['image'], 'events');
            if ($upload_result['success']) {
                $image_path = $upload_result['filename'];
            } else {
                $error_msg = $upload_result['message'];
            }
        } elseif ($event_id > 0) {
            // Conserver l'ancienne image si pas de nouveau fichier
            $existing = $eventModel->getById($event_id);
            if ($existing) {
                $image_path = $existing['image_path'];
            }
        }
        
        $parsedEventDate = DateTime::createFromFormat('!Y-m-d', $event_date);
        if (empty($title) || strlen($title) > 255 || strlen($description) > 5000 || strlen($location) > 255 || !$parsedEventDate || $parsedEventDate->format('Y-m-d') !== $event_date) {
            $error_msg = "Le titre, la date ou les autres champs de l'événement sont invalides.";
        } else {
            if ($event_id > 0) {
                if ($eventModel->update($event_id, $title, $description, $event_date, $location, $image_path)) {
                    $success_msg = "Événement mis à jour avec succès !";
                    $action = 'list';
                } else {
                    $error_msg = "Erreur de mise à jour.";
                }
            } else {
                if ($eventModel->create($title, $description, $event_date, $location, $image_path)) {
                    $success_msg = "Événement ajouté avec succès !";
                    $action = 'list';
                } else {
                    $error_msg = "Erreur de création de l'événement.";
                }
            }
        }
    }
}

$all_events = $eventModel->getAll();
$edit_event = ($event_id > 0) ? $eventModel->getById($event_id) : null;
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
        <h2 class="fw-bold text-success mb-1">Événements</h2>
        <p class="text-muted">Gestion des événements CACSUP Sénégal.</p>
    </div>
</div>

<div class="row g-4">
    <!-- Formulaire d'ajout / édition (Colonne de gauche) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0 text-success">
                    <i class="fas <?= ($event_id > 0) ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i> 
                    <?= ($event_id > 0) ? 'Modifier l\'Événement' : 'Nouvel Événement' ?>
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="<?= BASE_URL ?>admin/events.php?action=<?= $action ?>&id=<?= $event_id ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Titre de l'événement *</label>
                        <input type="text" name="title" class="form-control" value="<?= sanitize($edit_event['title'] ?? '') ?>" required placeholder="Ex: Conférence sur le développement durable">
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Date de l'événement *</label>
                        <input type="date" name="event_date" class="form-control" value="<?= sanitize($edit_event['event_date'] ?? '') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Lieu</label>
                        <input type="text" name="location" class="form-control" value="<?= sanitize($edit_event['location'] ?? '') ?>" placeholder="Ex: Dakar, Sénégal">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Formats acceptés: JPG, PNG, GIF, WEBP</small>
                        <?php $safeEventImage = safe_upload_path($edit_event['image_path'] ?? ''); ?>
                        <?php if ($event_id > 0 && $safeEventImage !== '' && file_exists(UPLOAD_DIR . $safeEventImage)): ?>
                            <div class="mt-2">
                                <img src="<?= upload_url_for($safeEventImage) ?>" alt="Image actuelle" class="img-thumbnail" style="max-height: 100px;">
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="4" placeholder="Description de l'événement..."><?= sanitize($edit_event['description'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <?php if ($event_id > 0): ?>
                            <a href="<?= BASE_URL ?>admin/events.php" class="btn btn-outline-secondary btn-sm">Annuler</a>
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

    <!-- Liste des événements (Colonne de droite) -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0 text-success"><i class="fas fa-calendar-alt me-2"></i> Événements Existant</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Image</th>
                                <th>Titre</th>
                                <th>Date</th>
                                <th>Lieu</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($all_events)): ?>
                                <?php foreach ($all_events as $e): ?>
                                    <tr>
                                        <td>
                                            <?php $safeEventImage = safe_upload_path($e['image_path'] ?? ''); ?>
                                            <?php if ($safeEventImage !== '' && file_exists(UPLOAD_DIR . $safeEventImage)): ?>
                                                <img src="<?= upload_url_for($safeEventImage) ?>" alt="<?= sanitize($e['title']) ?>" class="rounded" style="width: 60px; height: 40px; object-fit: cover;">
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="fw-bold"><?= sanitize($e['title']) ?></td>
                                        <td><?= date('d/m/Y', strtotime($e['event_date'])) ?></td>
                                        <td><?= sanitize($e['location'] ?: '-') ?></td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>admin/events.php?action=edit&id=<?= $e['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></a>
                                            <form action="<?= BASE_URL ?>admin/events.php?action=delete&id=<?= (int)$e['id'] ?>" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cet événement ?');"><input type="hidden" name="csrf_token" value="<?= sanitize($csrf_token) ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt"></i></button></form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">Aucun événement trouvé.</td>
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
