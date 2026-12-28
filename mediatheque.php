<?php
/**
 * Page Médiathèque - Affichage des vidéos YouTube CACSUP Sénégal
 */

require_once __DIR__ . '/config.php';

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

require_once __DIR__ . '/models/Video.php';

$videoModel = new Video($pdo);
$all_videos = $videoModel->getAll();

$page_title = "Médiathèque";
$active_menu = "mediatheque";

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<div class="hero-banner">
    <div class="container">
        <h1 class="hero-title">Médiathèque</h1>
        <p class="hero-sub">Découvrez toutes nos vidéos YouTube sur les actions de CACSUP Sénégal</p>
    </div>
</div>

<div class="container my-5">
    <div class="mb-4">
        <h2 class="section-title"><i class="fas fa-video me-2"></i> Nos Vidéos</h2>
        <p class="text-muted">Retrouvez l'ensemble de nos productions vidéo sur nos activités et engagements.</p>
    </div>

    <?php if (!empty($all_videos)): ?>
        <div class="row g-4">
            <?php foreach ($all_videos as $video): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="video-wrapper">
                        <div class="video-container">
                            <iframe 
                                src="https://www.youtube.com/embed/<?= sanitize($video['youtube_id']) ?>" 
                                title="<?= sanitize($video['title']) ?>" 
                                frameborder="0" 
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                                allowfullscreen>
                            </iframe>
                        </div>
                        <div class="video-caption p-3">
                            <h6 class="fw-bold text-primary mb-1"><?= sanitize($video['title']) ?></h6>
                            <?php if (!empty($video['description'])): ?>
                                <p class="small mb-0 text-muted"><?= sanitize(mb_strimwidth($video['description'], 0, 100, '...')) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">
            <i class="fas fa-info-circle me-2"></i> Aucune vidéo disponible pour le moment.
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
