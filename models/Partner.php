<?php
/**
 * Modèle Partner
 * Gestion des logos des partenaires
 */

class Partner {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère tous les partenaires
     */
    public function getAll($limit = null) {
        $sql = "SELECT * FROM partners ORDER BY display_order ASC, id ASC";
        if ($limit) {
            $sql .= " LIMIT :limit";
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $this->pdo->query($sql);
        }
        return $stmt->fetchAll();
    }

    /**
     * Récupère un partenaire par son ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM partners WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Création d'un partenaire
     */
    public function create($name, $logo_path, $website_url, $display_order) {
        $sql = "INSERT INTO partners (name, logo_path, website_url, display_order, created_at) 
                VALUES (:name, :logo_path, :website_url, :display_order, NOW())";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'name' => $name,
            'logo_path' => $logo_path,
            'website_url' => $website_url,
            'display_order' => $display_order
        ]);
    }

    /**
     * Mise à jour d'un partenaire
     */
    public function update($id, $name, $logo_path, $website_url, $display_order) {
        $sql = "UPDATE partners SET 
                    name = :name, 
                    logo_path = :logo_path, 
                    website_url = :website_url, 
                    display_order = :display_order 
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'name' => $name,
            'logo_path' => $logo_path,
            'website_url' => $website_url,
            'display_order' => $display_order
        ]);
    }

    /**
     * Suppression d'un partenaire
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM partners WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Compte total des partenaires
     */
    public function count() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM partners")->fetchColumn();
    }
}
