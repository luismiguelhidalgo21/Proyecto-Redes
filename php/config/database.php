<?php
// ============================================
// CONFIGURACIÓN DE BASE DE DATOS
// ============================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'cloudtec_db');
define('DB_USER', 'cloudtec_app');
define('DB_PASS', 'CloudTECApp2024!');
define('DB_CHARSET', 'utf8mb4');

// ============================================
// CONFIGURACIÓN DEL SISTEMA
// ============================================
define('APP_NAME', 'Cloud-TEC');
define('APP_VERSION', '2.0.0');
define('BACKUP_ROOT', '/var/backups/cloudtec');
define('LOG_PATH', '/var/www/html/logs');
define('MAX_FILE_SIZE', 10737418240); // 10GB

// ============================================
// CONFIGURACIÓN DE SESIÓN
// ============================================
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Cambiar a 1 con HTTPS

// ============================================
// ZONA HORARIA
// ============================================
date_default_timezone_set('America/Mexico_City');

// ============================================
// CLASE DE CONEXIÓN A BASE DE DATOS
// ============================================
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log("Error de conexión: " . $e->getMessage());
            throw new Exception("Error de conexión a la base de datos");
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
}

// ============================================
// FUNCIÓN DE LOGGING
// ============================================
function writeLog($message, $level = 'INFO', $userId = null) {
    $logFile = LOG_PATH . '/cloudtec_' . date('Y-m-d') . '.log';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] " . ($userId ? "[User:$userId] " : "") . $message . PHP_EOL;
    
    if (!is_dir(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}

// ============================================
// FUNCIÓN DE RESPUESTA JSON
// ============================================
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================
// VALIDACIÓN DE TOKEN/SESIÓN
// ============================================
function validateSession() {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    
    if (empty($token)) {
        jsonResponse(['error' => 'Token no proporcionado'], 401);
    }
    
    $token = str_replace('Bearer ', '', $token);
    
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT u.* FROM users u 
            INNER JOIN user_sessions s ON u.id = s.user_id 
            WHERE s.token = ? AND s.expires_at > NOW() AND u.active = 1
        ");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        
        if (!$user) {
            jsonResponse(['error' => 'Sesión inválida o expirada'], 401);
        }
        
        unset($user['password_hash']);
        return $user;
    } catch (Exception $e) {
        jsonResponse(['error' => 'Error al validar sesión'], 500);
    }
}

// ============================================
// FUNCIÓN PARA OBTENER CONFIGURACIÓN
// ============================================
function getConfig($key) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT config_value FROM system_config WHERE config_key = ?");
        $stmt->execute([$key]);
        $result = $stmt->fetch();
        return $result ? $result['config_value'] : null;
    } catch (Exception $e) {
        return null;
    }
}
?>
