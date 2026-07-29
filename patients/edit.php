<?php
require_once 'config.php';

class Database {
    private static $instance = null;
    private $connection;
    
    private $host = 'localhost';
    private $dbname = 'centre_sante';
    private $username = 'root';
    private $password = '';
    
    private function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4",
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Méthode utilitaire pour exécuter une requête préparée
    public function prepare($sql) {
        return $this->connection->prepare($sql);
    }
    
    // Méthode pour obtenir le dernier ID inséré
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    // Méthode pour débuter une transaction
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    // Méthode pour valider une transaction
    public function commit() {
        return $this->connection->commit();
    }
    
    // Méthode pour annuler une transaction
    public function rollback() {
        return $this->connection->rollback();
    }
}
?>