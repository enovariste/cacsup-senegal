<?php
/**
 * TinyMCE Image Upload Handler
 * Handles image uploads from TinyMCE editor
 */

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}
require_admin_json();
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid security token.']);
    exit;
}

// Check if file was uploaded
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => 'No file uploaded or upload error']);
    exit;
}

$file = $_FILES['file'];

// Upload the image using the existing upload_image function
$upload_result = upload_image($file);

if ($upload_result['success']) {
    $image_url = UPLOAD_URL . $upload_result['filename'];
    echo json_encode(['location' => $image_url]);
} else {
    echo json_encode(['error' => $upload_result['message']]);
}
