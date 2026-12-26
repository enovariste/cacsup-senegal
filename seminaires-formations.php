<?php
/**
 * Page Séminaires et Formations - CACSUP Sénégal
 * Affiche les programmes de formation, séminaires et ressources vidéo
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/models/Video.php';
require_once __DIR__ . '/models/Article.php';

$videoModel = new Video($pdo);
$articleModel = new Article($pdo);

// Vidéos de formation depuis la médiathèque
$videos = [];
try {
    $videos = $videoModel->getAll(6);
} catch (Exception $e) { }

// Articles liés à la formation/éducation
$formationArticles = [];
try {
    // Cherche les articles dans la catégorie Éducation ou Formation
    $stmt = $pdo->query("
        SELECT a.*, c.name as category_name 
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE c.slug IN ('education', 'formation', 'seminaire', 'evenements') 
           OR LOWER(a.title) LIKE '%formation%' 
           OR LOWER(a.title) LIKE '%séminaire%' 
           OR LOWER(a.title) LIKE '%atelier%' 
           OR LOWER(a.title) LIKE '%cours%'
        ORDER BY a.date_published DESC 
        LIMIT 6
    ");
    $formationArticles = $stmt->fetchAll();
} catch (Exception $e) {
    // Si pas de filtre, on prend les derniers articles
    try {
        $formationArticles = $articleModel->getLatest(4, 0);
    } catch (Exception $e2) { }
}

$page_title = "Séminaires & Formations";
$meta_description = "Découvrez nos programmes de séminaires et formations professionnelles du CACSUP Sénégal";
$active_menu = "seminaires-formations";

include __DIR__ . '/includes/header.php';
?>

<!-- ================================================================
     BANNIÈRE DE PAGE - Style premium
     ================================================================ -->
<div class="sf-page-banner">
    <div class="sf-banner-overlay"></div>
    <div class="container position-relative" style="z-index: 2;">
        <div class="row justify-content-center text-center">
            <div class="col-lg-8">
                <div class="sf-banner-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <h1 class="sf-banner-title">Séminaires & Formations</h1>
                <p class="sf-banner-sub">Développez vos compétences avec nos programmes de formation professionnelle et académique</p>
                <div class="d-flex justify-content-center gap-3 flex-wrap mt-4">
                    <a href="#programmes" class="btn sf-btn-outline">
                        <i class="fas fa-book-open me-2"></i> Nos Programmes
                    </a>
                    <a href="<?= BASE_URL ?>page/contact#recommandation-stage" class="btn sf-btn-primary">
                        <i class="fas fa-file-signature me-2"></i> Déposer une demande de stage
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================================================================
     COMPTEURS / STATS
     ================================================================ -->
<div class="sf-stats-bar">
    <div class="container">
        <div class="row g-0 justify-content-center">
            <div class="col-6 col-md-3">
                <div class="sf-stat-item">
                    <div class="sf-stat-number">10+</div>
                    <div class="sf-stat-label">Formations Disponibles</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sf-stat-item">
                    <div class="sf-stat-number">500+</div>
                    <div class="sf-stat-label">Apprenants Formés</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sf-stat-item">
                    <div class="sf-stat-number"><?= count($videos) > 0 ? count($videos) . '+' : '5+' ?></div>
                    <div class="sf-stat-label">Vidéos de Formation</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="sf-stat-item">
                    <div class="sf-stat-number">3</div>
                    <div class="sf-stat-label">Modes de Formation</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">

    <!-- Fil d'Ariane -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Accueil</a></li>
            <li class="breadcrumb-item active" aria-current="page">Séminaires & Formations</li>
        </ol>
    </nav>

    <!-- ================================================================
         SECTION : TYPES DE FORMATIONS
         ================================================================ -->
    <div id="programmes" class="mb-5 pt-2">
        <h2 class="section-title"><i class="fas fa-layer-group me-2"></i> Nos Modes de Formation</h2>
        <div class="row g-4">
            <div class="col-lg-4 col-md-6">
                <div class="sf-mode-card sf-mode-online">
                    <div class="sf-mode-icon">
                        <i class="fas fa-laptop-code"></i>
                    </div>
                    <h3>Formation en Ligne</h3>
                    <p>Accédez à nos cours depuis chez vous, à votre rythme. Supports numériques, vidéos pédagogiques et exercices interactifs.</p>
                    <ul class="sf-mode-features">
                        <li><i class="fas fa-check me-2"></i>Flexible et accessible partout</li>
                        <li><i class="fas fa-check me-2"></i>Supports téléchargeables</li>
                        <li><i class="fas fa-check me-2"></i>Suivi personnalisé en ligne</li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="sf-mode-card sf-mode-presential">
                    <div class="sf-mode-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <h3>Formation Présentielle</h3>
                    <p>Participez à nos séminaires en salle avec nos formateurs experts. Travaux pratiques, études de cas et échanges directs.</p>
                    <ul class="sf-mode-features">
                        <li><i class="fas fa-check me-2"></i>Interaction directe formateur-apprenant</li>
                        <li><i class="fas fa-check me-2"></i>Travaux en groupe</li>
                        <li><i class="fas fa-check me-2"></i>Attestation de participation</li>
                    </ul>
                </div>
            </div>
            <div class="col-lg-4 col-md-6">
                <div class="sf-mode-card sf-mode-mixed">
                    <div class="sf-mode-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <h3>Formation Mixte</h3>
                    <p>Le meilleur des deux mondes : cours en ligne complétés par des sessions en présentiel pour les travaux pratiques.</p>
                    <ul class="sf-mode-features">
                        <li><i class="fas fa-check me-2"></i>Théorie en ligne + Pratique en salle</li>
                        <li><i class="fas fa-check me-2"></i>Calendrier flexible</li>
                        <li><i class="fas fa-check me-2"></i>Certification à la clé</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- ================================================================
         SECTION : DOMAINES DE FORMATION
         ================================================================ -->
    <div class="mb-5">
        <h2 class="section-title"><i class="fas fa-graduation-cap me-2"></i> Domaines de Formation</h2>
        <div class="row g-3">
            <?php
            $domains = [
                ['icon' => 'fas fa-leaf', 'color' => '#2E7D32', 'name' => 'Environnement & Écologie', 'desc' => 'Développement durable, reboisement, gestion des ressources naturelles'],
                ['icon' => 'fas fa-book', 'color' => '#0F2A4A', 'name' => 'Éducation & Pédagogie', 'desc' => 'Accompagnement académique, soutien scolaire, bourses et orientation'],
                ['icon' => 'fas fa-chart-line', 'color' => '#0077B6', 'name' => 'Entrepreneuriat & Gestion', 'desc' => 'Création d\'entreprise, gestion de projet, économie verte'],
                ['icon' => 'fas fa-laptop', 'color' => '#6D28D9', 'name' => 'Numérique & Informatique', 'desc' => 'Compétences digitales, bureautique, développement web'],
                ['icon' => 'fas fa-users', 'color' => '#D97706', 'name' => 'Leadership & Citoyenneté', 'desc' => 'Développement personnel, leadership associatif, engagement citoyen'],
                ['icon' => 'fas fa-hands-helping', 'color' => '#DC2626', 'name' => 'Social & Humanitaire', 'desc' => 'Action communautaire, bénévolat, projets solidaires'],
            ];
            foreach ($domains as $domain):
            ?>
                <div class="col-lg-4 col-md-6">
                    <div class="sf-domain-card">
                        <div class="sf-domain-icon" style="background-color: <?= $domain['color'] ?>20; color: <?= $domain['color'] ?>;">
                            <i class="<?= $domain['icon'] ?>"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-1"><?= $domain['name'] ?></h5>
                            <p class="text-muted small mb-0"><?= $domain['desc'] ?></p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ================================================================
         SECTION : VIDÉOS DE FORMATION
         ================================================================ -->
    <?php if (!empty($videos)): ?>
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title mb-0"><i class="fas fa-play-circle me-2"></i> Vidéos de Formation</h2>
            <a href="<?= BASE_URL ?>mediatheque.php" class="btn btn-outline-primary btn-sm">
                Voir tout <i class="fas fa-arrow-right ms-1"></i>
            </a>
        </div>
        <div class="row g-4">
            <?php foreach ($videos as $video): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="sf-video-card">
                        <div class="sf-video-thumb">
                            <img src="https://img.youtube.com/vi/<?= sanitize($video['youtube_id']) ?>/hqdefault.jpg"
                                 alt="<?= sanitize($video['title']) ?>" loading="lazy">
                            <a href="https://www.youtube.com/watch?v=<?= sanitize($video['youtube_id']) ?>"
                               target="_blank" rel="noopener noreferrer" class="sf-video-play-btn">
                                <i class="fas fa-play"></i>
                            </a>
                        </div>
                        <div class="sf-video-info">
                            <h5 class="sf-video-title"><?= sanitize($video['title']) ?></h5>
                            <?php if (!empty($video['description'])): ?>
                                <p class="sf-video-desc"><?= sanitize(mb_strimwidth($video['description'], 0, 100, '...')) ?></p>
                            <?php endif; ?>
                            <a href="https://www.youtube.com/watch?v=<?= sanitize($video['youtube_id']) ?>"
                               target="_blank" rel="noopener noreferrer" class="sf-video-link">
                                <i class="fab fa-youtube me-1"></i> Regarder sur YouTube
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================================================================
         SECTION : ACTUALITÉS FORMATION
         ================================================================ -->
    <?php if (!empty($formationArticles)): ?>
    <div class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="section-title mb-0"><i class="fas fa-newspaper me-2"></i> Actualités Formation</h2>
        </div>
        <div class="row g-4">
            <?php foreach ($formationArticles as $article): ?>
                <div class="col-lg-6">
                    <div class="sf-article-card">
                        <?php
                        $safeArticleImage = safe_upload_path($article['featured_image'] ?? '');
                        $img_path = ($safeArticleImage !== '' && file_exists(UPLOAD_DIR . $safeArticleImage))
                            ? upload_url_for($safeArticleImage)
                            : UPLOAD_URL . 'default-article.jpg';
                        ?>
                        <img src="<?= $img_path ?>" alt="<?= sanitize($article['title']) ?>" class="sf-article-img" loading="lazy">
                        <div class="sf-article-body">
                            <span class="sf-article-category"><?= sanitize($article['category_name'] ?? 'Formation') ?></span>
                            <h4 class="sf-article-title">
                                <a href="<?= BASE_URL ?>article/<?= sanitize($article['slug']) ?>">
                                    <?= sanitize($article['title']) ?>
                                </a>
                            </h4>
                            <p class="sf-article-excerpt">
                                <?= sanitize(mb_strimwidth(strip_tags($article['excerpt'] ?: $article['content']), 0, 130, '...')) ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">
                                    <i class="far fa-calendar-alt me-1"></i>
                                    <?= date('d/m/Y', strtotime($article['date_published'])) ?>
                                </span>
                                <a href="<?= BASE_URL ?>article/<?= sanitize($article['slug']) ?>" class="btn-read-more">
                                    Lire <i class="fas fa-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ================================================================
         SECTION : DEMANDE DE STAGE / CTA
         ================================================================ -->
    <div class="sf-cta-block">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <h3 class="text-white fw-bold mb-2">
                    <i class="fas fa-briefcase me-2"></i> Vous cherchez un stage de recommandation ?
                </h3>
                <p class="text-white-50 mb-0">
                    CACSUP Sénégal vous aide dans votre démarche de stage en vous fournissant une lettre de recommandation officielle.
                    Remplissez notre formulaire en ligne sur la page Contact.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <a href="<?= BASE_URL ?>page/contact#recommandation-stage" class="btn btn-light btn-lg fw-bold px-4 py-3">
                    <i class="fas fa-file-signature me-2"></i> Déposer ma demande
                </a>
            </div>
        </div>
    </div>

</div>

<!-- STYLES SPÉCIFIQUES À CETTE PAGE -->
<style>
/* ---- Bannière ---- */
.sf-page-banner {
    position: relative;
    background: linear-gradient(135deg, #0F2A4A, #1E5080);
    padding: 80px 0 60px;
    overflow: hidden;
}
.sf-page-banner::before {
    content: '';
    position: absolute;
    inset: 0;
    background: url('<?= UPLOAD_URL ?>hero-banner.jpg') center/cover no-repeat;
    opacity: 0.12;
}
.sf-banner-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(135deg, rgba(15,42,74,0.85), rgba(46,125,50,0.5));
}
.sf-banner-icon {
    width: 80px; height: 80px;
    background: rgba(255,255,255,0.15);
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 2rem; color: white;
    margin: 0 auto 20px;
    backdrop-filter: blur(10px);
}
.sf-banner-title {
    font-size: 2.8rem; font-weight: 800; color: white;
    text-shadow: 0 2px 8px rgba(0,0,0,0.4);
    margin-bottom: 15px;
}
.sf-banner-sub {
    font-size: 1.15rem; color: rgba(255,255,255,0.85);
    font-weight: 300;
}
.sf-btn-primary {
    background: #2E7D32; color: white; border: none;
    padding: 12px 28px; border-radius: 50px; font-weight: 700;
    transition: all 0.3s ease;
}
.sf-btn-primary:hover { background: #1B5E20; color: white; transform: translateY(-2px); }
.sf-btn-outline {
    background: transparent; color: white;
    border: 2px solid rgba(255,255,255,0.6);
    padding: 12px 28px; border-radius: 50px; font-weight: 700;
    transition: all 0.3s ease;
}
.sf-btn-outline:hover { background: rgba(255,255,255,0.15); color: white; }

/* ---- Stats Bar ---- */
.sf-stats-bar {
    background: white;
    border-bottom: 1px solid #e2e8f0;
    box-shadow: 0 4px 15px rgba(15,42,74,0.08);
}
.sf-stat-item {
    padding: 25px 20px;
    text-align: center;
    border-right: 1px solid #e2e8f0;
}
.sf-stat-item:last-child { border-right: none; }
.sf-stat-number {
    font-size: 2.2rem; font-weight: 800;
    color: var(--primary-color);
    line-height: 1;
}
.sf-stat-label {
    font-size: 0.85rem; color: var(--text-muted);
    font-weight: 600; margin-top: 5px;
}

/* ---- Modes de Formation ---- */
.sf-mode-card {
    border-radius: 16px; padding: 30px;
    height: 100%;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    position: relative; overflow: hidden;
}
.sf-mode-card::before {
    content: '';
    position: absolute; top: -30px; right: -30px;
    width: 120px; height: 120px; border-radius: 50%;
    opacity: 0.1;
}
.sf-mode-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.12);
}
.sf-mode-online { background: linear-gradient(135deg, #EBF3FA, #DBEAFE); border: 1px solid #BFDBFE; }
.sf-mode-online::before { background: #0077B6; }
.sf-mode-presential { background: linear-gradient(135deg, #ECFDF5, #D1FAE5); border: 1px solid #A7F3D0; }
.sf-mode-presential::before { background: #2E7D32; }
.sf-mode-mixed { background: linear-gradient(135deg, #FFF7ED, #FDE8CC); border: 1px solid #FCD9A0; }
.sf-mode-mixed::before { background: #D97706; }

.sf-mode-icon {
    font-size: 2.5rem; margin-bottom: 20px;
    color: var(--primary-color);
}
.sf-mode-online .sf-mode-icon { color: #0077B6; }
.sf-mode-presential .sf-mode-icon { color: #2E7D32; }
.sf-mode-mixed .sf-mode-icon { color: #D97706; }

.sf-mode-card h3 {
    font-size: 1.3rem; font-weight: 700; margin-bottom: 12px;
}
.sf-mode-card p { color: #475569; font-size: 0.95rem; text-align: justify; }
.sf-mode-features {
    list-style: none; padding: 0; margin: 15px 0 0;
}
.sf-mode-features li {
    font-size: 0.9rem; color: #334155;
    padding: 5px 0; font-weight: 600;
}
.sf-mode-features li i { color: #2E7D32; }

/* ---- Domaines ---- */
.sf-domain-card {
    display: flex; align-items: center; gap: 15px;
    background: white; border-radius: 10px;
    padding: 18px 20px;
    border: 1px solid #e2e8f0;
    transition: all 0.25s ease;
    cursor: default;
}
.sf-domain-card:hover {
    box-shadow: 0 6px 18px rgba(15,42,74,0.08);
    transform: translateX(4px);
    border-color: #cbd5e1;
}
.sf-domain-icon {
    width: 50px; height: 50px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem; flex-shrink: 0;
}

/* ---- Vidéos ---- */
.sf-video-card {
    background: white; border-radius: 12px;
    overflow: hidden; border: 1px solid #e2e8f0;
    transition: all 0.3s ease; height: 100%;
    display: flex; flex-direction: column;
}
.sf-video-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(15,42,74,0.12);
}
.sf-video-thumb {
    position: relative; height: 180px; overflow: hidden;
}
.sf-video-thumb img {
    width: 100%; height: 100%; object-fit: cover;
    transition: transform 0.3s ease;
}
.sf-video-card:hover .sf-video-thumb img { transform: scale(1.05); }
.sf-video-play-btn {
    position: absolute; inset: 0;
    display: flex; align-items: center; justify-content: center;
    background: rgba(15,42,74,0.45);
    transition: background 0.3s ease;
}
.sf-video-play-btn i {
    font-size: 3rem; color: white;
    text-shadow: 0 2px 8px rgba(0,0,0,0.5);
    transition: transform 0.3s ease;
}
.sf-video-play-btn:hover { background: rgba(15,42,74,0.65); }
.sf-video-play-btn:hover i { transform: scale(1.15); }
.sf-video-info { padding: 18px; flex: 1; display: flex; flex-direction: column; }
.sf-video-title {
    font-size: 1rem; font-weight: 700; margin-bottom: 8px;
    color: var(--text-dark); line-height: 1.4;
}
.sf-video-desc { font-size: 0.85rem; color: #64748B; flex: 1; }
.sf-video-link {
    color: #dc2626; font-weight: 700; font-size: 0.9rem;
    text-decoration: none; transition: color 0.2s;
}
.sf-video-link:hover { color: #b91c1c; }

/* ---- Articles ---- */
.sf-article-card {
    background: white; border-radius: 12px;
    overflow: hidden; border: 1px solid #e2e8f0;
    transition: all 0.3s ease; height: 100%;
    display: flex; flex-direction: column;
}
.sf-article-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 25px rgba(15,42,74,0.10);
}
.sf-article-img {
    width: 100%; height: 200px; object-fit: cover;
    transition: transform 0.3s ease;
}
.sf-article-card:hover .sf-article-img { transform: scale(1.04); }
.sf-article-body { padding: 22px; flex: 1; display: flex; flex-direction: column; }
.sf-article-category {
    display: inline-block;
    background: var(--primary-color); color: white;
    font-size: 0.75rem; font-weight: 700; padding: 4px 12px;
    border-radius: 20px; text-transform: uppercase;
    letter-spacing: 0.5px; margin-bottom: 12px;
}
.sf-article-title {
    font-size: 1.1rem; font-weight: 700; margin-bottom: 10px; flex: 1;
}
.sf-article-title a {
    color: var(--text-dark); text-decoration: none; transition: color 0.2s;
}
.sf-article-title a:hover { color: var(--accent-color); }
.sf-article-excerpt {
    font-size: 0.9rem; color: #475569; text-align: justify;
    margin-bottom: 15px;
}

/* ---- CTA Final ---- */
.sf-cta-block {
    background: linear-gradient(135deg, var(--primary-color), #1E5080);
    border-radius: 16px; padding: 45px 40px;
    box-shadow: 0 10px 30px rgba(15,42,74,0.25);
    margin-top: 20px;
}

/* ---- Responsive ---- */
@media (max-width: 768px) {
    .sf-banner-title { font-size: 1.8rem; }
    .sf-stat-item { border-right: none; border-bottom: 1px solid #e2e8f0; }
    .sf-cta-block { padding: 30px 20px; }
}
</style>

<?php include __DIR__ . '/includes/footer.php'; ?>
