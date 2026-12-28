<?php
/**
 * Page d'Accueil - Style OceanWP Responsive avec Bande d'Annonces Défilante
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/models/Article.php';
require_once __DIR__ . '/models/Gallery.php';
require_once __DIR__ . '/models/Video.php';
require_once __DIR__ . '/models/Event.php';
require_once __DIR__ . '/models/Testimonial.php';
require_once __DIR__ . '/includes/visitor_counter.php';

trackVisitor();
$visitorStats = getVisitorStats();

$articleModel = new Article($pdo);
$galleryModel = new Gallery($pdo);
$videoModel = new Video($pdo);
$eventModel = new Event($pdo);
$testimonialModel = new Testimonial($pdo);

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

// Créer la table testimonials si elle n'existe pas
$pdo->exec("CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    role VARCHAR(255),
    content TEXT NOT NULL,
    photo_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Vérifier si des témoignages existent, sinon les ajouter
$stmt = $pdo->query("SELECT COUNT(*) FROM testimonials");
$testimonial_count = $stmt->fetchColumn();

if ($testimonial_count == 0) {
    // Ajouter des témoignages par défaut avec noms africains
    $testimonials = [
        ['name' => 'Amadou Fall', 'role' => 'Directeur École Primaire', 'content' => 'CACSUP a transformé notre école grâce à ses programmes de formation. Nos enseignants sont maintenant mieux équipés pour former la jeunesse sénégalaise.', 'photo_path' => ''],
        ['name' => 'Fatou Sow', 'role' => 'Présidente Association Femmes', 'content' => 'L\'accompagnement de CACSUP dans nos projets d\'autonomisation des femmes a été déterminant. Nous avons vu un réel impact dans notre communauté.', 'photo_path' => ''],
        ['name' => 'Moussa Diop', 'role' => 'Chef de Village', 'content' => 'Grâce aux initiatives de CACSUP, notre village dispose maintenant d\'eau potable et d\'une école. Nos enfants ont un avenir meilleur.', 'photo_path' => '']
    ];
    
    foreach ($testimonials as $testimonial) {
        $stmt = $pdo->prepare("INSERT INTO testimonials (name, role, content, photo_path, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$testimonial['name'], $testimonial['role'], $testimonial['content'], $testimonial['photo_path']]);
    }
}

// Récupération des 4 derniers articles pour la grille
$gridArticles = $articleModel->getLatest(4, 0);

// Article principal pour la section 2 colonnes
$featuredArticle = $articleModel->getLatest(1, 0)[0] ?? null;

// Récupération des 4 images de la galerie
$galleryImages = $galleryModel->getAll(4);

// Récupération des 3 dernières vidéos
$homeVideos = $videoModel->getAll(3);

// Récupération de la catégorie "Évènement à venir" avec ses vidéos
$eventCategory = $pdo->query("SELECT * FROM categories WHERE slug = 'evenement-a-venir' LIMIT 1")->fetch();

// Récupération des 3 derniers articles de la catégorie "Évènement à venir"
$homeEvents = [];
if ($eventCategory) {
    $homeEvents = $articleModel->getLatest(3, 0, $eventCategory['id']);
}

// Récupération des 3 témoignages
$homeTestimonials = $testimonialModel->getAll(3);

$page_title = "Accueil";
$active_menu = "accueil";

include __DIR__ . '/includes/header.php';
?>

<!-- Hero / Banner avec Grande Image Full-Width et Champ de Recherche -->
<div class="hero-banner">
    <div class="container">
        <h1 class="hero-title"><?= sanitize($site_settings['site_name']) ?></h1>
        <p class="hero-sub"><?= sanitize($site_settings['site_slogan']) ?></p>
        
        <div class="hero-search-box">
            <form action="<?= BASE_URL ?>search.php" method="GET" class="d-flex">
                <input type="text" name="q" class="form-control hero-search-input" placeholder="Rechercher un article, un projet, une actualité..." required>
                <button type="submit" class="btn hero-search-btn">
                    <i class="fas fa-search me-1"></i> Rechercher
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Bande Verte avec Texte Défilant en Blanc Gras pour Annonces Rapides -->
<div class="ticker-wrapper">
    <div class="container-fluid px-3 d-flex align-items-center">
        <div class="ticker-badge">
            <i class="fas fa-bullhorn me-1"></i> FLASH INFO
        </div>
        <div class="ticker-content">
            <div class="ticker-text">
                <span class="me-5"><i class="fas fa-graduation-cap me-2 text-warning"></i> <strong>BOURSES D'ÉTUDES 2026-2027 :</strong> Nous informons le public que le programme de dons de bourses d'études en faveur des étudiants et apprenants défavorisés, initié par le CACSUP-SENEGAL a officiellement démarré !</span>
                <span class="me-5"><i class="fas fa-leaf me-2 text-warning"></i> <strong>ACTION ÉCOLOGIQUE :</strong> Grande campagne nationale de reboisement - Participez à la plantation !</span>
                <span class="me-5"><i class="fas fa-calendar-alt me-2 text-warning"></i> <strong>FORUM CITOYEN :</strong> Inscriptions gratuites ouvertes pour le prochain atelier sur le développement durable.</span>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">
    
    <!-- Grille d'Articles : 4 sur desktop, 2 sur tablette, 1 sur mobile -->
    <div class="mb-5">
        <h2 class="section-title"><i class="fas fa-newspaper me-2"></i> Nos Dernières Actualités</h2>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
            <?php if (!empty($gridArticles)): ?>
                <?php foreach ($gridArticles as $article): ?>
                    <div class="col">
                        <div class="card-article">
                            <div class="card-article-img-wrapper">
                                <span class="badge-category"><?= sanitize($article['category_name']) ?></span>
                                <?php 
                                $safeArticleImage = safe_upload_path($article['featured_image'] ?? '');
                                $img_path = ($safeArticleImage !== '' && file_exists(UPLOAD_DIR . $safeArticleImage))
                                    ? upload_url_for($safeArticleImage)
                                    : UPLOAD_URL . 'default-article.jpg';
                                ?>
                                <img src="<?= $img_path ?>" alt="<?= sanitize($article['title']) ?>" class="card-article-img">
                            </div>
                            <div class="card-article-body">
                                <div class="card-article-date">
                                    <i class="far fa-calendar-alt"></i> <?= date('d/m/Y', strtotime($article['date_published'])) ?>
                                </div>
                                <h3 class="card-article-title">
                                    <a href="<?= BASE_URL ?>article/<?= sanitize($article['slug']) ?>"><?= sanitize($article['title']) ?></a>
                                </h3>
                                <div class="card-article-excerpt">
                                    <?= sanitize(mb_strimwidth(strip_tags($article['excerpt'] ?: $article['content']), 0, 110, '...')) ?>
                                </div>
                                <a href="<?= BASE_URL ?>article/<?= sanitize($article['slug']) ?>" class="btn-read-more">
                                    Lire la suite <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <p class="text-muted">Aucun article publié pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Section Vidéos de la Médiathèque -->
    <div class="mb-5">
        <h2 class="section-title"><i class="fas fa-video me-2"></i> Nos Vidéos</h2>
        <div class="row g-4">
            <?php if (!empty($homeVideos)): ?>
                <?php foreach ($homeVideos as $video): ?>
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
            <?php else: ?>
                <div class="col-12">
                    <p class="text-muted">Aucune vidéo disponible pour le moment.</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-4">
            <a href="<?= BASE_URL ?>mediatheque.php" class="btn btn-outline-success">
                <i class="fas fa-play-circle me-2"></i> Voir toutes les vidéos
            </a>
        </div>
    </div>

    <!-- Section 2 Colonnes : Desktop 2/3 Article Principal + 1/3 Galerie | Mobile l'un sous l'autre -->
    <div class="row g-4 mt-4">
        <!-- Colonne Gauche (2/3) : Article à la Une -->
        <div class="col-lg-8">
            <h2 class="section-title"><i class="fas fa-star me-2"></i> À la Une</h2>
            <?php if ($featuredArticle): ?>
                <div class="main-featured-article">
                    <?php 
                    $safeFeaturedImage = safe_upload_path($featuredArticle['featured_image'] ?? '');
                    $feat_img = ($safeFeaturedImage !== '' && file_exists(UPLOAD_DIR . $safeFeaturedImage))
                        ? upload_url_for($safeFeaturedImage)
                        : UPLOAD_URL . 'default-article.jpg';
                    ?>
                    <img src="<?= $feat_img ?>" alt="<?= sanitize($featuredArticle['title']) ?>" class="main-featured-img">
                    
                    <div class="d-flex align-items-center gap-3 text-muted mb-2">
                        <span class="badge bg-primary"><i class="fas fa-folder me-1"></i> <?= sanitize($featuredArticle['category_name']) ?></span>
                        <span><i class="far fa-calendar-alt me-1"></i> <?= date('d/m/Y', strtotime($featuredArticle['date_published'])) ?></span>
                        <span><i class="far fa-user me-1"></i> <?= sanitize($featuredArticle['author']) ?></span>
                    </div>

                    <h3 class="fw-bold my-3">
                        <a href="<?= BASE_URL ?>article/<?= sanitize($featuredArticle['slug']) ?>" class="text-dark text-decoration-none">
                            <?= sanitize($featuredArticle['title']) ?>
                        </a>
                    </h3>

                    <!-- Contenu avec texte justifié -->
                    <div class="article-content justified-text mb-3" style="text-align: justify;">
                        <?= mb_strimwidth(strip_tags($featuredArticle['content']), 0, 350, '...') ?>
                    </div>

                    <a href="<?= BASE_URL ?>article/<?= sanitize($featuredArticle['slug']) ?>" class="btn btn-primary px-4 py-2">
                        Lire l'article complet <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            <?php else: ?>
                <p class="text-muted">Aucun article à mettre en avant.</p>
            <?php endif; ?>
        </div>

        <!-- Colonne Droite (1/3) : Vidéo de Présentation YouTube -->
        <div class="col-lg-4">
            <h2 class="section-title"><i class="fas fa-play-circle me-2"></i> Vidéo de Présentation</h2>
            <div class="video-wrapper">
                <?php
                // Priorité 1 : vidéo configurée dans les réglages admin
                // Priorité 2 : vidéo fixe de présentation CACSUP
                $home_vid_id = 'Xf8fPla2BS0'; // vidéo par défaut
                if (!empty($site_settings['home_video_url'])) {
                    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $site_settings['home_video_url'], $m)) {
                        $home_vid_id = $m[1];
                    }
                }
                ?>
                <div class="video-container">
                    <iframe
                        src="https://www.youtube.com/embed/<?= $home_vid_id ?>"
                        title="Vidéo de présentation - CACSUP Sénégal"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen>
                    </iframe>
                </div>
                <div class="video-caption">
                    <p class="mb-0"><i class="fas fa-info-circle me-1"></i> Découvrez nos actions et notre engagement</p>
                </div>
            </div>

            <!-- Galerie Photos (en dessous) -->
            <h2 class="section-title mt-4"><i class="fas fa-images me-2"></i> Galerie Photos</h2>
            <div class="gallery-grid">
                <?php if (!empty($galleryImages)): ?>
                    <?php foreach ($galleryImages as $img): ?>
                        <div class="gallery-item">
                            <?php
                            $safeGalleryImage = safe_upload_path($img['image_path'] ?? '');
                            $g_img = ($safeGalleryImage !== '' && file_exists(UPLOAD_DIR . $safeGalleryImage))
                                ? upload_url_for($safeGalleryImage)
                                : UPLOAD_URL . 'gallery1.jpg';
                            ?>
                            <img src="<?= $g_img ?>" alt="<?= sanitize($img['title']) ?>" title="<?= sanitize($img['title']) ?>" loading="lazy" onclick="openGallery('<?= $g_img ?>', '<?= sanitize($img['title']) ?>')" style="cursor: pointer;">
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php for($i=1; $i<=4; $i++): ?>
                        <div class="gallery-item">
                            <img src="<?= UPLOAD_URL ?>gallery<?= $i ?>.jpg" alt="Galerie <?= $i ?>" loading="lazy" onclick="openGallery('<?= UPLOAD_URL ?>gallery<?= $i ?>.jpg', 'Galerie <?= $i ?>')" style="cursor: pointer;">
                        </div>
                    <?php endfor; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Section Témoignages -->
    <div class="mb-5">
        <h2 class="section-title"><i class="fas fa-quote-left me-2"></i> Ce qu'ils disent de nous</h2>
        <div class="row g-4">
            <?php if (!empty($homeTestimonials)): ?>
                <?php foreach ($homeTestimonials as $testimonial): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <div class="card-body text-center">
                                <?php $safeTestimonialPhoto = safe_upload_path($testimonial['photo_path'] ?? ''); ?>
                            <?php if ($safeTestimonialPhoto !== '' && file_exists(UPLOAD_DIR . $safeTestimonialPhoto)): ?>
                                    <img src="<?= upload_url_for($safeTestimonialPhoto) ?>" alt="<?= sanitize($testimonial['name']) ?>" class="rounded-circle mb-3" style="width: 80px; height: 80px; object-fit: cover;">
                                <?php else: ?>
                                    <?php
                                    // Use specific African face images based on name
                                    $african_images = [
                                        'Amadou Fall' => 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=200&h=200&fit=crop&crop=face',
                                        'Fatou Sow' => 'https://images.unsplash.com/photo-1531123897727-8f129e1688ce?w=200&h=200&fit=crop&crop=face'
                                    ];
                                    $img_url = $african_images[$testimonial['name']] ?? 'https://ui-avatars.com/api/?name=' . urlencode($testimonial['name']) . '&background=2E7D32&color=fff&size=160';
                                    ?>
                                    <img src="<?= $img_url ?>" alt="<?= sanitize($testimonial['name']) ?>" class="rounded-circle mb-3" style="width: 80px; height: 80px; object-fit: cover;">
                                <?php endif; ?>
                                <h5 class="card-title fw-bold text-primary"><?= sanitize($testimonial['name']) ?></h5>
                                <?php if (!empty($testimonial['role'])): ?>
                                    <p class="text-muted small mb-3"><?= sanitize($testimonial['role']) ?></p>
                                <?php endif; ?>
                                <p class="card-text fst-italic">"<?= sanitize($testimonial['content']) ?>"</p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i> Aucun témoignage pour le moment.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Section Événements -->
    <div class="mb-5">
        <h2 class="section-title"><i class="fas fa-calendar-alt me-2"></i> Événements à Venir</h2>
        
        <!-- Vidéo de la catégorie -->
        <?php if ($eventCategory && (!empty($eventCategory['video_path']) || !empty($eventCategory['youtube_url']))): ?>
            <div class="mb-4">
                <?php $safeEventVideo = safe_upload_path($eventCategory['video_path'] ?? ''); ?>
                <?php if ($safeEventVideo !== '' && file_exists(UPLOAD_DIR . $safeEventVideo)): ?>
                    <div class="ratio ratio-16x9 rounded shadow-sm overflow-hidden">
                        <video controls class="w-100">
                            <source src="<?= upload_url_for($safeEventVideo) ?>">
                            Votre navigateur ne supporte pas la lecture vidéo.
                        </video>
                    </div>
                <?php elseif (!empty($eventCategory['youtube_url'])): ?>
                    <?php
                    $youtube_id = '';
                    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $eventCategory['youtube_url'], $matches)) {
                        $youtube_id = $matches[1];
                    }
                    ?>
                    <?php if ($youtube_id): ?>
                        <div class="ratio ratio-16x9 rounded shadow-sm overflow-hidden">
                            <iframe src="https://www.youtube.com/embed/<?= $youtube_id ?>" title="YouTube video" allowfullscreen></iframe>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="row g-4">
            <?php if (!empty($homeEvents)): ?>
                <?php foreach ($homeEvents as $event): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100">
                            <?php if (!empty($event['featured_image'])): ?>
                                <?php $safeEventImage = safe_upload_path($event['featured_image'] ?? ''); ?>
                            <?php if ($safeEventImage !== '' && file_exists(UPLOAD_DIR . $safeEventImage)): ?>
                                <img src="<?= upload_url_for($safeEventImage) ?>" alt="<?= sanitize($event['title']) ?>" class="card-img-top" style="height: 200px; object-fit: cover;">
                            <?php endif; ?>
                            <?php else: ?>
                                <div class="card-img-top bg-success d-flex align-items-center justify-content-center" style="height: 200px;">
                                    <i class="fas fa-calendar-alt fa-3x text-white"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-primary">
                                        <i class="far fa-calendar me-1"></i>
                                        <?= date('d/m/Y', strtotime($event['date_published'])) ?>
                                    </span>
                                    <span class="badge bg-info text-dark">
                                        <i class="fas fa-tag me-1"></i>
                                        <?= sanitize($event['category_name']) ?>
                                    </span>
                                </div>
                                <h5 class="card-title fw-bold text-primary"><?= sanitize($event['title']) ?></h5>
                                <?php if (!empty($event['excerpt'])): ?>
                                    <p class="card-text text-muted small"><?= sanitize(mb_strimwidth($event['excerpt'], 0, 120, '...')) ?></p>
                                <?php elseif (!empty($event['content'])): ?>
                                    <p class="card-text text-muted small"><?= sanitize(mb_strimwidth(strip_tags($event['content']), 0, 120, '...')) ?></p>
                                <?php endif; ?>
                                <a href="<?= BASE_URL ?>article/<?= sanitize($event['slug']) ?>" class="btn btn-sm btn-outline-success mt-2">Lire la suite</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i> Aucun événement à venir pour le moment.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- Bande Défilante des Partenaires (Homepage only) -->
<div class="partners-band">
    <div class="container-fluid">
        <div class="partners-scroll">
            <?php
            require_once __DIR__ . '/models/Partner.php';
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
            $partnerModel = new Partner($pdo);
            $partners = $partnerModel->getAll();
            ?>
            <?php if (!empty($partners)): ?>
                <?php foreach ($partners as $partner): ?>
                    <div class="partner-item">
                        <?php if (!empty($partner['website_url'])): ?>
                            <a href="<?= sanitize($partner['website_url']) ?>" target="_blank" rel="noopener noreferrer">
                        <?php endif; ?>
                        <?php $safePartnerLogo = safe_upload_path($partner['logo_path'] ?? ''); ?>
                        <?php if ($safePartnerLogo !== '' && file_exists(UPLOAD_DIR . $safePartnerLogo)): ?>
                            <img src="<?= upload_url_for($safePartnerLogo) ?>" alt="<?= sanitize($partner['name']) ?>" title="<?= sanitize($partner['name']) ?>">
                        <?php endif; ?>
                        <?php if (!empty($partner['website_url'])): ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="partner-item">
                    <span class="text-muted">Aucun partenaire pour le moment</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
