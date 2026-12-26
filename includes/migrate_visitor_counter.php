<?php
/** One-time local schema migration: run with php, never through the public web server. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/visitor_counter.php';

ensureVisitorTables();

$pdo->exec('INSERT INTO visitor_stats (id, total_visits, unique_visitors) VALUES (1, 0, 0) ON DUPLICATE KEY UPDATE id = id');
$legacy = $pdo->query('SELECT COALESCE(MAX(total_visits), 0) AS total_visits, COALESCE(MAX(unique_visitors), 0) AS unique_visitors FROM visitor_stats')->fetch();
$setLegacy = $pdo->prepare('UPDATE visitor_stats SET total_visits = GREATEST(total_visits, :total), unique_visitors = GREATEST(unique_visitors, :unique) WHERE id = 1');
$setLegacy->execute(['total' => (int) ($legacy['total_visits'] ?? 0), 'unique' => (int) ($legacy['unique_visitors'] ?? 0)]);

echo "Visitor counter schema ready. Existing aggregate totals were preserved.\n";
