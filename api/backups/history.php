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

$limit = intval($_GET['limit'] ?? 50);
$offset = intval($_GET['offset'] ?? 0);

try {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("
        SELECT 
            h.*, t.task_name
        FROM backup_history h
        JOIN backup_tasks t ON h.task_id = t.id
        WHERE t.user_id = ?
        ORDER BY h.start_time DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$user['id'], $limit, $offset]);
    $history = $stmt->fetchAll();
    
    // Total de registros
    $stmt = $db->prepare("
        SELECT COUNT(*) as total
        FROM backup_history h
        JOIN backup_tasks t ON h.task_id = t.id
        WHERE t.user_id = ?
    ");
    $stmt->execute([$user['id']]);
    $total = $stmt->fetch()['total'];
    
    jsonResponse([
        'success' => true,
        'history' => $history,
        'total' => $total,
        'limit' => $limit,
        'offset' => $offset
    ]);
    
} catch (Exception $e) {
    writeLog("Error obteniendo historial: " . $e->getMessage(), 'ERROR', $user['id']);
    jsonResponse(['error' => 'Error al obtener historial'], 500);
}
?>
