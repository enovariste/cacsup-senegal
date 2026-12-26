<?php
/**
 * Profil Administrateur & Changement de Mot de Passe
 * CACSUP Sénégal
 */

include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User($pdo);
$admin_id = (int) ($_SESSION['admin_id'] ?? 0);
if ($admin_id <= 0) {
    http_response_code(403);
    exit('Accès refusé.');
}
$admin_data = $userModel->getByUsername($_SESSION['admin_username'] ?? 'admin');

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $error_msg = "Formulaire expiré ou jeton CSRF invalide.";
    } else {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($username) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_msg = "Le nom d'utilisateur et une adresse email valide sont obligatoires.";
        } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,64}$/', $username)) {
            $error_msg = "Le nom d'utilisateur doit contenir 3 à 64 caractères valides.";
        } elseif (empty($current_password) || !password_verify($current_password, $admin_data['password'] ?? '')) {
            $error_msg = "Le mot de passe actuel est obligatoire et doit être correct.";
        } elseif (!empty($new_password) && strlen($new_password) < 12) {
            $error_msg = "Le nouveau mot de passe doit comporter au moins 12 caractères.";
        } elseif (!empty($new_password) && $new_password !== $confirm_password) {
            $error_msg = "Le mot de passe de confirmation ne correspond pas.";
        } else {
            $userModel->updateProfile($admin_id, $username, $email);
            $_SESSION['admin_username'] = $username;
            if (!empty($new_password)) {
                $userModel->updatePassword($admin_id, $new_password);
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $success_msg = "Profil et mot de passe mis à jour.";
            } else {
                $success_msg = "Profil mis à jour.";
            }
        }
    }
    // Recharger les données
    $admin_data = $userModel->getByUsername($_SESSION['admin_username'] ?? 'admin');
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

<div class="card border-0 shadow-sm col-lg-8 mx-auto">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold m-0 text-success"><i class="fas fa-user-shield me-2"></i> Profil & Sécurité Administrateur</h5>
    </div>
    <div class="card-body p-4">
        <form action="<?= BASE_URL ?>admin/profile.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

            <div class="mb-3">
                <label class="form-label font-weight-bold">Nom d'utilisateur *</label>
                <input type="text" name="username" class="form-control" value="<?= sanitize($admin_data['username'] ?? 'admin') ?>" required>
            </div>

            <div class="mb-4">
                <label class="form-label font-weight-bold">Adresse Email de l'administrateur *</label>
                <input type="email" name="email" class="form-control" value="<?= sanitize($admin_data['email'] ?? 'contact@cacsup-senegal.org') ?>" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Mot de passe actuel *</label>
                <input type="password" name="current_password" class="form-control" autocomplete="current-password" required>
            </div>

            <hr class="my-4">
            <h6 class="fw-bold text-success mb-3"><i class="fas fa-lock me-2"></i> Changer le Mot de Passe (facultatif)</h6>

            <div class="mb-3">
                <label class="form-label">Nouveau mot de passe</label>
                <input type="password" name="new_password" class="form-control" autocomplete="new-password" minlength="12">
            </div>

            <div class="mb-4">
                <label class="form-label">Confirmer le nouveau mot de passe</label>
                <input type="password" name="confirm_password" class="form-control" autocomplete="new-password" minlength="12">
            </div>

            <div class="text-end">
                <button type="submit" class="btn btn-success px-4 py-2">
                    <i class="fas fa-save me-2"></i> Enregistrer les modifications
                </button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
