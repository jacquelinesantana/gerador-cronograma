<?php
// index.php - Ponto de entrada principal
session_start();
require_once 'config/database.php';
require_once 'controllers/CronogramaController.php';

// Router simples
$request = $_REQUEST['action'] ?? 'index';

$controller = new CronogramaController();

switch ($request) {
    case 'index':
        $controller->index();
        break;
    case 'gerar':
        $controller->gerarCronograma();
        break;
    case 'salvar':
        $controller->salvarCronograma();
        break;
    case 'listar':
        $controller->listarCronogramas();
        break;
    default:
        header('HTTP/1.0 404 Not Found');
        echo 'Página não encontrada';
        break;
}

// ===========================================
// config/database.php - Configuração do Banco
// ===========================================

class Database {
    private $host = 'localhost';
    private $dbname = 'cronograma_db';
    private $username = 'root';
    private $password = '';
    private $pdo;

    public function __construct() {
        try {
            $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset=utf8mb4";
            $this->pdo = new PDO($dsn, $this->username, $this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
        } catch (PDOException $e) {
            die('Erro na conexão: ' . $e->getMessage());
        }
    }

    public function getConnection() {
        return $this->pdo;
    }

    // Script de criação das tabelas
    public function criarTabelas() {
        $sql = "
        CREATE TABLE IF NOT EXISTS turmas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(255) NOT NULL,
            instrutor VARCHAR(255),
            instituicao VARCHAR(255),
            logo_instituicao VARCHAR(500),
            duracao_curso INT NOT NULL,
            horario_inicio TIME NOT NULL,
            horario_fim TIME NOT NULL,
            data_inicio DATE NOT NULL,
            data_fim DATE NOT NULL,
            max_pausas INT DEFAULT 2,
            tempo_pausa INT DEFAULT 15,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS aulas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            turma_id INT NOT NULL,
            nome VARCHAR(255) NOT NULL,
            duracao_minutos INT NOT NULL,
            dia_semana_preferido VARCHAR(20),
            horario_inicio_preferido TIME,
            sequencia INT,
            ordem INT,
            FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS cronograma_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            turma_id INT NOT NULL,
            aula_id INT,
            data_aula DATE NOT NULL,
            horario_inicio TIME NOT NULL,
            horario_fim TIME NOT NULL,
            tipo ENUM('aula', 'intervalo', 'almoco') DEFAULT 'aula',
            descricao TEXT,
            FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE,
            FOREIGN KEY (aula_id) REFERENCES aulas(id) ON DELETE CASCADE
        );
        ";

        $this->pdo->exec($sql);
    }
}

// ===========================================
// models/Turma.php - Model da Turma
// ===========================================

class Turma {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function criarTurma($dados) {
        $sql = "INSERT INTO turmas (nome, instrutor, instituicao, logo_instituicao, 
                duracao_curso, horario_inicio, horario_fim, data_inicio, data_fim, 
                max_pausas, tempo_pausa) 
                VALUES (:nome, :instrutor, :instituicao, :logo_instituicao, 
                :duracao_curso, :horario_inicio, :horario_fim, :data_inicio, :data_fim, 
                :max_pausas, :tempo_pausa)";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($dados);
        
        return $this->db->lastInsertId();
    }
    
    public function obterTurma($id) {
        $sql = "SELECT * FROM turmas WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        
        return $stmt->fetch();
    }
    
    public function listarTurmas() {
        $sql = "SELECT * FROM turmas ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
}

// ===========================================
// models/Aula.php - Model da Aula
// ===========================================

class Aula {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function criarAula($turmaId, $dadosAula) {
        $sql = "INSERT INTO aulas (turma_id, nome, duracao_minutos, 
                dia_semana_preferido, horario_inicio_preferido, sequencia, ordem) 
                VALUES (:turma_id, :nome, :duracao_minutos, 
                :dia_semana_preferido, :horario_inicio_preferido, :sequencia, :ordem)";
        
        $dadosAula['turma_id'] = $turmaId;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($dadosAula);
        
        return $this->db->lastInsertId();
    }
    
    public function obterAulasPorTurma($turmaId) {
        $sql = "SELECT * FROM aulas WHERE turma_id = :turma_id ORDER BY ordem";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['turma_id' => $turmaId]);
        
        return $stmt->fetchAll();
    }
}

// ===========================================
// models/Cronograma.php - Model do Cronograma
// ===========================================

class Cronograma {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function salvarItem($turmaId, $item) {
        $sql = "INSERT INTO cronograma_items (turma_id, aula_id, data_aula, 
                horario_inicio, horario_fim, tipo, descricao) 
                VALUES (:turma_id, :aula_id, :data_aula, 
                :horario_inicio, :horario_fim, :tipo, :descricao)";
        
        $item['turma_id'] = $turmaId;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($item);
        
        return $this->db->lastInsertId();
    }
    
    public function obterCronogramaPorTurma($turmaId) {
        $sql = "SELECT ci.*, a.nome as nome_aula 
                FROM cronograma_items ci 
                LEFT JOIN aulas a ON ci.aula_id = a.id 
                WHERE ci.turma_id = :turma_id 
                ORDER BY ci.data_aula, ci.horario_inicio";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['turma_id' => $turmaId]);
        
        return $stmt->fetchAll();
    }
    
    public function limparCronograma($turmaId) {
        $sql = "DELETE FROM cronograma_items WHERE turma_id = :turma_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['turma_id' => $turmaId]);
    }
}