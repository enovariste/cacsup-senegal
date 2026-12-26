<?php
/**
 * Modèle Gallery
 * Gestion des 4 images de la galerie de la colonne de droite
 */

class Gallery {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll($limit = 4) {
        $stmt = $this->pdo->prepare("SELECT * FROM gallery ORDER BY display_order ASC, id ASC LIMIT :limit");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM gallery WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function create($title, $image_path, $display_order = 1) {
        $stmt = $this->pdo->prepare("INSERT INTO gallery (title, image_path, display_order) VALUES (:title, :image_path, :display_order)");
        return $stmt->execute([
            'title' => $title,
            'image_path' => $image_path,
            'display_order' => $display_order
        ]);
    }

    public function update($id, $title, $image_path, $display_order = 1) {
        $stmt = $this->pdo->prepare("UPDATE gallery SET title = :title, image_path = :image_path, display_order = :display_order WHERE id = :id");
        return $stmt->execute([
            'id' => $id,
            'title' => $title,
            'image_path' => $image_path,
            'display_order' => $display_order
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM gallery WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
