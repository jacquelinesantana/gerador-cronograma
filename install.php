<?php
// install.php - Script de instalação e configuração inicial

// Verificar se o sistema já foi instalado
$configFile = 'config/.installed';
if (file_exists($configFile) && !isset($_GET['reinstall'])) {
    header('Location: index.php');
    exit;
}

$step = $_GET['step'] ?? '1';
$errors = [];
$success = [];

// Processar etapas
switch ($step) {
    case '1':
        // Verificar requisitos
        $requirements = checkRequirements();
        break;
        
    case '2':
        // Configurar banco de dados
        if ($_POST) {
            $dbResult = configurarBancoDados($_POST);
            if ($dbResult['success']) {
                $success[] = 'Banco de dados configurado com sucesso!';
                header('Location: install.php?step=3');
                exit;
            } else {
                $errors[] = $dbResult['error'];
            }
        }
        break;
        
    case '3':
        // Finalizar instalação
        if ($_POST) {
            $finalResult = finalizarInstalacao($_POST);
            if ($finalResult['success']) {
                file_put_contents($configFile, date('Y-m-d H:i:s'));
                $success[] = 'Sistema instalado com sucesso!';
                $step = 'complete';
            } else {
                $errors[] = $finalResult['error'];
            }
        }
        break;
}

function checkRequirements() {
    $requirements = [
        'PHP Version >= 7.4' => [
            'status' => version_compare(PHP_VERSION, '7.4.0', '>='),
            'current' => PHP_VERSION
        ],
        'PDO Extension' => [
            'status' => extension_loaded('pdo'),
            'current' => extension_loaded('pdo') ? 'Instalado' : 'Não instalado'
        ],
        'PDO MySQL Extension' => [
            'status' => extension_loaded('pdo_mysql'),
            'current' => extension_loaded('pdo_mysql') ? 'Instalado' : 'Não instalado'
        ],
        'JSON Extension' => [
            'status' => extension_loaded('json'),
            'current' => extension_loaded('json') ? 'Instalado' : 'Não instalado'
        ],
        'Config Directory Writable' => [
            'status' => is_writable('config') || mkdir('config', 0755, true),
            'current' => is_writable('config') ? 'Gravável' : 'Não gravável'
        ],
        'Temp Directory Writable' => [
            'status' => is_writable('temp') || mkdir('temp', 0755, true),
            'current' => is_writable('temp') ? 'Gravável' : 'Não gravável'
        ]
    ];
    
    return $requirements;
}

function configurarBancoDados($dados) {
    try {
        $host = $dados['db_host'] ?? 'localhost';
        $port = $dados['db_port'] ?? '3306';
        $name = $dados['db_name'] ?? 'cronograma_db';
        $user = $dados['db_user'] ?? 'root';
        $pass = $dados['db_pass'] ?? '';
        
        // Testar conexão
        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // Criar banco de dados
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$name}`");
        
        // Executar SQL de criação das tabelas
        $sql = file_get_contents('install.sql');
        $statements = explode(';', $sql);
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement) && !preg_match('/^(--|\/\*)/', $statement)) {
                $pdo->exec($statement);
            }
        }
        
        // Salvar configurações
        $configContent = "<?php
// config/database.php - Configurações do banco de dados
// Gerado automaticamente em " . date('Y-m-d H:i:s') . "

class Database {
    private \$host = '{$host}';
    private \$port = '{$port}';
    private \$dbname = '{$name}';
    private \$username = '{$user}';
    private \$password = '{$pass}';
    private \$pdo;

    public function __construct() {
        try {
            \$dsn = \"mysql:host={\$this->host};port={\$this->port};dbname={\$this->dbname};charset=utf8mb4\";
            \$this->pdo = new PDO(\$dsn, \$this->username, \$this->password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_PERSISTENT => false
            ]);
        } catch (PDOException \$e) {
            error_log('Erro na conexão com banco: ' . \$e->getMessage());
            throw new Exception('Erro de conexão com o banco de dados.');
        }
    }

    public function getConnection() {
        return \$this->pdo;
    }
    
    public function testConnection() {
        try {
            \$this->pdo->query('SELECT 1');
            return true;
        } catch (Exception \$e) {
            return false;
        }
    }
}
";
        
        file_put_contents('config/database.php', $configContent);
        
        return ['success' => true];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Erro ao configurar banco: ' . $e->getMessage()
        ];
    }
}

function finalizarInstalacao($dados) {
    try {
        // Criar configurações gerais
        $configContent = "<?php
// config/config.php - Configurações gerais do sistema
// Gerado automaticamente em " . date('Y-m-d H:i:s') . "

define('SISTEMA_NOME', '" . ($dados['sistema_nome'] ?? 'Gerador de Cronogramas') . "');
define('SISTEMA_VERSAO', '1.0.0');
define('TIMEZONE', 'America/Sao_Paulo');
define('DEBUG_MODE', " . (($dados['debug_mode'] ?? 'false') === 'true' ? 'true' : 'false') . ");

// Configurações de sessão
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', " . (isset($_SERVER['HTTPS']) ? '1' : '0') . ");

// Timezone
date_default_timezone_set(TIMEZONE);

// Error reporting
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
";
        
        file_put_contents('config/config.php', $configContent);
        
        // Criar arquivo .htaccess para segurança
        $htaccessContent = "# .htaccess - Configurações de segurança
# Gerado automaticamente em " . date('Y-m-d H:i:s') . "

# Deny access to sensitive files
<Files ~ \"\.(log|sql|md|txt)$\">
    Order allow,deny
    Deny from all
</Files>

# Deny access to config directory
<Directory \"config\">
    Order allow,deny
    Deny from all
</Directory>

# Enable gzip compression
<IfModule mod_deflate.c>
    AddOutputFilterByType DEFLATE text/plain
    AddOutputFilterByType DEFLATE text/html
    AddOutputFilterByType DEFLATE text/xml
    AddOutputFilterByType DEFLATE text/css
    AddOutputFilterByType DEFLATE application/xml
    AddOutputFilterByType DEFLATE application/xhtml+xml
    AddOutputFilterByType DEFLATE application/rss+xml
    AddOutputFilterByType DEFLATE application/javascript
    AddOutputFilterByType DEFLATE application/x-javascript
</IfModule>

# Security headers
<IfModule mod_headers.c>
    Header always set X-Content-Type-Options nosniff
    Header always set X-Frame-Options SAMEORIGIN
    Header always set X-XSS-Protection \"1; mode=block\"
</IfModule>

# URL Rewriting (opcional)
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^api/(.*)$ api.php [QSA,L]
";
        
        file_put_contents('.htaccess', $htaccessContent);
        
        // Criar estrutura de diretórios
        $directories = [
            'temp',
            'uploads',
            'exports',
            'logs',
            'backups'
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
                file_put_contents($dir . '/.gitkeep', '');
            }
        }
        
        // Criar usuário admin padrão (opcional)
        if (!empty($dados['admin_user']) && !empty($dados['admin_pass'])) {
            require_once 'config/database.php';
            $db = new Database();
            $pdo = $db->getConnection();
            
            $passwordHash = password_hash($dados['admin_pass'], PASSWORD_DEFAULT);
            
            $sql = "CREATE TABLE IF NOT EXISTS usuarios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL,
                nome VARCHAR(255) NOT NULL,
                email VARCHAR(255),
                tipo ENUM('admin', 'usuario') DEFAULT 'usuario',
                ativo BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )";
            $pdo->exec($sql);
            
            $stmt = $pdo->prepare("INSERT INTO usuarios (username, password, nome, email, tipo) VALUES (?, ?, ?, ?, 'admin')");
            $stmt->execute([
                $dados['admin_user'],
                $passwordHash,
                $dados['admin_nome'] ?? 'Administrador',
                $dados['admin_email'] ?? ''
            ]);
        }
        
        return ['success' => true];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'error' => 'Erro na finalização: ' . $e->getMessage()
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação - Gerador de Cronogramas</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .install-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
            margin: 40px 0;
        }
        .install-header {
            background: linear-gradient(135deg, #4CAF50, #45a049);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 30px;
            text-align: center;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin: 30px 0;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            color: white;
            font-weight: bold;
        }
        .step.active {
            background: #4CAF50;
        }
        .step.completed {
            background: #28a745;
        }
        .step.pending {
            background: #6c757d;
        }
        .requirement-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .status-ok { color: #28a745; }
        .status-error { color: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-6">
                <div class="install-container">
                    <div class="install-header">
                        <h1><i class="fas fa-cogs"></i> Instalação do Sistema</h1>
                        <p class="mb-0">Gerador de Cronogramas Automático</p>
                    </div>

                    <div class="step-indicator">
                        <div class="step <?= $step == '1' ? 'active' : ($step > '1' ? 'completed' : 'pending') ?>">1</div>
                        <div class="step <?= $step == '2' ? 'active' : ($step > '2' ? 'completed' : 'pending') ?>">2</div>
                        <div class="step <?= $step == '3' ? 'active' : ($step > '3' ? 'completed' : 'pending') ?>">3</div>
                    </div>

                    <div class="p-4">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <h5><i class="fas fa-exclamation-triangle"></i> Erros encontrados:</h5>
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?= htmlspecialchars($error) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success">
                                <h5><i class="fas fa-check-circle"></i> Sucesso!</h5>
                                <ul class="mb-0">
                                    <?php foreach ($success as $msg): ?>
                                        <li><?= htmlspecialchars($msg) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <?php if ($step == '1'): ?>
                            <!-- Etapa 1: Verificação de Requisitos -->
                            <div class="text-center mb-4">
                                <h3>Etapa 1: Verificação de Requisitos</h3>
                                <p class="text-muted">Verificando se o servidor atende aos requisitos mínimos</p>
                            </div>

                            <div class="requirements-check">
                                <?php foreach ($requirements as $name => $req): ?>
                                    <div class="requirement-item">
                                        <div>
                                            <strong><?= $name ?></strong>
                                            <br><small class="text-muted"><?= $req['current'] ?></small>
                                        </div>
                                        <div class="<?= $req['status'] ? 'status-ok' : 'status-error' ?>">
                                            <i class="fas <?= $req['status'] ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
                                            <?= $req['status'] ? 'OK' : 'ERRO' ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="text-center mt-4">
                                <?php 
                                $allOk = array_reduce($requirements, function($carry, $req) { 
                                    return $carry && $req['status']; 
                                }, true);
                                ?>
                                
                                <?php if ($allOk): ?>
                                    <div class="alert alert-success">
                                        <i class="fas fa-thumbs-up"></i> Todos os requisitos foram atendidos!
                                    </div>
                                    <a href="install.php?step=2" class="btn btn-success btn-lg">
                                        Próxima Etapa <i class="fas fa-arrow-right"></i>
                                    </a>
                                <?php else: ?>
                                    <div class="alert alert-danger">
                                        <i class="fas fa-exclamation-triangle"></i> 
                                        Alguns requisitos não foram atendidos. Corrija-os antes de prosseguir.
                                    </div>
                                    <button onclick="location.reload()" class="btn btn-primary">
                                        <i class="fas fa-redo"></i> Verificar Novamente
                                    </button>
                                <?php endif; ?>
                            </div>

                        <?php elseif ($step == '2'): ?>
                            <!-- Etapa 2: Configuração do Banco de Dados -->
                            <div class="text-center mb-4">
                                <h3>Etapa 2: Configuração do Banco de Dados</h3>
                                <p class="text-muted">Configure a conexão com o banco de dados MySQL</p>
                            </div>

                            <form method="post">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Host do Banco</label>
                                        <input type="text" class="form-control" name="db_host" value="localhost" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Porta</label>
                                        <input type="number" class="form-control" name="db_port" value="3306" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nome do Banco</label>
                                    <input type="text" class="form-control" name="db_name" value="cronograma_db" required>
                                    <div class="form-text">O banco será criado automaticamente se não existir</div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Usuário</label>
                                        <input type="text" class="form-control" name="db_user" value="root" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Senha</label>
                                        <input type="password" class="form-control" name="db_pass">
                                    </div>
                                </div>
                                
                                <div class="text-center mt-4">
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="fas fa-database"></i> Configurar Banco de Dados
                                    </button>
                                </div>
                            </form>

                        <?php elseif ($step == '3'): ?>
                            <!-- Etapa 3: Configurações Finais -->
                            <div class="text-center mb-4">
                                <h3>Etapa 3: Configurações Finais</h3>
                                <p class="text-muted">Defina as configurações gerais do sistema</p>
                            </div>

                            <form method="post">
                                <div class="mb-4">
                                    <h5>Configurações do Sistema</h5>
                                    <div class="mb-3">
                                        <label class="form-label">Nome do Sistema</label>
                                        <input type="text" class="form-control" name="sistema_nome" value="Gerador de Cronogramas">
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="debug_mode" value="true">
                                        <label class="form-check-label">
                                            Modo Debug (apenas para desenvolvimento)
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <h5>Usuário Administrador (Opcional)</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nome de Usuário</label>
                                            <input type="text" class="form-control" name="admin_user" placeholder="admin">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Senha</label>
                                            <input type="password" class="form-control" name="admin_pass">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nome Completo</label>
                                            <input type="text" class="form-control" name="admin_nome" placeholder="Administrador">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email</label>
                                            <input type="email" class="form-control" name="admin_email">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="text-center mt-4">
                                    <button type="submit" class="btn btn-success btn-lg">
                                        <i class="fas fa-check"></i> Finalizar Instalação
                                    </button>
                                </div>
                            </form>

                        <?php elseif ($step == 'complete'): ?>
                            <!-- Instalação Completa -->
                            <div class="text-center">
                                <div class="mb-4">
                                    <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                                </div>
                                <h3 class="text-success">Instalação Concluída!</h3>
                                <p class="lead">O sistema foi instalado com sucesso e está pronto para uso.</p>
                                
                                <div class="alert alert-info">
                                    <h5><i class="fas fa-info-circle"></i> Informações Importantes:</h5>
                                    <ul class="mb-0 text-start">
                                        <li>O arquivo <code>install.php</code> foi desabilitado por segurança</li>
                                        <li>Configurações salvas em <code>config/</code></li>
                                        <li>Logs serão salvos em <code>logs/</code></li>
                                        <li>Para reinstalar, acesse <code>install.php?reinstall=true</code></li>
                                    </ul>
                                </div>

                                <div class="mt-4">
                                    <a href="index.php" class="btn btn-success btn-lg me-2">
                                        <i class="fas fa-home"></i> Acessar Sistema
                                    </a>
                                    <a href="docs/" class="btn btn-outline-primary btn-lg">
                                        <i class="fas fa-book"></i> Ver Documentação
                                    </a>
                                </div>

                                <div class="mt-4">
                                    <h5>Próximos Passos:</h5>
                                    <ol class="text-start">
                                        <li>Acesse o sistema usando o link acima</li>
                                        <li>Crie sua primeira turma</li>
                                        <li>Teste a geração de cronogramas</li>
                                        <li>Configure permissões de usuário se necessário</li>
                                    </ol>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>