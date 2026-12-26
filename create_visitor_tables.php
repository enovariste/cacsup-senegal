<?php
/**
 * Script pour créer les tables de visiteurs
 * Exécutez ce script une fois pour créer les tables dans la base de données
 */

require_once __DIR__ . '/config.php';

echo "<h2>Création des tables de visiteurs...</h2>";

try {
    // Create visitor_stats table
    $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_stats (
        id INT AUTO_INCREMENT PRIMARY KEY,
        total_visits INT DEFAULT 0,
        unique_visitors INT DEFAULT 0,
        last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    echo "<p>✓ Table 'visitor_stats' créée avec succès.</p>";
} catch (Exception $e) {
    echo "<p>✗ Erreur lors de la création de 'visitor_stats': " . $e->getMessage() . "</p>";
}

try {
    // Create visitor_ips table
    $pdo->exec("CREATE TABLE IF NOT EXISTS visitor_ips (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        visit_date DATE NOT NULL
    )");
    try {
        $pdo->exec("CREATE INDEX idx_ip_date ON visitor_ips (ip, visit_date)");
    } catch (Exception $e) {
        // Index may already exist, ignore error
    }
    echo "<p>✓ Table 'visitor_ips' créée avec succès.</p>";
} catch (Exception $e) {
    echo "<p>✗ Erreur lors de la création de 'visitor_ips': " . $e->getMessage() . "</p>";
}

try {
    // Initialize stats if empty
    $stmt = $pdo->query("SELECT COUNT(*) FROM visitor_stats");
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO visitor_stats (total_visits, unique_visitors) VALUES (0, 0)");
        echo "<p>✓ Statistiques initialisées avec succès.</p>";
    } else {
        echo "<p>ℹ Les statistiques existent déjà.</p>";
    }
} catch (Exception $e) {
    echo "<p>✗ Erreur lors de l'initialisation: " . $e->getMessage() . "</p>";
}

echo "<h3>Terminé !</h3>";
echo "<p>Vous pouvez maintenant supprimer ce fichier ou accéder à <a href='index.php'>l'accueil</a>.</p>";
