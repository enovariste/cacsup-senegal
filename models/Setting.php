<?php
/**
 * Modèle Setting
 * Gestion des réglages généraux du site (Nom, Slogan, Logo, Favicon, Email)
 */

class Setting {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function get() {
        $stmt = $this->pdo->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
        return $stmt->fetch();
    }

    public function update($site_name, $site_slogan, $site_logo, $favicon_path, $contact_email, $home_video_url = '') {
        $sql = "UPDATE settings SET 
                    site_name = :site_name, 
                    site_slogan = :site_slogan, 
                    site_logo = :site_logo, 
                    favicon_path = :favicon_path, 
                    contact_email = :contact_email, 
                    home_video_url = :home_video_url,
                    updated_at = NOW() 
                WHERE id = 1";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            'site_name' => $site_name,
            'site_slogan' => $site_slogan,
            'site_logo' => $site_logo,
            'favicon_path' => $favicon_path,
            'contact_email' => $contact_email,
            'home_video_url' => $home_video_url
        ]);
    }
}
