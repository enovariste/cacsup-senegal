<?php
/**
 * Script pour créer la table videos
 * Exécutez ce fichier une fois : http://localhost/cacsup-senegal/create_videos_table.php
 */

require_once __DIR__ . '/config.php';

$sql = "CREATE TABLE IF NOT EXISTS videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    youtube_id VARCHAR(20) NOT NULL,
    description TEXT,
    thumbnail VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

try {
    $pdo->exec($sql);
    echo "Table 'videos' créée avec succès !<br>";
    
    // Create index separately
    try {
        $pdo->exec("CREATE INDEX idx_youtube_id ON videos (youtube_id)");
        echo "Index 'idx_youtube_id' créé avec succès !<br>";
    } catch (PDOException $e) {
        // Index may already exist, ignore error
        echo "Index 'idx_youtube_id' existe déjà.<br>";
    }
    
    echo "<a href='mediatheque.php'>Aller à la médiathèque</a>";
} catch (PDOException $e) {
    echo "Erreur lors de la création de la table : " . $e->getMessage();
}
