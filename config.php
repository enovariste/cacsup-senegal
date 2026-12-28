<?php
/**
 * Fichier de configuration globale et connexion PDO à la Base de Données.
 * CACSUP Sénégal - Architecture MVC PHP Natif
 */

// Secure session settings must be applied before starting the session.
if (session_status() === PHP_SESSION_NONE) {
    $requestIsHttps = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_secure', $requestIsHttps ? '1' : '0');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}

// Baseline browser security headers. CSP allows inline scripts/styles because
// existing templates rely on them; script sources are restricted to self + CDNs.
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isAdminRequest = (strpos($requestPath, '/admin') === 0);
$requestIsHttpsEarly = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    if ($requestIsHttpsEarly) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    header("Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
        "img-src 'self' data: https:; " .
        "font-src 'self' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; " .
        "connect-src 'self'; " .
        "frame-src https://www.youtube.com https://www.youtube-nocookie.com; " .
        "object-src 'none'; base-uri 'self'; frame-ancestors 'none'");

    // Machine-readable discovery headers (RFC 8288)
    header('Link: <https://cacsup-senegal.org/llms.txt>; rel="alternate"; type="text/markdown", <https://cacsup-senegal.org/.well-known/ard.json>; rel="service-desc", <https://cacsup-senegal.org/sitemap.xml>; rel="sitemap"; type="application/xml"');
    header('RateLimit-Limit: 60');
    header('RateLimit-Remaining: 59');
    header('RateLimit-Reset: 60');

    if ($isAdminRequest) {
        header('Cache-Control: no-store, no-cache, must-revalidate');
    } else {
        header('Cache-Control: public, max-age=0, must-revalidate');
        header('Access-Control-Allow-Origin: *');
        header('Vary: Accept');
    }
}

// Content negotiation: serve a Markdown twin when the client asks for text/markdown.
$httpAccept = $_SERVER['HTTP_ACCEPT'] ?? '';
if (!$isAdminRequest && stripos($httpAccept, 'text/markdown') !== false &&
    strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $mdCandidates = [];
    if ($requestPath === '/' || $requestPath === '') {
        $mdCandidates[] = __DIR__ . '/index.md';
    } else {
        $mdCandidates[] = __DIR__ . $requestPath . '.md';
        $mdCandidates[] = __DIR__ . rtrim($requestPath, '/') . '/index.md';
    }
    foreach ($mdCandidates as $candidate) {
        $real = realpath($candidate);
        if ($real && strpos($real, __DIR__) === 0 && is_file($real)) {
            header('Content-Type: text/markdown; charset=utf-8');
            header('Content-Length: ' . filesize($real));
            readfile($real);
            exit;
        }
    }
}

// Load optional local .env values without overriding variables provided by the host.
$localEnvFile = __DIR__ . '/.env';
if (is_readable($localEnvFile)) {
    foreach (file($localEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $envLine) {
        $envLine = trim($envLine);
        if ($envLine === '' || strpos($envLine, '#') === 0 ||
            !preg_match('/^([A-Za-z_][A-Za-z0-9_]*)\\s*=\\s*(.*)$/', $envLine, $matches)) {
            continue;
        }
        $envName = $matches[1];
        if (getenv($envName) !== false) continue;

        $envValue = trim($matches[2]);
        if (strlen($envValue) >= 2 &&
            (($envValue[0] === '"' && substr($envValue, -1) === '"') ||
             ($envValue[0] === "'" && substr($envValue, -1) === "'"))) {
            $envValue = substr($envValue, 1, -1);
        }
        putenv($envName . '=' . $envValue);
        $_ENV[$envName] = $envValue;
    }
}

// Production secrets should be set in the hosting provider's environment variables.
function app_env($name, $default = '') {
    $value = getenv($name);
    return $value === false ? $default : $value;
}

$defaultEnvironment = in_array(strtolower($_SERVER['HTTP_HOST'] ?? ''), ['localhost', '127.0.0.1'], true) ? 'development' : 'production';
$isProduction = strtolower(app_env('APP_ENV', $defaultEnvironment)) === 'production';
$dbHost = app_env('DB_HOST', $isProduction ? '' : 'localhost');
$dbPort = app_env('DB_PORT', '3306');
$dbName = app_env('DB_NAME', 'cacsucsb_cacsup_db');
$dbUser = app_env('DB_USER', $isProduction ? '' : 'root');
$dbPass = app_env('DB_PASS', '');

if ($isProduction && ($dbHost === '' || $dbName === '' || $dbUser === '' || $dbPass === '')) {
    error_log('Production database configuration is incomplete; set DB_HOST, DB_NAME, DB_USER and DB_PASS in the hosting environment.');
    http_response_code(500);
    die('Configuration de la base de données de production incomplète. Contactez l’administrateur du site.');
}

define('DB_HOST', $dbHost);
define('DB_PORT', $dbPort);
define('DB_NAME', $dbName);
define('DB_USER', $dbUser);
define('DB_PASS', $dbPass);
define('DB_CHARSET', app_env('DB_CHARSET', 'utf8mb4'));

$mailSettings = [
    'transport' => strtolower(app_env('MAIL_TRANSPORT', 'smtp')),
    'from_address' => app_env('MAIL_FROM_ADDRESS', ''),
    'from_name' => app_env('MAIL_FROM_NAME', 'CACSUP Sénégal'),
    'host' => app_env('SMTP_HOST', ''),
    'port' => (int) app_env('SMTP_PORT', '587'),
    'encryption' => strtolower(app_env('SMTP_ENCRYPTION', 'tls')),
    'username' => app_env('SMTP_USERNAME', ''),
    'password' => app_env('SMTP_PASSWORD', '')
];

// Use an explicit APP_URL in production; never trust an arbitrary Host header.
$configuredAppUrl = trim(app_env('APP_URL', $isProduction ? 'https://www.cacsup-senegal.org' : ''));
if ($configuredAppUrl !== '') {
    $parsedAppUrl = filter_var($configuredAppUrl, FILTER_VALIDATE_URL) ? parse_url($configuredAppUrl) : false;
    if (!$parsedAppUrl || !in_array(strtolower($parsedAppUrl['scheme'] ?? ''), ['http', 'https'], true) ||
        empty($parsedAppUrl['host']) || isset($parsedAppUrl['user']) || isset($parsedAppUrl['pass'])) {
        throw new RuntimeException('APP_URL must be a valid absolute HTTP(S) URL without credentials.');
    }
    define('BASE_URL', rtrim($configuredAppUrl, '/') . '/');
} else {
    $protocol = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off' ? 'https' : 'http';
    $host = strtolower($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^(localhost|127\\.0\\.0\\.1|cacsup-senegal\\.org|www\\.cacsup-senegal\\.org)(:\\d{1,5})?$/', $host)) {
        $host = 'localhost';
    }
    $script_dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/\\');
    if (basename($script_dir) === 'admin') $script_dir = dirname($script_dir);
    define('BASE_URL', rtrim($protocol . '://' . $host . $script_dir, '/') . '/');
}

// Configuration du dossier d'upload d'images
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

// Connexion PDO avec gestion d'erreurs
try {
    $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Service temporairement indisponible. Vérifiez la configuration de la base de données.');
}

/**
 * Nettoyage des chaînes pour éviter la faille XSS
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Génération de slug SEO propre
 */
function slugify($text) {
    // Remplacer les caractères accentués
    $transliterator = function_exists('transliterator_transliterate') ? 
        transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text) : $text;
    
    $text = mb_strtolower($transliterator, 'UTF-8');
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);

    return empty($text) ? 'n-a' : $text;
}

/**
 * Gestion du Token CSRF pour les formulaires d'administration
 */
function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function safe_upload_path($path) {
    $path = str_replace('\\', '/', trim((string) $path));
    $allowedRoots = ['videos', 'partners', 'pages', 'events', 'cv'];
    $parts = explode('/', $path);
    if (count($parts) === 1) {
        $filename = $parts[0];
    } elseif (count($parts) === 2 && in_array($parts[0], $allowedRoots, true)) {
        $filename = $parts[1];
    } else {
        return '';
    }
    if ($filename === '' || $filename === '.' || $filename === '..' || !preg_match('/^[A-Za-z0-9_.-]{1,180}$/', $filename)) return '';
    return $path;
}

function upload_url_for($path) {
    $safePath = safe_upload_path($path);
    return $safePath === '' ? '' : UPLOAD_URL . implode('/', array_map('rawurlencode', explode('/', $safePath)));
}

function require_admin_json() {
    if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        http_response_code(401);
        echo json_encode(['error' => 'Authentication required.']);
        exit;
    }
}

/** Allow only a small set of formatting tags in CMS-authored rich text. */
function sanitize_rich_html($html) {
    $allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'blockquote', 'h2', 'h3', 'h4', 'h5', 'a', 'img'];
    $document = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $document->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $root = $document->getElementsByTagName('div')->item(0);
    if (!$root) return '';
    $sanitizeNode = function ($node) use (&$sanitizeNode, $allowedTags) {
        for ($child = $node->firstChild; $child; ) {
            $next = $child->nextSibling;
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);
                if (!in_array($tag, $allowedTags, true)) {
                    if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math'], true)) {
                        $node->removeChild($child);
                    } else {
                        while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                        $node->removeChild($child);
                    }
                } else {
                    $safeHref = '';
                    $safeImageSrc = '';
                    $safeImageAlt = '';
                    if ($tag === 'a') {
                        $candidate = trim($child->getAttribute('href'));
                        $parts = parse_url($candidate);
                        if ($parts && isset($parts['scheme']) && in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
                            $safeHref = $candidate;
                        }
                    } elseif ($tag === 'img') {
                        $candidate = trim($child->getAttribute('src'));
                        $uploadPrefix = parse_url(UPLOAD_URL, PHP_URL_PATH);
                        if (strpos($candidate, UPLOAD_URL) === 0) {
                            $relative = substr($candidate, strlen(UPLOAD_URL));
                            $safePath = safe_upload_path($relative);
                            if ($safePath !== '') $safeImageSrc = upload_url_for($safePath);
                        } elseif ($uploadPrefix && strpos($candidate, $uploadPrefix) === 0) {
                            $relative = substr($candidate, strlen($uploadPrefix));
                            $safePath = safe_upload_path($relative);
                            if ($safePath !== '') $safeImageSrc = upload_url_for($safePath);
                        }
                        $safeImageAlt = trim($child->getAttribute('alt'));
                    }
                    foreach (iterator_to_array($child->attributes) as $attribute) $child->removeAttribute($attribute->name);
                    if ($tag === 'a' && $safeHref !== '') {
                        $child->setAttribute('href', $safeHref);
                        $child->setAttribute('rel', 'nofollow noopener noreferrer');
                    } elseif ($tag === 'img') {
                        if ($safeImageSrc === '') {
                            $child->parentNode->removeChild($child);
                            $child = $next;
                            continue;
                        }
                        $child->setAttribute('src', $safeImageSrc);
                        $child->setAttribute('alt', $safeImageAlt);
                        $child->setAttribute('loading', 'lazy');
                    }
                    $sanitizeNode($child);
                }
            } elseif ($child instanceof DOMComment) {
                $node->removeChild($child);
            }
            $child = $next;
        }
    };
    $sanitizeNode($root);
    $result = '';
    foreach ($root->childNodes as $child) $result .= $document->saveHTML($child);
    return $result;
}

function verify_csrf_token($token) {
    if (!is_string($token) || !isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Fonction sécurisée de téléversement d'images
 */
function upload_image($file, $subfolder = '') {
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'Aucun fichier valide téléversé.'];
    }
    $extension = strtolower(pathinfo(basename($file['name'] ?? ''), PATHINFO_EXTENSION));
    $maxSize = 5 * 1024 * 1024;
    if (($file['size'] ?? PHP_INT_MAX) > $maxSize) {
        return ['success' => false, 'message' => 'Fichier trop volumineux (maximum 5 MB).'];
    }

    $allowedFolders = ['', 'partners', 'pages', 'events'];
    $subfolder = trim(str_replace('\\', '/', $subfolder), '/');
    if (!in_array($subfolder, $allowedFolders, true)) {
        return ['success' => false, 'message' => 'Dossier de destination non autorisé.'];
    }

    $allowedImages = [
        'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'gif' => ['image/gif'], 'webp' => ['image/webp'], 'ico' => ['image/x-icon', 'image/vnd.microsoft.icon']
    ];
    $allowed = $allowedImages;
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) finfo_close($finfo);
    $validContent = isset($allowed[$extension]) && in_array($mime, $allowed[$extension], true) && @getimagesize($file['tmp_name']) !== false;
    if (!$validContent) {
        return ['success' => false, 'message' => 'Format de fichier non autorisé ou contenu invalide.'];
    }

    $target_dir = UPLOAD_DIR . ($subfolder !== '' ? $subfolder . DIRECTORY_SEPARATOR : '');
    if (!is_dir($target_dir) && !mkdir($target_dir, 0755, true) && !is_dir($target_dir)) {
        return ['success' => false, 'message' => 'Impossible de créer le dossier de destination.'];
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $target_dir . $filename)) {
        return ['success' => false, 'message' => 'Impossible d’enregistrer le fichier sur le serveur.'];
    }
    return ['success' => true, 'filename' => ($subfolder !== '' ? $subfolder . '/' : '') . $filename];
}

/**
 * Fonction sécurisée de téléversement de vidéos
 */
function upload_document($file, $subfolder = 'cv') {
    if ($subfolder !== 'cv' || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name']) || ($file['size'] ?? PHP_INT_MAX) > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'Document invalide ou trop volumineux (maximum 5 MB).'];
    }
    $allowed = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip']
    ];
    $extension = strtolower(pathinfo(basename($file['name'] ?? ''), PATHINFO_EXTENSION));
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) finfo_close($finfo);
    if (!isset($allowed[$extension]) || !in_array($mime, $allowed[$extension], true)) {
        return ['success' => false, 'message' => 'Le format du document n’est pas autorisé.'];
    }

    $targetDir = UPLOAD_DIR . 'cv' . DIRECTORY_SEPARATOR;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0750, true) && !is_dir($targetDir)) {
        return ['success' => false, 'message' => 'Impossible de créer le dossier de documents.'];
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], $targetDir . $filename)) {
        return ['success' => false, 'message' => 'Impossible d’enregistrer le document.'];
    }
    return ['success' => true, 'filename' => 'cv/' . $filename];
}

function upload_video($file, $subfolder = '') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        $error_messages = [
            UPLOAD_ERR_INI_SIZE => 'Fichier trop volumineux (limite PHP).',
            UPLOAD_ERR_FORM_SIZE => 'Fichier trop volumineux (limite formulaire).',
            UPLOAD_ERR_PARTIAL => 'Fichier partiellement téléversé.',
            UPLOAD_ERR_NO_FILE => 'Aucun fichier téléversé.',
            UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant.',
            UPLOAD_ERR_CANT_WRITE => 'Impossible d\'écrire sur le disque.',
            UPLOAD_ERR_EXTENSION => 'Extension PHP a stoppé le téléversement.'
        ];
        $msg = $error_messages[$file['error']] ?? 'Erreur de transfert inconnue (code: ' . $file['error'] . ').';
        return ['success' => false, 'message' => $msg];
    }

    $allowedFolders = ['', 'videos'];
    $subfolder = trim(str_replace('\\', '/', $subfolder), '/');
    if (!in_array($subfolder, $allowedFolders, true)) {
        return ['success' => false, 'message' => 'Dossier de destination non autorisé.'];
    }

    $target_dir = UPLOAD_DIR . ($subfolder !== '' ? $subfolder . DIRECTORY_SEPARATOR : '');
    if (!is_dir($target_dir)) {
        if (!mkdir($target_dir, 0755, true)) {
            return ['success' => false, 'message' => 'Impossible de créer le dossier de destination: ' . $target_dir];
        }
    }

    // Vérification des permissions d'écriture
    if (!is_writable($target_dir)) {
        return ['success' => false, 'message' => 'Dossier non accessible en écriture: ' . $target_dir];
    }

    $allowed_extensions = ['mp4', 'webm', 'avi', 'mov', 'mkv', 'flv', 'wmv'];
    $file_name = basename($file['name']);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Validate both the extension and detected MIME type; never trust the browser-supplied content type.
    $allowedMimes = [
        'mp4' => ['video/mp4'], 'webm' => ['video/webm'], 'avi' => ['video/x-msvideo', 'video/avi'],
        'mov' => ['video/quicktime'], 'mkv' => ['video/x-matroska'], 'flv' => ['video/x-flv'],
        'wmv' => ['video/x-ms-wmv']
    ];
    if (!isset($allowedMimes[$file_ext])) {
        return ['success' => false, 'message' => 'Extension vidéo non autorisée.'];
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $detectedMime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) finfo_close($finfo);
    if (!in_array($detectedMime, $allowedMimes[$file_ext], true)) {
        return ['success' => false, 'message' => 'Le contenu ne correspond pas au format vidéo annoncé.'];
    }

    // Vérification de la taille (max 200MB)
    $max_size = 200 * 1024 * 1024; // 200MB
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'Fichier trop volumineux: ' . round($file['size'] / 1024 / 1024, 2) . 'MB. Taille maximale: 200MB.'];
    }

    // Nom de fichier unique pour éviter les écrasements
    $new_filename = bin2hex(random_bytes(16)) . '.' . $file_ext;
    $target_filepath = $target_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_filepath)) {
        return ['success' => true, 'filename' => ($subfolder ? rtrim($subfolder, '/') . '/' : '') . $new_filename];
    }

    return ['success' => false, 'message' => 'Impossible d\'enregistrer le fichier sur le serveur. Dossier: ' . $target_dir . ', Erreur PHP: ' . error_get_last()['message'] ?? 'inconnue'];
}

// Chargement dynamique des réglages globaux du site
$site_settings = [
    'site_name' => 'CACSUP Sénégal',
    'site_slogan' => 'Centre Africain de Complémentarité Scolaire, Universitaire et de Promotion',
    'site_logo' => 'logo.png',
    'favicon_path' => 'favicon.png',
    'contact_email' => 'contact@cacsup-senegal.org',
    'home_video_url' => ''
];


try {
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    $db_settings = $stmt->fetch();
    if ($db_settings) {
        $site_settings = array_merge($site_settings, $db_settings);
    }
} catch (Exception $e) {
    // Si la table n'est pas encore créée lors du premier chargement
}
