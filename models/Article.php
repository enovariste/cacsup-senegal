<?php
/**
 * Modèle Article
 * Gestion des requêtes BDD pour les articles
 */

class Article {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère les derniers articles avec pagination
     */
    public function getLatest($limit = 4, $offset = 0, $categoryId = null) {
        $sql = "SELECT a.*, c.name as category_name, c.slug as category_slug 
                FROM articles a 
                JOIN categories c ON a.category_id = c.id";
        $params = [];

        if ($categoryId) {
            $sql .= " WHERE a.category_id = :cat_id";
            $params['cat_id'] = $categoryId;
        }

        $sql .= " ORDER BY a.date_published DESC, a.id DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue(':' . $key, $val);
        }
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Récupère un article par son slug
     */
    public function getBySlug($slug) {
        $sql = "SELECT a.*, c.name as category_name, c.slug as category_slug 
                FROM articles a 
                JOIN categories c ON a.category_id = c.id 
                WHERE a.slug = :slug LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch();
    }

    /**
     * Récupère un article par son ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM articles WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Recherche dans les titres et contenus
     */
    public function search($query) {
        $searchTerm = '%' . $query . '%';
        $sql = "SELECT a.*, c.name as category_name, c.slug as category_slug 
                FROM articles a 
                JOIN categories c ON a.category_id = c.id 
                WHERE a.title LIKE :query1 OR a.content LIKE :query2 
                ORDER BY a.date_published DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['query1' => $searchTerm, 'query2' => $searchTerm]);
        return $stmt->fetchAll();
    }

    /**
     * Obtenir tous les articles (Admin)
     */
    public function getAll() {
        $sql = "SELECT a.*, c.name as category_name 
                FROM articles a 
                LEFT JOIN categories c ON a.category_id = c.id 
                ORDER BY a.id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * Création d'un article
     */
    public function create($title, $slug, $category_id, $content, $excerpt, $featured_image, $author, $date_published, $video_path = null, $youtube_url = null) {
        $sql = "INSERT INTO articles (title, slug, category_id, content, excerpt, featured_image, author, date_published, video_path, youtube_url) 
                VALUES (:title, :slug, :category_id, :content, :excerpt, :featured_image, :author, :date_published, :video_path, :youtube_url)";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'title' => $title,
            'slug' => $slug,
            'category_id' => $category_id,
            'content' => $content,
            'excerpt' => $excerpt,
            'featured_image' => $featured_image,
            'author' => $author,
            'date_published' => $date_published,
            'video_path' => $video_path,
            'youtube_url' => $youtube_url
        ]);
    }

    /**
     * Mise à jour d'un article
     */
    public function update($id, $title, $slug, $category_id, $content, $excerpt, $featured_image, $author, $date_published, $video_path = null, $youtube_url = null) {
        $sql = "UPDATE articles SET 
                    title = :title, 
                    slug = :slug, 
                    category_id = :category_id, 
                    content = :content, 
                    excerpt = :excerpt, 
                    featured_image = :featured_image, 
                    author = :author, 
                    date_published = :date_published,
                    video_path = :video_path,
                    youtube_url = :youtube_url
                WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'title' => $title,
            'slug' => $slug,
            'category_id' => $category_id,
            'content' => $content,
            'excerpt' => $excerpt,
            'featured_image' => $featured_image,
            'author' => $author,
            'date_published' => $date_published,
            'video_path' => $video_path,
            'youtube_url' => $youtube_url
        ]);
    }

    /**
     * Suppression d'un article
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM articles WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Compte total des articles
     */
    public function count() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    }
}
