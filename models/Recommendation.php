<?php
/**
 * Modèle Recommendation
 * Gestion des demandes de recommandation de stage
 */

class Recommendation {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Récupère toutes les demandes
     */
    public function getAll($limit = null) {
        $sql = "SELECT * FROM recommendations ORDER BY created_at DESC";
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
     * Récupère une demande par son ID
     */
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM recommendations WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Création d'une demande de recommandation
     */
    public function create($data) {
        $sql = "INSERT INTO recommendations (full_name, email, phone, institution, study_level, internship_type, start_date, end_date, motivation, cv_path, created_at) 
                VALUES (:full_name, :email, :phone, :institution, :study_level, :internship_type, :start_date, :end_date, :motivation, :cv_path, NOW())";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? '',
            'institution' => $data['institution'],
            'study_level' => $data['study_level'],
            'internship_type' => $data['internship_type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'motivation' => $data['motivation'],
            'cv_path' => $data['cv_path'] ?? ''
        ]);
    }

    /**
     * Mise à jour du statut d'une demande
     */
    public function updateStatus($id, $status) {
        $sql = "UPDATE recommendations SET status = :status WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'status' => $status
        ]);
    }

    /**
     * Suppression d'une demande
     */
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM recommendations WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Compte total des demandes
     */
    public function count() {
        return (int)$this->pdo->query("SELECT COUNT(*) FROM recommendations")->fetchColumn();
    }
}
