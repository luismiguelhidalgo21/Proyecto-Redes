<?php
require_once '../../php/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Método no permitido'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$username = trim($input['username'] ?? '');
$password = $input['password'] ?? '';

if (empty($username) || empty($password)) {
    jsonResponse(['error' => 'Usuario y contraseña requeridos'], 400);
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Buscar usuario
    $stmt = $db->prepare("
        SELECT id, username, password_hash, email, full_name, role 
        FROM users 
        WHERE username = ? AND active = 1
    ");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($password, $user['password_hash'])) {
        writeLog("Intento de login fallido: $username", 'WARNING');
        jsonResponse(['error' => 'Credenciales inválidas'], 401);
    }
    
    // Generar token
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
    
    // Guardar sesión
    $stmt = $db->prepare("
        INSERT INTO user_sessions (user_id, token, ip_address, user_agent, expires_at)
        VALUES (?, ?, ?, ?, ?)
    ");
    
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $stmt->execute([$user['id'], $token, $ipAddress, $userAgent, $expiresAt]);
    
    // Actualizar último login
    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);
    
    // Registrar en system_logs
    $stmt = $db->prepare("
        INSERT INTO system_logs (user_id, action, details, ip_address, user_agent)
        VALUES (?, 'login', 'Login exitoso', ?, ?)
    ");
    $stmt->execute([$user['id'], $ipAddress, $userAgent]);
    
    writeLog("Login exitoso: $username", 'INFO', $user['id']);
    
    // Eliminar datos sensibles
    unset($user['password_hash']);
    
    jsonResponse([
        'success' => true,
        'token' => $token,
        'expires_at' => $expiresAt,
        'user' => $user
    ]);
    
} catch (Exception $e) {
    writeLog("Error en login: " . $e->getMessage(), 'ERROR');
    jsonResponse(['error' => 'Error interno del servidor'], 500);
}
?>
