<?php
class Image {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function uploadImage($file, $description, $editor_id) {
        $target_dir = "../uploads/unedited/";
        $file_name = time() . "_" . basename($file["name"]);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            $stmt = $this->db->prepare("INSERT INTO images (file_name, description, assigned_to) VALUES (?, ?, ?)");
            return $stmt->execute([$file_name, $description, $editor_id]);
        }
        return false;
    }

    public function getAllImages() {
        $stmt = $this->db->query("SELECT i.*, u.username as editor_name FROM images i LEFT JOIN users u ON i.assigned_to = u.id ORDER BY i.uploaded_at DESC");
        return $stmt->fetchAll();
    }
}
?>