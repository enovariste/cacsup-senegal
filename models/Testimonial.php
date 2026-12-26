<?php
/**
 * Modèle Testimonial
 * Gestion des témoignages
 */

class Testimonial {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère tous les témoignages
     */
    public function getAll($limit = null) {
        $sql = "SELECT * FROM testimonials ORDER BY created_at DESC";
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
     * Récupère un témoignage par son ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM testimonials WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Création d'un témoignage
     */
    public function create($name, $role, $content, $photo_path) {
        $sql = "INSERT INTO testimonials (name, role, content, photo_path, created_at) 
                VALUES (:name, :role, :content, :photo_path, NOW())";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'name' => $name,
            'role' => $role,
            'content' => $content,
            'photo_path' => $photo_path
        ]);
    }

    /**
     * Mise à jour d'un témoignage
     */
    public function update($id, $name, $role, $content, $photo_path) {
        $sql = "UPDATE testimonials SET 
                    name = :name, 
                    role = :role, 
                    content = :content, 
                    photo_path = :photo_path 
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'name' => $name,
            'role' => $role,
            'content' => $content,
            'photo_path' => $photo_path
        ]);
    }

    /**
     * Suppression d'un témoignage
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM testimonials WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Compte total des témoignages
     */
    public function count() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM testimonials")->fetchColumn();
    }
}
