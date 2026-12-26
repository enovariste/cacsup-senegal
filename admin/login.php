<?php


require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../models/User.php';

// Si déjà connecté, rediriger vers le tableau de bord
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: ' . BASE_URL . 'admin/index.php');
    exit;
}

$error_message = '';
$userModel = new User($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($token)) {
        $error_message = 'Session expirée ou jeton CSRF invalide. Veuillez réessayer.';
    } elseif (empty($username) || empty($password)) {
        $error_message = 'Veuillez saisir votre nom d\'utilisateur et votre mot de passe.';
    } else {
        $authenticated_user = $userModel->authenticate($username, $password);
        if ($authenticated_user) {
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $authenticated_user['id'];
            $_SESSION['admin_username'] = $authenticated_user['username'];
            
            header('Location: ' . BASE_URL . 'admin/index.php');
            exit;
        } else {
            usleep(350000);
            $error_message = 'Identifiant ou mot de passe incorrect.';
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion Administration | <?= sanitize($site_settings['site_name']) ?></title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1b261c 0%, #2E7D32 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }
        .login-card {
            background: #ffffff;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 450px;
            overflow: hidden;
        }
        .login-header {
            background-color: #2E7D32;
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="login-header">
        <i class="fas fa-user-shield fa-3x mb-2"></i>
        <h4 class="fw-bold mb-1">Espace Administration</h4>
        <p class="mb-0 text-white-50"><?= sanitize($site_settings['site_name']) ?></p>
    </div>
    
    <div class="p-4">
        <?php if (!empty($error_message)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i> <?= sanitize($error_message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="alert alert-info">
            <small><i class="fas fa-info-circle me-1"></i> </strong> Mettez vos identifiants: <strong></strong></small>
        </div>

        <form action="<?= BASE_URL ?>admin/login.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            
            <div class="mb-3">
                <label for="username" class="form-label font-weight-bold">Nom d'utilisateur</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" name="username" id="username" class="form-control" required placeholder="admin" autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label font-weight-bold">Mot de passe</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" id="password" class="form-control" required placeholder="••••••••">
                </div>
            </div>

            <button type="submit" class="btn btn-success w-100 py-2 font-weight-bold shadow-sm">
                <i class="fas fa-sign-in-alt me-2"></i> Se Connecter
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="<?= BASE_URL ?>" class="text-decoration-none text-muted small">
                <i class="fas fa-arrow-left me-1"></i> Retour au site public
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
