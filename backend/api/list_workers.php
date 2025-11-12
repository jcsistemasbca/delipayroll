<?php
/**
 * List Workers - Debug helper
 */

header('Content-Type: application/json');

try {
    require_once '../config/database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    if (!$pdo) {
        echo json_encode(['error' => 'No se pudo conectar a la base de datos']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT worker_id, name, status, password_set FROM workers ORDER BY worker_id");
    $stmt->execute();
    $workers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'count' => count($workers),
        'workers' => $workers
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'error' => 'Error: ' . $e->getMessage()
    ]);
}
?>
