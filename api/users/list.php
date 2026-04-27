<?php
require_once '../../php/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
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
    
    if (!$user || $user['role'] !== 'admin') {
        jsonResponse(['error' => 'No autorizado'], 403);
    }
    
    $stmt = $db->prepare("
        SELECT id, username, email, full_name, role, active, created_at, last_login 
        FROM users 
        ORDER BY created_at DESC
    ");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    jsonResponse(['success' => true, 'users' => $users]);
    
} catch (Exception $e) {
    jsonResponse(['error' => 'Error: ' . $e->getMessage()], 500);
}
?>
