<?php
/**
 * Affichage des Pages Fixes (Mot du Président, Qui sommes-nous, etc.)
 * CACSUP Sénégal - Texte Justifié
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/models/Page.php';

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
    status VARCHAR(20) DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'rejected')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
try {
    $pdo->exec("CREATE INDEX idx_status ON recommendations (status)");
} catch (PDOException $e) {
    // Index may already exist, ignore error
}

$slug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

$pageModel = new Page($pdo);
$pageData = $pageModel->getBySlug($slug);

if (!$pageData) {
    header("HTTP/1.0 404 Not Found");
    $page_title = "Page non trouvée";
    include __DIR__ . '/includes/header.php';
    echo '<div class="container my-5 text-center"><h2>Page non trouvée</h2><p>La page demandée n\'existe pas.</p><a href="' . BASE_URL . '" class="btn btn-success">Retour à l\'accueil</a></div>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

// Traitement du formulaire de recommandation de stage
$recommendation_success = '';
$recommendation_error = '';

if ($pageData['slug'] === 'contact' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['type']) && $_POST['type'] === 'recommendation') {
    require_once __DIR__ . '/models/Recommendation.php';
    $recommendationModel = new Recommendation($pdo);
    
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $recommendation_error = "Jeton de sécurité invalide.";
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $institution = trim($_POST['institution'] ?? '');
        $study_level = trim($_POST['study_level'] ?? '');
        $internship_type = trim($_POST['internship_type'] ?? '');
        $start_date = trim($_POST['start_date'] ?? '');
        $end_date = trim($_POST['end_date'] ?? '');
        $motivation = trim($_POST['motivation'] ?? '');
        
        // Gestion du CV
        $cv_path = '';
        if (isset($_FILES['cv']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
            $upload_result = upload_document($_FILES['cv'], 'cv');
            if ($upload_result['success']) {
                $cv_path = $upload_result['filename'];
            }
        }
        
        if (empty($full_name) || empty($email) || empty($institution) || empty($study_level) || empty($internship_type) || empty($start_date) || empty($end_date) || empty($motivation)) {
            $recommendation_error = "Tous les champs obligatoires doivent être remplis.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $recommendation_error = "Adresse email invalide.";
        } elseif (strlen($email) > 255) {
            $recommendation_error = "L'adresse email est trop longue (maximum 255 caractères).";
        } elseif (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
            $recommendation_error = "Format d'email incorrect. L'email doit contenir un @ et un domaine valide.";
        } elseif (empty($_SESSION['recommendation_email_verified']['email']) ||
            !hash_equals($_SESSION['recommendation_email_verified']['email'], strtolower($email)) ||
            ($_SESSION['recommendation_email_verified']['expires_at'] ?? 0) < time()) {
            $recommendation_error = "Veuillez vérifier votre adresse email avant d'envoyer la demande.";
        } else {
            $data = [
                'full_name' => $full_name,
                'email' => $email,
                'phone' => $phone,
                'institution' => $institution,
                'study_level' => $study_level,
                'internship_type' => $internship_type,
                'start_date' => $start_date,
                'end_date' => $end_date,
                'motivation' => $motivation,
                'cv_path' => $cv_path
            ];
            
            if ($recommendationModel->create($data)) {
                unset($_SESSION['recommendation_email_verified']);
                $recommendation_success = "Votre demande de recommandation de stage a été envoyée avec succès ! Nous vous contacterons bientôt.";
            } else {
                $recommendation_error = "Une erreur est survenue lors de l'envoi de votre demande. Veuillez réessayer.";
            }
        }
    }
}

$page_title = $pageData['title'];
$active_menu = $pageData['slug'];

include __DIR__ . '/includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Fil d'Ariane -->
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?= BASE_URL ?>">Accueil</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= sanitize($pageData['title']) ?></li>
                </ol>
            </nav>

            <div class="bg-white p-4 p-md-5 border rounded-3 shadow-sm">
                <!-- Titre de la page -->
                <h1 class="fw-bold mb-4 text-success border-bottom pb-3">
                    <i class="fas fa-file-alt me-2"></i> <?= sanitize($pageData['title']) ?>
                </h1>

                <!-- Image mise en avant -->
                <?php if (($safePageImage = safe_upload_path($pageData['featured_image'] ?? '')) !== '' && file_exists(UPLOAD_DIR . $safePageImage)): ?>
                    <div class="mb-4">
                        <img src="<?= upload_url_for($safePageImage) ?>" alt="<?= sanitize($pageData['title']) ?>" class="img-fluid rounded shadow-sm">
                    </div>
                <?php endif; ?>

                <!-- Contenu de la page avec TEXTE IMPÉRATIVEMENT JUSTIFIÉ -->
                <div class="page-content justified-text" style="text-align: justify;">
                    <?= sanitize_rich_html($pageData['content']) ?>
                </div>

                <!-- Média de fin -->
                <?php if (!empty($pageData['end_media_type']) && !empty($pageData['end_media_url'])): ?>
                    <div class="mt-5 pt-4 border-top">
                        <?php if ($pageData['end_media_type'] === 'photo'): ?>
                            <?php $safeEndImage = safe_upload_path($pageData['end_media_url']); ?>
                            <?php if ($safeEndImage !== '' && file_exists(UPLOAD_DIR . $safeEndImage)): ?>
                                <img src="<?= upload_url_for($safeEndImage) ?>" alt="Image de fin" class="img-fluid rounded shadow-sm">
                            <?php endif; ?>
                        <?php elseif ($pageData['end_media_type'] === 'video' && filter_var($pageData['end_media_url'], FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($pageData['end_media_url'], PHP_URL_SCHEME)), ['https'], true)): ?>
                            <video controls class="img-fluid rounded shadow-sm" style="max-width: 100%;">
                                <source src="<?= htmlspecialchars($pageData['end_media_url'], ENT_QUOTES, 'UTF-8') ?>" type="video/mp4">
                                Votre navigateur ne supporte pas la lecture vidéo.
                            </video>
                        <?php elseif ($pageData['end_media_type'] === 'youtube'): ?>
                            <?php
                            $youtube_id = '';
                            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $pageData['end_media_url'], $matches)) {
                                $youtube_id = $matches[1];
                            }
                            ?>
                            <?php if ($youtube_id): ?>
                                <div class="ratio ratio-16x9">
                                    <iframe src="https://www.youtube.com/embed/<?= $youtube_id ?>" title="YouTube video" allowfullscreen></iframe>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Formulaire de contact si la page est "contact" -->
                <?php if ($pageData['slug'] === 'contact'): ?>
                    <hr class="my-5">
                    <h2 class="fw-bold text-success mb-3"><i class="fas fa-paper-plane me-2"></i> Envoyez-nous un message</h2>
                    <form action="#" method="POST" onsubmit="alert('Merci pour votre message ! Notre équipe vous répondra dans les plus brefs délais.'); return false;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Nom complet *</label>
                                <input type="text" class="form-control" required placeholder="Votre nom et prénom">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Adresse Email *</label>
                                <input type="email" class="form-control" required placeholder="votre.email@exemple.com">
                            </div>
                            <div class="col-12">
                                <label class="form-label font-weight-bold">Sujet</label>
                                <input type="text" class="form-control" placeholder="Sujet de votre message">
                            </div>
                            <div class="col-12">
                                <label class="form-label font-weight-bold">Message *</label>
                                <textarea class="form-control" rows="5" required placeholder="Écrivez votre message ici..."></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-success px-4 py-2"><i class="fas fa-paper-plane me-2"></i> Envoyer le message</button>
                            </div>
                        </div>
                    </form>

                    <!-- Formulaire de demande de recommandation de stage -->
                    <hr class="my-5">
                    <h2 class="fw-bold text-primary mb-3"><i class="fas fa-graduation-cap me-2"></i> Demande de Recommandation de Stage</h2>
                    <p class="text-muted mb-4">Remplissez ce formulaire pour obtenir une lettre de recommandation de stage auprès de CACSUP Sénégal.</p>
                    
                    <?php if (!empty($recommendation_success)): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i> <?= sanitize($recommendation_success) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($recommendation_error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i> <?= sanitize($recommendation_error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <form action="<?= BASE_URL ?>page.php?slug=contact" method="POST" enctype="multipart/form-data" id="recommendationForm">
                        <input type="hidden" name="type" value="recommendation">
                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                        
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Nom complet *</label>
                                <input type="text" name="full_name" class="form-control" required placeholder="Votre nom et prénom" value="<?= sanitize($_POST['full_name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Adresse Email *</label>
                                <input type="email" name="email" id="recommendationEmail" class="form-control" required maxlength="255" placeholder="votre.email@exemple.com" value="<?= sanitize($_POST['email'] ?? '') ?>">
                                <button type="button" id="sendEmailCode" class="btn btn-outline-primary mt-2">Recevoir un code de vérification</button>
                                <div id="emailVerificationArea" class="mt-2" hidden>
                                    <label class="form-label" for="emailVerificationCode">Code reçu par email</label>
                                    <div class="input-group">
                                        <input type="text" id="emailVerificationCode" class="form-control" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="Code à 6 chiffres">
                                        <button type="button" id="confirmEmailCode" class="btn btn-outline-success">Vérifier</button>
                                    </div>
                                </div>
                                <small id="emailVerificationMessage" class="d-block mt-2" role="status" aria-live="polite"></small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Téléphone</label>
                                <input type="text" name="phone" class="form-control" placeholder="+221 XX XXX XX XX" value="<?= sanitize($_POST['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Établissement / Institution *</label>
                                <input type="text" name="institution" class="form-control" required placeholder="Nom de votre université/école" value="<?= sanitize($_POST['institution'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Niveau d'études *</label>
                                <select name="study_level" class="form-control" required>
                                    <option value="">Sélectionnez...</option>
                                    <option value="Licence 1" <?= (($_POST['study_level'] ?? '') === 'Licence 1') ? 'selected' : '' ?>>Licence 1</option>
                                    <option value="Licence 2" <?= (($_POST['study_level'] ?? '') === 'Licence 2') ? 'selected' : '' ?>>Licence 2</option>
                                    <option value="Licence 3" <?= (($_POST['study_level'] ?? '') === 'Licence 3') ? 'selected' : '' ?>>Licence 3</option>
                                    <option value="Master 1" <?= (($_POST['study_level'] ?? '') === 'Master 1') ? 'selected' : '' ?>>Master 1</option>
                                    <option value="Master 2" <?= (($_POST['study_level'] ?? '') === 'Master 2') ? 'selected' : '' ?>>Master 2</option>
                                    <option value="Doctorat" <?= (($_POST['study_level'] ?? '') === 'Doctorat') ? 'selected' : '' ?>>Doctorat</option>
                                    <option value="Autre" <?= (($_POST['study_level'] ?? '') === 'Autre') ? 'selected' : '' ?>>Autre</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Type de stage *</label>
                                <select name="internship_type" class="form-control" required>
                                    <option value="">Sélectionnez...</option>
                                    <option value="Stage d'observation" <?= (($_POST['internship_type'] ?? '') === "Stage d'observation") ? 'selected' : '' ?>>Stage d'observation</option>
                                    <option value="Stage technique" <?= (($_POST['internship_type'] ?? '') === 'Stage technique') ? 'selected' : '' ?>>Stage technique</option>
                                    <option value="Stage de fin d'études" <?= (($_POST['internship_type'] ?? '') === 'Stage de fin d\'études') ? 'selected' : '' ?>>Stage de fin d'études</option>
                                    <option value="Stage de recherche" <?= (($_POST['internship_type'] ?? '') === 'Stage de recherche') ? 'selected' : '' ?>>Stage de recherche</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Date de début *</label>
                                <input type="date" name="start_date" class="form-control" required value="<?= sanitize($_POST['start_date'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label font-weight-bold">Date de fin *</label>
                                <input type="date" name="end_date" class="form-control" required value="<?= sanitize($_POST['end_date'] ?? '') ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label font-weight-bold">CV (PDF, DOCX) - Optionnel</label>
                                <input type="file" name="cv" class="form-control" accept=".pdf,.doc,.docx">
                                <small class="text-muted">Formats acceptés: PDF, DOC, DOCX (Max 5MB)</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label font-weight-bold">Motivation de la demande *</label>
                                <textarea name="motivation" class="form-control" rows="5" required placeholder="Expliquez pourquoi vous souhaitez effectuer votre stage chez CACSUP Sénégal et ce que vous espérez y apprendre..."><?= sanitize($_POST['motivation'] ?? '') ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary px-4 py-2"><i class="fas fa-paper-plane me-2"></i> Envoyer la demande</button>
                            </div>
                        </div>
                    </form>

                    <script>
                    const recommendationForm = document.getElementById('recommendationForm');
                    const emailInput = document.getElementById('recommendationEmail');
                    const verificationMessage = document.getElementById('emailVerificationMessage');
                    const verificationArea = document.getElementById('emailVerificationArea');
                    const verificationCode = document.getElementById('emailVerificationCode');
                    let verifiedEmail = <?= json_encode(
                        !empty($_SESSION['recommendation_email_verified']['email']) &&
                        hash_equals($_SESSION['recommendation_email_verified']['email'], strtolower(trim($_POST['email'] ?? ''))) &&
                        ($_SESSION['recommendation_email_verified']['expires_at'] ?? 0) >= time()
                            ? strtolower(trim($_POST['email'] ?? ''))
                            : ''
                    ) ?>;

                    async function sendVerificationRequest(mode) {
                        const payload = new URLSearchParams({
                            mode,
                            email: emailInput.value.trim(),
                            csrf_token: recommendationForm.querySelector('input[name="csrf_token"]').value
                        });
                        if (mode === 'confirm') payload.set('code', verificationCode.value.trim());

                        const response = await fetch('<?= BASE_URL ?>verify-recommendation-email.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: payload.toString()
                        });
                        return response.json();
                    }

                    document.getElementById('sendEmailCode').addEventListener('click', async function() {
                        if (!emailInput.reportValidity()) return;
                        verificationMessage.textContent = 'Envoi du code en cours...';
                        verificationMessage.className = 'd-block mt-2 text-muted';
                        try {
                            const result = await sendVerificationRequest('send');
                            verificationMessage.textContent = result.message;
                            verificationMessage.className = 'd-block mt-2 ' + (result.success ? 'text-success' : 'text-danger');
                            if (result.success) {
                                verifiedEmail = '';
                                verificationArea.hidden = false;
                            }
                        } catch (error) {
                            verificationMessage.textContent = 'Impossible de contacter le serveur. Réessayez.';
                            verificationMessage.className = 'd-block mt-2 text-danger';
                        }
                    });

                    document.getElementById('confirmEmailCode').addEventListener('click', async function() {
                        verificationMessage.textContent = 'Vérification en cours...';
                        verificationMessage.className = 'd-block mt-2 text-muted';
                        try {
                            const result = await sendVerificationRequest('confirm');
                            verificationMessage.textContent = result.message;
                            verificationMessage.className = 'd-block mt-2 ' + (result.success ? 'text-success' : 'text-danger');
                            if (result.success) verifiedEmail = emailInput.value.trim().toLowerCase();
                        } catch (error) {
                            verificationMessage.textContent = 'Impossible de contacter le serveur. Réessayez.';
                            verificationMessage.className = 'd-block mt-2 text-danger';
                        }
                    });

                    emailInput.addEventListener('input', function() {
                        if (verifiedEmail && emailInput.value.trim().toLowerCase() !== verifiedEmail) {
                            verifiedEmail = '';
                            verificationMessage.textContent = 'Cette adresse doit être vérifiée.';
                            verificationMessage.className = 'd-block mt-2 text-warning';
                        }
                    });

                    recommendationForm.addEventListener('submit', function(e) {
                        const emailInput = this.querySelector('input[name="email"]');
                        const email = emailInput.value.trim();

                        if (verifiedEmail !== email.toLowerCase()) {
                            e.preventDefault();
                            alert('Veuillez vérifier cette adresse email avant d’envoyer la demande.');
                            emailInput.focus();
                            return false;
                        }
                        
                        // Validation email plus robuste
                        const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
                        
                        if (!emailRegex.test(email)) {
                            e.preventDefault();
                            alert('Adresse email invalide. Veuillez entrer une adresse email valide (ex: votre.email@exemple.com)');
                            emailInput.focus();
                            return false;
                        }
                        
                        // Vérifications supplémentaires
                        if (email.length > 255) {
                            e.preventDefault();
                            alert('L\'adresse email est trop longue (maximum 255 caractères).');
                            emailInput.focus();
                            return false;
                        }
                        
                        if (!email.includes('.') || email.split('@').length !== 2) {
                            e.preventDefault();
                            alert('Format d\'email incorrect. L\'email doit contenir un @ et un domaine valide.');
                            emailInput.focus();
                            return false;
                        }
                        
                        return true;
                    });
                    </script>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
