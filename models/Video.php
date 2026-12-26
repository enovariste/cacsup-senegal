<?php
/**
 * Modèle Video
 * Gestion des vidéos YouTube pour la médiathèque
 */

class Video {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère toutes les vidéos
     */
    public function getAll($limit = null) {
        $sql = "SELECT * FROM videos ORDER BY created_at DESC";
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
     * Récupère une vidéo par son ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM videos WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Création d'une vidéo
     */
    public function create($title, $youtube_id, $description, $thumbnail) {
        $sql = "INSERT INTO videos (title, youtube_id, description, thumbnail, created_at) 
                VALUES (:title, :youtube_id, :description, :thumbnail, NOW())";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'title' => $title,
            'youtube_id' => $youtube_id,
            'description' => $description,
            'thumbnail' => $thumbnail
        ]);
    }

    /**
     * Mise à jour d'une vidéo
     */
    public function update($id, $title, $youtube_id, $description, $thumbnail) {
        $sql = "UPDATE videos SET 
                    title = :title, 
                    youtube_id = :youtube_id, 
                    description = :description, 
                    thumbnail = :thumbnail 
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'title' => $title,
            'youtube_id' => $youtube_id,
            'description' => $description,
            'thumbnail' => $thumbnail
        ]);
    }

    /**
     * Suppression d'une vidéo
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM videos WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Compte total des vidéos
     */
    public function count() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM videos")->fetchColumn();
    }
}
