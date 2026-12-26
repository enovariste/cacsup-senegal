<?php
/**
 * Gestion de la Médiathèque (Vidéos YouTube) - Administration CACSUP Sénégal
 */

require_once __DIR__ . '/../config.php';
include __DIR__ . '/includes/header.php';

// Créer la table videos si elle n'existe pas
$pdo->exec("CREATE TABLE IF NOT EXISTS videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    youtube_id VARCHAR(20) NOT NULL,
    description TEXT,
    thumbnail VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
try {
    $pdo->exec("CREATE INDEX idx_youtube_id ON videos (youtube_id)");
} catch (PDOException $e) {
    // Index may already exist, ignore error
}

// Vérifier si des vidéos existent, sinon les ajouter
$stmt = $pdo->query("SELECT COUNT(*) FROM videos");
$video_count = $stmt->fetchColumn();

if ($video_count == 0) {
    // Ajouter les vidéos par défaut
    $videos = [
        ['title' => 'Présentation CACSUP', 'youtube_id' => 'Xf8fPla2BS0', 'description' => 'Découvrez nos actions pour l\'éducation et l\'environnement.', 'thumbnail' => ''],
        ['title' => 'Nos Actions sur le Terrain', 'youtube_id' => 'zrZyZjbpuN0', 'description' => 'L\'impact de nos projets auprès des communautés locales.', 'thumbnail' => ''],
        ['title' => 'Témoignages et Impact', 'youtube_id' => 'GsopPAjR--g', 'description' => 'Retour sur nos initiatives de développement durable.', 'thumbnail' => '']
    ];
    
    foreach ($videos as $video) {
        $stmt = $pdo->prepare("INSERT INTO videos (title, youtube_id, description, thumbnail, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$video['title'], $video['youtube_id'], $video['description'], $video['thumbnail']]);
    }
}

require_once __DIR__ . '/../models/Video.php';

$videoModel = new Video($pdo);

$success_msg = '';
$error_msg = '';

$action = $_GET['action'] ?? 'list';
$video_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isDeleteAction = $action === 'delete';

// Destructive actions require POST and a CSRF token.
if ($action === 'delete' && $video_id > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $success_msg = $videoModel->delete($video_id) ? "Vidéo supprimée avec succès." : "Erreur lors de la suppression de la vidéo.";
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
        $youtube_id = trim($_POST['youtube_id'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $thumbnail = trim($_POST['thumbnail'] ?? '');

        if (empty($title) || empty($youtube_id)) {
            $error_msg = "Le titre et l'ID YouTube sont obligatoires.";
        } else {
            // Extract the ID from supported YouTube URLs and reject arbitrary values.
            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([A-Za-z0-9_-]{11})/i', $youtube_id, $matches)) {
                $youtube_id = $matches[1];
            }
            if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $youtube_id) || strlen($title) > 255 || strlen($description) > 5000 ||
                ($thumbnail !== '' && (!filter_var($thumbnail, FILTER_VALIDATE_URL) || strtolower((string) parse_url($thumbnail, PHP_URL_SCHEME)) !== 'https' || !in_array(strtolower((string) parse_url($thumbnail, PHP_URL_HOST)), ['img.youtube.com', 'i.ytimg.com'], true)))) {
                $error_msg = "ID YouTube, miniature ou description invalide.";
            } elseif ($video_id > 0) {
                if ($videoModel->update($video_id, $title, $youtube_id, $description, $thumbnail)) {
                    $success_msg = "Vidéo mise à jour avec succès !";
                    $action = 'list';
                } else {
                    $error_msg = "Erreur de mise à jour.";
                }
            } else {
                if ($videoModel->create($title, $youtube_id, $description, $thumbnail)) {
                    $success_msg = "Vidéo ajoutée avec succès !";
                    $action = 'list';
                } else {
                    $error_msg = "Erreur de création de la vidéo.";
                }
            }
        }
    }
}

$all_videos = $videoModel->getAll();
$edit_video = ($video_id > 0) ? $videoModel->getById($video_id) : null;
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
        <h2 class="fw-bold text-success mb-1">Médiathèque</h2>
        <p class="text-muted">Gestion des vidéos YouTube CACSUP Sénégal.</p>
    </div>
    <a href="<?= BASE_URL ?>mediatheque.php" target="_blank" class="btn btn-outline-success">
        <i class="fas fa-external-link-alt me-1"></i> Voir la page publique
    </a>
</div>

<div class="row g-4">
    <!-- Formulaire d'ajout / édition (Colonne de gauche) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0 text-success">
                    <i class="fas <?= ($video_id > 0) ? 'fa-edit' : 'fa-plus-circle' ?> me-2"></i> 
                    <?= ($video_id > 0) ? 'Modifier la Vidéo' : 'Nouvelle Vidéo' ?>
                </h5>
            </div>
            <div class="card-body p-4">
                <form action="<?= BASE_URL ?>admin/mediatheque.php?action=<?= $action ?>&id=<?= $video_id ?>" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Titre de la vidéo *</label>
                        <input type="text" name="title" class="form-control" value="<?= sanitize($edit_video['title'] ?? '') ?>" required placeholder="Ex: Présentation CACSUP">
                    </div>

                    <div class="mb-3">
                        <label class="form-label font-weight-bold">ID ou URL YouTube *</label>
                        <input type="text" name="youtube_id" class="form-control" value="<?= sanitize($edit_video['youtube_id'] ?? '') ?>" required placeholder="Ex: Xf8fPla2BS0 ou https://youtube.com/watch?v=Xf8fPla2BS0">
                        <small class="text-muted">Collez l'ID de la vidéo ou l'URL complète</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Miniature (URL)</label>
                        <input type="text" name="thumbnail" class="form-control" value="<?= sanitize($edit_video['thumbnail'] ?? '') ?>" placeholder="https://img.youtube.com/vi/ID/maxresdefault.jpg">
                        <small class="text-muted">Laissez vide pour utiliser la miniature YouTube par défaut</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Description de la vidéo..."><?= sanitize($edit_video['description'] ?? '') ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <?php if ($video_id > 0): ?>
                            <a href="<?= BASE_URL ?>admin/mediatheque.php" class="btn btn-outline-secondary btn-sm">Annuler</a>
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

    <!-- Liste des vidéos (Colonne de droite) -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0 text-success"><i class="fas fa-video me-2"></i> Vidéos YouTube</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Miniature</th>
                                <th>Titre</th>
                                <th>ID YouTube</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($all_videos)): ?>
                                <?php foreach ($all_videos as $v): ?>
                                    <tr>
                                        <td>
                                            <img src="<?= !empty($v['thumbnail']) ? sanitize($v['thumbnail']) : 'https://img.youtube.com/vi/' . sanitize($v['youtube_id']) . '/default.jpg' ?>" 
                                                 alt="<?= sanitize($v['title']) ?>" 
                                                 class="rounded" 
                                                 style="width: 80px; height: 45px; object-fit: cover;">
                                        </td>
                                        <td class="fw-bold"><?= sanitize($v['title']) ?></td>
                                        <td><code><?= sanitize($v['youtube_id']) ?></code></td>
                                        <td class="text-end">
                                            <a href="https://youtube.com/watch?v=<?= sanitize($v['youtube_id']) ?>" target="_blank" class="btn btn-sm btn-outline-info me-1"><i class="fas fa-external-link-alt"></i></a>
                                            <a href="<?= BASE_URL ?>admin/mediatheque.php?action=edit&id=<?= $v['id'] ?>" class="btn btn-sm btn-outline-primary me-1"><i class="fas fa-edit"></i></a>
                                            <form action="<?= BASE_URL ?>admin/mediatheque.php?action=delete&id=<?= (int)$v['id'] ?>" method="POST" class="d-inline" onsubmit="return confirm('Supprimer cette vidéo ?');"><input type="hidden" name="csrf_token" value="<?= sanitize($csrf_token) ?>"><button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash-alt"></i></button></form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Aucune vidéo trouvée.</td>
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
