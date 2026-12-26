<?php
/**
 * Profil Administrateur & Changement de Mot de Passe
 * CACSUP Sénégal
 */

include __DIR__ . '/includes/header.php';
require_once __DIR__ . '/../models/User.php';

$userModel = new User($pdo);
$admin_id = $_SESSION['admin_id'] ?? 1;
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

        if (empty($username) || empty($email)) {
            $error_msg = "Le nom d'utilisateur et l'email sont obligatoires.";
        } else {
            // Mise à jour du profil de base
            $userModel->updateProfile($admin_id, $username, $email);
            $_SESSION['admin_username'] = $username;
            $success_msg = "Profil mis à jour.";

            // Si modification du mot de passe demandée
            if (!empty($new_password)) {
                if (strlen($new_password) < 6) {
                    $error_msg = "Le nouveau mot de passe doit comporter au moins 6 caractères.";
                } elseif ($new_password !== $confirm_password) {
                    $error_msg = "Le mot de passe de confirmation ne correspond pas.";
                } else {
                    if ($userModel->updatePassword($admin_id, $new_password)) {
                        $success_msg = "Profil et mot de passe mis à jour avec succès !";
                    } else {
                        $error_msg = "Erreur lors du changement de mot de passe.";
                    }
                }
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

            <hr class="my-4">
            <h6 class="fw-bold text-success mb-3"><i class="fas fa-lock me-2"></i> Changer le Mot de Passe (Laissez vide si inchangé)</h6>

            <div class="mb-3">
                <label class="form-label">Nouveau mot de passe</label>
                <input type="password" name="new_password" class="form-control" placeholder="••••••••">
            </div>

            <div class="mb-4">
                <label class="form-label">Confirmer le nouveau mot de passe</label>
                <input type="password" name="confirm_password" class="form-control" placeholder="••••••••">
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
