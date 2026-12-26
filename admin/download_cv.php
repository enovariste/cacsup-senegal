<?php
require_once __DIR__ . '/../config.php';

if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    exit('Authentification requise.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code($_SERVER['REQUEST_METHOD'] === 'POST' ? 403 : 405);
    exit('Requête invalide.');
}

$recommendationId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$recommendationId || $recommendationId < 1) {
    http_response_code(400);
    exit('Identifiant invalide.');
}

$stmt = $pdo->prepare('SELECT cv_path FROM recommendations WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $recommendationId]);
$record = $stmt->fetch();
$safePath = safe_upload_path($record['cv_path'] ?? '');
if (!$record || $safePath === '' || strpos($safePath, 'cv/') !== 0) {
    http_response_code(404);
    exit('Document introuvable.');
}

$filePath = UPLOAD_DIR . $safePath;
if (!is_file($filePath) || !is_readable($filePath)) {
    http_response_code(404);
    exit('Document introuvable.');
}

$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$contentTypes = ['pdf' => 'application/pdf', 'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
if (!isset($contentTypes[$extension])) {
    http_response_code(415);
    exit('Format non pris en charge.');
}

header('Content-Type: ' . $contentTypes[$extension]);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: attachment; filename="cv-' . (int)$recommendationId . '.' . $extension . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
readfile($filePath);
exit;
