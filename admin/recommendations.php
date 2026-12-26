<?php
/**
 * Gestion des Demandes de Recommandation de Stage - Administration CACSUP Sénégal
 */

require_once __DIR__ . '/../config.php';
include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/Recommendation.php';

// Créer la table recommendations si elle n'existe pas
$pdo->exec("CREATE TABLE IF NOT EXISTS recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    institution VARCHAR(255) NOT NULL,
    study_level VARCHAR(100) NOT NULL,
    internship_type VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    motivation TEXT NOT NULL,
    cv_path VARCHAR(255),
    status VARCHAR(20) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
try {
    $pdo->exec("CREATE INDEX idx_status ON recommendations (status)");
} catch (PDOException $e) {
    // Index may already exist, ignore error
}

$recommendationModel = new Recommendation($pdo);

$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$req_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// CHANGEMENT DE STATUT
if ($action === 'status' && $req_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $new_status = $_POST['status'] ?? '';
    if (verify_csrf_token($token) && in_array($new_status, ['pending', 'approved', 'rejected'])) {
        if ($recommendationModel->updateStatus($req_id, $new_status)) {
            $success_msg = "Statut mis à jour avec succès.";
        } else {
            $error_msg = "Erreur lors de la mise à jour du statut.";
        }
    } else {
        $error_msg = "Jeton de sécurité invalide ou statut incorrect.";
    }
    $action = 'list';
}

// SUPPRESSION
if ($action === 'delete' && $req_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (verify_csrf_token($token)) {
        if ($recommendationModel->delete($req_id)) {
            $success_msg = "Demande supprimée avec succès.";
        } else {
            $error_msg = "Erreur lors de la suppression de la demande.";
        }
    } else {
        $error_msg = "Jeton de sécurité invalide.";
    }
    $action = 'list';
}

$all_recommendations = $recommendationModel->getAll();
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
        <h2 class="fw-bold text-success mb-1">Demandes de Recommandation de Stage</h2>
        <p class="text-muted">Gestion des demandes de lettres de recommandation.</p>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold m-0 text-success"><i class="fas fa-graduation-cap me-2"></i> Liste des Demandes</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Institution</th>
                        <th>Niveau</th>
                        <th>Type de stage</th>
                        <th>Période</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_recommendations)): ?>
                        <?php foreach ($all_recommendations as $r): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
                                <td class="fw-bold"><?= sanitize($r['full_name']) ?></td>
                                <td><?= sanitize($r['email']) ?></td>
                                <td><?= sanitize($r['institution']) ?></td>
                                <td><span class="badge bg-info"><?= sanitize($r['study_level']) ?></span></td>
                                <td><?= sanitize($r['internship_type']) ?></td>
                                <td><small><?= date('d/m/Y', strtotime($r['start_date'])) ?> - <?= date('d/m/Y', strtotime($r['end_date'])) ?></small></td>
                                <td>
                                    <?php
                                    $status_class = match($r['status']) {
                                        'pending' => 'bg-warning text-dark',
                                        'approved' => 'bg-success',
                                        'rejected' => 'bg-danger',
                                        default => 'bg-secondary'
                                    };
                                    $status_label = match($r['status']) {
                                        'pending' => 'En attente',
                                        'approved' => 'Approuvé',
                                        'rejected' => 'Rejeté',
                                        default => $r['status']
                                    };
                                    ?>
                                    <span class="badge <?= $status_class ?>"><?= $status_label ?></span>
                                </td>
                                <td class="text-end">
                                    <div class="btn-group btn-group-sm">
                                        <button type="button" class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <?php foreach (['pending' => 'En attente', 'approved' => 'Approuver', 'rejected' => 'Rejeter'] as $statusValue => $statusText): ?>
                                                <li><form action="<?= BASE_URL ?>admin/recommendations.php?action=status&id=<?= (int)$r['id'] ?>" method="POST"><input type="hidden" name="csrf_token" value="<?= sanitize($csrf_token) ?>"><input type="hidden" name="status" value="<?= sanitize($statusValue) ?>"><button class="dropdown-item" type="submit"><?= sanitize($statusText) ?></button></form></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#detailModal<?= $r['id'] ?>"><i class="fas fa-eye"></i></button>
                                    <form action="<?= BASE_URL ?>admin/recommendations.php?action=delete&id=<?= (int)$r['id'] ?>" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette demande ?');"><input type="hidden" name="csrf_token" value="<?= sanitize($csrf_token) ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt"></i></button></form>
                                </td>
                            </tr>

                            <!-- Modal Détails -->
                            <div class="modal fade" id="detailModal<?= $r['id'] ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title fw-bold">Détails de la demande</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <strong>Nom:</strong> <?= sanitize($r['full_name']) ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Email:</strong> <?= sanitize($r['email']) ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Téléphone:</strong> <?= sanitize($r['phone'] ?: 'Non renseigné') ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Institution:</strong> <?= sanitize($r['institution']) ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Niveau d'études:</strong> <?= sanitize($r['study_level']) ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Type de stage:</strong> <?= sanitize($r['internship_type']) ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Date de début:</strong> <?= date('d/m/Y', strtotime($r['start_date'])) ?>
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Date de fin:</strong> <?= date('d/m/Y', strtotime($r['end_date'])) ?>
                                                </div>
                                                <?php if (!empty($r['cv_path'])): ?>
                                                    <div class="col-12">
                                                        <form action="<?= BASE_URL ?>admin/download_cv.php" method="POST" class="d-inline">
                                                            <input type="hidden" name="csrf_token" value="<?= sanitize($csrf_token) ?>">
                                                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-download me-1"></i> Télécharger le CV</button>
                                                        </form>
                                                    </div>
                                                <?php endif; ?>
                                                <div class="col-12">
                                                    <strong>Motivation:</strong>
                                                    <p class="mt-2 p-3 bg-light rounded"><?= sanitize($r['motivation']) ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">Aucune demande trouvée.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
