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

try {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT u.* FROM users u 
        INNER JOIN user_sessions s ON u.id = s.user_id 
        WHERE s.token = ? AND s.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['key_name']) || empty($input['public_key'])) {
        jsonResponse(['error' => 'Nombre y clave pública requeridos'], 400);
    }
    
    // Generar fingerprint simple
    $fingerprint = 'SHA256:' . substr(hash('sha256', $input['public_key']), 0, 40);
    
    $stmt = $db->prepare("
        INSERT INTO ssh_keys (user_id, key_name, public_key, fingerprint)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $user['id'],
        $input['key_name'],
        $input['public_key'],
        $fingerprint
    ]);
    
    writeLog("Clave SSH agregada: {$input['key_name']}", 'INFO', $user['id']);
    
    jsonResponse(['success' => true, 'message' => 'Clave SSH agregada']);
    
} catch (Exception $e) {
    jsonResponse(['error' => 'Error: ' . $e->getMessage()], 500);
}
?>
