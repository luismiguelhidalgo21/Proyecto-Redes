<?php
require_once '../../php/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$user = validateSession();

try {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT 
            id, task_name, source_path, dest_path, 
            frequency, schedule_time, protocol, 
            active, created_at, last_run, next_run
        FROM backup_tasks 
        WHERE user_id = ?
        ORDER BY created_at DESC
    ");
    $stmt->execute([$user['id']]);
    $tasks = $stmt->fetchAll();
    
    jsonResponse([
        'success' => true,
        'tasks' => $tasks
    ]);
    
} catch (Exception $e) {
    writeLog("Error listando tareas: " . $e->getMessage(), 'ERROR', $user['id']);
    jsonResponse(['error' => 'Error al obtener tareas'], 500);
}
?>
