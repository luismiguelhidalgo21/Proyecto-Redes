<?php
require_once '../../php/config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// ============================================
// VALIDACIÓN DE TOKEN CORREGIDA
// ============================================
$headers = getallheaders();
$token = $headers['Authorization'] ?? $headers['authorization'] ?? '';

// Log para debug
error_log("Token recibido: " . substr($token, 0, 50));

if (empty($token)) {
    error_log("Token vacío");
    jsonResponse(['error' => 'Token no proporcionado'], 401);
}

$token = str_replace('Bearer ', '', $token);

try {
    $db = Database::getInstance()->getConnection();
    
    // Verificar que la tabla existe
    $stmt = $db->prepare("
        SELECT u.* FROM users u 
        INNER JOIN user_sessions s ON u.id = s.user_id 
        WHERE s.token = ? AND s.expires_at > NOW() AND u.active = 1
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if (!$user) {
        error_log("Token no encontrado o expirado: " . substr($token, 0, 30));
        jsonResponse(['error' => 'Sesión inválida o expirada'], 401);
    }
    
    error_log("Usuario autenticado: " . $user['username']);
    
    // Continuar con el resto del código...
    $backupRoot = getConfig('backup_root') ?: '/var/backups/cloudtec';
    
    if (!is_dir($backupRoot)) {
        mkdir($backupRoot, 0755, true);
    }
    
    $diskFree = disk_free_space($backupRoot);
    $diskTotal = disk_total_space($backupRoot);
    $diskUsed = $diskTotal - $diskFree;
    $diskPercent = round(($diskUsed / $diskTotal) * 100, 1);
    
    $stmt = $db->prepare("
        SELECT h.*, t.task_name 
        FROM backup_history h
        JOIN backup_tasks t ON h.task_id = t.id
        WHERE t.user_id = ?
        ORDER BY h.start_time DESC
        LIMIT 1
    ");
    $stmt->execute([$user['id']]);
    $lastBackup = $stmt->fetch();
    
    $stmt = $db->prepare("
        SELECT COUNT(*) as active_tasks 
        FROM backup_tasks 
        WHERE user_id = ? AND active = 1
    ");
    $stmt->execute([$user['id']]);
    $activeTasks = $stmt->fetch()['active_tasks'];
    
    $stmt = $db->prepare("
        SELECT COUNT(*) as today_backups 
        FROM backup_history h
        JOIN backup_tasks t ON h.task_id = t.id
        WHERE t.user_id = ? AND DATE(h.start_time) = CURDATE()
    ");
    $stmt->execute([$user['id']]);
    $todayBackups = $stmt->fetch()['today_backups'];
    
    jsonResponse([
        'success' => true,
        'system' => [
            'disk' => [
                'free' => formatBytes($diskFree),
                'total' => formatBytes($diskTotal),
                'used' => formatBytes($diskUsed),
                'percent' => $diskPercent
            ],
            'backups' => [
                'active_tasks' => $activeTasks,
                'today_backups' => $todayBackups,
                'last_backup' => $lastBackup ? [
                    'task_name' => $lastBackup['task_name'],
                    'start_time' => $lastBackup['start_time'],
                    'status' => $lastBackup['status'],
                    'files_copied' => $lastBackup['files_copied'],
                    'bytes_copied' => formatBytes($lastBackup['bytes_copied'])
                ] : null
            ],
            'services' => [
                'ftp' => checkService('vsftpd'),
                'ssh' => checkService('sshd'),
                'mysql' => checkService('mariadb')
            ]
        ]
    ]);
    
} catch (Exception $e) {
    error_log("Error en status.php: " . $e->getMessage());
    jsonResponse(['error' => 'Error interno: ' . $e->getMessage()], 500);
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    return round($bytes / (1024 ** $pow), $precision) . ' ' . $units[$pow];
}

function checkService($service) {
    $output = shell_exec("systemctl is-active $service 2>&1");
    return trim($output) === 'active';
}
?><?php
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
    // Espacio en disco
    $backupRoot = getConfig('backup_root') ?: '/var/backups/cloudtec';
    
    if (!is_dir($backupRoot)) {
        mkdir($backupRoot, 0755, true);
    }
    
    $diskFree = disk_free_space($backupRoot);
    $diskTotal = disk_total_space($backupRoot);
    $diskUsed = $diskTotal - $diskFree;
    $diskPercent = round(($diskUsed / $diskTotal) * 100, 1);
    
    // Último respaldo
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("
        SELECT h.*, t.task_name 
        FROM backup_history h
        JOIN backup_tasks t ON h.task_id = t.id
        WHERE t.user_id = ?
        ORDER BY h.start_time DESC
        LIMIT 1
    ");
    $stmt->execute([$user['id']]);
    $lastBackup = $stmt->fetch();
    
    // Tareas activas
    $stmt = $db->prepare("
        SELECT COUNT(*) as active_tasks 
        FROM backup_tasks 
        WHERE user_id = ? AND active = 1
    ");
    $stmt->execute([$user['id']]);
    $activeTasks = $stmt->fetch()['active_tasks'];
    
    // Respaldos hoy
    $stmt = $db->prepare("
        SELECT COUNT(*) as today_backups 
        FROM backup_history h
        JOIN backup_tasks t ON h.task_id = t.id
        WHERE t.user_id = ? AND DATE(h.start_time) = CURDATE()
    ");
    $stmt->execute([$user['id']]);
    $todayBackups = $stmt->fetch()['today_backups'];
    
    jsonResponse([
        'success' => true,
        'system' => [
            'disk' => [
                'free' => formatBytes($diskFree),
                'total' => formatBytes($diskTotal),
                'used' => formatBytes($diskUsed),
                'percent' => $diskPercent
            ],
            'backups' => [
                'active_tasks' => $activeTasks,
                'today_backups' => $todayBackups,
                'last_backup' => $lastBackup ? [
                    'task_name' => $lastBackup['task_name'],
                    'start_time' => $lastBackup['start_time'],
                    'status' => $lastBackup['status'],
                    'files_copied' => $lastBackup['files_copied'],
                    'bytes_copied' => formatBytes($lastBackup['bytes_copied'])
                ] : null
            ],
            'services' => [
                'ftp' => checkService('vsftpd'),
                'ssh' => checkService('sshd'),
                'mysql' => checkService('mariadb')
            ]
        ]
    ]);
    
} catch (Exception $e) {
    writeLog("Error obteniendo estado: " . $e->getMessage(), 'ERROR', $user['id']);
    jsonResponse(['error' => 'Error al obtener estado'], 500);
}

function formatBytes($bytes, $precision = 2) {
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    return round($bytes / (1024 ** $pow), $precision) . ' ' . $units[$pow];
}

function checkService($service) {
    $output = shell_exec("systemctl is-active $service 2>&1");
    return trim($output) === 'active';
}
?>
