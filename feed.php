<?php
/**
 * Flux RSS des derniers articles — CACSUP Sénégal
 * Accessible via /feed.xml (rewrite Apache / route Vercel) ou /feed.php
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/models/Article.php';

header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=1800');

$base = rtrim(BASE_URL, '/') . '/';
$siteName = $site_settings['site_name'] ?? 'CACSUP Sénégal';
$siteDesc = $site_settings['site_slogan'] ?? 'Centre Africain de Complémentarité Scolaire, Universitaire et de Promotion';

$articles = [];
try {
    $articles = (new Article($pdo))->getLatest(20, 0);
} catch (Throwable $e) { /* BDD indisponible : flux sans items */ }

$xml = new DOMDocument('1.0', 'UTF-8');
$xml->formatOutput = true;
$rss = $xml->createElement('rss');
$rss->setAttribute('version', '2.0');
$channel = $xml->createElement('channel');

$add = function ($name, $value) use ($xml, $channel) {
    $el = $xml->createElement($name);
    $el->appendChild($xml->createTextNode((string) $value));
    $channel->appendChild($el);
};

$add('title', $siteName);
$add('link', $base);
$add('description', $siteDesc . ' — Actualités, articles et événements.');
$add('language', 'fr-SN');
$add('lastBuildDate', date(DATE_RSS));
$add('ttl', '60');

foreach ($articles as $a) {
    $item = $xml->createElement('item');
    $set = function ($name, $value) use ($xml, $item) {
        $el = $xml->createElement($name);
        $el->appendChild($xml->createTextNode((string) $value));
        $item->appendChild($el);
    };
    $set('title', $a['title']);
    $set('link', $base . 'article/' . rawurlencode($a['slug']));
    $set('guid', $base . 'article/' . rawurlencode($a['slug']));
    $pub = !empty($a['date_published']) ? strtotime($a['date_published']) : time();
    $set('pubDate', date(DATE_RSS, $pub));
    $desc = trim(strip_tags($a['excerpt'] ?: $a['content']));
    $set('description', mb_strimwidth($desc, 0, 300, '...'));
    if (!empty($a['category_name'])) {
        $cat = $xml->createElement('category');
        $cat->appendChild($xml->createTextNode($a['category_name']));
        $item->appendChild($cat);
    }
    $channel->appendChild($item);
}

$rss->appendChild($channel);
$xml->appendChild($rss);
echo $xml->saveXML();
