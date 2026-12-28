<?php
/**
 * Sitemap XML dynamique — CACSUP Sénégal
 * Accessible via /sitemap.xml (rewrite Apache) ou /sitemap.php
 */

require_once __DIR__ . '/config.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$base = rtrim(BASE_URL, '/') . '/';
$today = date('Y-m-d');

$urls = [
    ['loc' => $base, 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '1.0'],
    ['loc' => $base . 'seminaires-formations', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.7'],
    ['loc' => $base . 'mediatheque.php', 'lastmod' => $today, 'changefreq' => 'weekly', 'priority' => '0.6'],
    ['loc' => $base . 'page/mot-du-president', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.6'],
    ['loc' => $base . 'page/mot-du-president-d-honneur', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.6'],
    ['loc' => $base . 'page/nos-activites', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.7'],
    ['loc' => $base . 'page/qui-sommes-nous', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.7'],
    ['loc' => $base . 'page/contact', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.5'],
];

// Pages fixes depuis la BDD
try {
    $pageSlugs = $pdo->query("SELECT slug, updated_at FROM pages")->fetchAll();
    foreach ($pageSlugs as $p) {
        $loc = $base . 'page/' . rawurlencode($p['slug']);
        // Ne pas dupliquer les slugs déjà listés statiquement
        $known = ['mot-du-president', 'mot-du-president-d-honneur', 'nos-activites', 'qui-sommes-nous', 'contact'];
        if (in_array($p['slug'], $known, true)) continue;
        $urls[] = [
            'loc' => $loc,
            'lastmod' => !empty($p['updated_at']) ? date('Y-m-d', strtotime($p['updated_at'])) : $today,
            'changefreq' => 'monthly',
            'priority' => '0.6',
        ];
    }
} catch (Throwable $e) { /* table absente : ignorer */ }

// Articles
try {
    $articles = $pdo->query("SELECT slug, date_published FROM articles ORDER BY date_published DESC")->fetchAll();
    foreach ($articles as $a) {
        $urls[] = [
            'loc' => $base . 'article/' . rawurlencode($a['slug']),
            'lastmod' => !empty($a['date_published']) ? date('Y-m-d', strtotime($a['date_published'])) : $today,
            'changefreq' => 'yearly',
            'priority' => '0.6',
        ];
    }
} catch (Throwable $e) { /* table absente : ignorer */ }

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
  <url>
    <loc><?= htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') ?></loc>
    <lastmod><?= $u['lastmod'] ?></lastmod>
    <changefreq><?= $u['changefreq'] ?></changefreq>
    <priority><?= $u['priority'] ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
