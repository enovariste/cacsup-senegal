<?php
/** Visitor page-view counter adapted from Adelard's daily log pattern. */
function ensureVisitorTables() {
    global $pdo;
    static $ready = false;
    if ($ready) return true;

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_stats (
            id INT AUTO_INCREMENT PRIMARY KEY,
            total_visits INT UNSIGNED NOT NULL DEFAULT 0,
            unique_visitors INT UNSIGNED NOT NULL DEFAULT 0,
            last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            visit_date DATE NOT NULL,
            visit_time TIME NOT NULL,
            page_visited VARCHAR(255) NOT NULL DEFAULT '/',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_visitor_logs_date (visit_date),
            KEY idx_visitor_logs_ip (ip_address),
            KEY idx_visitor_logs_ip_date (ip_address, visit_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec('INSERT INTO visitor_stats (id, total_visits, unique_visitors) VALUES (1, 0, 0) ON DUPLICATE KEY UPDATE id = id');
        $ready = true;
        return true;
    } catch (Throwable $exception) {
        error_log('Visitor counter schema unavailable: ' . $exception->getMessage());
        return false;
    }
}

function isBotVisitor($userAgent) {
    $userAgent = trim((string) $userAgent);
    return $userAgent === '' || (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|preview|monitor|curl|wget|python-requests|headless/i', $userAgent);
}

function trackVisitor() {
    global $pdo;
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) return;

    $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    if (isBotVisitor($userAgent)) return;

    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!filter_var($ipAddress, FILTER_VALIDATE_IP)) return;

    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $requestPath = is_string($requestPath) ? substr($requestPath, 0, 255) : '/';

    try {
        if (!ensureVisitorTables()) return;
        $pdo->beginTransaction();
        $insert = $pdo->prepare('INSERT INTO visitor_logs (ip_address, user_agent, visit_date, visit_time, page_visited) VALUES (:ip, :agent, CURRENT_DATE, CURRENT_TIME, :page)');
        $insert->execute(['ip' => $ipAddress, 'agent' => $userAgent, 'page' => $requestPath]);

        $stats = $pdo->prepare('UPDATE visitor_stats SET total_visits = total_visits + 1, unique_visitors = GREATEST(unique_visitors, (SELECT COUNT(DISTINCT ip_address) FROM visitor_logs)) WHERE id = 1');
        $stats->execute();
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('Visitor counter update failed: ' . $exception->getMessage());
    }
}

function getVisitorStats() {
    global $pdo;
    $empty = ['total_visits' => 0, 'unique_visitors' => 0, 'today_visits' => 0, 'today_unique' => 0];
    try {
        if (!ensureVisitorTables()) return $empty;
        $stmt = $pdo->query('SELECT total_visits, unique_visitors FROM visitor_stats WHERE id = 1');
        $stats = $stmt->fetch() ?: [];
        $today = $pdo->query('SELECT COUNT(*) AS total_visits, COUNT(DISTINCT ip_address) AS unique_visitors FROM visitor_logs WHERE visit_date = CURRENT_DATE')->fetch() ?: [];
        return [
            'total_visits' => (int) ($stats['total_visits'] ?? 0),
            'unique_visitors' => (int) ($stats['unique_visitors'] ?? 0),
            'today_visits' => (int) ($today['total_visits'] ?? 0),
            'today_unique' => (int) ($today['unique_visitors'] ?? 0)
        ];
    } catch (Throwable $exception) {
        error_log('Visitor counter read failed: ' . $exception->getMessage());
        return $empty;
    }
}
