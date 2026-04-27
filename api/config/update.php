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
    
    $stmt = $db->prepare("
        SELECT u.* FROM users u 
        INNER JOIN user_sessions s ON u.id = s.user_id 
        WHERE s.token = ? AND s.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user || $user['role'] !== 'admin') {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['config_key']) && isset($input['config_value'])) {
        $stmt = $db->prepare("
            UPDATE system_config 
            SET config_value = ? 
            WHERE config_key = ?
        ");
        $stmt->execute([$input['config_value'], $input['config_key']]);
        
        writeLog("Configuración actualizada: {$input['config_key']}", 'INFO', $user['id']);
        
        jsonResponse(['success' => true, 'message' => 'Configuración actualizada']);
    } else {
        jsonResponse(['error' => 'Datos incompletos'], 400);
    }
    
} catch (Exception $e) {
    jsonResponse(['error' => 'Error: ' . $e->getMessage()], 500);
}
?>
