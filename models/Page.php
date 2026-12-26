<?php
/**
 * Modèle Page
 * Gestion des pages fixes (Mot du Président, Qui sommes-nous, etc.)
 */

class Page {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère toutes les pages fixes
     */
    public function getAll() {
        $stmt = $this->pdo->query("SELECT * FROM pages ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    /**
     * Récupère une page par son slug
     */
    public function getBySlug($slug) {
        $stmt = $this->pdo->prepare("SELECT * FROM pages WHERE slug = :slug LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch();
    }

    /**
     * Récupère une page par son ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM pages WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Met à jour le contenu d'une page
     */
    public function update($id, $title, $content, $featured_image = null, $end_media_type = null, $end_media_url = null) {
        $sql = "UPDATE pages SET title = :title, content = :content, updated_at = NOW()";
        $params = [
            'id' => $id,
            'title' => $title,
            'content' => $content
        ];
        
        if ($featured_image !== null) {
            $sql .= ", featured_image = :featured_image";
            $params['featured_image'] = $featured_image;
        }
        
        if ($end_media_type !== null) {
            $sql .= ", end_media_type = :end_media_type";
            $params['end_media_type'] = $end_media_type;
        }
        
        if ($end_media_url !== null) {
            $sql .= ", end_media_url = :end_media_url";
            $params['end_media_url'] = $end_media_url;
        }
        
        $sql .= " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }
}
