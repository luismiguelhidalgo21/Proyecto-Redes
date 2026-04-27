<?php
require_once '../../php/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Validar token
$headers = getallheaders();
$token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');

if (empty($token)) {
    jsonResponse(['error' => 'Token no proporcionado'], 401);
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Verificar sesión y obtener usuario
    $stmt = $db->prepare("
        SELECT u.* FROM users u 
        INNER JOIN user_sessions s ON u.id = s.user_id 
        WHERE s.token = ? AND s.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        jsonResponse(['error' => 'Sesión inválida'], 401);
    }
    
    // Solo admin puede ver configuración completa
    if ($user['role'] !== 'admin') {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    
    // Obtener configuración del sistema
    $stmt = $db->prepare("SELECT config_key, config_value, description FROM system_config");
    $stmt->execute();
    $config = $stmt->fetchAll();
    
    // Obtener usuarios (solo admin)
    $stmt = $db->prepare("SELECT id, username, email, full_name, role, active, created_at, last_login FROM users");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    // Obtener claves SSH
    $stmt = $db->prepare("
        SELECT s.*, u.username 
        FROM ssh_keys s 
        JOIN users u ON s.user_id = u.id 
        WHERE s.active = 1
    ");
    $stmt->execute();
    $sshKeys = $stmt->fetchAll();
    
    jsonResponse([
        'success' => true,
        'config' => $config,
        'users' => $users,
        'ssh_keys' => $sshKeys,
        'current_user' => $user
    ]);
    
} catch (Exception $e) {
    jsonResponse(['error' => 'Error: ' . $e->getMessage()], 500);
}
?>
