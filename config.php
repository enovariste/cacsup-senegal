<?php
/**
 * Fichier de configuration globale et connexion PDO à la Base de Données.
 * CACSUP Sénégal - Architecture MVC PHP Natif
 */

// Démarrage sécurisé de la session
if (session_status() === PHP_SESSION_NONE) {
    // Configuration sécurisée du cookie de session
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Paramètres de connexion BDD (À adapter selon votre environnement Kheweul / XAMPP / Wamp)
define('DB_HOST', 'localhost'); // Remplacez par votre Host Supabase
define('DB_PORT', '3306'); // Port Supabase (généralement 5432 ou 6543)
define('DB_NAME', 'cacsucsb_cacsup_db'); // Nom de la BDD Supabase (souvent 'postgres')
define('DB_USER', 'root'); // Utilisateur Supabase
define('DB_PASS', ''); // Mot de passe Supabase
define('DB_CHARSET', 'utf8');

// URL de base du site
$protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
// Si on est dans le sous-dossier /admin, on remonte d'un cran pour BASE_URL
if (basename($script_dir) === 'admin') {
    $script_dir = dirname($script_dir);
}
define('BASE_URL', rtrim($protocol . '://' . $host . $script_dir, '/') . '/');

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
    // En production, afficher un message convivial
    die("Erreur de connexion à la base de données : " . $e->getMessage() . "<br>Veuillez créer la base de données <strong>cacsucsb_cacsup_db</strong> dans phpMyAdmin.");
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

function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Fonction sécurisée de téléversement d'images
 */
function upload_image($file, $subfolder = '') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Aucun fichier téléversé ou erreur de transfert.'];
    }

    $target_dir = UPLOAD_DIR . ($subfolder ? rtrim($subfolder, '/') . '/' : '');
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico'];
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/x-icon', 'image/vnd.microsoft.icon'];

    $file_name = basename($file['name']);
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Vérification extension et MIME
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($file_ext, $allowed_extensions) || !in_array($mime_type, $allowed_mimes)) {
        return ['success' => false, 'message' => 'Format de fichier non autorisé. Formats acceptés: JPG, PNG, GIF, WEBP, ICO.'];
    }

    // Nom de fichier unique pour éviter les écrasements
    $new_filename = uniqid('img_', true) . '.' . $file_ext;
    $target_filepath = $target_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_filepath)) {
        return ['success' => true, 'filename' => ($subfolder ? rtrim($subfolder, '/') . '/' : '') . $new_filename];
    }

    return ['success' => false, 'message' => 'Impossible d\'enregistrer le fichier sur le serveur.'];
}

/**
 * Fonction sécurisée de téléversement de vidéos
 */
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

    $target_dir = UPLOAD_DIR . ($subfolder ? rtrim($subfolder, '/') . '/' : '');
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

    // Vérification extension uniquement (pas de validation MIME pour éviter les problèmes)
    if (!in_array($file_ext, $allowed_extensions)) {
        return ['success' => false, 'message' => 'Extension non autorisée: ' . $file_ext . '. Formats acceptés: MP4, WEBM, AVI, MOV, MKV, FLV, WMV.'];
    }

    // Vérification de la taille (max 200MB)
    $max_size = 200 * 1024 * 1024; // 200MB
    if ($file['size'] > $max_size) {
        return ['success' => false, 'message' => 'Fichier trop volumineux: ' . round($file['size'] / 1024 / 1024, 2) . 'MB. Taille maximale: 200MB.'];
    }

    // Nom de fichier unique pour éviter les écrasements
    $new_filename = uniqid('vid_', true) . '.' . $file_ext;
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

// Create visitor stats table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        total_visits INT DEFAULT 0,
        unique_visitors INT DEFAULT 0,
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {
    // Silently fail if table creation fails
}

// Create visitor_ips table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_ips (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        visit_date DATE NOT NULL
    )");
    // Create index only if it doesn't exist (MySQL compatible)
    try {
        $pdo->exec("CREATE INDEX idx_ip_date ON visitor_ips (ip, visit_date)");
    } catch (Exception $e) {
        // Index may already exist, ignore
    }
} catch (Exception $e) {
    // Silently fail if table creation fails
}

// Initialize stats if empty
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM visitor_stats");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO visitor_stats (total_visits, unique_visitors) VALUES (0, 0)");
    }
} catch (Exception $e) {
    // Silently fail if initialization fails
}

// Track visitor
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['visitor_tracked'])) {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM visitor_ips WHERE ip = ? AND DATE(visit_date) = CURDATE()");
        $stmt->execute([$ip]);
        
        if ($stmt->fetchColumn() == 0) {
            // New unique visitor today
            $pdo->exec("INSERT INTO visitor_ips (ip, visit_date) VALUES ('$ip', CURRENT_DATE)");
            $pdo->exec("UPDATE visitor_stats SET total_visits = total_visits + 1, unique_visitors = unique_visitors + 1");
        } else {
            // Returning visitor
            $pdo->exec("UPDATE visitor_stats SET total_visits = total_visits + 1");
        }
        
        $_SESSION['visitor_tracked'] = true;
    } catch (Exception $e) {
        // Silently fail if tracking fails
    }
}

try {
    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
    $db_settings = $stmt->fetch();
    if ($db_settings) {
        $site_settings = array_merge($site_settings, $db_settings);
    }
} catch (Exception $e) {
    // Si la table n'est pas encore créée lors du premier chargement
}
