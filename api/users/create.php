<?php
require_once '../../php/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$headers = getallheaders();
$token = str_replace('Bearer ', '', $headers['Authorization'] ?? '');

if (empty($token)) {
    jsonResponse(['error' => 'Token no proporcionado'], 401);
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Verificar que el usuario es admin
    $stmt = $db->prepare("
        SELECT u.* FROM users u 
        INNER JOIN user_sessions s ON u.id = s.user_id 
        WHERE s.token = ? AND s.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $admin = $stmt->fetch();
    
    if (!$admin || $admin['role'] !== 'admin') {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['username']) || empty($input['password'])) {
        jsonResponse(['error' => 'Usuario y contraseña requeridos'], 400);
    }
    
    // Verificar si el usuario ya existe
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$input['username']]);
    if ($stmt->fetch()) {
        jsonResponse(['error' => 'El usuario ya existe'], 400);
    }
    
    $hash = password_hash($input['password'], PASSWORD_BCRYPT);
    
    $stmt = $db->prepare("
        INSERT INTO users (username, password_hash, email, full_name, role)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $input['username'],
        $hash,
        $input['email'] ?? null,
        $input['full_name'] ?? null,
        $input['role'] ?? 'user'
    ]);
    
    writeLog("Usuario creado: {$input['username']}", 'INFO', $admin['id']);
    
    jsonResponse(['success' => true, 'message' => 'Usuario creado exitosamente']);
    
} catch (Exception $e) {
    jsonResponse(['error' => 'Error: ' . $e->getMessage()], 500);
}
?>
