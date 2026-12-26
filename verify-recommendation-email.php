<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/SmtpMailer.php';

header('Content-Type: application/json; charset=utf-8');

function verification_response($success, $message, $status = 200) {
    http_response_code($status);
    echo json_encode(['success' => $success, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    verification_response(false, 'Méthode non autorisée.', 405);
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    verification_response(false, 'Jeton de sécurité invalide.', 403);
}

$email = strtolower(trim($_POST['email'] ?? ''));
if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
    verification_response(false, 'Adresse email invalide.');
}

$mode = $_POST['mode'] ?? '';
if ($mode === 'send') {
    $lastSent = $_SESSION['recommendation_email_code_sent_at'] ?? 0;
    if ($lastSent > time() - 60) {
        verification_response(false, 'Veuillez patienter avant de demander un nouveau code.');
    }

    $code = (string) random_int(100000, 999999);
    $_SESSION['recommendation_email_code'] = [
        'email' => $email,
        'hash' => password_hash($code, PASSWORD_DEFAULT),
        'expires_at' => time() + 600,
        'attempts' => 0
    ];
    $_SESSION['recommendation_email_code_sent_at'] = time();
    unset($_SESSION['recommendation_email_verified']);

    $subject = 'Code de vérification de votre email - CACSUP Sénégal';
    $body = "Votre code de vérification est : {$code}\n\nCe code expire dans 10 minutes. Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.";

    try {
        if (($mailSettings['transport'] ?? '') !== 'smtp') {
            throw new RuntimeException('The configured mail transport is not supported.');
        }
        $mailer = new SmtpMailer($mailSettings);
        $mailer->sendText($email, $subject, $body);
    } catch (Throwable $exception) {
        unset($_SESSION['recommendation_email_code']);
        error_log('Recommendation verification email failed: ' . $exception->getMessage());
        verification_response(false, "L'envoi du code a échoué. Vérifiez la configuration SMTP du serveur.", 500);
    }

    verification_response(true, 'Un code de vérification a été envoyé à cette adresse.');
}

if ($mode === 'confirm') {
    $verification = $_SESSION['recommendation_email_code'] ?? null;
    $code = trim($_POST['code'] ?? '');

    if (!$verification || !hash_equals($verification['email'], $email) || $verification['expires_at'] < time()) {
        unset($_SESSION['recommendation_email_code']);
        verification_response(false, 'Code expiré ou adresse différente. Demandez un nouveau code.');
    }
    if (($verification['attempts'] ?? 0) >= 5) {
        unset($_SESSION['recommendation_email_code']);
        verification_response(false, 'Trop de tentatives. Demandez un nouveau code.');
    }

    $_SESSION['recommendation_email_code']['attempts']++;
    if (!preg_match('/^\d{6}$/', $code) || !password_verify($code, $verification['hash'])) {
        verification_response(false, 'Code incorrect. Vérifiez le code reçu et réessayez.');
    }

    $_SESSION['recommendation_email_verified'] = [
        'email' => $email,
        'expires_at' => time() + 1800
    ];
    unset($_SESSION['recommendation_email_code']);
    verification_response(true, 'Adresse email vérifiée. Vous pouvez envoyer votre demande.');
}

verification_response(false, 'Action inconnue.', 400);
