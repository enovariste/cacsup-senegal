<?php
/**
 * Modèle Category
 * Gestion des catégories d'articles
 */

class Category {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function getAll() {
        return $this->pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM categories WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    public function getBySlug($slug) {
        $stmt = $this->pdo->prepare("SELECT * FROM categories WHERE slug = :slug LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch();
    }

    public function create($name, $slug, $description = '', $video_path = null, $youtube_url = null) {
        $stmt = $this->pdo->prepare("INSERT INTO categories (name, slug, description, video_path, youtube_url) VALUES (:name, :slug, :description, :video_path, :youtube_url)");
        return $stmt->execute([
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'video_path' => $video_path,
            'youtube_url' => $youtube_url
        ]);
    }

    public function update($id, $name, $slug, $description = '', $video_path = null, $youtube_url = null) {
        $stmt = $this->pdo->prepare("UPDATE categories SET name = :name, slug = :slug, description = :description, video_path = :video_path, youtube_url = :youtube_url WHERE id = :id");
        return $stmt->execute([
            'id' => $id,
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'video_path' => $video_path,
            'youtube_url' => $youtube_url
        ]);
    }

    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM categories WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }
}
