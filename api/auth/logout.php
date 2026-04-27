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

if ($token) {
    try {
        $db = Database::getInstance()->getConnection();
        
        // Obtener user_id antes de eliminar
        $stmt = $db->prepare("SELECT user_id FROM user_sessions WHERE token = ?");
        $stmt->execute([$token]);
        $session = $stmt->fetch();
        
        if ($session) {
            // Registrar logout
            $stmt = $db->prepare("
                INSERT INTO system_logs (user_id, action, details, ip_address)
                VALUES (?, 'logout', 'Logout exitoso', ?)
            ");
            $stmt->execute([$session['user_id'], $_SERVER['REMOTE_ADDR'] ?? '']);
        }
        
        // Eliminar sesión
        $stmt = $db->prepare("DELETE FROM user_sessions WHERE token = ?");
        $stmt->execute([$token]);
        
        writeLog("Logout exitoso", 'INFO', $session['user_id'] ?? null);
    } catch (Exception $e) {
        writeLog("Error en logout: " . $e->getMessage(), 'ERROR');
    }
}

jsonResponse(['success' => true, 'message' => 'Sesión cerrada']);
?>
