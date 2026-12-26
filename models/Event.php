<?php
/**
 * Modèle Event
 * Gestion des événements
 */

class Event {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère tous les événements
     */
    public function getAll($limit = null) {
        $sql = "SELECT * FROM events ORDER BY event_date ASC LIMIT :limit";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Récupère les événements à venir
     */
    public function getUpcoming($limit = null) {
        $sql = "SELECT * FROM events WHERE event_date >= CURRENT_DATE ORDER BY event_date ASC";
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
     * Récupère un événement par son ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM events WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Création d'un événement
     */
    public function create($title, $description, $event_date, $location, $image_path) {
        $sql = "INSERT INTO events (title, description, event_date, location, image_path, created_at) 
                VALUES (:title, :description, :event_date, :location, :image_path, NOW())";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'title' => $title,
            'description' => $description,
            'event_date' => $event_date,
            'location' => $location,
            'image_path' => $image_path
        ]);
    }

    /**
     * Mise à jour d'un événement
     */
    public function update($id, $title, $description, $event_date, $location, $image_path) {
        $sql = "UPDATE events SET 
                    title = :title, 
                    description = :description, 
                    event_date = :event_date, 
                    location = :location, 
                    image_path = :image_path 
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'title' => $title,
            'description' => $description,
            'event_date' => $event_date,
            'location' => $location,
            'image_path' => $image_path
        ]);
    }

    /**
     * Suppression d'un événement
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM events WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Compte total des événements
     */
    public function count() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM events")->fetchColumn();
    }
}
