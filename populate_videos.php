<?php
/**
 * Script pour peupler la table videos avec les vidéos existantes
 * Exécutez ce fichier après avoir créé la table : http://localhost/cacsup-senegal/populate_videos.php
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/models/Video.php';

$videoModel = new Video($pdo);

$videos = [
    [
        'title' => 'Présentation CACSUP',
        'youtube_id' => 'Xf8fPla2BS0',
        'description' => 'Découvrez nos actions pour l\'éducation et l\'environnement.',
        'thumbnail' => ''
    ],
    [
        'title' => 'Nos Actions sur le Terrain',
        'youtube_id' => 'zrZyZjbpuN0',
        'description' => 'L\'impact de nos projets auprès des communautés locales.',
        'thumbnail' => ''
    ],
    [
        'title' => 'Témoignages et Impact',
        'youtube_id' => 'GsopPAjR--g',
        'description' => 'Retour sur nos initiatives de développement durable.',
        'thumbnail' => ''
    ]
];

$count = 0;
foreach ($videos as $video) {
    if ($videoModel->create($video['title'], $video['youtube_id'], $video['description'], $video['thumbnail'])) {
        $count++;
        echo "✓ Vidéo ajoutée : " . $video['title'] . "<br>";
    }
}

echo "<br><strong>$count vidéos ajoutées avec succès !</strong><br>";
echo "<a href='mediatheque.php'>Aller à la médiathèque</a>";
