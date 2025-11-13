<?php
class Database {
    // Configuration XAMPP par défaut
    private $host = "localhost";
    private $db_name = "ajadd_db";
    private $username = "root";       // XAMPP default
    private $password = "";           // XAMPP default (vide)
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch(PDOException $exception) {
            // Ne pas afficher les détails en production
            error_log("Erreur DB: " . $exception->getMessage());
            throw new Exception("Erreur de connexion à la base de données.");
        }
        return $this->conn;
    }
}
?>