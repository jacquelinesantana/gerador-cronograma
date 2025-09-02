<?php
// config/database.php - Configurações do banco de dados
// Gerado automaticamente em 2025-09-02 04:38:09

class Database {
    private $host = 'localhost';
    private $port = '3306';
    private $dbname = 'cronograma_db';
    private $username = 'root';
    private $password = '';
    private $pdo;

    public function __construct() {
        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->dbname};charset=utf8mb4";
            $this->pdo = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_PERSISTENT => false
            ]);
        } catch (PDOException $e) {
            error_log('Erro na conexão com banco: ' . $e->getMessage());
            throw new Exception('Erro de conexão com o banco de dados.');
        }
    }

    public function getConnection() {
        return $this->pdo;
    }
    
    public function testConnection() {
        try {
            $this->pdo->query('SELECT 1');
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}
