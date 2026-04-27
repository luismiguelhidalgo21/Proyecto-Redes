<?php
require_once '../../php/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$user = validateSession();
$input = json_decode(file_get_contents('php://input'), true);

// Validar campos
$required = ['task_name', 'source_path', 'dest_path'];
foreach ($required as $field) {
    if (empty($input[$field])) {
        jsonResponse(['error' => "Campo requerido: $field"], 400);
    }
}

try {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        INSERT INTO backup_tasks 
        (user_id, task_name, source_path, dest_path, frequency, schedule_time, protocol, active)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $user['id'],
        $input['task_name'],
        $input['source_path'],
        $input['dest_path'],
        $input['frequency'] ?? 'manual',
        $input['schedule_time'] ?? null,
        $input['protocol'] ?? 'local',
        $input['active'] ?? 1
    ]);
    
    $taskId = $db->lastInsertId();
    
    // Registrar en logs
    $stmt = $db->prepare("
        INSERT INTO system_logs (user_id, action, details, ip_address)
        VALUES (?, 'create_task', ?, ?)
    ");
    $stmt->execute([$user['id'], "Tarea creada: {$input['task_name']}", $_SERVER['REMOTE_ADDR'] ?? '']);
    
    writeLog("Tarea creada: {$input['task_name']}", 'INFO', $user['id']);
    
    jsonResponse([
        'success' => true,
        'message' => 'Tarea creada exitosamente',
        'task_id' => $taskId
    ]);
    
} catch (Exception $e) {
    writeLog("Error creando tarea: " . $e->getMessage(), 'ERROR', $user['id']);
    jsonResponse(['error' => 'Error al crear tarea'], 500);
}
?>
